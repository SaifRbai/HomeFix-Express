<?php
// ajax/recherche_autocomplete.php — Autocomplétion recherche
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

header('Content-Type: application/json; charset=utf-8');

$q  = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo json_encode([]); exit; }

$pdo  = getPDO();
$like = '%' . $q . '%';
$st   = $pdo->prepare('
    SELECT p.nom AS name, c.nom AS categorie
    FROM prestataires p
    LEFT JOIN services s ON s.id_prestataire = p.id
    LEFT JOIN categories c ON c.id = s.id_categorie
    WHERE p.valide = 1 AND (p.nom LIKE ? OR c.nom LIKE ?)
    GROUP BY p.id
    LIMIT 5
');
$st->execute([$like, $like]);
echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
