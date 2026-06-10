<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
requireLogin();
requireCsrf();

header('Content-Type: application/json; charset=utf-8');

$demId   = (int)($_POST['id_demande'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');
$type    = $_POST['type'] ?? 'texte';
$valeur  = trim($_POST['valeur_proposition'] ?? '');
$userId  = (int)$_SESSION['user_id'];
$actorId = (int)($_SESSION['actor_id'] ?? 0);

if (!$demId || !$contenu) {
    echo json_encode(['success'=>false,'message'=>'Données manquantes']); exit;
}
if (mb_strlen($contenu) > 500) {
    echo json_encode(['success'=>false,'message'=>'Message trop long (500 car. max)']); exit;
}
$allowedTypes = ['texte','proposition_prix','proposition_horaire'];
if (!in_array($type, $allowedTypes)) {
    echo json_encode(['success'=>false,'message'=>'Type invalide']); exit;
}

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

$openStatuts = ['en_attente','negociation','acceptee'];
if (!in_array($dem['statut'], $openStatuts)) {
    echo json_encode(['success'=>false,'message'=>'Conversation archivée']); exit;
}

try {
    $pdo->beginTransaction();

    $stMsg = $pdo->prepare('INSERT INTO messages (contenu, type, valeur_proposition, id_demande, id_expediteur) VALUES (?,?,?,?,?)');
    $stMsg->execute([$contenu, $type, $valeur ?: null, $demId, $userId]);
    $msgId = (int)$pdo->lastInsertId();

    if (in_array($type, ['proposition_prix','proposition_horaire'])) {
        $fields = $type === 'proposition_prix'
            ? 'statut=?, prix_negocie=?, date_modification=NOW()'
            : 'statut=?, horaire_propose=?, date_modification=NOW()';
        $stUpd = $pdo->prepare("UPDATE demandes SET $fields WHERE id=?");
        $stUpd->execute(['negociation', $valeur, $demId]);
    }

    $pdo->commit();

    $stDate = $pdo->prepare('SELECT date_envoi FROM messages WHERE id=?');
    $stDate->execute([$msgId]);
    $dateEnvoi = $stDate->fetchColumn();

    echo json_encode(['success'=>true,'message_id'=>$msgId,'date_envoi'=>$dateEnvoi]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Erreur serveur']);
}
