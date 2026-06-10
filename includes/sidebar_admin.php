<?php
// includes/sidebar_admin.php — Sidebar espace administrateur
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    redirect(BASE_URL . '/admin/login.php');
}

$pdo = getPDO();

// Badges
$prestEnAttente = (int)$pdo->query("SELECT COUNT(*) FROM prestataires WHERE valide = 0")->fetchColumn();
$avisBloques    = (int)$pdo->query("SELECT COUNT(*) FROM avis WHERE bloque = 1")->fetchColumn();
$contactsNouveaux = 0;
try {
    $contactsNouveaux = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE lu = 0")->fetchColumn();
} catch (PDOException $e) {
    $contactsNouveaux = 0;
}

$currentFile = basename($_SERVER['PHP_SELF']);
?>
<div style="display:flex;min-height:calc(100vh - 72px)">

<aside style="width:260px;flex-shrink:0;background:#0F172A;color:#E2E8F0;display:flex;flex-direction:column;padding:24px 0 16px">
  <div style="padding:0 20px 24px">
    <a href="<?= BASE_URL ?>/admin/dashboard.php" style="text-decoration:none;color:inherit">
      <div style="font-family:var(--font-display);font-weight:800;font-size:16px;letter-spacing:-.01em;color:#fff">Homefix-Express</div>
    </a>
    <div style="font-size:10.5px;color:rgba(255,255,255,.38);margin-top:3px;text-transform:uppercase;letter-spacing:.07em">Administration</div>
  </div>

  <?php
  $items = [
    ['dashboard.php',    'layout-dashboard', 'Tableau de bord',  0],
    ['utilisateurs.php', 'users',            'Utilisateurs',     0],
    ['prestataires.php', 'shield-check',     'Prestataires',     $prestEnAttente],
    ['categories.php',   'tag',              'Catégories',       0],
    ['demandes.php',     'clipboard-list',   'Demandes',         0],
    ['avis.php',         'star',             'Avis',             $avisBloques],
    ['contacts.php',     'mail',             'Messages',         $contactsNouveaux],
  ];
  foreach ($items as [$file, $icon, $label, $badge]):
    $active = ($currentFile === $file);
  ?>
  <a href="<?= BASE_URL ?>/admin/<?= $file ?>"
     style="display:flex;align-items:center;gap:10px;padding:10px 20px;text-decoration:none;
            color:<?= $active ? '#fff' : 'rgba(255,255,255,.6)' ?>;
            background:<?= $active ? 'rgba(255,255,255,.09)' : 'transparent' ?>;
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

  <div style="display:flex;align-items:center;gap:10px;padding:10px 20px;color:rgba(255,255,255,.38);font-size:13.5px">
    <i data-lucide="log-out" style="width:16px;height:16px;stroke-width:1.9;flex-shrink:0"></i>
    <a href="<?= BASE_URL ?>/auth/logout.php" style="text-decoration:none;color:inherit;flex:1">Déconnexion</a>
  </div>
</aside>

<main style="flex:1;overflow-y:auto;background:var(--bg-app);padding:32px">
