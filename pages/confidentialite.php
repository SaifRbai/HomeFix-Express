<?php
$pageTitle   = 'Politique de confidentialité · Homefix-Express';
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
    <h1 class="h2 mt-8 mb-12">Politique de Confidentialité</h1>
    <p class="caption text-secondary">Dernière mise à jour : 1er janvier 2026</p>
  </div>

  <?php
  $sections = [
    ['Données collectées', 'Nous collectons les informations que vous nous fournissez lors de l\'inscription (nom, email, téléphone, adresse), ainsi que les données d\'utilisation de la plateforme (demandes, messages, avis). Les données de paiement ne sont pas traitées directement par Homefix-Express.'],
    ['Finalités du traitement', 'Vos données sont utilisées pour : (1) gérer votre compte et vous identifier, (2) mettre en relation clients et prestataires, (3) améliorer nos services, (4) vous envoyer des notifications relatives à vos demandes, (5) prévenir la fraude.'],
    ['Base légale', 'Le traitement de vos données repose sur l\'exécution du contrat d\'utilisation de la plateforme et, pour les communications marketing, sur votre consentement explicite.'],
    ['Conservation des données', 'Vos données sont conservées pendant toute la durée de votre inscription, puis archivées 3 ans après la suppression de votre compte, sauf obligations légales contraires.'],
    ['Partage des données', 'Nous ne vendons pas vos données. Vos informations peuvent être partagées uniquement avec : (1) l\'autre partie à une transaction (client ↔ prestataire), (2) nos prestataires techniques hébergeant la plateforme, (3) les autorités légales si requis.'],
    ['Cookies', 'La plateforme utilise des cookies de session nécessaires au fonctionnement (authentification, sécurité CSRF). Aucun cookie de tracking tiers n\'est utilisé.'],
    ['Vos droits', 'Conformément à la loi tunisienne n°2004-63, vous disposez d\'un droit d\'accès, de rectification, de suppression et de portabilité de vos données. Pour exercer ces droits, contactez-nous à privacy@homefix-express.tn.'],
    ['Contact DPO', 'Pour toute question relative à la protection de vos données, vous pouvez contacter notre Délégué à la Protection des Données à l\'adresse : privacy@homefix-express.tn'],
  ];
  foreach ($sections as $i => [$title, $text]):
  ?>
  <div class="card card-p28 mb-16">
    <div class="fw-700 text-primary mb-8" style="font-size:16px"><?= ($i+1) ?>. <?= $title ?></div>
    <p class="body text-secondary mb-0" style="line-height:1.8"><?= $text ?></p>
  </div>
  <?php endforeach; ?>

  <div style="text-align:center;margin-top:40px">
    <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-secondary btn-md">Exercer vos droits</a>
  </div>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
