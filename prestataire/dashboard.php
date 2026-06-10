<?php
// prestataire/dashboard.php — Tableau de bord prestataire
$pageTitle   = 'Tableau de bord · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

// $prestId et $pdo sont définis dans sidebar_prestataire.php
$userId = (int)$_SESSION['user_id'];

// Stats
$stStats = $pdo->prepare("
    SELECT
        SUM(statut = 'en_attente')  AS nb_attente,
        SUM(statut = 'negociation') AS nb_nego,
        SUM(statut = 'acceptee')    AS nb_acceptee,
        SUM(statut = 'terminee' AND MONTH(date_modification) = MONTH(NOW()) AND YEAR(date_modification) = YEAR(NOW())) AS nb_mois
    FROM demandes WHERE id_prestataire = ?
");
$stStats->execute([$prestId]);
$stats = $stStats->fetch() ?: ['nb_attente'=>0,'nb_nego'=>0,'nb_acceptee'=>0,'nb_mois'=>0];

// Revenus totaux (demandes terminées)
$stRev = $pdo->prepare("SELECT SUM(COALESCE(prix_negocie, prix_propose)) FROM demandes WHERE id_prestataire = ? AND statut = 'terminee'");
$stRev->execute([$prestId]);
$totalRevenus = (float)$stRev->fetchColumn();

// Note moyenne
$stNote = $pdo->prepare('SELECT note_moyenne, nombre_avis FROM prestataires WHERE id = ?');
$stNote->execute([$prestId]);
$notePrest = $stNote->fetch() ?: ['note_moyenne'=>0,'nombre_avis'=>0];

// 5 dernières demandes
$stDem = $pdo->prepare("
    SELECT d.id, d.statut, d.prix_propose, d.prix_negocie, d.date_creation,
           c.nom AS client_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN clients c ON c.id = d.id_client
    LEFT JOIN services s ON s.id = d.id_service
    WHERE d.id_prestataire = ?
    ORDER BY d.date_creation DESC
    LIMIT 5
");
$stDem->execute([$prestId]);
$derniersDem = $stDem->fetchAll();

// 3 services récents
$stSvc = $pdo->prepare("
    SELECT s.id, s.titre, s.prix, c.nom AS cat_nom
    FROM services s LEFT JOIN categories c ON c.id = s.id_categorie
    WHERE s.id_prestataire = ? AND s.actif = 1
    ORDER BY s.id DESC LIMIT 3
");
$stSvc->execute([$prestId]);
$recentSvcs = $stSvc->fetchAll();

$statusBadge = [
    'en_attente'  => ['badge-pending','En attente'],
    'negociation' => ['badge-counter','Négociation'],
    'acceptee'    => ['badge-accept', 'Acceptée'],
    'terminee'    => ['badge-accept', 'Terminée'],
    'refusee'     => ['badge-refuse', 'Refusée'],
];
?>

<div class="mb-28">
  <span class="eyebrow">TABLEAU DE BORD</span>
  <h1 class="h2 mt-6">Bonjour, <?= clean($_SESSION['nom'] ?? '') ?> 👋</h1>
</div>

<?php showFlash(); ?>

<!-- Stats -->
<div class="grid-5 gap-16 mb-28">
  <?php foreach ([
    ['En attente',      (int)$stats['nb_attente'],   'clock',           '#FEF2F2','#DC2626'],
    ['Revenus',         formatPrice($totalRevenus),   'wallet',          '#ECFDF5','#059669'],
    ['En négociation',  (int)$stats['nb_nego'],       'message-circle',  '#FFF7ED','#EA580C'],
    ['Terminées / Mois',(int)$stats['nb_mois'],      'check-circle',    '#EFF6FF','#1D4FD7'],
    ['Note moyenne',    number_format((float)$notePrest['note_moyenne'],1,',','').' ★', 'star','#FFFBEB','#B45309'],
  ] as [$label,$val,$icon,$bg,$fg]): ?>
  <div class="card card-p20">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
      <span style="font-size:13px;color:var(--fg-secondary)"><?= $label ?></span>
      <div style="width:36px;height:36px;border-radius:10px;background:<?= $bg ?>;color:<?= $fg ?>;display:flex;align-items:center;justify-content:center">
        <i data-lucide="<?= $icon ?>" style="width:18px;height:18px;stroke-width:2"></i>
      </div>
    </div>
    <div style="font-family:var(--font-display);font-weight:800;font-size:28px;color:var(--fg-primary);letter-spacing:-.02em"><?= $val ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Planning & Disponibilité -->
<?php
// Récupérer les rendez-vous pour le planning
$stPlan = $pdo->prepare("
  SELECT id, id_client, statut, horaire_propose, horaire_confirme,
         (SELECT nom FROM clients WHERE id = id_client) AS client_nom,
         (SELECT titre FROM services WHERE id = id_service) AS svc_titre
  FROM demandes
  WHERE id_prestataire = ?
    AND horaire_propose IS NOT NULL
    AND horaire_propose >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    AND statut IN ('en_attente','negociation','acceptee','terminee')
  ORDER BY horaire_propose ASC
");
$stPlan->execute([$prestId]);
$rdvs = $stPlan->fetchAll();

$todayRdvs = array_filter($rdvs, function($r) {
    return date('Y-m-d', strtotime($r['horaire_propose'])) === date('Y-m-d');
});

$busyDays = [];
foreach ($rdvs as $r) {
    if (in_array($r['statut'], ['acceptee', 'terminee'])) {
        $busyDays[] = date('Y-m-d', strtotime($r['horaire_propose']));
    }
}
$busyDays = array_unique($busyDays);

// Calendrier de la semaine (Lundi à Vendredi)
$monday = date('Y-m-d', strtotime('monday this week'));
$weekDays = [];
for ($i = 0; $i < 5; $i++) {
    $weekDays[] = date('Y-m-d', strtotime("$monday +$i days"));
}
$dayNames = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'];
?>
<div class="card card-p20 mb-24">
  <div class="flex items-center justify-between mb-20">
    <div class="h4 flex items-center gap-10">
      <i data-lucide="calendar" style="width:20px;height:20px;color:var(--blue-600)"></i>
      Planning & disponibilité
    </div>
    <div class="caption fw-600 text-secondary"><?= date('l d F Y') ?></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 320px;gap:32px">
    <!-- Aujourd'hui -->
    <div>
      <div class="caption uppercase fw-700 mb-12" style="letter-spacing:0.5px">Aujourd'hui</div>
      <?php if (empty($todayRdvs)): ?>
        <div style="background:var(--bg-subtle);border-radius:12px;padding:20px;text-align:center">
          <p class="body-sm text-tertiary mb-0">Aucun rendez-vous aujourd'hui</p>
        </div>
      <?php else: ?>
        <div class="flex flex-col gap-8">
          <?php foreach ($todayRdvs as $r): 
            $time = date('H:i', strtotime($r['horaire_propose']));
            [$bClass,$bLabel] = $statusBadge[$r['statut']] ?? ['badge-neutral',$r['statut']];
          ?>
          <div style="display:flex;align-items:center;gap:16px;padding:12px 16px;background:var(--bg-subtle);border-radius:12px">
            <div class="fw-700 text-primary" style="font-size:15px;width:50px"><?= $time ?></div>
            <div class="flex-1">
              <div class="fw-600 text-primary" style="font-size:14px"><?= clean($r['client_nom']) ?></div>
              <div class="caption"><?= clean($r['svc_titre'] ?? '—') ?></div>
            </div>
            <span class="badge <?= $bClass ?>"><?= $bLabel ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Cette semaine -->
    <div>
      <div class="caption uppercase fw-700 mb-12" style="letter-spacing:0.5px">Cette semaine</div>
      <div style="display:grid;grid-template-columns:repeat(5, 1fr);gap:8px">
        <?php foreach ($weekDays as $idx => $day): 
          $isBusy = in_array($day, $busyDays);
          $isToday = $day === date('Y-m-d');
        ?>
        <div style="text-align:center">
          <div class="caption mb-6"><?= $dayNames[$idx] ?></div>
          <div style="height:48px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;
                      background:<?= $isBusy ? 'var(--blue-100)' : 'var(--bg-subtle)' ?>;
                      color:<?= $isBusy ? 'var(--blue-700)' : 'var(--fg-secondary)' ?>;
                      <?= $isToday ? 'border:2px solid var(--blue-600)' : '' ?>">
            <?= date('d', strtotime($day)) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="mt-16 flex items-center gap-12">
        <div class="flex items-center gap-6 caption"><span style="width:10px;height:10px;border-radius:2px;background:var(--blue-100)"></span> Occupé</div>
        <div class="flex items-center gap-6 caption"><span style="width:10px;height:10px;border-radius:2px;background:var(--bg-subtle)"></span> Libre</div>
      </div>
    </div>
  </div>
</div>

<!-- Dernières demandes -->
<div class="card mb-24">
  <div style="padding:20px 24px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between">
    <div class="h4">5 dernières demandes</div>
    <a href="<?= BASE_URL ?>/prestataire/demandes.php" class="btn btn-secondary btn-sm">Voir toutes</a>
  </div>
  <div style="overflow-x:auto">
    <?php if (empty($derniersDem)): ?>
    <div style="padding:32px;text-align:center;color:var(--fg-tertiary)">Aucune demande reçue pour l'instant.</div>
    <?php else: ?>
    <table style="width:100%;border-collapse:collapse;font-size:13.5px">
      <thead><tr style="background:var(--bg-subtle)">
        <?php foreach(['Client','Service','Prix','Date','Statut',''] as $h): ?>
        <th style="padding:10px 16px;text-align:left;font-weight:600;color:var(--fg-secondary);font-size:12px;text-transform:uppercase"><?= $h ?></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($derniersDem as $d):
        [$bClass,$bLabel] = $statusBadge[$d['statut']] ?? ['badge-neutral',$d['statut']];
      ?>
      <tr style="border-top:1px solid var(--border-subtle)">
        <td style="padding:12px 16px;font-weight:600"><?= clean($d['client_nom']) ?></td>
        <td style="padding:12px 16px;color:var(--fg-secondary)"><?= clean($d['svc_titre'] ?? '—') ?></td>
        <td style="padding:12px 16px"><?= $d['prix_negocie'] ? formatPrice((float)$d['prix_negocie']) : formatPrice((float)$d['prix_propose']) ?></td>
        <td style="padding:12px 16px;color:var(--fg-tertiary)"><?= timeAgo($d['date_creation']) ?></td>
        <td style="padding:12px 16px"><span class="badge <?= $bClass ?>"><?= $bLabel ?></span></td>
        <td style="padding:12px 16px"><a href="<?= BASE_URL ?>/chat.php?demande=<?= $d['id'] ?>" class="btn btn-ghost btn-sm">Chat</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- Mes services -->
<div class="card">
  <div style="padding:20px 24px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between">
    <div class="h4">Mes services</div>
    <a href="<?= BASE_URL ?>/prestataire/services.php" class="btn btn-secondary btn-sm">Voir tous</a>
  </div>
  <div style="padding:20px 24px">
    <?php if (empty($recentSvcs)): ?>
    <div style="text-align:center;color:var(--fg-tertiary);padding:16px 0">
      Aucun service. <a href="<?= BASE_URL ?>/prestataire/service_form.php" class="text-brand fw-600">Ajouter votre premier service</a>
    </div>
    <?php else: ?>
    <div class="grid-3 gap-12">
      <?php foreach ($recentSvcs as $s): ?>
      <div class="card card-p16 card-hover">
        <div class="fw-600 text-primary mb-4"><?= clean($s['titre']) ?></div>
        <div class="caption mb-8"><?= clean($s['cat_nom'] ?? '—') ?></div>
        <div class="fw-700 text-primary"><?= formatPrice((float)$s['prix']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
