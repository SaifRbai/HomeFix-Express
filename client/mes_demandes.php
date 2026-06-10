<?php
// client/mes_demandes.php — Liste des demandes du client
$pageTitle   = 'Mes demandes · Homefix-Express';
$currentPage = 'demandes';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('client');

$pdo  = getPDO();
$user = getCurrentUser();
$clientId = (int)($_SESSION['actor_id'] ?? 0);

$statut  = $_GET['statut'] ?? 'all';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$statutsValides = ['en_attente','negociation','acceptee','refusee','terminee','annulee'];
if ($statut !== 'all' && !in_array($statut, $statutsValides, true)) {
    $statut = 'all';
}

$where  = ['d.id_client = ?'];
$params = [$clientId];
if ($statut !== 'all') {
    $where[]  = 'd.statut = ?';
    $params[] = $statut;
}
$whereStr = implode(' AND ', $where);

$stTotal = $pdo->prepare("SELECT COUNT(*) FROM demandes d WHERE $whereStr");
$stTotal->execute($params);
$total = (int)$stTotal->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$st = $pdo->prepare("
    SELECT d.*, p.nom AS prest_nom, p.photo AS prest_photo, s.titre AS svc_titre
    FROM demandes d
    JOIN prestataires p ON p.id = d.id_prestataire
    LEFT JOIN services s ON s.id = d.id_service
    WHERE $whereStr
    ORDER BY d.date_creation DESC
    LIMIT $perPage OFFSET {$pg['offset']}
");
$st->execute($params);
$demandes = $st->fetchAll();

// Compteurs par statut
$stCounts = $pdo->prepare("
    SELECT statut, COUNT(*) AS n
    FROM demandes WHERE id_client = ?
    GROUP BY statut
");
$stCounts->execute([$clientId]);
$counts = ['all' => 0];
foreach ($statutsValides as $s) $counts[$s] = 0;
foreach ($stCounts->fetchAll() as $row) {
    $counts[$row['statut']] = (int)$row['n'];
    $counts['all'] += (int)$row['n'];
}

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>

<style>
.tab-pill {
    padding:8px 16px;border-radius:999px;font-size:13px;font-weight:600;
    color:var(--fg-secondary);background:#fff;border:1.5px solid var(--border-subtle);
    text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:all .15s;
}
.tab-pill:hover { border-color:var(--blue-400);color:var(--blue-600); }
.tab-pill.active { background:var(--blue-600);border-color:var(--blue-600);color:#fff; }
.tab-pill .badge-count { background:rgba(0,0,0,.08);color:inherit;border-radius:999px;font-size:11px;padding:1px 8px;font-weight:700; }
.tab-pill.active .badge-count { background:rgba(255,255,255,.25);color:#fff; }

.demand-card {
    background:#fff;border:1px solid var(--border-subtle);border-radius:14px;
    padding:18px 20px;margin-bottom:14px;display:flex;align-items:center;gap:18px;
    transition:box-shadow .15s,transform .15s;
}
.demand-card:hover { box-shadow:var(--shadow-md);transform:translateY(-1px); }

.status-badge { padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.3px; }
.s-en_attente { background:#FEF3C7;color:#92400E; }
.s-negociation{ background:#FEF3C7;color:#92400E; }
.s-acceptee   { background:#DBEAFE;color:#1E40AF; }
.s-terminee   { background:#D1FAE5;color:#065F46; }
.s-refusee    { background:#FEE2E2;color:#991B1B; }
.s-annulee    { background:#F3F4F6;color:#4B5563; }
</style>

<div style="background:var(--bg-app);min-height:100vh;padding:32px 0 80px">
  <div class="container">

    <!-- En-tête -->
    <div class="flex justify-between items-center mb-24" style="flex-wrap:wrap;gap:16px">
      <div>
        <span class="eyebrow">MES SERVICES</span>
        <h1 class="h2 mt-6">Mes demandes</h1>
        <p class="body-sm text-secondary mt-4">Suivez l'état de toutes vos réservations.</p>
      </div>
      <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary">
        <i data-lucide="plus-circle" style="width:16px;height:16px"></i>
        Nouvelle demande
      </a>
    </div>

    <?php showFlash(); ?>

    <!-- Filtres par statut -->
    <div class="flex flex-wrap gap-8 mb-24">
      <?php
      $tabs = [
        'all'         => ['Toutes',     'list'],
        'en_attente'  => ['En attente', 'clock'],
        'negociation' => ['Négociation','message-circle'],
        'acceptee'    => ['Acceptées',  'check-circle'],
        'terminee'    => ['Terminées',  'check'],
        'refusee'     => ['Refusées',   'x-circle'],
        'annulee'     => ['Annulées',   'ban'],
      ];
      foreach ($tabs as $key => [$label, $icon]):
          $isActive = $statut === $key;
          $count = $counts[$key] ?? 0;
      ?>
      <a href="?statut=<?= $key ?>" class="tab-pill <?= $isActive ? 'active' : '' ?>">
        <i data-lucide="<?= $icon ?>" style="width:14px;height:14px"></i>
        <?= $label ?>
        <?php if ($count > 0): ?><span class="badge-count"><?= $count ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Liste des demandes -->
    <?php if (empty($demandes)): ?>
      <div class="card" style="padding:60px 24px;text-align:center">
        <div style="width:72px;height:72px;background:var(--neutral-100);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
          <i data-lucide="clipboard-list" style="width:36px;height:36px;color:var(--neutral-400)"></i>
        </div>
        <h3 class="h5 mb-8">Aucune demande <?= $statut !== 'all' ? 'dans cette catégorie' : '' ?></h3>
        <p class="text-secondary mb-20">
          <?= $statut !== 'all'
                ? 'Essayez un autre filtre ou consultez toutes vos demandes.'
                : 'Vous n\'avez pas encore créé de demande. Lancez-vous !' ?>
        </p>
        <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary">
          <i data-lucide="search" style="width:16px;height:16px"></i> Trouver un prestataire
        </a>
      </div>
    <?php else: ?>
      <div>
        <?php foreach ($demandes as $d): ?>
          <?php
            $photoUrl = $d['prest_photo'] ? getPhotoUrl($d['prest_photo']) : null;
            $prixAffiche = $d['prix_negocie'] ?: $d['prix_propose'];
            $horaire = $d['horaire_confirme'] ?: $d['horaire_propose'];
          ?>
          <div class="demand-card">
            <!-- Avatar prestataire -->
            <div class="avatar" style="width:52px;height:52px;flex-shrink:0;background:var(--blue-50);color:var(--blue-600)">
              <?php if ($photoUrl): ?>
                <img src="<?= $photoUrl ?>" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
              <?php else: ?>
                <?= initials($d['prest_nom']) ?>
              <?php endif; ?>
            </div>

            <!-- Détails -->
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-8 mb-4" style="flex-wrap:wrap">
                <span class="fw-700 text-primary"><?= clean($d['svc_titre'] ?? 'Service personnalisé') ?></span>
                <span class="status-badge s-<?= $d['statut'] ?>"><?= ucfirst(str_replace('_',' ',$d['statut'])) ?></span>
              </div>
              <div class="text-sm text-secondary">
                avec <strong><?= clean($d['prest_nom']) ?></strong>
              </div>
              <div class="flex gap-16 mt-6" style="flex-wrap:wrap;font-size:12.5px;color:var(--fg-tertiary)">
                <?php if ($prixAffiche): ?>
                  <span><i data-lucide="tag" style="width:12px;height:12px;vertical-align:-1px"></i> <?= number_format((float)$prixAffiche,3,',',' ') ?> DT</span>
                <?php endif; ?>
                <?php if ($horaire): ?>
                  <span><i data-lucide="calendar" style="width:12px;height:12px;vertical-align:-1px"></i> <?= date('d/m/Y H:i', strtotime($horaire)) ?></span>
                <?php endif; ?>
                <span><i data-lucide="clock" style="width:12px;height:12px;vertical-align:-1px"></i> Créée <?= timeAgo($d['date_creation']) ?></span>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-8" style="flex-shrink:0">
              <a href="<?= BASE_URL ?>/chat.php?demande=<?= $d['id'] ?>" class="btn btn-secondary btn-sm" title="Conversation">
                <i data-lucide="message-square" style="width:14px;height:14px"></i>
                Discuter
              </a>
              <?php if ($d['statut'] === 'terminee'): ?>
                <a href="<?= BASE_URL ?>/client/laisser_avis.php?demande=<?= $d['id'] ?>" class="btn btn-primary btn-sm">
                  <i data-lucide="star" style="width:14px;height:14px"></i>
                  Avis
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($pg['pages'] > 1): ?>
        <div class="flex items-center justify-center gap-8 mt-24">
          <?php if ($pg['hasPrev']): ?>
            <a href="?statut=<?= $statut ?>&page=<?= $page-1 ?>" class="btn btn-secondary btn-sm">‹ Précédent</a>
          <?php endif; ?>
          <?php for ($i=1;$i<=$pg['pages'];$i++): ?>
            <a href="?statut=<?= $statut ?>&page=<?= $i ?>" class="btn btn-sm <?= $i===$page?'btn-primary':'btn-secondary' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($pg['hasNext']): ?>
            <a href="?statut=<?= $statut ?>&page=<?= $page+1 ?>" class="btn btn-secondary btn-sm">Suivant ›</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>

  </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
