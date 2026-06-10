<?php
// errors/500.php — Erreur interne du serveur
http_response_code(500);
$pageTitle = 'Erreur Serveur · Homefix-Express';
// On ne peut pas inclure head.php ou nav.php si la DB est en panne car ils peuvent en dépendre
// Mais ici on va essayer de rester simple avec un style inline
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body style="background:var(--bg-app); font-family:var(--font-body);">
<div style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
  <div style="text-align:center;max-width:520px;padding:40px">
    <div style="width:72px;height:72px;border-radius:20px;background:#FFFBEB;color:#D97706;display:flex;align-items:center;justify-content:center;margin:0 auto 24px">
      <i data-lucide="alert-triangle" style="width:36px;height:36px;stroke-width:1.5"></i>
    </div>
    <div style="font-family:var(--font-display);font-weight:800;font-size:96px;color:var(--orange-100);letter-spacing:-.05em;line-height:1;margin-bottom:8px">500</div>
    <h1 class="h2 mb-16">Erreur interne du serveur</h1>
    <p class="body" style="color:var(--fg-secondary);margin-bottom:32px;line-height:1.6">
      Nous rencontrons une difficulté technique temporaire. Notre équipe a été alertée et travaille à la résolution du problème.
    </p>
    <div class="flex gap-12 justify-center">
      <button onclick="window.location.reload()" class="btn btn-primary btn-md">
        <i data-lucide="refresh-cw" style="width:16px;height:16px"></i> Réessayer
      </a>
      <a href="mailto:support@homefix-express.tn" class="btn btn-secondary btn-md">
        Contacter le support
      </a>
    </div>
  </div>
</div>
<script>lucide.createIcons();</script>
</body>
</html>
