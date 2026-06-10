<?php
// ajax/admin_prest_valider.php — Valider un prestataire
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireRole('admin');
requireCsrf();

$prestId = (int)($_POST['id'] ?? 0);
if ($prestId) {
    getPDO()->prepare('UPDATE prestataires SET valide = 1 WHERE id = ?')->execute([$prestId]);
    logAction((int)$_SESSION['user_id'], 'valider_prestataire', "prest_id=$prestId");
    setFlash('success', 'Prestataire validé avec succès.');
}
redirect(BASE_URL . '/admin/prestataires.php');
