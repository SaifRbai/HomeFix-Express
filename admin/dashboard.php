<?php
$pageTitle   = 'Dashboard · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';

// ── Stats principales ──────────────────────────────────────────────────────
$totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();

// Utilisateurs ce mois
$usersMois    = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE date_inscription >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
// Utilisateurs mois dernier
$usersPrev    = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE date_inscription >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 MONTH) AND date_inscription < DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();

$validPrest   = (int)$pdo->query("SELECT COUNT(*) FROM prestataires WHERE valide=1")->fetchColumn();
$enAttentePr  = (int)$pdo->query("SELECT COUNT(*) FROM prestataires WHERE valide=0")->fetchColumn();

$totalServices = (int)$pdo->query("SELECT COUNT(*) FROM services WHERE actif=1")->fetchColumn();

// Demandes ce mois
$demMois      = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE date_creation >= DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
// Demandes mois dernier
$demPrev      = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE date_creation >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 MONTH) AND date_creation < DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();
$demTotal     = (int)$pdo->query("SELECT COUNT(*) FROM demandes")->fetchColumn();

// Revenus totaux (terminées) - On prend prix_negocie s'il existe, sinon prix_propose
$revenus      = (float)$pdo->query("SELECT COALESCE(SUM(COALESCE(prix_negocie, prix_propose)), 0) FROM demandes WHERE statut='terminee'")->fetchColumn();
// Revenus mois dernier
$revPrev      = (float)$pdo->query("SELECT COALESCE(SUM(COALESCE(prix_negocie, prix_propose)), 0) FROM demandes WHERE statut='terminee' AND date_creation >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 MONTH) AND date_creation < DATE_FORMAT(NOW(), '%Y-%m-01')")->fetchColumn();

$avisBloques = (int)$pdo->query("SELECT COUNT(*) FROM avis WHERE bloque=1")->fetchColumn();

// ── Taux d'acceptation ───────────────────────────────────────────────────
$nbAcceptees  = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE statut IN('acceptee','terminee')")->fetchColumn();
$tauxAccept   = $demTotal > 0 ? round($nbAcceptees / $demTotal * 100) : 0;

// ── Répartition statuts ──────────────────────────────────────────────────
$statuts = $pdo->query("SELECT statut, COUNT(*) AS nb FROM demandes GROUP BY statut")->fetchAll();
$statutMap = [];
foreach ($statuts as $s) $statutMap[$s['statut']] = (int)$s['nb'];

