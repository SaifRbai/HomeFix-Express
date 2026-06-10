<?php
// admin/contacts.php — Consultation des messages de contact
$pageTitle   = 'Messages de Contact · Administration · Homefix-Express';
$currentPage = 'admin';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$pdo = getPDO();

$adminUser = getCurrentUser();
$adminId   = $adminUser['id'] ?? null;

// Marquer comme lu si demandé
if (isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    $st = $pdo->prepare("UPDATE contacts SET lu = 1, id_admin_lecteur = ?, date_lecture = NOW() WHERE id = ?");
    $st->execute([$adminId, $id]);
    setFlash('success', 'Message marqué comme lu.');
    redirect('contacts.php');
}

// Supprimer si demandé
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $st = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
    $st->execute([$id]);
    setFlash('success', 'Message supprimé.');
    redirect('contacts.php');
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$total = $pdo->query("SELECT COUNT(*) FROM contacts")->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$stContacts = $pdo->query("
    SELECT c.*, u.role AS user_role, a.nom AS admin_nom
    FROM contacts c
    LEFT JOIN utilisateurs u ON u.id = c.id_utilisateur
    LEFT JOIN admins a       ON a.id = c.id_admin_lecteur
    ORDER BY c.date_envoi DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$contacts = $stContacts->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="flex items-center justify-between mb-24">
  <div>
    <span class="eyebrow">ADMINISTRATION</span>
    <h1 class="h2 mt-6">Messages de Contact <span class="caption">(<?= $total ?>)</span></h1>
  </div>
</div>

<?php showFlash(); ?>

<div class="card" style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:13.5px">
    <thead><tr style="background:var(--bg-subtle)">
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Date</th>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Expéditeur</th>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Sujet</th>
      <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Message</th>
      <th style="padding:10px 16px;text-align:center;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Statut</th>
      <th style="padding:10px 16px;text-align:right;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase">Actions</th>
    </tr></thead>
    <tbody>
    <?php if (empty($contacts)): ?>
    <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--fg-tertiary)">Aucun message pour le moment.</td></tr>
    <?php endif; ?>
    <?php foreach ($contacts as $c): ?>
    <tr style="border-top:1px solid var(--border-subtle); background: <?= $c['lu'] ? 'transparent' : '#F0F9FF' ?>">
      <td style="padding:12px 16px;white-space:nowrap;color:var(--fg-tertiary)"><?= date('d/m/Y H:i', strtotime($c['date_envoi'])) ?></td>
      <td style="padding:12px 16px">
        <div class="fw-700">
          <?= clean($c['nom']) ?>
          <?php if ($c['id_utilisateur']): ?>
            <span class="badge badge-blue" style="font-size:10px;margin-left:4px"><?= clean($c['user_role']) ?></span>
          <?php else: ?>
            <span class="badge badge-neutral" style="font-size:10px;margin-left:4px">invité</span>
          <?php endif; ?>
        </div>
        <div class="caption"><?= clean($c['email']) ?></div>
      </td>
      <td style="padding:12px 16px;font-weight:600"><?= clean($c['sujet']) ?></td>
      <td style="padding:12px 16px;max-width:300px">
        <div class="body-sm text-secondary truncate" title="<?= clean($c['message']) ?>"><?= clean($c['message']) ?></div>
      </td>
      <td style="padding:12px 16px;text-align:center">
        <?php if ($c['lu']): ?>
          <span class="badge badge-neutral">Lu</span>
          <?php if ($c['admin_nom']): ?>
            <div class="caption" style="margin-top:4px;font-size:11px;color:var(--fg-tertiary)">
              par <?= clean($c['admin_nom']) ?><br>
              <?= $c['date_lecture'] ? date('d/m/Y H:i', strtotime($c['date_lecture'])) : '' ?>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <span class="badge badge-blue">Nouveau</span>
        <?php endif; ?>
      </td>
      <td style="padding:12px 16px;text-align:right">
        <div class="flex gap-6 justify-end">
          <?php if (!$c['lu']): ?>
          <a href="?mark_read=<?= $c['id'] ?>" class="btn btn-sm" title="Marquer comme lu">
            <i data-lucide="check" style="width:14px;height:14px"></i>
          </a>
          <?php endif; ?>
          <a href="?delete=<?= $c['id'] ?>" class="btn btn-sm" style="color:var(--danger-600); border-color:var(--danger-200)" onclick="return confirm('Supprimer ce message ?')" title="Supprimer">
            <i data-lucide="trash-2" style="width:14px;height:14px"></i>
          </a>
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
  <?php if ($pg['hasPrev']): ?><a href="?page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a><?php endif; ?>
  <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
  <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?><a href="?page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a><?php endif; ?>
</div>
<?php endif; ?>

</main>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
