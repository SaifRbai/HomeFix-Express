<?php
// errors/404.php — Page introuvable
http_response_code(404);
$pageTitle = 'Page introuvable · Homefix-Express';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>
<div style="display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 72px);background:var(--bg-app)">
  <div style="text-align:center;max-width:480px;padding:40px">
    <div style="font-family:var(--font-display);font-weight:800;font-size:96px;color:var(--blue-100);letter-spacing:-.05em;line-height:1;margin-bottom:8px">404</div>
    <h1 class="h2 mb-12">Page introuvable</h1>
    <p class="body" style="color:var(--fg-secondary);margin-bottom:28px">
      La page que vous recherchez n'existe pas ou a été déplacée.
    </p>
    <div class="flex gap-12 justify-center">
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-md">
        <i data-lucide="home" style="width:16px;height:16px"></i> Retour à l'accueil
      </a>
      <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-secondary btn-md">
        Trouver un prestataire
      </a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
