<?php
// admin/avis.php — Modération des avis
$pageTitle   = 'Avis · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';

$filtre  = $_GET['filtre'] ?? 'tous';
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1'];
if ($filtre === 'bloques')  $where[] = 'a.bloque = 1';
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM avis a WHERE $whereStr");
$total->execute();
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stAvis = $pdo->prepare("
    SELECT a.*, uc.nom AS client_nom, p.nom AS prest_nom
    FROM avis a
    JOIN clients uc ON uc.id = a.id_client
    JOIN prestataires p ON p.id = a.id_prestataire
    WHERE $whereStr
    ORDER BY a.bloque DESC, a.date DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stAvis->execute();
$avis = $stAvis->fetchAll();

// Compteur pour l'onglet
$nbBloques  = (int)$pdo->query("SELECT COUNT(*) FROM avis WHERE bloque = 1")->fetchColumn();
?>

<div class="mb-24">
  <span class="eyebrow">ADMINISTRATION</span>
  <h1 class="h2 mt-6">Modération des avis</h1>
</div>

<?php showFlash(); ?>

<!-- Onglets -->
<div class="flex gap-0 mb-20" style="border-bottom:2px solid var(--border-subtle)">
  <?php
  $tabs = [
    'tous'     => ['Tous les avis', null],
    'bloques'  => ['Avis bloqués',  $nbBloques],
  ];
  foreach ($tabs as $key => [$label, $nb]):
  ?>
  <a href="?filtre=<?= $key ?>"
     style="padding:10px 18px;font-size:13.5px;font-weight:<?= $filtre===$key?'700':'500' ?>;color:<?= $filtre===$key?'var(--blue-600)':'var(--fg-secondary)' ?>;text-decoration:none;border-bottom:2px solid <?= $filtre===$key?'var(--blue-600)':'transparent' ?>;margin-bottom:-2px;display:flex;align-items:center;gap:6px">
    <?= $label ?>
    <?php if ($nb !== null && $nb > 0): ?>
    <span style="background:#EF4444;color:#fff;border-radius:50%;min-width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700"><?= $nb ?></span>
    <?php endif; ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if (empty($avis)): ?>
<div class="card" style="padding:48px;text-align:center;color:var(--fg-tertiary)">Aucun avis dans cette catégorie.</div>
<?php else: ?>
<div class="card" style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:13.5px">
    <thead><tr style="background:var(--bg-subtle)">
      <?php foreach(['Date','Client','Prestataire','Note','Commentaire','Statut','Actions'] as $h): ?>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase;white-space:nowrap"><?= $h ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($avis as $a): ?>
    <tr style="border-top:1px solid var(--border-subtle);<?= $a['bloque'] ? 'background:#FEF2F2;color:#7F1D1D' : '' ?>" id="avis-row-<?= $a['id'] ?>">
      <td style="padding:12px 16px;color:var(--fg-tertiary);white-space:nowrap"><?= date('d/m/Y', strtotime($a['date'])) ?></td>
      <td style="padding:12px 16px"><?= clean($a['client_nom']) ?></td>
      <td style="padding:12px 16px"><?= clean($a['prest_nom']) ?></td>
      <td style="padding:12px 16px"><?= renderStars((float)$a['note'], false) ?></td>
      <td style="padding:12px 16px;max-width:260px">
        <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px" title="<?= clean($a['commentaire']) ?>">
          <?= clean(mb_substr($a['commentaire'],0,80)) ?>…
        </div>
      </td>
      <td style="padding:12px 16px">
        <?php if ($a['bloque']): ?>
          <span class="badge badge-refuse">🚫 Bloqué</span>
        <?php else: ?>
          <span class="badge badge-accept">✓ Visible</span>
        <?php endif; ?>
      </td>
      <td style="padding:12px 16px">
        <div class="flex gap-6 flex-wrap">

          <!-- Bloquer / Débloquer -->
          <?php if (!$a['bloque']): ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_avis_bloquer.php" style="display:inline" onsubmit="return confirm('Bloquer cet avis ? Il ne sera plus visible publiquement.')">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <input type="hidden" name="action" value="bloquer">
            <button type="submit" class="btn btn-sm" style="border-color:#F97316;color:#EA580C;background:#FFF7ED">
              <i data-lucide="eye-off" style="width:13px;height:13px"></i> Bloquer
            </button>
          </form>
          <?php else: ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_avis_bloquer.php" style="display:inline">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <input type="hidden" name="action" value="debloquer">
            <button type="submit" class="btn btn-success btn-sm">
              <i data-lucide="eye" style="width:13px;height:13px"></i> Débloquer
            </button>
          </form>
          <?php endif; ?>

          <!-- Supprimer -->
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_avis_supprimer.php" style="display:inline" onsubmit="return confirm('Supprimer définitivement cet avis ?')">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <button type="submit" class="btn btn-sm" style="border-color:var(--error-500);color:var(--error-500)">
              <i data-lucide="trash-2" style="width:13px;height:13px"></i>
            </button>
          </form>

        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if ($pg['pages'] > 1): ?>
<div class="flex items-center justify-center gap-8 mt-20">
  <?php if ($pg['hasPrev']): ?><a href="?filtre=<?= $filtre ?>&page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?filtre=<?= $filtre ?>&page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?filtre=<?= $filtre ?>&page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
