<?php
// ajax/action_demande.php — Actions sur une demande
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/mailer.php';
requireLogin();
requireCsrf();

header('Content-Type: application/json; charset=utf-8');

$action   = $_POST['action']    ?? '';
$demId    = (int)($_POST['id_demande'] ?? 0);
$userId   = (int)$_SESSION['user_id'];
$role     = $_SESSION['role'] ?? '';

$pdo = getPDO();

// Récupérer la demande et vérifier accès
$st = $pdo->prepare('
    SELECT d.*, p.id_utilisateur AS prest_user_id, c.id_utilisateur AS client_user_id 
    FROM demandes d 
    JOIN prestataires p ON p.id=d.id_prestataire 
    JOIN clients c ON c.id=d.id_client
    WHERE d.id=?
');
$st->execute([$demId]);
$dem = $st->fetch();

if (!$dem) { echo json_encode(['success'=>false,'message'=>'Demande introuvable']); exit; }

$isClient = ($role==='client' && $dem['client_user_id']==$userId);
$isPrest  = ($role==='prestataire' && $dem['prest_user_id']==$userId);
if (!$isClient && !$isPrest && $role!=='admin') {
    echo json_encode(['success'=>false,'message'=>'Accès refusé']); exit;
}

$transitions = [
    'annuler'         => ['from'=>['en_attente','negociation'],'to'=>'annulee',    'who'=>'client'],
    'accepter'        => ['from'=>['en_attente','negociation'],'to'=>'acceptee',  'who'=>'prestataire'],
    'refuser'         => ['from'=>['en_attente','negociation'],'to'=>'refusee',   'who'=>'prestataire'],
    'terminer'        => ['from'=>['acceptee'],              'to'=>'terminee',    'who'=>'client'],
    'contre_proposer' => ['from'=>['en_attente','negociation'],'to'=>'negociation','who'=>'prestataire'],
];

if (!isset($transitions[$action])) { echo json_encode(['success'=>false,'message'=>'Action invalide']); exit; }
$t = $transitions[$action];
if (!in_array($dem['statut'], $t['from'])) { echo json_encode(['success'=>false,'message'=>'Transition impossible']); exit; }
if ($t['who']==='client' && !$isClient)     { echo json_encode(['success'=>false,'message'=>'Accès refusé']); exit; }
if ($t['who']==='prestataire' && !$isPrest) { echo json_encode(['success'=>false,'message'=>'Accès refusé']); exit; }

try {
    $pdo->beginTransaction();

    if ($action === 'contre_proposer') {
        $prix    = (float)($_POST['prix_negocie']   ?? 0);
        $horaire = trim($_POST['horaire_propose']   ?? '');
        $msg     = trim($_POST['message']           ?? 'Contre-proposition');
        $st = $pdo->prepare('UPDATE demandes SET statut=?,prix_negocie=?,horaire_propose=?,date_modification=NOW() WHERE id=?');
        $st->execute(['negociation', $prix ?: null, $horaire ?: null, $demId]);
        $stMsg = $pdo->prepare('INSERT INTO messages (contenu,type,valeur_proposition,id_demande,id_expediteur) VALUES (?,?,?,?,?)');
        $stMsg->execute([$msg, 'proposition_prix', $prix, $demId, $userId]);
    } else {
        $st = $pdo->prepare('UPDATE demandes SET statut=?, date_modification=NOW() WHERE id=?');
        $st->execute([$t['to'], $demId]);
        $sysMsg = match($action) {
            'accepter' => 'Demande acceptée.',
            'refuser'  => 'Demande refusée.',
            'annuler'  => 'Demande annulée par le client.',
            'terminer' => 'Intervention terminée. Merci !',
            default    => ucfirst($action),
        };
        $stMsg = $pdo->prepare('INSERT INTO messages (contenu,type,id_demande,id_expediteur) VALUES (?,?,?,?)');
        $stMsg->execute([$sysMsg, 'systeme', $demId, $userId]);
    }

    $pdo->commit();

    // Notification email à l'autre partie
    $notifMap = [
        'accepter'        => ['client',      'acceptee'],
        'refuser'         => ['client',      'refusee'],
        'annuler'         => ['prestataire', 'annulee'],
        'terminer'        => ['prestataire', 'terminee'],
        'contre_proposer' => ['client',      'negocie'],
    ];
    if (isset($notifMap[$action])) {
        [$notifRole, $notifAction] = $notifMap[$action];
        $stNotif = $pdo->prepare("
            SELECT u.email, COALESCE(c.nom, p.nom, a.nom) AS nom, s.titre AS svc_titre
            FROM demandes d
            LEFT JOIN services s ON s.id = d.id_service
            JOIN utilisateurs u ON u.id = (
                CASE WHEN ? = 'client' THEN (SELECT c2.id_utilisateur FROM clients c2 WHERE c2.id=d.id_client)
                ELSE (SELECT pu.id FROM prestataires p2 JOIN utilisateurs pu ON pu.id=p2.id_utilisateur WHERE p2.id=d.id_prestataire)
                END
            )
            LEFT JOIN clients c ON c.id_utilisateur = u.id
            LEFT JOIN prestataires p ON p.id_utilisateur = u.id
            LEFT JOIN admins a ON a.id_utilisateur = u.id
            WHERE d.id = ?
        ");
        $stNotif->execute([$notifRole, $demId]);
        $notifUser = $stNotif->fetch();
        if ($notifUser) {
            mailDemande($notifUser['email'], $notifUser['nom'], $notifAction, ['svc_titre' => $notifUser['svc_titre'] ?? '']);
        }
    }

    // Redirection si vient d'un formulaire HTML (pas AJAX)
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        setFlash('success', 'Statut mis à jour.');
        $back = $isClient ? BASE_URL.'/client/mes_demandes.php' : BASE_URL.'/prestataire/demandes.php';
        redirect($back);
    }
    echo json_encode(['success'=>true,'nouveau_statut'=>$t['to']]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'Erreur serveur']);
}
