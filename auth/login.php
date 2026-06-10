<?php
// auth/login.php — Connexion utilisateur
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

if (isLoggedIn()) {
    match($_SESSION['role'] ?? '') {
        'admin'       => redirect(BASE_URL . '/admin/dashboard.php'),
        'prestataire' => redirect(BASE_URL . '/prestataire/dashboard.php'),
        default       => redirect(BASE_URL . '/client/dashboard.php'),
    };
}

$errors = [];

if (isset($_GET['error']) && $_GET['error'] === 'account_disabled') {
    $errors[] = 'Votre compte a été désactivé par un administrateur.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
        if (strlen($pass) < 1) $errors[] = 'Mot de passe requis.';

        if (empty($errors)) {
            $pdo = getPDO();
            // Récupérer les infos de base + le nom depuis la table spécifique
            $st  = $pdo->prepare('
                SELECT u.id, u.email, u.mot_de_passe, u.role, u.actif,
                       COALESCE(c.nom, p.nom, a.nom) as nom
                FROM utilisateurs u
                LEFT JOIN clients c ON c.id_utilisateur = u.id
                LEFT JOIN prestataires p ON p.id_utilisateur = u.id
                LEFT JOIN admins a ON a.id_utilisateur = u.id
                WHERE u.email=? LIMIT 1
            ');
            $st->execute([$email]);
            $u = $st->fetch();

            if (!$u || !password_verify($pass, $u['mot_de_passe'])) {
                $errors[] = 'Email ou mot de passe incorrect.';
            } elseif (!$u['actif']) {
                $errors[] = 'Ce compte a été désactivé. Contactez le support.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['user_cache']);
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['role']    = $u['role'];
                $_SESSION['nom']     = $u['nom'];
                $_SESSION['email']   = $u['email'];

                $redirect = $_POST['redirect'] ?? '';
                if ($redirect && str_starts_with($redirect, '/')) {
                    redirect($redirect);
                }

                match($u['role']) {
                    'admin'       => redirect(BASE_URL . '/admin/dashboard.php'),
                    'prestataire' => redirect(BASE_URL . '/prestataire/dashboard.php'),
                    default       => redirect(BASE_URL . '/client/dashboard.php'),
                };
            }
        }
}

$redirectParam = $_GET['redirect'] ?? '';
$pageTitle  = 'Connexion · Homefix-Express';
include __DIR__ . '/../includes/head.php';
?>

<style>
/* ── Reset body for full-page layout ── */
body { margin:0; background:#080d1a; }
.site-footer { display:none; }

/* ── Background scene ── */
.login-scene {
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:24px;
    position:relative;
    overflow:hidden;
    background:#080d1a;
}
.orb {
    position:absolute;
    border-radius:50%;
    filter:blur(80px);
    pointer-events:none;
    animation:drift 12s ease-in-out infinite;
}
.orb-1 {
    width:520px; height:520px;
    background:radial-gradient(circle, rgba(249,115,22,.30) 0%, transparent 70%);
    top:-140px; left:-160px;
    animation-delay:0s;
}
.orb-2 {
    width:400px; height:400px;
    background:radial-gradient(circle, rgba(139,92,246,.25) 0%, transparent 70%);
    bottom:-100px; right:-120px;
    animation-delay:4s;
}
.orb-3 {
    width:280px; height:280px;
    background:radial-gradient(circle, rgba(234,179,8,.18) 0%, transparent 70%);
    top:55%; left:55%;
    animation-delay:8s;
}
@keyframes drift {
    0%,100% { transform:translate(0,0) scale(1); }
    33%      { transform:translate(18px,-22px) scale(1.04); }
    66%      { transform:translate(-12px,16px) scale(.97); }
}

/* ── Grid layout ── */
.login-grid {
    position:relative; z-index:2;
    display:grid;
    grid-template-columns:1fr 480px;
    gap:0;
    width:100%;
    max-width:960px;
    min-height:580px;
    border-radius:24px;
    overflow:hidden;
    box-shadow:0 40px 100px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.06);
}

/* ── Left info panel ── */
.login-info {
    background:linear-gradient(150deg,#0f1a35 0%,#0d1529 50%,#100d22 100%);
    padding:56px 48px;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    border-right:1px solid rgba(255,255,255,.06);
}
.login-info-brand { display:flex; align-items:center; gap:14px; }
.login-info-brand img { width:44px; }
.login-info-brand-name {
    font-size:20px; font-weight:800; color:#fff;
    letter-spacing:-.02em; line-height:1;
}
.login-info-brand-sub { font-size:11px; color:#F97316; font-weight:600; letter-spacing:.08em; text-transform:uppercase; margin-top:3px; }

.login-info-headline {
    font-size:38px; font-weight:800; line-height:1.15;
    color:#fff; letter-spacing:-.03em; margin:0;
}
.login-info-headline span {
    background:linear-gradient(135deg,#F97316,#FBBF24);
    -webkit-background-clip:text; -webkit-text-fill-color:transparent;
}
.login-info-sub { color:#94a3b8; font-size:15px; line-height:1.7; margin-top:14px; max-width:300px; }

.login-features { display:flex; flex-direction:column; gap:14px; }
.login-feature {
    display:flex; align-items:center; gap:14px;
    padding:14px 16px;
    background:rgba(255,255,255,.04);
    border:1px solid rgba(255,255,255,.07);
    border-radius:14px;
    transition:.2s;
}
.login-feature:hover { background:rgba(255,255,255,.07); }
.login-feature-icon {
    width:38px; height:38px; border-radius:10px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
}
.login-feature-text { font-size:13px; color:#cbd5e1; font-weight:500; line-height:1.4; }
.login-feature-text strong { display:block; color:#f1f5f9; font-size:14px; font-weight:700; margin-bottom:2px; }

.login-stats { display:flex; gap:24px; }
.login-stat { text-align:center; }
.login-stat-val { font-size:22px; font-weight:800; color:#fff; line-height:1; }
.login-stat-val span { background:linear-gradient(135deg,#F97316,#FBBF24); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
.login-stat-lbl { font-size:11px; color:#64748b; margin-top:4px; font-weight:500; }

/* ── Right form panel ── */
.login-form-panel {
    background:rgba(12,18,36,.85);
    backdrop-filter:blur(24px);
    -webkit-backdrop-filter:blur(24px);
    padding:48px 44px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.login-back {
    display:inline-flex; align-items:center; gap:6px;
    color:#64748b; font-size:13px; text-decoration:none; font-weight:500;
    margin-bottom:36px; transition:.2s;
}
.login-back:hover { color:#F97316; }

.login-form-title { font-size:28px; font-weight:800; color:#f8fafc; letter-spacing:-.02em; margin:0 0 6px; }
.login-form-sub   { font-size:14px; color:#64748b; margin:0 0 32px; }

/* inputs */
.lf-field { margin-bottom:20px; }
.lf-label {
    display:flex; justify-content:space-between; align-items:center;
    font-size:12px; font-weight:700; color:#94a3b8;
    text-transform:uppercase; letter-spacing:.06em; margin-bottom:8px;
}
.lf-label a { color:#F97316; text-decoration:none; font-size:11px; font-weight:600; text-transform:none; letter-spacing:0; }
.lf-label a:hover { text-decoration:underline; }
.lf-wrap { position:relative; }
.lf-icon {
    position:absolute; left:14px; top:50%; transform:translateY(-50%);
    color:#475569; width:16px; height:16px; pointer-events:none;
}
.lf-input {
    width:100%; box-sizing:border-box;
    padding:13px 16px 13px 44px;
    background:rgba(255,255,255,.05);
    border:1.5px solid rgba(255,255,255,.09);
    border-radius:12px;
    color:#f1f5f9; font-size:14px;
    outline:none; transition:.2s;
}
.lf-input::placeholder { color:#475569; }
.lf-input:focus {
    border-color:#F97316;
    background:rgba(249,115,22,.06);
    box-shadow:0 0 0 3px rgba(249,115,22,.14);
}
.lf-eye {
    position:absolute; right:14px; top:50%; transform:translateY(-50%);
    background:none; border:none; cursor:pointer; color:#475569;
    padding:0; display:flex; align-items:center; transition:.2s;
}
.lf-eye:hover { color:#F97316; }

/* submit */
.lf-submit {
    width:100%; margin-top:8px;
    padding:15px;
    background:linear-gradient(135deg,#F97316,#EA580C);
    border:none; border-radius:12px;
    color:#fff; font-size:15px; font-weight:800;
    cursor:pointer; letter-spacing:.01em;
    box-shadow:0 4px 20px rgba(249,115,22,.35);
    transition:.22s; position:relative; overflow:hidden;
}
.lf-submit::after {
    content:''; position:absolute; inset:0;
    background:linear-gradient(135deg,rgba(255,255,255,.14),transparent);
    border-radius:inherit;
}
.lf-submit:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(249,115,22,.50); }
.lf-submit:active { transform:translateY(0); }

/* error banner */
.lf-error {
    background:rgba(220,38,38,.12);
    border:1px solid rgba(220,38,38,.30);
    border-radius:12px; padding:12px 16px; margin-bottom:20px;
}
.lf-error-item {
    display:flex; align-items:center; gap:8px;
    font-size:13px; color:#FCA5A5; font-weight:500;
}

/* divider + register link */
.lf-divider {
    display:flex; align-items:center; gap:12px; margin:28px 0 20px;
}
.lf-divider::before,.lf-divider::after {
    content:''; flex:1; height:1px; background:rgba(255,255,255,.08);
}
.lf-divider span { font-size:12px; color:#475569; white-space:nowrap; }

.lf-register {
    display:block; width:100%; box-sizing:border-box; padding:13px;
    background:rgba(255,255,255,.04); border:1.5px solid rgba(255,255,255,.09);
    border-radius:12px; color:#cbd5e1; font-size:14px; font-weight:600;
    text-decoration:none; text-align:center; transition:.2s;
}
.lf-register:hover { background:rgba(255,255,255,.08); border-color:rgba(255,255,255,.16); color:#fff; }

/* ── Responsive ── */
@media(max-width:820px) {
    .login-grid { grid-template-columns:1fr; max-width:460px; }
    .login-info  { display:none; }
    .login-form-panel { padding:40px 32px; }
    .login-scene { align-items:flex-start; padding:0; }
    .login-grid  { border-radius:0; min-height:100vh; }
}
</style>

<div class="login-scene">
  <!-- Ambient orbs -->
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>

  <div class="login-grid">

    <!-- ── Left info panel ── -->
    <div class="login-info">
      <div class="login-info-brand">
        <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Homefix">
        <div>
          <div class="login-info-brand-name">Homefix-Express</div>
          <div class="login-info-brand-sub">Services à domicile</div>
        </div>
      </div>

      <div>
        <h2 class="login-info-headline">
          Vos problèmes,<br><span>nos experts</span>.
        </h2>
        <p class="login-info-sub">Connectez-vous pour accéder à des centaines de prestataires vérifiés en Tunisie.</p>
      </div>

      <div class="login-features">
        <?php foreach ([
          ['#F97316','rgba(249,115,22,.15)','shield-check','Vérifiés & notés',         'Chaque prestataire est validé par notre équipe'],
          ['#A78BFA','rgba(139,92,246,.15)', 'zap',          'Réponse rapide',           'Connecté en moins de 15 minutes'],
          ['#34D399','rgba(52,211,153,.15)', 'star',         'Avis authentiques',        'Évaluations réelles de vrais clients'],
        ] as [$c,$bg,$ico,$title,$sub]): ?>
        <div class="login-feature">
          <div class="login-feature-icon" style="background:<?= $bg ?>">
            <i data-lucide="<?= $ico ?>" style="width:18px;height:18px;color:<?= $c ?>"></i>
          </div>
          <div class="login-feature-text">
            <strong><?= $title ?></strong><?= $sub ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="login-stats">
        <div class="login-stat">
          <div class="login-stat-val"><span>500+</span></div>
          <div class="login-stat-lbl">Prestataires</div>
        </div>
        <div class="login-stat">
          <div class="login-stat-val"><span>4.8★</span></div>
          <div class="login-stat-lbl">Note moyenne</div>
        </div>
        <div class="login-stat">
          <div class="login-stat-val"><span>12k+</span></div>
          <div class="login-stat-lbl">Clients satisfaits</div>
        </div>
      </div>
    </div>

    <!-- ── Right form panel ── -->
    <div class="login-form-panel">
      <a href="<?= BASE_URL ?>/index.php" class="login-back">
        <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour à l'accueil
      </a>

      <h1 class="login-form-title">Bon retour !</h1>
      <p class="login-form-sub">Connectez-vous à votre espace personnel</p>

      <?php showFlash(); ?>

      <?php if ($errors): ?>
      <div class="lf-error">
        <?php foreach($errors as $e): ?>
        <div class="lf-error-item">
          <i data-lucide="alert-circle" style="width:14px;height:14px;flex-shrink:0"></i>
          <?= clean($e) ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="redirect" value="<?= clean($redirectParam) ?>">

        <div class="lf-field">
          <div class="lf-label"><span>Adresse email</span></div>
          <div class="lf-wrap">
            <i data-lucide="mail" class="lf-icon"></i>
            <input class="lf-input" type="email" name="email" placeholder="votre@email.com" required value="<?= clean($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="lf-field">
          <div class="lf-label">
            <span>Mot de passe</span>
          </div>
          <div class="lf-wrap">
            <i data-lucide="lock" class="lf-icon"></i>
            <input class="lf-input" type="password" id="pw" name="password" placeholder="••••••••" required>
            <button type="button" class="lf-eye" onclick="togglePw()" aria-label="Voir le mot de passe">
              <i data-lucide="eye" id="pw-icon" style="width:16px;height:16px"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="lf-submit">Se connecter →</button>
      </form>

      <div class="lf-divider"><span>Nouveau sur Homefix ?</span></div>
      <a href="<?= BASE_URL ?>/auth/register.php" class="lf-register">
        Créer un compte gratuitement
      </a>
    </div>

  </div>
</div>

<script>
function togglePw() {
    const pw = document.getElementById('pw');
    const ic = document.getElementById('pw-icon');
    if (pw.type === 'password') {
        pw.type = 'text';
        ic.setAttribute('data-lucide', 'eye-off');
    } else {
        pw.type = 'password';
        ic.setAttribute('data-lucide', 'eye');
    }
    if (window.lucide) lucide.createIcons();
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
