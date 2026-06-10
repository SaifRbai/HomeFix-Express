<?php
// client/nouvelle_demande.php — Créer une demande
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
requireRole('client');

$pdo   = getPDO();
$prestId = (int)($_GET['prestataire_id'] ?? 0);

// Récupérer le prestataire
$st = $pdo->prepare('SELECT p.id, p.tarif_base, p.nom FROM prestataires p JOIN utilisateurs u ON u.id=p.id_utilisateur WHERE p.id=? AND p.valide=1 AND u.actif=1');
$st->execute([$prestId]);
$prest = $st->fetch();
if (!$prest) { http_response_code(404); include __DIR__ . '/../errors/404.php'; exit; }

// Services du prestataire
$stSvc = $pdo->prepare('SELECT id, titre, prix FROM services WHERE id_prestataire=? AND actif=1 ORDER BY titre');
$stSvc->execute([$prestId]);
$services = $stSvc->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $svcId    = (int)($_POST['id_service']     ?? 0);
    $prix     = (float)($_POST['prix_propose'] ?? 0);
    $horaire  = trim($_POST['horaire_propose'] ?? '');
    $message  = trim($_POST['message_initial'] ?? '');

    if (!$svcId)             $errors[] = 'Veuillez sélectionner un service.';
    if ($prix <= 0)          $errors[] = 'Le prix proposé doit être supérieur à 0.';
    if (!$horaire)           $errors[] = 'L\'horaire est requis.';
    if (mb_strlen($message) < 10) $errors[] = 'Le message doit faire au moins 10 caractères.';

    if (empty($errors)) {
        // Vérifier que le service appartient bien à ce prestataire
        $chk = $pdo->prepare('SELECT id FROM services WHERE id=? AND id_prestataire=?');
        $chk->execute([$svcId, $prestId]);
        if (!$chk->fetch()) { $errors[] = 'Service invalide.'; }
    }

    if (empty($errors)) {
        // 2. Insérer la demande avec les bons IDs
        $st = $pdo->prepare('INSERT INTO demandes (id_client,id_prestataire,id_service,prix_propose,horaire_propose,message_initial) VALUES (?,?,?,?,?,?)');
        $st->execute([$_SESSION['actor_id'], $prestId, $svcId, $prix, $horaire, $message]);
        $demId = (int)$pdo->lastInsertId();

        // Message initial
        $stMsg = $pdo->prepare('INSERT INTO messages (contenu,id_demande,id_expediteur) VALUES (?,?,?)');
        $stMsg->execute([$message, $demId, $_SESSION['user_id']]);

        // Email au prestataire
        $stPrestUser = $pdo->prepare('SELECT u.email, p.nom FROM prestataires p JOIN utilisateurs u ON u.id=p.id_utilisateur WHERE p.id=?');
        $stPrestUser->execute([$prestId]);
        $prestUser = $stPrestUser->fetch();
        if ($prestUser) {
            $stSvcTitre = $pdo->prepare('SELECT titre FROM services WHERE id=?');
            $stSvcTitre->execute([$svcId]);
            $svcRow = $stSvcTitre->fetch();
            mailDemande($prestUser['email'], $prestUser['nom'], 'nouvelle', [
                'client_nom' => $_SESSION['nom'],
                'svc_titre'  => $svcRow['titre'] ?? '',
            ]);
        }

        setFlash('success', 'Votre demande a été envoyée avec succès !');
        redirect(BASE_URL . '/client/mes_demandes.php');
    }
}

$pageTitle   = 'Nouvelle demande · Homefix-Express';
$currentPage = 'client';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>
<div style="background:var(--bg-app);min-height:100vh">
  <div class="container" style="padding-top:40px;padding-bottom:80px;max-width:720px">
    <a href="<?= BASE_URL ?>/profil_prestataire.php?id=<?= $prestId ?>" class="text-brand fw-600 mb-20" style="font-size:13px;display:inline-flex;align-items:center;gap:6px">
      <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour au profil
    </a>
    <h1 class="h2 mt-16 mb-6">Envoyer une demande</h1>
    <p class="body mb-28">à <b><?= clean($prest['nom']) ?></b></p>

    <?php if ($errors): ?>
    <div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:18px">
      <?php foreach($errors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" class="card card-p32 flex flex-col gap-20">
      <?= csrfField() ?>

      <div class="field">
        <label>Service souhaité</label>
        <div class="input-wrap">
          <i data-lucide="briefcase" style="width:18px;height:18px"></i>
          <select name="id_service" required>
            <option value="">— Choisir un service —</option>
            <?php foreach ($services as $s): ?>
            <option value="<?= $s['id'] ?>" <?= (int)($_POST['id_service']??0)===$s['id']?'selected':'' ?>>
              <?= clean($s['titre']) ?> — <?= formatPrice((float)$s['prix']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label>Prix proposé (DT)</label>
        <div class="input-wrap">
          <i data-lucide="tag" style="width:18px;height:18px"></i>
          <input type="number" name="prix_propose" min="1" step="0.01" placeholder="<?= $prest['tarif_base'] ?>" value="<?= clean($_POST['prix_propose'] ?? $prest['tarif_base']) ?>">
        </div>
        <div class="field-hint">Tarif de base : <?= formatPrice((float)$prest['tarif_base']) ?>/h</div>
      </div>

      <div class="field">
        <label>Horaire souhaité</label>
        <div class="input-wrap">
          <i data-lucide="calendar" style="width:18px;height:18px"></i>
          <input type="datetime-local" name="horaire_propose" min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>" value="<?= clean($_POST['horaire_propose'] ?? '') ?>" required>
        </div>
      </div>

      <div class="field">
        <label>Message initial</label>
        <div class="input-wrap" style="align-items:flex-start;padding-top:12px">
          <textarea name="message_initial" rows="4" placeholder="Décrivez votre problème, donnez des détails pour faciliter l'intervention…" style="resize:vertical;min-height:100px"><?= clean($_POST['message_initial'] ?? '') ?></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-accent btn-lg btn-full">
        <i data-lucide="send" style="width:16px;height:16px"></i> Envoyer la demande
      </button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
