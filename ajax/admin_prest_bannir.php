<?php
// ajax/admin_prest_bannir.php — Bannir un prestataire
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireRole('admin');
requireCsrf();

$prestId = (int)($_POST['id']      ?? 0);
$prestataire_user_id = (int)($_POST['user_id'] ?? 0); // L'ID utilisateur du prestataire

if ($prestId) {
    $pdo = getPDO();
    try {
        $pdo->beginTransaction();
        // Désactiver le compte utilisateur principal
        $stUser = $pdo->prepare('UPDATE utilisateurs SET actif = 0 WHERE id = ?');
        $stUser->execute([$prestataire_user_id]);

        // Marquer le profil prestataire comme invalide
        $stPrest = $pdo->prepare('UPDATE prestataires SET valide = 0 WHERE id = ?');
        $stPrest->execute([$prestId]);

        logAction('bannir_prestataire', "prest_id=$prestId user_id=$prestataire_user_id");
        setFlash('success', 'Prestataire banni avec succès.');
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Erreur lors du bannissement.');
    }
}
redirect(BASE_URL . '/admin/prestataires.php');
