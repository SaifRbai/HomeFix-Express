<?php
// prestataire/avis.php — Avis reçus par le prestataire
$pageTitle   = 'Mes avis · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$total = $pdo->prepare('SELECT COUNT(*) FROM avis WHERE id_prestataire = ? AND bloque = 0');
$total->execute([$prestId]);
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stAvis = $pdo->prepare("
    SELECT a.*, c.nom AS client_nom
    FROM avis a JOIN clients c ON c.id = a.id_client
    WHERE a.id_prestataire = ? AND a.bloque = 0
    ORDER BY a.date DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stAvis->execute([$prestId]);
$avis = $stAvis->fetchAll();

// Distribution des notes (non bloqués uniquement)
$stDist = $pdo->prepare("SELECT note, COUNT(*) AS nb FROM avis WHERE id_prestataire = ? AND bloque = 0 GROUP BY note ORDER BY note DESC");
$stDist->execute([$prestId]);
$dist = [];
foreach ($stDist->fetchAll() as $r) $dist[(int)$r['note']] = (int)$r['nb'];
?>

<div class="mb-24">
  <span class="eyebrow">MES AVIS</span>
  <h1 class="h2 mt-6">Évaluations reçues</h1>
</div>

<?php showFlash(); ?>

<!-- Note globale + distribution -->
<?php
$stPrestInfo = $pdo->prepare('SELECT note_moyenne, nombre_avis FROM prestataires WHERE id = ?');
$stPrestInfo->execute([$prestId]);
$pInfo = $stPrestInfo->fetch();
?>
<div class="card card-p24 mb-24" style="max-width:480px">
  <div class="flex items-center gap-24">
    <div style="text-align:center">
      <div style="font-family:var(--font-display);font-weight:800;font-size:52px;letter-spacing:-.03em;color:var(--fg-primary);line-height:1"><?= number_format((float)$pInfo['note_moyenne'],1,',','') ?></div>
      <div style="margin:6px 0"><?= renderStars((float)$pInfo['note_moyenne'], false) ?></div>
      <div class="caption"><?= $pInfo['nombre_avis'] ?> avis</div>
    </div>
    <div style="flex:1">
      <?php for ($i=5;$i>=1;$i--): $nb = $dist[$i] ?? 0; $pct = $total > 0 ? round($nb/$total*100) : 0; ?>
      <div class="flex items-center gap-8 mb-4" style="font-size:12px">
        <span style="color:var(--orange-500);min-width:16px"><?= $i ?>★</span>
        <div style="flex:1;height:6px;background:var(--border-subtle);border-radius:3px">
          <div style="width:<?= $pct ?>%;height:100%;background:var(--orange-400);border-radius:3px"></div>
        </div>
        <span style="color:var(--fg-tertiary);min-width:24px"><?= $nb ?></span>
      </div>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Liste des avis -->
<?php if (empty($avis)): ?>
<div class="card" style="padding:48px;text-align:center;color:var(--fg-tertiary)">Aucun avis reçu pour l'instant.</div>
<?php else: ?>
<div class="flex flex-col gap-12">
  <?php foreach ($avis as $a):
    $initials = mb_strtoupper(mb_substr($a['client_nom'], 0, 1)) . '.';
    [$bg,$fg] = avatarColor($a['client_nom']);
  ?>
  <div class="card card-p20">
    <div class="flex items-start gap-14">
      <div class="avatar" style="width:40px;height:40px;font-size:14px;background:<?= $bg ?>;color:<?= $fg ?>;flex-shrink:0"><?= $initials ?></div>
      <div class="flex-1">
        <div class="flex items-center gap-10 mb-6">
          <span class="fw-600 text-primary" style="font-size:13.5px"><?= $initials ?></span>
          <?= renderStars((float)$a['note'], false) ?>
          <span class="caption" style="margin-left:auto"><?= timeAgo($a['date']) ?></span>
          <?php if ($a['signale']): ?><span class="badge badge-refuse" style="font-size:11px">Signalé</span><?php endif; ?>
        </div>
        <p class="body-sm" style="color:var(--fg-secondary);margin:0"><?= clean($a['commentaire']) ?></p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($pg['pages'] > 1): ?>
<div class="flex items-center justify-center gap-8 mt-24">
  <?php if ($pg['hasPrev']): ?><a href="?page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
