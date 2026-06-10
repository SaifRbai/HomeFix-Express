<?php
// prestataire/services.php — Liste des services du prestataire
$pageTitle   = 'Mes services · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$total = (int)$pdo->prepare('SELECT COUNT(*) FROM services WHERE id_prestataire = ?')
              ->execute([$prestId]) ? $pdo->query("SELECT COUNT(*) FROM services WHERE id_prestataire = $prestId")->fetchColumn() : 0;
$pg = paginate($total, $perPage, $page);

$stSvc = $pdo->prepare("
    SELECT s.*, c.nom AS cat_nom
    FROM services s LEFT JOIN categories c ON c.id = s.id_categorie
    WHERE s.id_prestataire = ?
    ORDER BY s.id DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$stSvc->execute([$prestId]);
$services = $stSvc->fetchAll();
?>

<div class="flex items-center justify-between mb-28">
  <div>
    <span class="eyebrow">MES SERVICES</span>
    <h1 class="h2 mt-6">Gérer mes services <span class="caption">(<?= $total ?>)</span></h1>
  </div>
  <a href="<?= BASE_URL ?>/prestataire/service_form.php" class="btn btn-primary btn-md">
    <i data-lucide="plus" style="width:16px;height:16px"></i> Ajouter un service
  </a>
</div>

<?php showFlash(); ?>

<?php if (empty($services)): ?>
<div class="card" style="padding:60px;text-align:center">
  <div style="width:64px;height:64px;border-radius:16px;background:var(--bg-subtle);display:flex;align-items:center;justify-content:center;margin:0 auto 20px">
    <i data-lucide="briefcase" style="width:28px;height:28px;stroke-width:1.5;color:var(--fg-tertiary)"></i>
  </div>
  <div class="h4 mb-8">Aucun service</div>
  <p class="body" style="color:var(--fg-secondary);margin-bottom:20px">Ajoutez vos services pour qu'ils apparaissent dans les résultats de recherche.</p>
  <a href="<?= BASE_URL ?>/prestataire/service_form.php" class="btn btn-primary btn-md">Ajouter mon premier service</a>
</div>
<?php else: ?>
<div class="grid-3 gap-16">
  <?php foreach ($services as $s): ?>
  <div class="card card-p20">
    <?php $sImg = getServiceImageUrl($s['image'] ?? null); ?>
    <?php if ($sImg): ?>
    <img src="<?= $sImg ?>" alt="" style="width:100%;height:140px;object-fit:cover;border-radius:10px;margin-bottom:14px">
    <?php else: ?>
    <div style="width:100%;height:100px;background:var(--bg-subtle);border-radius:10px;margin-bottom:14px;display:flex;align-items:center;justify-content:center">
      <i data-lucide="image" style="width:28px;height:28px;color:var(--fg-tertiary);stroke-width:1.5"></i>
    </div>
    <?php endif; ?>
    <div class="caption mb-4"><?= clean($s['cat_nom'] ?? '—') ?></div>
    <div class="fw-700 text-primary mb-4" style="font-size:15px"><?= clean($s['titre']) ?></div>
    <div class="body-sm mb-12" style="color:var(--fg-secondary)"><?= clean(mb_substr($s['description'] ?? '', 0, 80)) ?>...</div>
    <div class="flex items-center justify-between border-top" style="padding-top:12px">
      <div class="fw-700 text-primary"><?= formatPrice((float)$s['prix']) ?></div>
      <div class="flex gap-8">
        <a href="<?= BASE_URL ?>/prestataire/service_form.php?id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm">
          <i data-lucide="edit-2" style="width:13px;height:13px"></i> Modifier
        </a>
        <form method="post" action="<?= BASE_URL ?>/prestataire/service_delete.php" onsubmit="return confirm('Supprimer ce service ?')">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $s['id'] ?>">
          <button type="submit" class="btn btn-sm" style="border-color:var(--error-500);color:var(--error-500)">
            <i data-lucide="trash-2" style="width:13px;height:13px"></i>
          </button>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if ($pg['pages'] > 1): ?>
<div class="flex items-center justify-center gap-8 mt-28">
  <?php if ($pg['hasPrev']): ?>
  <a href="?page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a>
  <?php endif; ?>
  <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
  <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i===$page ? 'btn-primary' : 'btn-secondary' ?>"><?= $i ?></a>
  <?php endfor; ?>
  <?php if ($pg['hasNext']): ?>
  <a href="?page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
