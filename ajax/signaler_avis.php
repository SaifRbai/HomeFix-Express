<?php
// ajax/signaler_avis.php — Signaler un avis
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireLogin();
requireCsrf();

header('Content-Type: application/json; charset=utf-8');

$avisId = (int)($_POST['id_avis'] ?? 0);

if (!$avisId) {
    echo json_encode(['success'=>false,'message'=>'Paramètre manquant']); exit;
}

$pdo = getPDO();
$pdo->prepare('UPDATE avis SET signale = 1 WHERE id = ?')->execute([$avisId]);

echo json_encode(['success'=>true]);
