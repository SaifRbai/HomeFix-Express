<?php
// prestataire/service_delete.php — Supprimer un service
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('prestataire');
requireCsrf();

$pdo    = getPDO();
$userId = (int)$_SESSION['user_id'];

$stP = $pdo->prepare('SELECT id FROM prestataires WHERE id_utilisateur = ?');
$stP->execute([$userId]);
$prestId = (int)$stP->fetchColumn();

$svcId = (int)($_POST['id'] ?? 0);

if ($svcId && $prestId) {
    $st = $pdo->prepare('SELECT image FROM services WHERE id = ? AND id_prestataire = ?');
    $st->execute([$svcId, $prestId]);
    $svc = $st->fetch();

    if ($svc) {
        if ($svc['image']) {
            @unlink(BASE_PATH . '/uploads/services/' . $svc['image']);
        }
        $pdo->prepare('DELETE FROM services WHERE id = ? AND id_prestataire = ?')->execute([$svcId, $prestId]);
        setFlash('success', 'Service supprimé.');
    } else {
        setFlash('error', 'Service introuvable ou accès refusé.');
    }
}

redirect(BASE_URL . '/prestataire/services.php');