// ── Top catégories ────────────────────────────────────────────────────────
// On classe par nombre de demandes, et s'il n'y a pas de demandes, par nombre de services
$topCats = $pdo->query("
    SELECT 
        c.id, 
        c.nom, 
        c.couleur, 
        COUNT(DISTINCT d.id) AS nb_demandes,
        COUNT(DISTINCT s.id) AS nb_services
    FROM categories c
    LEFT JOIN services s ON s.id_categorie = c.id
    LEFT JOIN demandes d ON d.id_service = s.id
    GROUP BY c.id, c.nom, c.couleur
    ORDER BY nb_demandes DESC, nb_services DESC 
    LIMIT 5
")->fetchAll();

// On utilise le max des demandes pour la barre de progression, ou le max des services si 0 demandes
$maxVal = 0;
foreach($topCats as $cat) {
    $val = $cat['nb_demandes'] > 0 ? (int)$cat['nb_demandes'] : (int)$cat['nb_services'];
    if($val > $maxVal) $maxVal = $val;
}
$maxVal = $maxVal ?: 1;

// ── Graphique demandes 12 derniers mois ───────────────────────────────────
$chartRows = $pdo->query("
    SELECT DATE_FORMAT(date_creation,'%b') AS mois,
           MONTH(date_creation)            AS m,
           YEAR(date_creation)             AS y,
           COUNT(*)                        AS nb
    FROM demandes
    WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
    GROUP BY y, m, mois
    ORDER BY y, m
")->fetchAll();

// Remplir les mois manquants avec 0
$chartLabels = [];
$chartValues = [];
$existMap = [];
$moisFr = ['', 'Janv.', 'Févr.', 'Mars', 'Avril', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

foreach ($chartRows as $r) $existMap[$r['y'].'-'.$r['m']] = ['mois'=>$r['mois'],'nb'=>(int)$r['nb']];
for ($i = 11; $i >= 0; $i--) {
    $ts  = strtotime("-$i month");
    $m   = (int)date('n', $ts);
    $key = date('Y', $ts) . '-' . $m;
    $chartLabels[] = $moisFr[$m];
    $chartValues[] = $existMap[$key]['nb'] ?? 0;
}

// ── 10 dernières demandes ─────────────────────────────────────────────────
$derniersDem = $pdo->query("
    SELECT d.id, d.statut, d.prix_propose, d.prix_negocie, d.date_creation,
           c.nom AS client_nom, p.nom AS prest_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN clients c       ON c.id  = d.id_client
    JOIN prestataires p  ON p.id  = d.id_prestataire
    LEFT JOIN services s ON s.id  = d.id_service
    ORDER BY d.date_creation DESC LIMIT 10
")->fetchAll();

$statusBadge = [
    'en_attente'  => ['badge-pending','En attente'],
    'negociation' => ['badge-counter','Négociation'],
    'acceptee'    => ['badge-accept', 'Acceptée'],
    'terminee'    => ['badge-accept', 'Terminée'],
    'refusee'     => ['badge-refuse', 'Refusée'],
    'annulee'     => ['badge-neutral','Annulée'],
];

function delta(int $now, int $prev): string {
    if ($prev === 0) return $now > 0 ? '<span style="color:#059669;font-size:12px;font-weight:700">+' . $now . ' nouveau' . ($now>1?'x':'') . '</span>' : '';
    $pct = round(($now - $prev) / $prev * 100);
    $color = $pct >= 0 ? '#059669' : '#DC2626';
    $sign  = $pct >= 0 ? '+' : '';
    return '<span style="color:'.$color.';font-size:12px;font-weight:700">'.$sign.$pct.'% vs mois dernier</span>';
}

?>

<style>
.dash-stat { display:flex;flex-direction:column;gap:6px }
.dash-stat-val { font-family:var(--font-display);font-weight:800;font-size:32px;letter-spacing:-.03em;line-height:1;color:var(--fg-primary) }
.stat-ring { transform-origin:center;transform:rotate(-90deg) }
</style>

<div class="flex items-center justify-between mb-28">
  <div>
    <span class="eyebrow">ADMINISTRATION</span>
    <h1 class="h2 mt-6">Vue d'ensemble</h1>
  </div>
  <div class="flex gap-10">
    <a href="<?= BASE_URL ?>/admin/prestataires.php?filtre=attente" class="btn btn-primary btn-md">
      <i data-lucide="shield-check" style="width:15px;height:15px"></i>
      Valider prestataires <?php if($enAttentePr): ?><span style="background:rgba(255,255,255,.25);border-radius:999px;padding:1px 7px;font-size:11px"><?= $enAttentePr ?></span><?php endif; ?>
    </a>
  </div>
</div>

<?php showFlash(); ?>

<!-- ── Stat Cards ─────────────────────────────────────────────── -->
<div class="grid-4 gap-16 mb-24">

  <!-- Utilisateurs -->
  <div class="card card-p24">
    <div class="flex items-center justify-between mb-16">
      <div style="width:42px;height:42px;border-radius:12px;background:#EFF6FF;color:#1D4FD7;display:flex;align-items:center;justify-content:center">
        <i data-lucide="users" style="width:20px;height:20px"></i>
      </div>
      <span class="badge badge-blue">+<?= $usersMois ?> ce mois</span>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-val"><?= number_format($totalUsers) ?></div>
      <div class="caption text-secondary">Utilisateurs inscrits</div>
      <div><?= delta($usersMois, $usersPrev) ?></div>
    </div>
  </div>

  <!-- Prestataires -->
  <div class="card card-p24">
    <div class="flex items-center justify-between mb-16">
      <div style="width:42px;height:42px;border-radius:12px;background:#ECFDF5;color:#059669;display:flex;align-items:center;justify-content:center">
        <i data-lucide="briefcase" style="width:20px;height:20px"></i>
      </div>
      <span class="badge badge-accept"><?= $validPrest ?> validés</span>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-val"><?= $totalServices ?></div>
      <div class="caption text-secondary">Services actifs</div>
      <div style="font-size:12px;color:var(--fg-tertiary)"><?= $validPrest + $enAttentePr ?> prestataires inscrits</div>
    </div>
  </div>

  <!-- Demandes -->
  <div class="card card-p24">
    <div class="flex items-center justify-between mb-16">
      <div style="width:42px;height:42px;border-radius:12px;background:#FFF7ED;color:#EA580C;display:flex;align-items:center;justify-content:center">
        <i data-lucide="clipboard-list" style="width:20px;height:20px"></i>
      </div>
      <span class="badge badge-orange"><?= $demMois ?> ce mois</span>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-val"><?= number_format($demTotal) ?></div>
      <div class="caption text-secondary">Demandes au total</div>
      <div><?= delta($demMois, $demPrev) ?></div>
    </div>
  </div>

  <!-- Revenus -->
  <div class="card card-p24">
    <div class="flex items-center justify-between mb-16">
      <div style="width:42px;height:42px;border-radius:12px;background:#FEF3C7;color:#B45309;display:flex;align-items:center;justify-content:center">
        <i data-lucide="banknote" style="width:20px;height:20px"></i>
      </div>
      <span class="badge badge-amber"><?= $tauxAccept ?>% acceptées</span>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-val" style="font-size:26px"><?= number_format($revenus, 0, ',', ' ') ?> DT</div>
      <div class="caption text-secondary">Revenus (terminées)</div>
      <div style="font-size:12px;color:var(--fg-tertiary)"><?= $nbAcceptees ?> demandes acceptées / terminées</div>
    </div>
  </div>

</div>

<!-- ── Graphique + Répartition ────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;margin-bottom:20px">

  <!-- Demandes par mois — cartes visuelles -->
  <div class="card card-p24">
    <div class="flex items-center justify-between mb-24">
      <div>
        <div class="h4 mb-4">Demandes par mois</div>
        <div class="caption text-secondary">12 derniers mois · <?= $demTotal ?> au total</div>
      </div>
      <span class="badge badge-blue"><?= $chartValues[count($chartValues)-1] ?> ce mois</span>
    </div>

    <style>
    .month-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:10px; }
    .month-card {
      border-radius:14px; padding:14px 10px 12px;
      background:var(--bg-subtle);
      border:1.5px solid var(--border-subtle);
      display:flex; flex-direction:column; align-items:center; gap:10px;
      transition:.2s; cursor:default; position:relative; overflow:hidden;
    }
    .month-card:hover { border-color:#2563EB33; background:#EFF6FF; transform:translateY(-2px); box-shadow:0 6px 20px rgba(37,99,235,.10); }
    .month-card.is-peak { border-color:#2563EB55; background:linear-gradient(160deg,#EFF6FF,#DBEAFE); }
    .month-card.is-zero { opacity:.5; }
    .month-bar-wrap { width:100%; height:52px; display:flex; align-items:flex-end; justify-content:center; }
    .month-bar {
      width:28px; border-radius:6px 6px 0 0;
      background:linear-gradient(180deg,#3B82F6,#1D4ED8);
      transition:height .5s cubic-bezier(.34,1.56,.64,1);
      min-height:3px;
    }
    .month-card.is-peak .month-bar { background:linear-gradient(180deg,#60A5FA,#2563EB); box-shadow:0 4px 12px rgba(37,99,235,.35); }
    .month-name { font-size:11px; font-weight:700; color:var(--fg-tertiary); text-transform:uppercase; letter-spacing:.05em; }
    .month-count { font-size:18px; font-weight:800; color:var(--fg-primary); line-height:1; }
    .month-card.is-zero .month-count { font-size:14px; color:var(--fg-tertiary); }
    </style>

    <?php
    $maxMonth = max($chartValues) ?: 1;
    $peakIdx  = array_search($maxMonth, $chartValues);
    ?>
    <div class="month-grid">
      <?php foreach ($chartValues as $i => $val):
        $isPeak = ($i === $peakIdx && $val > 0);
        $isZero = ($val === 0);
        $barH   = max(3, round(($val / $maxMonth) * 52));
        $cls    = $isPeak ? 'is-peak' : ($isZero ? 'is-zero' : '');
      ?>
      <div class="month-card <?= $cls ?>">
        <div class="month-bar-wrap">
          <div class="month-bar" style="height:<?= $barH ?>px"></div>
        </div>
        <div class="month-name"><?= $chartLabels[$i] ?></div>
        <div class="month-count"><?= $val > 0 ? $val : '—' ?></div>
        <?php if ($isPeak): ?>
        <div style="position:absolute;top:6px;right:6px;background:#2563EB;color:#fff;font-size:9px;font-weight:800;padding:2px 5px;border-radius:6px;letter-spacing:.04em">PEAK</div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Panneau droite : répartition + top catégories -->
  <div style="display:flex;flex-direction:column;gap:16px">

    <!-- Répartition statuts -->
    <div class="card card-p20">
      <div class="h5 mb-16">Répartition des statuts</div>
      <?php
      $statLabels = [
        'terminee'    => ['#059669','Terminée'],
        'acceptee'    => ['#2563EB','Acceptée'],
        'negociation' => ['#F59E0B','Négociation'],
        'en_attente'  => ['#94A3B8','En attente'],
        'refusee'     => ['#EF4444','Refusée'],
        'annulee'     => ['#CBD5E1','Annulée'],
      ];
      foreach ($statLabels as $key => [$color, $label]):
        $nb  = $statutMap[$key] ?? 0;
        $pct = $demTotal > 0 ? round($nb / $demTotal * 100) : 0;
        if ($nb === 0) continue;
      ?>
      <div style="margin-bottom:10px">
        <div class="flex justify-between mb-5" style="font-size:12px">
          <span style="color:var(--fg-secondary);font-weight:500"><?= $label ?></span>
          <span style="font-weight:700;color:var(--fg-primary)"><?= $nb ?> <span style="color:var(--fg-tertiary);font-weight:400">(<?= $pct ?>%)</span></span>
        </div>
        <div style="height:6px;background:var(--bg-subtle);border-radius:999px;overflow:hidden">
          <div style="width:<?= $pct ?>%;height:100%;background:<?= $color ?>;border-radius:999px;transition:width .6s ease"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Top catégories -->
    <div class="card card-p20" style="flex:1">
      <div class="h5 mb-16">Top catégories</div>
      <?php foreach ($topCats as $cat):
        $count = (int)$cat['nb_demandes'];
        $label_count = $count . ' demande' . ($count > 1 ? 's' : '');
        
        // Si 0 demandes, on affiche le nombre de services pour que ce soit plus parlant
        if ($count === 0) {
            $count = (int)$cat['nb_services'];
            $label_count = $count . ' service' . ($count > 1 ? 's' : '');
        }
        
        $pct = round(($count / $maxVal) * 100);
      ?>
      <div class="flex items-center gap-10 mb-12">
        <div style="width:8px;height:8px;border-radius:50%;background:<?= clean($cat['couleur']) ?>;flex-shrink:0"></div>
        <div style="flex:1;min-width:0">
          <div class="flex justify-between mb-4" style="font-size:12px">
            <span style="color:var(--fg-secondary);font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= clean($cat['nom']) ?></span>
            <span style="font-weight:700;color:var(--fg-primary);flex-shrink:0;margin-left:8px"><?= $label_count ?></span>
          </div>
          <div style="height:4px;background:var(--bg-subtle);border-radius:999px;overflow:hidden">
            <div style="width:<?= max($pct, 2) ?>%;height:100%;background:<?= clean($cat['couleur']) ?>;border-radius:999px"></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div><div class="grid-4 gap-16 mb-20">
  <?php
  $kpis = [
    ['Taux d\'acceptation', $tauxAccept.'%',    $tauxAccept >= 70 ? '#059669' : '#F59E0B', 'target'],
    ['Avis bloqués',       $avisBloques,       $avisBloques > 0 ? '#DC2626' : '#059669', 'eye-off'],
    ['Prestataires en attente', $enAttentePr,    $enAttentePr > 0 ? '#F59E0B' : '#059669', 'shield'],
    ['Mois en cours',       $demMois.' demandes', '#2563EB', 'calendar'],
  ];
  foreach ($kpis as [$lbl,$val,$color,$icon]):
  ?>
  <div class="card card-p16 flex items-center gap-14">
    <div style="width:38px;height:38px;border-radius:10px;background:<?= $color ?>18;color:<?= $color ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
      <i data-lucide="<?= $icon ?>" style="width:17px;height:17px"></i>
    </div>
    <div>
      <div style="font-family:var(--font-display);font-weight:800;font-size:18px;color:<?= $color ?>"><?= $val ?></div>
      <div class="caption text-secondary"><?= $lbl ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px">
  <?php foreach ([
    [BASE_URL.'/admin/prestataires.php?filtre=attente','shield-check','Valider prestataires','#EFF6FF','#1D4FD7',$enAttentePr],
    [BASE_URL.'/admin/avis.php?filtre=bloques',        'eye-off',     'Gérer avis bloqués',  '#FEF2F2','#DC2626',$avisBloques],
    [BASE_URL.'/admin/utilisateurs.php',               'users',       'Gérer utilisateurs',  '#F0FDF4','#059669',null],
    [BASE_URL.'/admin/categories.php',                 'tag',         'Gérer catégories',    '#FFF7ED','#EA580C',null],
  ] as [$url,$icon,$label,$bg,$fg,$badge]): ?>
  <a href="<?= $url ?>" style="text-decoration:none">
    <div class="card card-p16 card-hover" style="text-align:center;border-color:<?= $bg ?>">
      <div style="width:44px;height:44px;border-radius:12px;background:<?= $bg ?>;color:<?= $fg ?>;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;position:relative">
        <i data-lucide="<?= $icon ?>" style="width:20px;height:20px"></i>
        <?php if ($badge): ?>
        <span style="position:absolute;top:-4px;right:-4px;background:<?= $fg ?>;color:#fff;font-size:10px;font-weight:700;border-radius:999px;padding:2px 5px;line-height:1"><?= $badge ?></span>
        <?php endif; ?>
      </div>
      <div style="font-size:13px;font-weight:600;color:var(--fg-primary)"><?= $label ?></div>
    </div>
  </a>
  <?php endforeach; ?>
</div>

<!-- ── 10 dernières demandes ─────────────────────────────────── -->
<div class="card" style="overflow:hidden">
  <div style="padding:18px 24px;border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:between">
    <div class="flex items-center justify-between" style="width:100%">
      <div>
        <div class="h4 mb-2">Dernières demandes</div>
        <div class="caption text-secondary">10 plus récentes</div>
      </div>
      <a href="<?= BASE_URL ?>/admin/demandes.php" class="btn btn-ghost btn-sm">
        Voir tout <i data-lucide="arrow-right" style="width:14px;height:14px"></i>
      </a>
    </div>
  </div>
  <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px">
      <thead>
        <tr style="background:var(--bg-subtle)">
          <th style="padding:10px 20px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase;letter-spacing:.04em">#</th>
          <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Client</th>
          <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Prestataire</th>
          <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Service</th>
          <th style="padding:10px 16px;text-align:right;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Prix</th>
          <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Statut</th>
          <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;color:var(--fg-tertiary);text-transform:uppercase">Date</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($derniersDem as $d):
        [$bClass,$bLabel] = $statusBadge[$d['statut']] ?? ['badge-neutral',$d['statut']];
        [$cBg,$cFg] = avatarColor($d['client_nom']);
        [$pBg,$pFg] = avatarColor($d['prest_nom']);
        $prix = $d['prix_negocie'] ?? $d['prix_propose'];
      ?>
      <tr style="border-top:1px solid var(--border-subtle)" class="table-row-hover">
        <td style="padding:12px 20px;font-family:var(--font-mono);font-size:12px;color:var(--fg-tertiary)">#<?= $d['id'] ?></td>
        <td style="padding:12px 16px">
          <div class="flex items-center gap-8">
            <div class="avatar" style="width:28px;height:28px;font-size:10px;background:<?= $cBg ?>;color:<?= $cFg ?>"><?= initials($d['client_nom']) ?></div>
            <span style="font-weight:500;color:var(--fg-primary)"><?= clean($d['client_nom']) ?></span>
          </div>
        </td>
        <td style="padding:12px 16px">
          <div class="flex items-center gap-8">
            <div class="avatar" style="width:28px;height:28px;font-size:10px;background:<?= $pBg ?>;color:<?= $pFg ?>"><?= initials($d['prest_nom']) ?></div>
            <span style="color:var(--fg-secondary)"><?= clean($d['prest_nom']) ?></span>
          </div>
        </td>
        <td style="padding:12px 16px;color:var(--fg-secondary);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= clean($d['svc_titre'] ?? '—') ?></td>
        <td style="padding:12px 16px;text-align:right;font-weight:700;color:var(--fg-primary)"><?= formatPrice((float)$prix) ?></td>
        <td style="padding:12px 16px"><span class="badge <?= $bClass ?>"><?= $bLabel ?></span></td>
        <td style="padding:12px 16px;color:var(--fg-tertiary);font-size:13px"><?= timeAgo($d['date_creation']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
.table-row-hover:hover { background: var(--bg-subtle); transition: background .15s; }
</style>


</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
