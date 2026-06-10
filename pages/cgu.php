<?php
$pageTitle   = 'CGU · Homefix-Express';
$currentPage = 'home';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
?>

<div style="background:var(--bg-app);min-height:calc(100vh - 70px);padding:60px 0">
<div class="container" style="max-width:760px">

  <div class="mb-40">
    <span class="eyebrow">JURIDIQUE</span>
    <h1 class="h2 mt-8 mb-12">Conditions Générales d'Utilisation</h1>
    <p class="caption text-secondary">Dernière mise à jour : 1er janvier 2026</p>
  </div>

  <?php
  $sections = [
    ['Objet', 'Les présentes Conditions Générales d\'Utilisation (CGU) régissent l\'accès et l\'utilisation de la plateforme Homefix-Express, accessible à l\'adresse homefix-express.tn, éditée par la société Homefix-Express SARL, immatriculée en Tunisie.'],
    ['Acceptation', 'L\'accès et l\'utilisation de la plateforme impliquent l\'acceptation pleine et entière des présentes CGU. Tout utilisateur qui ne souhaite pas être lié par les CGU doit s\'abstenir d\'utiliser la plateforme.'],
    ['Inscription et compte', 'L\'inscription est gratuite pour les clients. Les prestataires créent un compte qui fait l\'objet d\'une validation manuelle par l\'équipe Homefix-Express avant toute publication. Chaque utilisateur est responsable de la confidentialité de ses identifiants.'],
    ['Services proposés', 'Homefix-Express est une plateforme de mise en relation. Elle n\'est pas partie prenante aux contrats conclus entre clients et prestataires. Les tarifs, horaires et modalités d\'intervention sont convenus directement entre les parties via le système de messagerie intégré.'],
    ['Avis et notations', 'Les avis publiés sur la plateforme doivent être sincères et basés sur une expérience réelle. Tout avis frauduleux, diffamatoire ou contraire aux bonnes mœurs pourra être supprimé par l\'équipe de modération.'],
    ['Responsabilités', 'Homefix-Express ne peut être tenue responsable des dommages résultant de l\'inexécution ou de la mauvaise exécution des services commandés, ni des contenus publiés par les utilisateurs.'],
    ['Données personnelles', 'Les données personnelles collectées sont traitées conformément à notre Politique de Confidentialité. Conformément à la loi organique n°2004-63 du 27 juillet 2004 portant sur la protection des données à caractère personnel, vous disposez d\'un droit d\'accès, de rectification et de suppression.'],
    ['Résiliation', 'Tout utilisateur peut supprimer son compte à tout moment en contactant le support. Homefix-Express se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU.'],
    ['Droit applicable', 'Les présentes CGU sont régies par le droit tunisien. Tout litige sera soumis à la compétence exclusive des tribunaux tunisiens.'],
  ];
  foreach ($sections as $i => [$title, $text]):
  ?>
  <div class="card card-p28 mb-16">
    <div class="fw-700 text-primary mb-8" style="font-size:16px"><?= ($i+1) ?>. <?= $title ?></div>
    <p class="body text-secondary mb-0" style="line-height:1.8"><?= $text ?></p>
  </div>
  <?php endforeach; ?>

  <div style="text-align:center;margin-top:40px">
    <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-secondary btn-md">Une question ? Contactez-nous</a>
  </div>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
