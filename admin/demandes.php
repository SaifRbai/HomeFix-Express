<?php
// admin/demandes.php — Toutes les demandes (vue admin)
$pageTitle   = 'Demandes · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';

$statut  = $_GET['statut'] ?? 'all';
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where  = ['1=1'];
$params = [];
if ($statut !== 'all') { $where[] = 'd.statut = ?'; $params[] = $statut; }
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM demandes d WHERE $whereStr");
$total->execute($params);
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stDem = $pdo->prepare("
    SELECT d.id, d.statut, d.prix_propose, d.prix_negocie, d.date_creation,
           c.nom AS client_nom, p.nom AS prest_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN clients c       ON c.id  = d.id_client
    JOIN prestataires p  ON p.id  = d.id_prestataire
    LEFT JOIN services s ON s.id  = d.id_service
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
  <span class="eyebrow">ADMINISTRATION</span>
  <h1 class="h2 mt-6">Toutes les demandes <span class="caption">(<?= $total ?>)</span></h1>
</div>

<!-- Onglets -->
<div class="flex gap-0 mb-20" style="border-bottom:2px solid var(--border-subtle);overflow-x:auto">
  <?php foreach ($tabs as $key => $label): ?>
  <a href="?statut=<?= $key ?>"
     style="padding:10px 18px;font-size:13.5px;font-weight:<?= $statut===$key?'700':'500' ?>;color:<?= $statut===$key?'var(--blue-600)':'var(--fg-secondary)' ?>;text-decoration:none;border-bottom:2px solid <?= $statut===$key?'var(--blue-600)':'transparent' ?>;margin-bottom:-2px;white-space:nowrap">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="card" style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:13.5px">
    <thead><tr style="background:var(--bg-subtle)">
      <?php foreach(['ID','Client','Prestataire','Service','Prix','Statut','Date'] as $h): ?>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase;white-space:nowrap"><?= $h ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($demandes as $d):
      [$bClass,$bLabel] = $statusBadge[$d['statut']] ?? ['badge-neutral',$d['statut']];
    ?>
    <tr style="border-top:1px solid var(--border-subtle)">
      <td style="padding:12px 16px;color:var(--fg-tertiary);font-size:12px">#<?= $d['id'] ?></td>
      <td style="padding:12px 16px"><?= clean($d['client_nom']) ?></td>
      <td style="padding:12px 16px"><?= clean($d['prest_nom']) ?></td>
      <td style="padding:12px 16px;color:var(--fg-secondary)"><?= clean($d['svc_titre'] ?? '—') ?></td>
      <td style="padding:12px 16px"><?= formatPrice((float)($d['prix_negocie'] ?: $d['prix_propose'])) ?></td>
      <td style="padding:12px 16px"><span class="badge <?= $bClass ?>"><?= $bLabel ?></span></td>
      <td style="padding:12px 16px;color:var(--fg-tertiary)"><?= timeAgo($d['date_creation']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php if ($pg['pages'] > 1): ?>
<div class="flex items-center justify-center gap-8 mt-20">
  <?php if ($pg['hasPrev']): ?><a href="?statut=<?= $statut ?>&page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?statut=<?= $statut ?>&page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?statut=<?= $statut ?>&page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
