<?php
// ajax/admin_avis_supprimer.php — Supprimer définitivement un avis
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireRole('admin');
requireCsrf();

$avisId = (int)($_POST['id'] ?? 0);
if ($avisId) {
    getPDO()->prepare('DELETE FROM avis WHERE id = ?')->execute([$avisId]);
    logAction((int)$_SESSION['user_id'], 'supprimer_avis', "avis_id=$avisId");
    setFlash('success', 'Avis supprimé définitivement.');
}
redirect(BASE_URL . '/admin/avis.php');
