<?php
// ajax/admin_avis_bloquer.php — Bloquer/Débloquer un avis
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

requireRole('admin');
requireCsrf();

$id     = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($id <= 0 || !in_array($action, ['bloquer', 'debloquer'], true)) {
    redirect(BASE_URL . '/admin/avis.php');
}

$bloque  = ($action === 'bloquer') ? 1 : 0;
$adminId = $_SESSION['user_id'] ?? null; // utilisateurs.id pour la FK

try {
    $pdo = getPDO();
    $st  = $pdo->prepare("UPDATE avis SET bloque = ?, id_admin_moderateur = ? WHERE id = ?");
    $st->execute([$bloque, $adminId, $id]);
    logAction($action, "id=$id");
    setFlash('success', "L'avis a été " . ($bloque ? 'bloqué' : 'débloqué') . " avec succès.");
} catch (Exception $e) {
    setFlash('error', "Une erreur est survenue : " . $e->getMessage());
}

$filtre = $bloque ? 'bloques' : 'tous';
redirect(BASE_URL . '/admin/avis.php?filtre=' . $filtre);
