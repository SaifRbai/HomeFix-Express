<?php
$pageTitle   = 'À propos · Homefix-Express';
$currentPage = 'home';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo   = getPDO();
$stats = [
    'prestataires' => $pdo->query("SELECT COUNT(*) FROM prestataires WHERE valide=1")->fetchColumn(),
    'clients'      => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'demandes'     => $pdo->query("SELECT COUNT(*) FROM demandes")->fetchColumn(),
    'avis'         => $pdo->query("SELECT COUNT(*) FROM avis")->fetchColumn(),
];

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>

<div style="background:linear-gradient(135deg,#1E3A8A 0%,#1D4ED8 50%,#2563EB 100%);padding:80px 0 100px;color:#fff">
  <div class="container" style="max-width:760px;text-align:center">
    <span style="background:rgba(255,255,255,.15);color:#BFDBFE;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.1em;padding:5px 14px;border-radius:999px">Notre histoire</span>
    <h1 style="font-family:var(--font-display);font-weight:800;font-size:48px;letter-spacing:-.03em;margin:16px 0 20px;line-height:1.1">La plateforme qui connecte<br>la Tunisie</h1>
    <p style="font-size:18px;color:#BFDBFE;max-width:560px;margin:0 auto;line-height:1.7">Homefix-Express met en relation les particuliers avec des prestataires de services vérifiés partout en Tunisie, avec une négociation directe et transparente.</p>
  </div>
</div>

<div style="background:var(--bg-app);padding:60px 0">
<div class="container" style="max-width:900px">

  <div class="grid-4 gap-20 mb-60">
    <?php foreach ([
      [$stats['prestataires'], 'Prestataires vérifiés', 'briefcase'],
      [$stats['clients'],      'Clients inscrits',       'users'],
      [$stats['demandes'],     'Demandes traitées',      'message-square'],
      [$stats['avis'],         'Avis publiés',           'star'],
    ] as [$val,$label,$icon]): ?>
    <div class="card card-p24" style="text-align:center">
      <div style="width:44px;height:44px;border-radius:12px;background:var(--blue-50);color:var(--blue-600);display:flex;align-items:center;justify-content:center;margin:0 auto 12px">
        <i data-lucide="<?= $icon ?>" style="width:20px;height:20px"></i>
      </div>
      <div style="font-family:var(--font-display);font-weight:800;font-size:32px;color:var(--fg-primary);letter-spacing:-.03em"><?= number_format((int)$val) ?></div>
      <div class="caption text-secondary mt-4"><?= $label ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-bottom:60px">
    <div>
      <h2 class="h3 mb-16">Notre mission</h2>
      <p class="body text-secondary mb-16">Homefix-Express est né d'un constat simple : trouver un prestataire fiable en Tunisie est trop compliqué. Trop d'intermédiaires, trop peu de transparence sur les prix, trop de mauvaises surprises.</p>
      <p class="body text-secondary">Notre plateforme permet à chaque client de trouver, comparer et contacter directement le bon professionnel — et de négocier le prix en temps réel avant toute intervention.</p>
    </div>
    <div>
      <h2 class="h3 mb-16">Nos valeurs</h2>
      <?php foreach ([
        ['shield-check','Confiance','Chaque prestataire est vérifié par notre équipe avant validation.'],
        ['star','Transparence','Les avis clients sont authentiques et ne peuvent pas être supprimés.'],
        ['zap','Rapidité','Recevez des réponses en moins d\'1 heure en moyenne.'],
      ] as [$icon,$title,$desc]): ?>
      <div class="flex items-start gap-12 mb-16">
        <div style="width:36px;height:36px;border-radius:9px;background:var(--blue-50);color:var(--blue-600);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px">
          <i data-lucide="<?= $icon ?>" style="width:16px;height:16px"></i>
        </div>
        <div>
          <div class="fw-700 text-primary mb-4"><?= $title ?></div>
          <div class="body-sm text-secondary"><?= $desc ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div style="text-align:center;padding:48px;background:var(--blue-600);border-radius:20px;color:#fff">
    <h2 style="font-family:var(--font-display);font-weight:800;font-size:28px;margin:0 0 12px;letter-spacing:-.02em">Rejoignez Homefix-Express</h2>
    <p style="color:#BFDBFE;margin:0 0 24px">Gratuit pour les clients · Inscription rapide</p>
    <div class="flex gap-12 justify-center">
      <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-md" style="background:#fff;color:var(--blue-700);font-weight:700">
        <i data-lucide="user-plus" style="width:16px;height:16px"></i> Créer un compte
      </a>
      <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-md" style="background:rgba(255,255,255,.15);color:#fff;border:1.5px solid rgba(255,255,255,.3)">
        Trouver un prestataire
      </a>
    </div>
  </div>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
