<?php
$pageTitle   = 'Contactez-nous · Homefix-Express';
$currentPage = 'contact';
require_once 'config/db.php';
require_once 'includes/functions.php';

include 'includes/head.php';
include 'includes/nav.php';

$user = isLoggedIn() ? getCurrentUser() : null;
?>

<div style="background:var(--bg-app);min-height:100vh;padding:48px 0 96px">
  <div class="container" style="max-width:680px">

    <!-- En-tête -->
    <div class="mb-32" style="text-align:center">
      <div style="width:56px;height:56px;background:var(--blue-50);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
        <i data-lucide="mail" style="width:26px;height:26px;color:var(--blue-600)"></i>
      </div>
      <h1 class="h2 mb-8">Contactez-nous</h1>
      <p class="body" style="color:var(--fg-secondary);max-width:480px;margin:0 auto">
        Une question, un problème ou une suggestion ? Notre équipe vous répond dans les meilleurs délais.
      </p>
    </div>

    <!-- Alerte succès / erreur -->
    <div id="alertBox" style="display:none;border-radius:10px;padding:14px 18px;margin-bottom:20px;font-size:14px;font-weight:500"></div>

    <!-- Formulaire -->
    <div class="card card-p32">
      <form id="contactForm" novalidate>
        <input type="hidden" name="csrf" value="<?= generateToken() ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
          <div>
            <label class="fw-600" style="font-size:13px;display:block;margin-bottom:6px">Nom complet <span style="color:var(--danger-500)">*</span></label>
            <div class="input-wrap">
              <i data-lucide="user" style="width:16px;height:16px"></i>
              <input type="text" name="nom" id="nom" placeholder="Votre nom"
                     value="<?= $user ? clean($user['nom']) : '' ?>"
                     style="width:100%" required>
            </div>
          </div>
          <div>
            <label class="fw-600" style="font-size:13px;display:block;margin-bottom:6px">Adresse e-mail <span style="color:var(--danger-500)">*</span></label>
            <div class="input-wrap">
              <i data-lucide="at-sign" style="width:16px;height:16px"></i>
              <input type="email" name="email" id="email" placeholder="votre@email.com"
                     value="<?= $user ? clean($user['email']) : '' ?>"
                     style="width:100%" required>
            </div>
          </div>
        </div>

        <div style="margin-bottom:16px">
          <label class="fw-600" style="font-size:13px;display:block;margin-bottom:6px">Sujet <span style="color:var(--danger-500)">*</span></label>
          <div class="input-wrap">
            <i data-lucide="tag" style="width:16px;height:16px"></i>
            <select name="sujet" id="sujet" style="width:100%" required>
              <option value="">— Choisissez un sujet —</option>
              <option value="Problème technique">Problème technique</option>
              <option value="Question sur un prestataire">Question sur un prestataire</option>
              <option value="Signalement d'abus">Signalement d'abus</option>
              <option value="Demande de partenariat">Demande de partenariat</option>
              <option value="Facturation et paiement">Facturation et paiement</option>
              <option value="Autre">Autre</option>
            </select>
          </div>
        </div>

        <div style="margin-bottom:24px">
          <label class="fw-600" style="font-size:13px;display:block;margin-bottom:6px">Message <span style="color:var(--danger-500)">*</span></label>
          <textarea name="message" id="message" rows="6" required
                    placeholder="Décrivez votre demande en détail…"
                    style="width:100%;padding:12px 14px;border:1.5px solid var(--border-strong);border-radius:10px;font-size:14px;resize:vertical;font-family:inherit;line-height:1.6;outline:none;transition:border-color .15s"
                    onfocus="this.style.borderColor='var(--blue-500)'"
                    onblur="this.style.borderColor='var(--border-strong)'"></textarea>
          <div style="text-align:right;font-size:11px;color:var(--fg-tertiary);margin-top:4px">
            <span id="charCount">0</span> / 1000 caractères
          </div>
        </div>

        <button type="submit" id="submitBtn" class="btn btn-primary btn-full" style="height:46px;font-size:15px">
          <i data-lucide="send" style="width:16px;height:16px"></i>
          Envoyer le message
        </button>
      </form>
    </div>

    <!-- Infos contact -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:24px">
      <?php foreach ([
        ['mail',      'E-mail',     'support@homefix-express.tn'],
        ['phone',     'Téléphone',  '+216 71 000 000'],
        ['clock',     'Disponible', 'Lun – Ven, 8h – 18h'],
      ] as [$icon, $label, $val]): ?>
      <div class="card card-p20" style="text-align:center">
        <i data-lucide="<?= $icon ?>" style="width:22px;height:22px;color:var(--blue-500);margin:0 auto 8px;display:block"></i>
        <div class="caption uppercase mb-2" style="font-weight:600"><?= $label ?></div>
        <div class="body-sm fw-500"><?= $val ?></div>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<script>
(function () {
  const form    = document.getElementById('contactForm');
  const alert   = document.getElementById('alertBox');
  const btn     = document.getElementById('submitBtn');
  const msg     = document.getElementById('message');
  const counter = document.getElementById('charCount');

  msg.addEventListener('input', () => {
    counter.textContent = msg.value.length;
    counter.style.color = msg.value.length > 900 ? 'var(--danger-500)' : 'var(--fg-tertiary)';
  });

  function showAlert(type, text) {
    const styles = {
      success: 'background:#ECFDF5;color:#065F46;border:1px solid #10B981',
      error:   'background:#FEF2F2;color:#991B1B;border:1px solid #EF4444',
    };
    alert.style.cssText = styles[type] + ';display:block;border-radius:10px;padding:14px 18px;margin-bottom:20px;font-size:14px;font-weight:500';
    alert.innerHTML = text;
    alert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = new FormData(form);

    if (!data.get('nom').trim() || !data.get('email').trim() || !data.get('sujet') || !data.get('message').trim()) {
      showAlert('error', 'Veuillez remplir tous les champs obligatoires.');
      return;
    }
    if (data.get('message').trim().length < 10) {
      showAlert('error', 'Votre message doit comporter au moins 10 caractères.');
      return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader-2" style="width:16px;height:16px;animation:spin 1s linear infinite"></i> Envoi en cours…';
    lucide.createIcons();

    try {
      const res  = await fetch('<?= BASE_URL ?>/ajax/contact_send.php', { method: 'POST', body: data });
      const json = await res.json();
      if (json.success) {
        showAlert('success', '✔ Votre message a bien été envoyé. Notre équipe vous répondra dans les plus brefs délais.');
        form.reset();
        counter.textContent = '0';
      } else {
        showAlert('error', json.message || 'Une erreur est survenue. Veuillez réessayer.');
      }
    } catch {
      showAlert('error', 'Connexion impossible. Vérifiez votre connexion internet.');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i data-lucide="send" style="width:16px;height:16px"></i> Envoyer le message';
      lucide.createIcons();
    }
  });
})();
</script>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>

<?php include 'includes/footer.php'; ?>
