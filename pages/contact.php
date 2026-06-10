<?php
$pageTitle   = 'Contact · Homefix-Express';
$currentPage = 'home';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$sent   = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $nom     = trim($_POST['nom']     ?? '');
    $email   = trim($_POST['email']   ?? '');
    $sujet   = trim($_POST['sujet']   ?? '');
    $message = trim($_POST['message'] ?? '');

    if (mb_strlen($nom) < 2)                            $errors[] = 'Nom requis.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'Email invalide.';
    if (mb_strlen($sujet) < 3)                          $errors[] = 'Sujet requis.';
    if (mb_strlen($message) < 20)                       $errors[] = 'Message minimum 20 caractères.';

    if (empty($errors)) {
        try {
            $pdo = getPDO();
            $st = $pdo->prepare('INSERT INTO contacts (nom, email, sujet, message) VALUES (?,?,?,?)');
            $st->execute([$nom, $email, $sujet, $message]);

            $to      = 'contact@homefix-express.tn';
            $subject = '[Contact] ' . $sujet;
            $body    = "Nom : $nom\nEmail : $email\n\n$message";
            $headers = "From: $email\r\nReply-To: $email\r\nContent-Type: text/plain; charset=UTF-8";
            // mail($to, $subject, $body, $headers); // Commented for local dev if mail() is not configured
            $sent = true;
        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'envoi du message. Veuillez réessayer.";
        }
    }
}

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>

<div style="background:var(--bg-app);min-height:calc(100vh - 70px);padding:60px 0">
<div class="container" style="max-width:760px">

  <div class="mb-40">
    <span class="eyebrow">SUPPORT</span>
    <h1 class="h2 mt-8 mb-12">Contactez-nous</h1>
    <p class="body text-secondary">Notre équipe répond sous 24h les jours ouvrables.</p>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-bottom:40px">
    <?php foreach ([
      ['mail','contact@homefix-express.tn','Email','Réponse sous 24h'],
      ['phone','+216 71 000 000','Téléphone','Lun–Ven · 9h–18h'],
      ['map-pin','Tunis, Tunisie','Adresse','Les Berges du Lac II'],
      ['message-circle','','Chat','Réponse instantanée (bientôt)'],
    ] as [$icon,$val,$label,$detail]): ?>
    <div class="card card-p20 flex items-start gap-14">
      <div style="width:40px;height:40px;border-radius:10px;background:var(--blue-50);color:var(--blue-600);display:flex;align-items:center;justify-content:center;flex-shrink:0">
        <i data-lucide="<?= $icon ?>" style="width:18px;height:18px"></i>
      </div>
      <div>
        <div class="fw-700 text-primary mb-2"><?= $label ?></div>
        <?php if ($val): ?><div class="body-sm mb-2"><?= clean($val) ?></div><?php endif; ?>
        <div class="caption text-secondary"><?= $detail ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php if ($sent): ?>
  <div style="background:#ECFDF5;border:1px solid #10B981;border-radius:12px;padding:20px 24px;margin-bottom:28px;display:flex;align-items:center;gap:14px">
    <i data-lucide="check-circle" style="width:22px;height:22px;color:#059669;flex-shrink:0"></i>
    <div>
      <div class="fw-700 text-primary">Message envoyé !</div>
      <div class="body-sm text-secondary">Nous vous répondrons dans les plus brefs délais.</div>
    </div>
  </div>
  <?php else: ?>
  <div class="card card-p32">
    <div class="h4 mb-24">Envoyer un message</div>

    <?php if ($errors): ?>
    <div style="background:#FEF2F2;border:1px solid #FCA5A5;border-radius:10px;padding:14px 16px;margin-bottom:20px">
      <?php foreach ($errors as $e): ?>
      <div style="font-size:13px;color:#DC2626;font-weight:500"><?= clean($e) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" style="display:flex;flex-direction:column;gap:20px">
      <?= csrfField() ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="field">
          <label>Nom complet</label>
          <div class="input-wrap">
            <i data-lucide="user" style="width:16px;height:16px"></i>
            <input type="text" name="nom" placeholder="Votre nom" value="<?= clean($_POST['nom'] ?? '') ?>" required>
          </div>
        </div>
        <div class="field">
          <label>Email</label>
          <div class="input-wrap">
            <i data-lucide="mail" style="width:16px;height:16px"></i>
            <input type="email" name="email" placeholder="votre@email.com" value="<?= clean($_POST['email'] ?? '') ?>" required>
          </div>
        </div>
      </div>
      <div class="field">
        <label>Sujet</label>
        <div class="input-wrap">
          <i data-lucide="tag" style="width:16px;height:16px"></i>
          <input type="text" name="sujet" placeholder="Objet de votre message" value="<?= clean($_POST['sujet'] ?? '') ?>" required>
        </div>
      </div>
      <div class="field">
        <label>Message</label>
        <textarea name="message" rows="5" placeholder="Décrivez votre demande en détail…" style="width:100%;padding:12px 14px;border:1.5px solid var(--border-subtle);border-radius:10px;font-size:14px;font-family:inherit;resize:vertical;outline:none;box-sizing:border-box" required><?= clean($_POST['message'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-md" style="align-self:flex-start">
        <i data-lucide="send" style="width:16px;height:16px"></i> Envoyer le message
      </button>
    </form>
  </div>
  <?php endif; ?>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
