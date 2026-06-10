<?php
// includes/sidebar_prestataire.php — Sidebar espace prestataire
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
requireRole('prestataire');

$pdo    = getPDO();
$userId = (int)$_SESSION['user_id'];

$stP = $pdo->prepare('SELECT id FROM prestataires WHERE id_utilisateur = ?');
$stP->execute([$userId]);
$prestId = (int)$stP->fetchColumn();

$pendingCount = 0;
if ($prestId) {
    $stN = $pdo->prepare("SELECT COUNT(*) FROM demandes WHERE id_prestataire = ? AND statut = 'en_attente'");
    $stN->execute([$prestId]);
    $pendingCount = (int)$stN->fetchColumn();
}

$currentFile = basename($_SERVER['PHP_SELF']);
?>
<div style="display:flex;min-height:calc(100vh - 72px)">

<aside style="width:240px;flex-shrink:0;background:#1E3A8A;color:#fff;display:flex;flex-direction:column;padding:24px 0 16px">
  <!-- Logo -->
  <div style="padding:0 20px 24px">
    <div style="font-family:var(--font-display);font-weight:800;font-size:16px;letter-spacing:-.01em;color:#fff">Homefix-Express</div>
    <div style="font-size:10.5px;color:rgba(255,255,255,.5);margin-top:3px;text-transform:uppercase;letter-spacing:.07em">Espace Prestataire</div>
  </div>

  <!-- Menu -->
  <?php
  $items = [
    ['dashboard.php', 'layout-dashboard', 'Tableau de bord', 0],
    ['services.php',  'briefcase',        'Mes services',    0],
    ['demandes.php',  'clipboard-list',   'Demandes reçues', $pendingCount],
    ['avis.php',      'star',             'Mes avis',        0],
    ['profil.php',    'user-cog',         'Mon profil',      0],
  ];
  foreach ($items as [$file, $icon, $label, $badge]):
    $active = ($currentFile === $file);
  ?>
  <a href="<?= BASE_URL ?>/prestataire/<?= $file ?>"
     style="display:flex;align-items:center;gap:10px;padding:10px 20px;text-decoration:none;
            color:<?= $active ? '#fff' : 'rgba(255,255,255,.68)' ?>;
            background:<?= $active ? 'rgba(255,255,255,.13)' : 'transparent' ?>;
            border-left:3px solid <?= $active ? '#60A5FA' : 'transparent' ?>;
            font-size:13.5px;font-weight:<?= $active ? '600' : '400' ?>;transition:.15s">
    <i data-lucide="<?= $icon ?>" style="width:16px;height:16px;stroke-width:<?= $active ? '2.25' : '1.9' ?>;flex-shrink:0"></i>
    <span style="flex:1"><?= $label ?></span>
    <?php if ($badge > 0): ?>
    <span style="background:#EF4444;color:#fff;border-radius:50%;min-width:18px;height:18px;padding:0 4px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700"><?= $badge ?></span>
    <?php endif; ?>
  </a>
  <?php endforeach; ?>

  <div style="flex:1"></div>

  <a href="<?= BASE_URL ?>/auth/logout.php"
     style="display:flex;align-items:center;gap:10px;padding:10px 20px;text-decoration:none;color:rgba(255,255,255,.45);font-size:13.5px">
    <i data-lucide="log-out" style="width:16px;height:16px;stroke-width:1.9;flex-shrink:0"></i> Déconnexion
  </a>
</aside>

<main style="flex:1;overflow-y:auto;background:var(--bg-app);padding:32px">
