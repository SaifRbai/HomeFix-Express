<?php
// admin/prestataires.php — Gestion des prestataires
$pageTitle   = 'Prestataires · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';

$filtre = $_GET['filtre'] ?? 'tous';
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1'];
if ($filtre === 'attente')  $where[] = 'p.valide = 0';
if ($filtre === 'valides')  $where[] = 'p.valide = 1';
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM prestataires p WHERE $whereStr");
$total->execute();
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stP = $pdo->prepare("
    SELECT p.id, p.type, p.tarif_base, p.localisation, p.note_moyenne, p.nombre_avis, p.valide, p.date_creation,
           u.id AS user_id, p.nom, u.email, u.actif,
           (SELECT COUNT(*) FROM services s WHERE s.id_prestataire = p.id) AS nb_services,
           (SELECT COUNT(*) FROM demandes d WHERE d.id_prestataire = p.id) AS nb_demandes
    FROM prestataires p JOIN utilisateurs u ON u.id = p.id_utilisateur
    WHERE $whereStr
    ORDER BY p.valide ASC, p.date_creation DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stP->execute();
$prest = $stP->fetchAll();
?>

<div class="flex items-center justify-between mb-24">
  <div>
    <span class="eyebrow">ADMINISTRATION</span>
    <h1 class="h2 mt-6">Prestataires <span class="caption">(<?= $total ?>)</span></h1>
  </div>
</div>

<?php showFlash(); ?>

<!-- Onglets -->
<div class="flex gap-0 mb-20" style="border-bottom:2px solid var(--border-subtle)">
  <?php foreach (['tous'=>'Tous','attente'=>'En attente de validation','valides'=>'Validés'] as $key=>$label): ?>
  <a href="?filtre=<?= $key ?>"
     style="padding:10px 18px;font-size:13.5px;font-weight:<?= $filtre===$key?'700':'500' ?>;color:<?= $filtre===$key?'var(--blue-600)':'var(--fg-secondary)' ?>;text-decoration:none;border-bottom:2px solid <?= $filtre===$key?'var(--blue-600)':'transparent' ?>;margin-bottom:-2px">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Tableau -->
<div class="card" style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:13.5px">
    <thead><tr style="background:var(--bg-subtle)">
      <?php foreach(['Nom','Email','Type','Activité','Note','Statut','Validé','Actions'] as $h): ?>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase;white-space:nowrap"><?= $h ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($prest as $p): ?>
    <tr style="border-top:1px solid var(--border-subtle)">
      <td style="padding:12px 16px;font-weight:600"><?= clean($p['nom']) ?></td>
      <td style="padding:12px 16px;color:var(--fg-secondary)"><?= clean($p['email']) ?></td>
      <td style="padding:12px 16px"><span class="badge <?= $p['type']==='agence'?'badge-orange':'badge-blue' ?>"><?= ucfirst($p['type']) ?></span></td>
      <td style="padding:12px 16px">
        <div style="font-size:12px;line-height:1.4">
          <div style="color:var(--fg-primary);font-weight:500"><?= $p['nb_services'] ?> service<?= $p['nb_services']>1?'s':'' ?></div>
          <div style="color:var(--fg-tertiary)"><?= $p['nb_demandes'] ?> demande<?= $p['nb_demandes']>1?'s':'' ?></div>
        </div>
      </td>
      <td style="padding:12px 16px"><?= renderStars((float)$p['note_moyenne'], true, (int)$p['nombre_avis']) ?></td>
      <td style="padding:12px 16px"><span class="badge <?= $p['actif'] ? 'badge-accept' : 'badge-refuse' ?>"><?= $p['actif'] ? 'Actif' : 'Banni' ?></span></td>
      <td style="padding:12px 16px">
        <?php if ($p['valide']): ?>
        <span class="badge badge-accept"><i data-lucide="check" style="width:11px;height:11px;vertical-align:middle"></i> Validé</span>
        <?php else: ?>
        <span class="badge badge-pending">En attente</span>
        <?php endif; ?>
      </td>
      <td style="padding:12px 16px">
        <div class="flex gap-6 flex-wrap">
          <?php if (!$p['valide']): ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_prest_valider.php" style="display:inline">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-success btn-sm">
              <i data-lucide="check" style="width:13px;height:13px"></i> Valider
            </button>
          </form>
          <?php endif; ?>
          <?php if ($p['actif']): ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_prest_bannir.php" style="display:inline" onsubmit="return confirm('Bannir ce prestataire ?')">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <input type="hidden" name="user_id" value="<?= $p['user_id'] ?>">
            <button type="submit" class="btn btn-sm" style="border-color:var(--error-500);color:var(--error-500)">
              <i data-lucide="ban" style="width:13px;height:13px"></i> Bannir
            </button>
          </form>
          <?php else: ?>
          <form method="post" action="<?= BASE_URL ?>/ajax/admin_prest_activer.php" style="display:inline">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <input type="hidden" name="user_id" value="<?= $p['user_id'] ?>">
            <button type="submit" class="btn btn-success btn-sm">
              <i data-lucide="refresh-cw" style="width:13px;height:13px"></i> Réactiver
            </button>
          </form>
          <?php endif; ?>
          <a href="<?= BASE_URL ?>/profil_prestataire.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm" target="_blank">Voir</a>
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

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
