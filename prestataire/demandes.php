<?php
// prestataire/demandes.php — Demandes reçues par le prestataire
$pageTitle   = 'Demandes reçues · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

$statut  = $_GET['statut'] ?? 'all';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where  = ['d.id_prestataire = ?'];
$params = [$prestId];
if ($statut !== 'all') { $where[] = 'd.statut = ?'; $params[] = $statut; }
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM demandes d WHERE $whereStr");
$total->execute($params);
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stDem = $pdo->prepare("
    SELECT d.*, c.nom AS client_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN clients c ON c.id = d.id_client
    LEFT JOIN services s ON s.id = d.id_service
    WHERE $whereStr
    ORDER BY d.date_creation DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stDem->execute($params);
$demandes = $stDem->fetchAll();

$tabs = ['all'=>'Toutes','en_attente'=>'En attente','negociation'=>'Négociation','acceptee'=>'Acceptées','terminee'=>'Terminées','refusee'=>'Refusées'];
$statusBadge = [
    'en_attente'  => ['badge-pending','En attente'],
    'negociation' => ['badge-counter','Négociation'],
    'acceptee'    => ['badge-accept', 'Acceptée'],
    'terminee'    => ['badge-accept', 'Terminée'],
    'refusee'     => ['badge-refuse', 'Refusée'],
];
?>

<div class="mb-24">
  <span class="eyebrow">DEMANDES REÇUES</span>
  <h1 class="h2 mt-6">Gérer les demandes</h1>
</div>

<?php showFlash(); ?>

<!-- Onglets -->
<div class="flex gap-0 mb-20" style="border-bottom:2px solid var(--border-subtle);overflow-x:auto">
  <?php foreach ($tabs as $key => $label): ?>
  <a href="?statut=<?= $key ?>"
     style="padding:10px 18px;font-size:13.5px;font-weight:<?= $statut===$key?'700':'500' ?>;color:<?= $statut===$key?'var(--blue-600)':'var(--fg-secondary)' ?>;text-decoration:none;border-bottom:2px solid <?= $statut===$key?'var(--blue-600)':'transparent' ?>;margin-bottom:-2px;white-space:nowrap">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if (empty($demandes)): ?>
<div class="card" style="padding:48px;text-align:center;color:var(--fg-tertiary)">Aucune demande dans cette catégorie.</div>
<?php else: ?>
<div class="flex flex-col gap-12">
  <?php foreach ($demandes as $d):
    [$bClass,$bLabel] = $statusBadge[$d['statut']] ?? ['badge-neutral',$d['statut']];
    [$bg,$fg] = avatarColor($d['client_nom']);
  ?>
  <div class="card card-p20">
    <div class="flex items-start gap-16">
      <!-- Avatar client -->
      <div class="avatar" style="width:44px;height:44px;font-size:15px;background:<?= $bg ?>;color:<?= $fg ?>;flex-shrink:0"><?= initials($d['client_nom']) ?></div>

      <div class="flex-1 min-w-0">
        <div class="flex items-center gap-10 mb-6 flex-wrap">
          <span class="fw-700 text-primary"><?= clean($d['client_nom']) ?></span>
          <span class="badge <?= $bClass ?>"><?= $bLabel ?></span>
          <?php if ($d['svc_titre']): ?><span class="badge badge-neutral"><?= clean($d['svc_titre']) ?></span><?php endif; ?>
          <span class="caption" style="margin-left:auto"><?= timeAgo($d['date_creation']) ?></span>
        </div>

        <?php if ($d['message_initial']): ?>
        <p class="body-sm mb-10" style="color:var(--fg-secondary)"><?= clean(mb_substr($d['message_initial'],0,120)) ?>…</p>
        <?php endif; ?>

        <div class="flex gap-20 caption mb-12">
          <span><b>Prix proposé :</b> <?= formatPrice((float)$d['prix_propose']) ?></span>
          <?php if ($d['prix_negocie']): ?>
          <span style="color:var(--orange-700)"><b>Prix négocié :</b> <?= formatPrice((float)$d['prix_negocie']) ?></span>
          <?php endif; ?>
          <?php if ($d['horaire_propose']): ?>
          <span><b>Horaire :</b> <?= date('d/m/Y H:i', strtotime($d['horaire_propose'])) ?></span>
          <?php endif; ?>
        </div>

        <!-- Actions selon statut -->
        <div class="flex gap-8 flex-wrap">
          <a href="<?= BASE_URL ?>/chat.php?demande=<?= $d['id'] ?>" class="btn btn-secondary btn-sm">
            <i data-lucide="message-circle" style="width:14px;height:14px"></i> Chat
          </a>

          <?php if ($d['statut'] === 'en_attente'): ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/action_demande.php" style="display:inline">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="accepter">
            <input type="hidden" name="id_demande" value="<?= $d['id'] ?>">
            <button type="submit" class="btn btn-success btn-sm">
              <i data-lucide="check" style="width:14px;height:14px"></i> Accepter
            </button>
          </form>
          <button type="button" onclick="openCounter(<?= $d['id'] ?>, <?= (float)$d['prix_propose'] ?>)" class="btn btn-sm" style="border-color:var(--orange-300);color:var(--orange-700);background:var(--orange-50)">
            <i data-lucide="repeat" style="width:14px;height:14px"></i> Contre-proposer
          </button>
          <form method="post" action="<?= BASE_URL ?>/ajax/action_demande.php" style="display:inline" onsubmit="return confirm('Refuser cette demande ?')">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="refuser">
            <input type="hidden" name="id_demande" value="<?= $d['id'] ?>">
            <button type="submit" class="btn btn-sm" style="border-color:var(--error-500);color:var(--error-500)">
              <i data-lucide="x" style="width:14px;height:14px"></i> Refuser
            </button>
          </form>
          <?php endif; ?>

          <?php if ($d['statut'] === 'acceptee'): ?>
          <span class="caption" style="color:var(--success-600)"><i data-lucide="check-circle" style="width:13px;height:13px;vertical-align:middle"></i> En attente de confirmation client</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($pg['pages'] > 1): ?>
<div class="flex items-center justify-center gap-8 mt-24">
  <?php if ($pg['hasPrev']): ?><a href="?statut=<?= $statut ?>&page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?statut=<?= $statut ?>&page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?statut=<?= $statut ?>&page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Modal contre-proposition -->
<div id="counterModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1000;align-items:center;justify-content:center">
  <div class="card" style="width:420px;padding:28px">
    <div class="flex items-center justify-between mb-20">
      <div class="h4">Contre-proposition</div>
      <button onclick="closeCounter()" style="background:none;border:0;cursor:pointer;color:var(--fg-tertiary)">
        <i data-lucide="x" style="width:18px;height:18px"></i>
      </button>
    </div>
    <form method="post" action="<?= BASE_URL ?>/ajax/action_demande.php" class="flex flex-col gap-14">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="contre_proposer">
      <input type="hidden" name="id_demande" id="counterDemId">
      <div class="field">
        <label>Nouveau prix (DT)</label>
        <div class="input-wrap">
          <i data-lucide="tag" style="width:18px;height:18px"></i>
          <input type="number" name="prix_negocie" id="counterPrice" min="1" step="0.01" required placeholder="Prix proposé">
        </div>
      </div>
      <div class="field">
        <label>Nouvel horaire</label>
        <div class="input-wrap">
          <i data-lucide="calendar" style="width:18px;height:18px"></i>
          <input type="datetime-local" name="horaire_propose">
        </div>
      </div>
      <div class="field">
        <label>Message (optionnel)</label>
        <div class="input-wrap">
          <textarea name="message" rows="2" placeholder="Expliquez votre contre-proposition…"></textarea>
        </div>
      </div>
      <div class="flex gap-10 justify-end">
        <button type="button" onclick="closeCounter()" class="btn btn-secondary btn-md">Annuler</button>
        <button type="submit" class="btn btn-primary btn-md">Envoyer</button>
      </div>
    </form>
  </div>
</div>

<script>
function openCounter(demId, currentPrice) {
  document.getElementById('counterDemId').value = demId;
  document.getElementById('counterPrice').value  = currentPrice;
  const m = document.getElementById('counterModal');
  m.style.display = 'flex';
}
function closeCounter() {
  document.getElementById('counterModal').style.display = 'none';
}
document.getElementById('counterModal').addEventListener('click', function(e) {
  if (e.target === this) closeCounter();
});
</script>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
