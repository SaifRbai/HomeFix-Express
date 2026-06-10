<?php
// ajax/admin_user_toggle.php — Activer / désactiver un utilisateur
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireRole('admin');
requireCsrf();

header('Content-Type: application/json; charset=utf-8');

$id     = (int)($_POST['id']     ?? 0);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['activer','desactiver'])) {
    echo json_encode(['success'=>false,'message'=>'Paramètres invalides']); exit;
}

$pdo = getPDO();

// Empêcher de se désactiver soi-même
if ($id === (int)$_SESSION['user_id']) {
    echo json_encode(['success'=>false,'message'=>'Vous ne pouvez pas modifier votre propre compte.']); exit;
}

$newActif = ($action === 'activer') ? 1 : 0;
$pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$newActif, $id]);
logAction((int)$_SESSION['user_id'], $action . '_user', "user_id=$id");

echo json_encode(['success'=>true]);
