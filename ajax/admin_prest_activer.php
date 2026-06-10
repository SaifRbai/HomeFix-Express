<?php
// ajax/admin_prest_activer.php — Réactiver un prestataire banni
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireRole('admin');
requireCsrf();

$prestId = (int)($_POST['id']      ?? 0);
// On suppose que l'ID utilisateur est passé, mais on doit le mapper à l'ID du profil acteur (client, prestataire, admin) si nécessaire
$prestataire_user_id = (int)($_POST['user_id'] ?? 0); // Cet ID utilisateur sert à trouver le profil prestataire.

if ($prestId) {
    $pdo = getPDO();
    try {
        $pdo->beginTransaction();

        // On réactive le compte utilisateur principal si l'ID est valide
        if ($prestataire_user_id) {
            $stUser = $pdo->prepare('UPDATE utilisateurs SET actif = 1 WHERE id = ?');
            $stUser->execute([$prestataire_user_id]);
        }

        // On réactive le profil prestataire
        $stPrest = $pdo->prepare('UPDATE prestataires SET valide = 1 WHERE id = ?');
        $stPrest->execute([$prestId]);

        logAction('reactiver_prestataire', "prest_id=$prestId user_id=$prestataire_user_id");
        setFlash('success', 'Prestataire réactivé avec succès.');
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Erreur lors de la réactivation.');
    }
}

redirect(BASE_URL . '/admin/prestataires.php');

