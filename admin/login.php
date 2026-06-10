<?php
// admin/login.php — Connexion administration
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    if (!rateLimit('admin_login_' . ($_SERVER['REMOTE_ADDR'] ?? '0'), 5, 900)) {
        $errors[] = 'Trop de tentatives. Réessayez dans 15 minutes.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (empty($errors)) {
            $pdo = getPDO();
            $st  = $pdo->prepare('
                SELECT u.id, a.nom, u.email, u.mot_de_passe, u.role, u.actif
                FROM utilisateurs u
                JOIN admins a ON a.id_utilisateur = u.id
                WHERE u.email = ? AND u.role = "admin"
                LIMIT 1
            ');
            $st->execute([$email]);
            $u = $st->fetch();

            if (!$u || !password_verify($pass, $u['mot_de_passe'])) {
                $errors[] = 'Accès réservé aux administrateurs.';
            } elseif (!$u['actif']) {
                $errors[] = 'Ce compte administrateur est désactivé.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['user_cache']);
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['role']    = $u['role'];
                $_SESSION['nom']     = $u['nom'];
                $_SESSION['email']   = $u['email'];

                redirect(BASE_URL . '/admin/dashboard.php');
            }
        }
    }
}

$pageTitle = 'Administration · Connexion';
include __DIR__ . '/../includes/head.php';
?>

<style>
.auth-page { min-height:100vh; display:flex; }
.auth-left {
    flex:1; background:linear-gradient(145deg,#0F172A 0%,#1E293B 60%,#0F172A 100%);
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    padding:60px; color:#fff; position:relative; overflow:hidden;
}
.auth-left::before {
    content:''; position:absolute; top:-120px; right:-120px;
    width:400px; height:400px; background:rgba(59,130,246,.08); border-radius:50%;
}
.auth-left::after {
    content:''; position:absolute; bottom:-80px; left:-80px;
    width:300px; height:300px; background:rgba(59,130,246,.05); border-radius:50%;
}
.auth-right {
    width:520px; flex-shrink:0; display:flex; align-items:center;
    justify-content:center; padding:40px; background:#fff;
}
.auth-box { width:100%; max-width:420px; }
.auth-input {
    width:100%; padding:14px 16px 14px 46px;
    border:1.5px solid #E2E8F0; border-radius:12px;
    font-size:15px; color:#0F172A; background:#F8FAFC;
    transition:.2s; outline:none; box-sizing:border-box;
}
.auth-input:focus { border-color:#3B82F6; background:#fff; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
.auth-input-wrap { position:relative; }
.auth-input-wrap svg { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94A3B8; width:18px; height:18px; }
.auth-btn {
    width:100%; padding:15px; border-radius:12px; border:none;
    background:linear-gradient(135deg,#1D4ED8,#1E40AF);
    color:#fff; font-size:16px; font-weight:700; cursor:pointer;
    transition:.2s;
}
.auth-btn:hover { transform:translateY(-1px); box-shadow:0 8px 24px rgba(29,78,216,.35); }
@media(max-width:768px){
    .auth-left{display:none;}
    .auth-right{width:100%;}
}
</style>

<div class="auth-page">
  <!-- Left decorative panel -->
  <div class="auth-left">
    <div style="position:relative;z-index:1;text-align:center">
      <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Homefix Admin" style="width:64px;margin-bottom:32px;filter:brightness(0) invert(1)">
      <h2 style="font-size:30px;font-weight:800;margin-bottom:16px;line-height:1.2">Espace<br>Administration</h2>
      <p style="color:#94A3B8;font-size:15px;line-height:1.7;max-width:320px">Gérez la plateforme Homefix-Express depuis votre tableau de bord sécurisé.</p>
      <div style="margin-top:48px;display:flex;flex-direction:column;gap:16px;text-align:left">
        <?php foreach([
          ['users','#60A5FA','Gestion des utilisateurs'],
          ['shield-check','#34D399','Validation des prestataires'],
          ['bar-chart-2','#FBBF24','Statistiques en temps réel'],
        ] as [$icon,$color,$text]): ?>
        <div style="display:flex;align-items:center;gap:14px">
          <div style="width:40px;height:40px;border-radius:10px;background:rgba(255,255,255,.07);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i data-lucide="<?= $icon ?>" style="width:20px;height:20px;color:<?= $color ?>"></i>
          </div>
          <span style="font-size:14px;color:#CBD5E1"><?= $text ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Right form panel -->
  <div class="auth-right">
    <div class="auth-box">
      <div style="margin-bottom:36px">
        <a href="<?= BASE_URL ?>/index.php" style="display:inline-flex;align-items:center;gap:6px;color:#64748B;font-size:13px;text-decoration:none;margin-bottom:28px">
          <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour au site
        </a>
        <div style="display:inline-flex;align-items:center;gap:8px;background:#EFF6FF;color:#1D4ED8;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;margin-bottom:16px">
          <i data-lucide="shield" style="width:14px;height:14px"></i> ACCÈS RESTREINT
        </div>
        <h1 style="font-size:28px;font-weight:800;color:#0F172A;margin-bottom:8px">Connexion Admin</h1>
        <p style="color:#64748B;font-size:15px">Réservé aux administrateurs de la plateforme</p>
      </div>

      <?php if ($errors): ?>
      <div style="background:#FEF2F2;border:1px solid #FCA5A5;border-radius:12px;padding:14px 16px;margin-bottom:24px">
        <?php foreach($errors as $e): ?>
        <div style="font-size:13px;color:#DC2626;font-weight:500;display:flex;align-items:center;gap:8px">
          <i data-lucide="alert-circle" style="width:14px;height:14px;flex-shrink:0"></i> <?= clean($e) ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="post" style="display:flex;flex-direction:column;gap:20px">
        <?= csrfField() ?>

        <div>
          <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:8px">Email Administrateur</label>
          <div class="auth-input-wrap">
            <i data-lucide="shield-check"></i>
            <input class="auth-input" type="email" name="email" placeholder="admin@homefix.tn" required value="<?= clean($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div>
          <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:8px">Mot de passe</label>
          <div class="auth-input-wrap">
            <i data-lucide="lock"></i>
            <input class="auth-input" type="password" name="password" placeholder="••••••••" required>
          </div>
        </div>

        <button type="submit" class="auth-btn" style="margin-top:8px">
          Connexion sécurisée
        </button>
      </form>
    </div>
  </div>
</div>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
