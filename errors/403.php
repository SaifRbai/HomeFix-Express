<?php
// errors/403.php — Accès refusé
http_response_code(403);
$pageTitle = 'Accès refusé · Homefix-Express';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>
<div style="display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 72px);background:var(--bg-app)">
  <div style="text-align:center;max-width:480px;padding:40px">
    <div style="width:72px;height:72px;border-radius:20px;background:#FEF2F2;color:#DC2626;display:flex;align-items:center;justify-content:center;margin:0 auto 20px">
      <i data-lucide="shield-x" style="width:36px;height:36px;stroke-width:1.5"></i>
    </div>
    <div style="font-family:var(--font-display);font-weight:800;font-size:48px;color:var(--error-200);letter-spacing:-.03em;line-height:1;margin-bottom:8px">403</div>
    <h1 class="h2 mb-12">Accès refusé</h1>
    <p class="body" style="color:var(--fg-secondary);margin-bottom:28px">
      Vous n'avez pas les permissions nécessaires pour accéder à cette page.
    </p>
    <div class="flex gap-12 justify-center">
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-md">
        <i data-lucide="home" style="width:16px;height:16px"></i> Retour à l'accueil
      </a>
      <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-secondary btn-md">
        Se connecter
      </a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
