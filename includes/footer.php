<?php $base = $base ?? '/HomeFix-Express'; ?>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="flex items-center gap-10">
          <img src="<?= $base ?>/assets/logo.svg" width="36" alt="">
          <span style="font-family:var(--font-display);font-weight:800;font-size:20px;color:#fff;letter-spacing:-.02em">Homefix-Express</span>
        </div>
        <p>La plateforme qui vous met en relation avec des prestataires vérifiés près de chez vous.</p>
      </div>
      <div>
        <div class="footer-col-title">Homefix-Express</div>
        <ul class="footer-col">
          <li><a href="<?= $base ?>/pages/a-propos.php">À propos</a></li>
          <li><a href="<?= $base ?>/pages/contact.php">Contact</a></li>
          <li><a href="<?= $base ?>/auth/register.php">S'inscrire</a></li>
          <li><a href="<?= $base ?>/auth/login.php">Connexion</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-col-title">Prestataires</div>
        <ul class="footer-col">
          <li><a href="<?= $base ?>/auth/register.php">Devenir prestataire</a></li>
          <li><a href="<?= $base ?>/pages/contact.php">Centre d'aide</a></li>
          <li><a href="<?= $base ?>/pages/cgu.php">CGU</a></li>
          <li><a href="<?= $base ?>/pages/confidentialite.php">Confidentialité</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-col-title">Catégories</div>
        <ul class="footer-col">
          <li><a href="<?= $base ?>/recherche.php?cat=1">Plomberie</a></li>
          <li><a href="<?= $base ?>/recherche.php?cat=2">Électricité</a></li>
          <li><a href="<?= $base ?>/recherche.php?cat=4">Médecin</a></li>
          <li><a href="<?= $base ?>/recherche.php?cat=5">Mécanicien</a></li>
          <li><a href="<?= $base ?>/recherche.php?cat=6">Ménage</a></li>
          <li><a href="<?= $base ?>/recherche.php?cat=3">Peinture</a></li>
        </ul>
      </div>
      <div>
        <div class="footer-col-title">Légal</div>
        <ul class="footer-col">
          <li><a href="<?= $base ?>/pages/cgu.php">CGU</a></li>
          <li><a href="<?= $base ?>/pages/confidentialite.php">Confidentialité</a></li>
          <li><a href="<?= $base ?>/pages/contact.php">Contact</a></li>
          <li><a href="<?= $base ?>/pages/a-propos.php">Mentions légales</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 Homefix-Express · Tous droits réservés</span>
      <div class="footer-socials">
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
        <a href="#"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a>
      </div>
    </div>
  </div>
</footer>
<script src="<?= $base ?>/assets/js/app.js"></script>
<script>if(window.lucide) lucide.createIcons({attrs:{'stroke-width':1.75}});</script>
</body>
</html>
