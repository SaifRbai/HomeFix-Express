<?php
// ajax/profil_live.php — Données temps réel d'un prestataire
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getPDO();
$id  = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'id manquant']); exit; }

// Données principales
$st = $pdo->prepare('
    SELECT p.tarif_base, p.note_moyenne, p.nombre_avis, p.photo,
           (SELECT COUNT(*) FROM demandes WHERE id_prestataire = p.id) AS nb_demandes
    FROM prestataires p
    JOIN utilisateurs u ON u.id = p.id_utilisateur
    WHERE p.id = ? AND p.valide = 1 AND u.actif = 1
');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { echo json_encode(['error' => 'introuvable']); exit; }

// Services actifs
$stSvc = $pdo->prepare('SELECT s.titre, s.prix, c.nom AS categorie FROM services s LEFT JOIN categories c ON c.id=s.id_categorie WHERE s.id_prestataire=? AND s.actif=1');
$stSvc->execute([$id]);
$services = $stSvc->fetchAll();

// 10 derniers avis
$stAvis = $pdo->prepare('
    SELECT a.note, a.commentaire, a.date, c.nom AS client_nom
    FROM avis a JOIN clients c ON c.id = a.id_client
    WHERE a.id_prestataire = ? AND a.bloque = 0
    ORDER BY a.date DESC LIMIT 10
');
$stAvis->execute([$id]);
$avisList = $stAvis->fetchAll();

$photoUrl = null;
if ($p['photo']) {
    if (file_exists(BASE_PATH . '/images/' . $p['photo']))          $photoUrl = BASE_URL . '/images/' . $p['photo'];
    elseif (file_exists(BASE_PATH . '/uploads/profils/' . $p['photo'])) $photoUrl = BASE_URL . '/uploads/profils/' . $p['photo'];
}

echo json_encode([
    'photo'        => $photoUrl,
    'tarif_base'   => (float)$p['tarif_base'],
    'note_moyenne' => round((float)$p['note_moyenne'], 1),
    'nombre_avis'  => (int)$p['nombre_avis'],
    'nb_demandes'  => (int)$p['nb_demandes'],
    'services'     => $services,
    'avis'         => $avisList,
    'ts'           => time(),
]);
