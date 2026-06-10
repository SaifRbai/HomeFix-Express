<?php
// client/laisser_avis.php — Laisser un avis après une demande terminée
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');

$pdo    = getPDO();
$userId = (int)$_SESSION['user_id'];
$demId  = (int)($_GET['demande'] ?? $_GET['demande_id'] ?? 0);

// Vérifications
$stD = $pdo->prepare("
    SELECT d.*, p.nom AS prest_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN prestataires p ON p.id = d.id_prestataire
    LEFT JOIN services s ON s.id = d.id_service
    WHERE d.id = ? AND d.id_client = ? AND d.statut = 'terminee'
");
$stD->execute([$demId, $_SESSION['actor_id']]); // Utiliser $_SESSION['actor_id'] pour le client
$dem = $stD->fetch();

if (!$dem) {
    setFlash('error', 'Demande introuvable ou non terminée.');
    redirect(BASE_URL . '/client/mes_demandes.php');
}

// Vérifier qu'il n'y a pas déjà un avis
$stExist = $pdo->prepare('SELECT id FROM avis WHERE id_demande = ?');
$stExist->execute([$demId]);
if ($stExist->fetch()) {
    setFlash('info', 'Vous avez déjà laissé un avis pour cette demande.');
    redirect(BASE_URL . '/client/mes_demandes.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $note        = (int)($_POST['note']        ?? 0);
    $commentaire = trim($_POST['commentaire']  ?? '');

    if ($note < 1 || $note > 5)         $errors[] = 'Note invalide (1 à 5 étoiles).';
    if (mb_strlen($commentaire) < 20)   $errors[] = 'Commentaire minimum 20 caractères.';
    if (mb_strlen($commentaire) > 500)  $errors[] = 'Commentaire maximum 500 caractères.';

    if (empty($errors)) {
        $st = $pdo->prepare('INSERT INTO avis (note, commentaire, id_client, id_prestataire, id_demande) VALUES (?,?,?,?,?)');
        $st->execute([$note, $commentaire, $_SESSION['actor_id'], $dem['id_prestataire'], $demId]); // Utiliser $_SESSION['actor_id'] pour id_client
        setFlash('success', 'Merci pour votre avis !');
        redirect(BASE_URL . '/client/mes_demandes.php');
    }
}

$pageTitle   = 'Laisser un avis · Homefix-Express';
$currentPage = 'client';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>

<div style="background:var(--bg-app);min-height:100vh;padding:40px 0">
<div class="container" style="max-width:580px">

  <a href="<?= BASE_URL ?>/client/mes_demandes.php" class="flex items-center gap-6 caption mb-20" style="color:var(--fg-tertiary);text-decoration:none">
    <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour à mes demandes
  </a>

  <!-- Info prestataire -->
  <?php [$bg,$fg] = avatarColor($dem['prest_nom']); ?>
  <div class="card card-p20 mb-20 flex items-center gap-14">
    <div class="avatar" style="width:52px;height:52px;font-size:18px;background:<?= $bg ?>;color:<?= $fg ?>;flex-shrink:0"><?= initials($dem['prest_nom']) ?></div>
    <div>
      <div class="fw-700 text-primary"><?= clean($dem['prest_nom']) ?></div>
      <?php if ($dem['svc_titre']): ?>
      <div class="caption mt-2">Service : <?= clean($dem['svc_titre']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card" style="padding:32px">
    <h1 class="h3 mb-4">Évaluez cette prestation</h1>
    <p class="body mb-24" style="color:var(--fg-secondary)">Votre avis aide la communauté à choisir les meilleurs prestataires.</p>

    <?php if ($errors): ?>
    <div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:18px">
      <?php foreach($errors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" class="flex flex-col gap-20">
      <?= csrfField() ?>

      <!-- Étoiles -->
      <div>
        <div class="label mb-12">Note *</div>
        <div class="flex gap-6" id="starRow">
          <?php for ($i=1;$i<=5;$i++): ?>
          <button type="button" onclick="setNote(<?= $i ?>)" id="star<?= $i ?>"
                  style="background:none;border:0;cursor:pointer;padding:4px;font-size:36px;color:var(--neutral-200);transition:.1s">★</button>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="note" id="noteInput" value="<?= (int)($_POST['note'] ?? 0) ?>">
        <div class="caption mt-6" id="noteLabel" style="color:var(--orange-600)"></div>
      </div>

      <!-- Commentaire -->
      <div class="field">
        <label>Commentaire * <span style="color:var(--fg-tertiary);font-weight:400">(min. 20 · max. 500 caractères)</span></label>
        <div class="input-wrap" style="align-items:flex-start">
          <textarea name="commentaire" id="commentArea" rows="4" required
                    placeholder="Partagez votre expérience : ponctualité, qualité du travail, communication…"
                    style="resize:vertical"><?= clean($_POST['commentaire'] ?? '') ?></textarea>
        </div>
        <div class="caption mt-4" id="charCount" style="text-align:right;color:var(--fg-tertiary)">0 / 500</div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg">
        <i data-lucide="send" style="width:16px;height:16px"></i> Publier mon avis
      </button>
    </form>
  </div>

</div>
</div>

<script>
const noteLabels = ['','Insuffisant','Passable','Bien','Très bien','Excellent'];
let currentNote  = <?= (int)($_POST['note'] ?? 0) ?>;

function setNote(n) {
  currentNote = n;
  document.getElementById('noteInput').value = n;
  document.getElementById('noteLabel').textContent = noteLabels[n] || '';
  for (let i=1;i<=5;i++) {
    document.getElementById('star'+i).style.color = i <= n ? '#FBBF24' : 'var(--neutral-200)';
  }
}
if (currentNote) setNote(currentNote);

document.querySelectorAll('#starRow button').forEach((btn, idx) => {
  btn.addEventListener('mouseenter', () => {
    for (let i=1;i<=5;i++) document.getElementById('star'+i).style.color = i<=idx+1?'#FCD34D':'var(--neutral-200)';
  });
  btn.addEventListener('mouseleave', () => setNote(currentNote));
});

const ta = document.getElementById('commentArea');
const cc = document.getElementById('charCount');
function updateCount() { cc.textContent = ta.value.length + ' / 500'; }
ta.addEventListener('input', updateCount);
updateCount();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
