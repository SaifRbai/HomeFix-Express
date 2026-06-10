<?php
// includes/nav.php — Navigation dynamique
$currentPage = $currentPage ?? '';
$user = isLoggedIn() ? getCurrentUser() : null; // getCurrentUser() retourne maintenant les données de l'acteur spécifique

if ($user) {
    $isPrestataire = ($user['role'] === 'prestataire');
    $isAdmin = ($user['role'] === 'admin');
    $isClient = ($user['role'] === 'client');
} else {
    $isPrestataire = false;
    $isAdmin = false;
    $isClient = false;
}

// Détecter si on est sur une page publique de profil prestataire
$isPublicPrestatairePage = (basename($_SERVER['SCRIPT_NAME']) === 'profil_prestataire.php');

// URL d'accueil selon le contexte
if ($isAdmin) {
    $homeUrl = BASE_URL.'/admin/dashboard.php';
} elseif ($isPrestataire) {
    $homeUrl = BASE_URL.'/prestataire/dashboard.php';
} elseif ($isClient && !$isPublicPrestatairePage) {
    $homeUrl = BASE_URL.'/index.php';
} else {
    $homeUrl = BASE_URL.'/index.php';
}
function navActive(string $page, string $current): string {
    return $page === $current ? ' active' : '';
}
?>
<nav class="site-nav" id="siteNav">
  <div class="nav-inner">
    <a href="<?= $homeUrl ?>" class="nav-logo">
      <img src="<?= BASE_URL ?>/assets/logo-wordmark.svg" alt="Homefix-Express">
    </a>
    <div class="nav-links">
      <?php if (!$isClient && !$isPrestataire && (!$user || $user['role'] !== 'admin')): ?>
      <a href="<?= BASE_URL ?>/index.php" class="nav-link<?= navActive('home', $currentPage) ?>">Accueil</a>
      <a href="<?= BASE_URL ?>/recherche.php" class="nav-link<?= navActive('search', $currentPage) ?>">Trouver un prestataire</a>
      <a href="<?= BASE_URL ?>/contact.php" class="nav-link<?= navActive('contact', $currentPage) ?>">Contact</a>
      <?php endif; ?>
      <?php if ($user && $user['role'] === 'admin'): ?>
      <?php /* Admin has sidebar navigation */ ?>
      <?php elseif ($isPrestataire): ?>
      <a href="<?= BASE_URL ?>/prestataire/dashboard.php" class="nav-link<?= navActive('prestataire', $currentPage) ?>">Mon espace</a>
      <?php elseif ($isClient): ?>
      <a href="<?= BASE_URL ?>/client/dashboard.php" class="nav-link<?= navActive('dashboard', $currentPage) ?>">Dashboard</a>
      <a href="<?= BASE_URL ?>/client/mes_demandes.php" class="nav-link<?= navActive('client', $currentPage) ?>">Mes demandes</a>
      <a href="<?= BASE_URL ?>/contact.php" class="nav-link<?= navActive('contact', $currentPage) ?>">Contact</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($user): ?>
        <?php
        // Utiliser les données directement depuis $user retourné par getCurrentUser()
        // qui contient maintenant les infos spécifiques à l'acteur (nom, photo, etc.)
        [$bg,$fg] = avatarColor($user['nom']);
        $profileUrl = '';
        if ($user['role'] === 'prestataire') {
            $profileUrl = BASE_URL.'/prestataire/profil.php'; // Ce lien mène au profil PUBLIC, pas l'espace privé.
        } elseif ($user['role'] === 'client') {
            $profileUrl = BASE_URL.'/client/profil.php';
        }
        // Pour l'admin, l'avatar ne mène pas à un profil, on le garde comme indicateur
        
        $photoUrl = getPhotoUrl($user['photo'] ?? null);
        ?>
        <?php if ($user['role'] === 'admin'): ?>
          <div class="avatar" style="width:36px;height:36px;font-size:13px;background:<?= $bg ?>;color:<?= $fg ?>;text-decoration:none;display:flex;cursor:default;overflow:hidden;padding:0" title="<?= clean($user['nom']) ?>">
            <?php if ($photoUrl): ?>
              <img src="<?= $photoUrl ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
            <?php else: ?><?= initials($user['nom']) ?><?php endif; ?>
          </div>
        <?php else: ?>
          <a href="<?= $profileUrl ?>" class="avatar" style="width:36px;height:36px;font-size:13px;background:<?= $bg ?>;color:<?= $fg ?>;text-decoration:none;display:flex;overflow:hidden;padding:0" title="<?= clean($user['nom']) ?>">
            <?php if ($photoUrl): ?>
              <img src="<?= $photoUrl ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
            <?php else: ?><?= initials($user['nom']) ?><?php endif; ?>
          </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-ghost btn-sm">Déconnexion</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php"    class="btn btn-ghost btn-sm">Connexion</a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Inscription</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
