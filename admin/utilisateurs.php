<?php
// admin/utilisateurs.php — Gestion des utilisateurs
$pageTitle   = 'Utilisateurs · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';

$q      = trim($_GET['q']    ?? '');
$role   = $_GET['role']      ?? '';
$actif  = $_GET['actif']     ?? '';
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where  = ['1=1'];
$params = [];
if ($q)                   { $where[] = '(c.nom LIKE ? OR p.nom LIKE ? OR a.nom LIKE ? OR u.email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
if (in_array($role,['client','prestataire','admin'])) { $where[] = 'role = ?'; $params[] = $role; }
if ($actif !== '')         { $where[] = 'actif = ?'; $params[] = (int)$actif; }
$whereStr = implode(' AND ', $where);

$total = $pdo->prepare("
    SELECT COUNT(*) FROM utilisateurs u
    LEFT JOIN clients c ON c.id_utilisateur = u.id
    LEFT JOIN prestataires p ON p.id_utilisateur = u.id
    LEFT JOIN admins a ON a.id_utilisateur = u.id
    WHERE $whereStr
");
$total->execute($params);
$total = (int)$total->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stUsers = $pdo->prepare("
    SELECT u.id, u.email, u.role, u.date_inscription, u.actif,
           COALESCE(c.nom, p.nom, a.nom) as nom
    FROM utilisateurs u 
    LEFT JOIN clients c ON c.id_utilisateur = u.id
    LEFT JOIN prestataires p ON p.id_utilisateur = u.id
    LEFT JOIN admins a ON a.id_utilisateur = u.id
    WHERE $whereStr 
    ORDER BY u.date_inscription DESC 
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stUsers->execute($params);
$users = $stUsers->fetchAll();

$roleBadge = ['client'=>'badge-blue','prestataire'=>'badge-orange','admin'=>'badge-accept'];
?>

<div class="flex items-center justify-between mb-24">
  <div>
    <span class="eyebrow">ADMINISTRATION</span>
    <h1 class="h2 mt-6">Utilisateurs <span class="caption">(<?= $total ?>)</span></h1>
  </div>
</div>

<?php showFlash(); ?>

<!-- Filtres -->
<form method="get" class="card card-p16 mb-20 flex items-center gap-12 flex-wrap">
  <div class="input-wrap" style="flex:1;min-width:200px">
    <i data-lucide="search" style="width:16px;height:16px"></i>
    <input type="text" name="q" placeholder="Rechercher nom ou email…" value="<?= clean($q) ?>">
  </div>
  <select name="role" style="border:1px solid var(--border-subtle);border-radius:8px;padding:9px 12px;font-size:13.5px;background:#fff;color:var(--fg-primary)">
    <option value="">Tous les rôles</option>
    <option value="client" <?= $role==='client'?'selected':'' ?>>Client</option>
    <option value="prestataire" <?= $role==='prestataire'?'selected':'' ?>>Prestataire</option>
    <option value="admin" <?= $role==='admin'?'selected':'' ?>>Admin</option>
  </select>
  <select name="actif" style="border:1px solid var(--border-subtle);border-radius:8px;padding:9px 12px;font-size:13.5px;background:#fff;color:var(--fg-primary)">
    <option value="">Tous les statuts</option>
    <option value="1" <?= $actif==='1'?'selected':'' ?>>Actifs</option>
    <option value="0" <?= $actif==='0'?'selected':'' ?>>Inactifs</option>
  </select>
  <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
  <a href="?" class="btn btn-secondary btn-sm">Réinitialiser</a>
</form>

<!-- Tableau -->
<div class="card" style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:13.5px">
    <thead><tr style="background:var(--bg-subtle)">
      <?php foreach(['ID','Nom','Email','Rôle','Inscription','Statut','Actions'] as $h): ?>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase;white-space:nowrap"><?= $h ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($users as $u):
      $bClass = $roleBadge[$u['role']] ?? 'badge-neutral';
    ?>
    <tr style="border-top:1px solid var(--border-subtle)" id="user-row-<?= $u['id'] ?>">
      <td style="padding:12px 16px;color:var(--fg-tertiary);font-size:12px">#<?= $u['id'] ?></td>
      <td style="padding:12px 16px;font-weight:600"><?= clean($u['nom']) ?></td>
      <td style="padding:12px 16px;color:var(--fg-secondary)"><?= clean($u['email']) ?></td>
      <td style="padding:12px 16px"><span class="badge <?= $bClass ?>"><?= ucfirst($u['role']) ?></span></td>
      <td style="padding:12px 16px;color:var(--fg-tertiary)"><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
      <td style="padding:12px 16px">
        <span id="status-<?= $u['id'] ?>" class="badge <?= $u['actif'] ? 'badge-accept' : 'badge-refuse' ?>">
          <?= $u['actif'] ? 'Actif' : 'Inactif' ?>
        </span>
      </td>
      <td style="padding:12px 16px">
        <div class="flex gap-6">
          <?php if ($u['role'] !== 'admin'): ?>
          <button onclick="toggleUser(<?= $u['id'] ?>, <?= $u['actif'] ?>)"
                  id="toggle-<?= $u['id'] ?>"
                  class="btn btn-sm <?= $u['actif'] ? '' : 'btn-primary' ?>"
                  style="<?= $u['actif'] ? 'border-color:var(--error-300);color:var(--error-600)' : '' ?>">
            <?= $u['actif'] ? 'Désactiver' : 'Activer' ?>
          </button>
          <?php endif; ?>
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
  <?php if ($pg['hasPrev']): ?><a href="?q=<?= urlencode($q) ?>&role=<?= $role ?>&actif=<?= $actif ?>&page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?q=<?= urlencode($q) ?>&role=<?= $role ?>&actif=<?= $actif ?>&page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?q=<?= urlencode($q) ?>&role=<?= $role ?>&actif=<?= $actif ?>&page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>

<script>
const CSRF = '<?= generateToken() ?>';
async function toggleUser(id, isActive) {
  if (!confirm(isActive ? 'Désactiver cet utilisateur ?' : 'Réactiver cet utilisateur ?')) return;
  const r = await fetch('<?= BASE_URL ?>/ajax/admin_user_toggle.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({csrf_token:CSRF, id, action: isActive ? 'desactiver' : 'activer'})
  });
  const d = await r.json();
  if (d.success) {
    const newActive = !isActive;
    document.getElementById('status-'+id).className  = 'badge ' + (newActive ? 'badge-accept' : 'badge-refuse');
    document.getElementById('status-'+id).textContent = newActive ? 'Actif' : 'Inactif';
    const btn = document.getElementById('toggle-'+id);
    btn.textContent = newActive ? 'Désactiver' : 'Activer';
    btn.style.borderColor = newActive ? 'var(--error-300)' : '';
    btn.style.color       = newActive ? 'var(--error-600)' : '';
    btn.className         = 'btn btn-sm ' + (newActive ? '' : 'btn-primary');
    btn.setAttribute('onclick', `toggleUser(${id}, ${newActive ? 1 : 0})`);
  } else {
    alert(d.message || 'Erreur');
  }
}
</script>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
