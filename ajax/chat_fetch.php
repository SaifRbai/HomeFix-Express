<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$demId  = (int)($_GET['id_demande'] ?? 0);
$lastId = (int)($_GET['last_id']    ?? 0);
$userId = (int)$_SESSION['user_id'];
$actorId = (int)($_SESSION['actor_id'] ?? 0);

if (!$demId) { echo json_encode(['success'=>false,'message'=>'Paramètre manquant']); exit; }

$pdo = getPDO();

$st = $pdo->prepare('SELECT d.*, p.id_utilisateur AS prest_user_id FROM demandes d JOIN prestataires p ON p.id=d.id_prestataire WHERE d.id=?');
$st->execute([$demId]);
$dem = $st->fetch();

if (!$dem) { echo json_encode(['success'=>false,'message'=>'Demande introuvable']); exit; }

$isClient = ($dem['id_client'] === $actorId);
$isPrest  = ($dem['prest_user_id'] === $userId);
if (!$isClient && !$isPrest) {
    echo json_encode(['success'=>false,'message'=>'Accès refusé']); exit;
}

$stMsgs = $pdo->prepare('
    SELECT m.id, m.contenu, m.type, m.valeur_proposition, m.date_envoi, m.id_expediteur,
           COALESCE(c.nom, p.nom, a.nom) AS expediteur_nom
    FROM messages m
    JOIN utilisateurs u ON u.id = m.id_expediteur
    LEFT JOIN clients c ON c.id_utilisateur = u.id
    LEFT JOIN prestataires p ON p.id_utilisateur = u.id
    LEFT JOIN admins a ON a.id_utilisateur = u.id
    WHERE m.id_demande = ? AND m.id > ?
    ORDER BY m.date_envoi ASC
');
$stMsgs->execute([$demId, $lastId]);
$messages = $stMsgs->fetchAll(PDO::FETCH_ASSOC);

// Mark received messages as read (messages sent by the other party)
if (!empty($messages)) {
    $ids = array_filter(array_map(fn($m) => $m['id_expediteur'] != $userId ? (int)$m['id'] : null, $messages));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stLu = $pdo->prepare("UPDATE messages SET lu=1 WHERE id IN ($placeholders)");
        $stLu->execute(array_values($ids));
    }
}

echo json_encode([
    'success'         => true,
    'messages'        => $messages,
    'statut_demande'  => $dem['statut'],
    'prix_negocie'    => $dem['prix_negocie'],
    'horaire_propose' => $dem['horaire_propose'],
]);
