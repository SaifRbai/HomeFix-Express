<?php
// auth/register.php — Inscription
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/mailer.php';

if (isLoggedIn()) {
    match($_SESSION['role'] ?? '') {
        'admin'       => redirect(BASE_URL . '/admin/dashboard.php'),
        'prestataire' => redirect(BASE_URL . '/prestataire/dashboard.php'),
        default       => redirect(BASE_URL . '/client/dashboard.php'),
    };
}

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $data = [
        'nom'       => trim($_POST['nom']       ?? ''),
        'email'     => trim($_POST['email']     ?? ''),
        'password'  => $_POST['password']       ?? '',
        'confirm'   => $_POST['confirm']        ?? '',
        'role'      => $_POST['role']           ?? 'client',
        'telephone' => trim($_POST['telephone'] ?? ''),
        'type'      => $_POST['type']           ?? 'individu',
        'bio'       => trim($_POST['bio']       ?? ''),
        'localisation' => trim($_POST['localisation'] ?? ''),
        'tarif_base' => (float)($_POST['tarif_base'] ?? 0),
        'formation'  => trim($_POST['formation'] ?? ''),
        'id_service' => (int)($_POST['id_service'] ?? 0),
    ];

    if (mb_strlen($data['nom']) < 3)             $errors['nom']      = 'Nom minimum 3 caractères.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide.';
    if (mb_strlen($data['password']) < 8)        $errors['password'] = 'Mot de passe minimum 8 caractères.';
    if ($data['password'] !== $data['confirm'])  $errors['confirm']  = 'Les mots de passe ne correspondent pas.';
    if (!in_array($data['role'], ['client','prestataire'])) $errors['role'] = 'Rôle invalide.';

    if ($data['role'] === 'prestataire') {
        if (mb_strlen($data['bio']) < 20)        $errors['bio']      = 'Bio minimum 20 caractères.';
        if ($data['tarif_base'] <= 0)            $errors['tarif']    = 'Tarif doit être supérieur à 0.';
        if (empty($data['localisation']))        $errors['loc']      = 'Localisation requise.';
        if ($data['id_service'] <= 0)           $errors['service']  = 'Vous devez choisir un service principal.';
    }

    if (empty($errors)) {
        $pdo = getPDO();
        $st = $pdo->prepare('SELECT id FROM utilisateurs WHERE email=?');
        $st->execute([$data['email']]);
        if ($st->fetch()) {
            $errors['email'] = 'Cet email est déjà utilisé.';
        }
    }

    if (empty($errors)) {
        $pdo  = getPDO();
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);

        try {
            $pdo->beginTransaction();

            // 1. Créer l'entrée authentification
            $st = $pdo->prepare('INSERT INTO utilisateurs (email,mot_de_passe,role) VALUES (?,?,?)');
            $st->execute([$data['email'], $hash, $data['role']]);
            $userId = (int)$pdo->lastInsertId();

            // 2. Créer l'entrée profil selon le rôle
            if ($data['role'] === 'client') {
                $st = $pdo->prepare('INSERT INTO clients (id_utilisateur,nom,telephone) VALUES (?,?,?)');
                $st->execute([$userId, $data['nom'], $data['telephone'] ?: null]);
            } else {
                $st = $pdo->prepare('INSERT INTO prestataires (id_utilisateur,nom,telephone,adresse,id_service,type,bio,tarif_base,localisation,formation) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $st->execute([
                    $userId, $data['nom'], $data['telephone'] ?: null, 
                    null, // adresse par défaut
                    $data['id_service'], $data['type'], $data['bio'], 
                    $data['tarif_base'], $data['localisation'], $data['formation']
                ]);
            }

            $pdo->commit();
            // Email de bienvenue
            $html = "<p style='font-size:15px;line-height:1.7;color:#374151'>Bonjour <strong>" . htmlspecialchars($data['nom']) . "</strong>,</p>"
                  . "<p style='font-size:15px;line-height:1.7;color:#374151'>Votre compte Homefix-Express a été créé avec succès !</p>"
                  . ($data['role'] === 'prestataire' ? "<p style='font-size:15px;line-height:1.7;color:#374151'>Votre profil prestataire est en cours de <strong>validation</strong> par notre équipe. Vous serez notifié dès l'approbation.</p>" : '')
                  . "<p style='margin-top:24px'><a href='" . ((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http') . '://' . ($_SERVER['HTTP_HOST']??'localhost') . BASE_URL . "/auth/login.php' style='background:#2563EB;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px'>Se connecter</a></p>";
            sendMail($data['email'], 'Bienvenue sur Homefix-Express !', $html);
            setFlash('success', 'Compte créé avec succès ! Connectez-vous.');
            redirect(BASE_URL . '/auth/login.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Erreur lors de la création du compte. Réessayez.';
        }
    }
}

$pageTitle  = 'Inscription · Homefix-Express';
$pdo = getPDO();
$allServices = $pdo->query("SELECT s.id, s.titre, c.nom as cat_nom FROM services s JOIN categories c ON c.id = s.id_categorie ORDER BY c.nom, s.titre")->fetchAll();
include __DIR__ . '/../includes/head.php';
?>

<style>
.auth-page{min-height:100vh;display:flex}
.auth-left-reg{width:320px;flex-shrink:0;background:linear-gradient(145deg,#059669 0%,#047857 60%,#065F46 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px 40px;color:#fff;position:relative;overflow:hidden}
.auth-left-reg::before{content:'';position:absolute;top:-100px;right:-100px;width:300px;height:300px;background:rgba(255,255,255,.06);border-radius:50%}
.auth-right-reg{flex:1;display:flex;align-items:flex-start;justify-content:center;padding:40px;background:#fff;overflow-y:auto}
.auth-box-reg{width:100%;max-width:560px;padding:8px 0 40px}
.auth-input{width:100%;padding:13px 16px 13px 46px;border:1.5px solid #E2E8F0;border-radius:12px;font-size:14px;color:#0F172A;background:#F8FAFC;transition:.2s;outline:none;box-sizing:border-box}
.auth-input:focus{border-color:#059669;background:#fff;box-shadow:0 0 0 3px rgba(5,150,105,.1)}
.auth-input-wrap{position:relative}
.auth-input-wrap svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94A3B8;width:17px;height:17px}
.auth-input-wrap textarea{width:100%;padding:13px 16px;border:1.5px solid #E2E8F0;border-radius:12px;font-size:14px;color:#0F172A;background:#F8FAFC;resize:vertical;outline:none;box-sizing:border-box;min-height:90px}
.auth-input-wrap textarea:focus{border-color:#059669;background:#fff;box-shadow:0 0 0 3px rgba(5,150,105,.1)}
.auth-btn-green{width:100%;padding:15px;border-radius:12px;border:none;background:linear-gradient(135deg,#059669,#047857);color:#fff;font-size:16px;font-weight:700;cursor:pointer;transition:.2s}
.auth-btn-green:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(5,150,105,.35)}
.role-btn-modern{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:16px;background:#fff;border:2px solid #E2E8F0;border-radius:14px;cursor:pointer;transition:.2s;color:#64748B;font-family:inherit}
.role-btn-modern:hover{border-color:#6EE7B7;background:#F0FDF4}
.role-btn-modern.active{border-color:#059669;background:#F0FDF4;color:#065F46}
@media(max-width:768px){.auth-left-reg{display:none}.auth-right-reg{padding:24px}}
</style>

<div class="auth-page">
  <div class="auth-left-reg">
    <div style="position:relative;z-index:1;text-align:center">
      <img src="<?= BASE_URL ?>/assets/logo.svg" alt="Homefix" style="width:56px;margin-bottom:28px;filter:brightness(0) invert(1)">
      <h2 style="font-size:24px;font-weight:800;margin-bottom:12px;line-height:1.3">Rejoignez<br>Homefix-Express</h2>
      <p style="color:#A7F3D0;font-size:14px;line-height:1.7">Créez votre compte en quelques minutes et accédez aux meilleurs prestataires de Tunisie.</p>
      <div style="margin-top:36px;display:flex;flex-direction:column;gap:14px;text-align:left">
        <?php foreach([
          ['user-check','#34D399','Inscription gratuite et rapide'],
          ['shield','#6EE7B7','Vos données sont sécurisées'],
          ['star','#FDE68A','Accès aux prestataires vérifiés'],
        ] as [$icon,$color,$text]): ?>
        <div style="display:flex;align-items:center;gap:12px">
          <div style="width:36px;height:36px;border-radius:9px;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i data-lucide="<?= $icon ?>" style="width:18px;height:18px;color:<?= $color ?>"></i>
          </div>
          <span style="font-size:13px;color:#D1FAE5"><?= $text ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="auth-right-reg">
    <div class="auth-box-reg">
      <div style="margin-bottom:28px">
        <a href="<?= BASE_URL ?>/index.php" style="display:inline-flex;align-items:center;gap:6px;color:#64748B;font-size:13px;text-decoration:none;margin-bottom:24px">
          <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour à l'accueil
        </a>
        <h1 style="font-size:26px;font-weight:800;color:#0F172A;margin-bottom:6px">Créer un compte</h1>
        <p style="color:#64748B;font-size:14px">Remplissez le formulaire pour commencer</p>
      </div>

      <?php showFlash(); ?>

      <?php if ($errors): ?>
      <div style="background:#FEF2F2;border:1px solid #FCA5A5;border-radius:12px;padding:14px 16px;margin-bottom:20px">
        <?php foreach($errors as $e): ?>
        <div style="font-size:13px;color:#DC2626;font-weight:500">• <?= clean($e) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="post" id="regForm" style="display:flex;flex-direction:column;gap:18px">
        <?= csrfField() ?>

        <div>
          <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:10px">Je suis…</label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <button type="button" class="role-btn-modern <?= ($data['role']??'client')==='client'?'active':'' ?>" onclick="selectRole('client')" id="btn-role-client">
              <i data-lucide="user" style="width:20px;height:20px;margin-bottom:4px"></i>
              <span style="font-weight:700;font-size:14px">Client</span>
            </button>
            <button type="button" class="role-btn-modern <?= ($data['role']??'')==='prestataire'?'active':'' ?>" onclick="selectRole('prestataire')" id="btn-role-prest">
              <i data-lucide="briefcase" style="width:20px;height:20px;margin-bottom:4px"></i>
              <span style="font-weight:700;font-size:14px">Prestataire</span>
            </button>
          </div>
          <input type="hidden" name="role" id="roleInput" value="<?= clean($data['role']??'client') ?>">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Nom complet</label>
            <div class="auth-input-wrap">
              <i data-lucide="user"></i>
              <input class="auth-input" type="text" name="nom" placeholder="Sami Trabelsi" required value="<?= clean($data['nom']??'') ?>">
            </div>
          </div>
          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Téléphone</label>
            <div class="auth-input-wrap">
              <i data-lucide="phone"></i>
              <input class="auth-input" type="tel" name="telephone" placeholder="+216 …" value="<?= clean($data['telephone']??'') ?>">
            </div>
          </div>
        </div>

        <div>
          <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Adresse email</label>
          <div class="auth-input-wrap">
            <i data-lucide="mail"></i>
            <input class="auth-input" type="email" name="email" placeholder="votre@email.com" required value="<?= clean($data['email']??'') ?>">
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Mot de passe</label>
            <div class="auth-input-wrap">
              <i data-lucide="lock"></i>
              <input class="auth-input" type="password" name="password" placeholder="••••••••" required minlength="8">
            </div>
          </div>
          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Confirmer</label>
            <div class="auth-input-wrap">
              <i data-lucide="lock"></i>
              <input class="auth-input" type="password" name="confirm" placeholder="••••••••" required>
            </div>
          </div>
        </div>

        <!-- Champs prestataire -->
        <div id="prestFields" style="display:<?= ($data['role']??'client')==='prestataire'?'flex':'none' ?>;flex-direction:column;gap:16px;border-top:2px solid #F0FDF4;padding-top:20px">
          <div style="font-weight:700;font-size:13px;color:#065F46;text-transform:uppercase;letter-spacing:.05em">Détails professionnels</div>

          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Service principal</label>
            <div class="auth-input-wrap">
              <i data-lucide="wrench"></i>
              <select name="id_service" style="width:100%;padding:13px 16px 13px 46px;border:1.5px solid #E2E8F0;border-radius:12px;font-size:14px;background:#F8FAFC;outline:none;box-sizing:border-box;appearance:none">
                <option value="">Choisir votre service</option>
                <?php $currentCat=''; foreach($allServices as $s):
                  if($s['cat_nom']!==$currentCat){ if($currentCat!=='') echo '</optgroup>'; $currentCat=$s['cat_nom']; echo '<optgroup label="'.clean($currentCat).'">'; } ?>
                <option value="<?= $s['id'] ?>" <?= ($data['id_service']??0)==$s['id']?'selected':'' ?>><?= clean($s['titre']) ?></option>
                <?php endforeach; if($currentCat!=='') echo '</optgroup>'; ?>
              </select>
            </div>
            <?php if(isset($errors['service'])): ?><p style="font-size:12px;color:#DC2626;margin-top:4px"><?= $errors['service'] ?></p><?php endif; ?>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div>
              <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Type</label>
              <div style="display:flex;gap:20px;padding-top:4px">
                <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer">
                  <input type="radio" name="type" value="individu" <?= ($data['type']??'individu')==='individu'?'checked':'' ?> style="accent-color:#059669;width:16px;height:16px"> Individu
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer">
                  <input type="radio" name="type" value="agence" <?= ($data['type']??'')==='agence'?'checked':'' ?> style="accent-color:#059669;width:16px;height:16px"> Agence
                </label>
              </div>
            </div>
            <div>
              <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Tarif (DT/h)</label>
              <div class="auth-input-wrap">
                <i data-lucide="tag"></i>
                <input class="auth-input" type="number" name="tarif_base" placeholder="35" value="<?= clean((string)($data['tarif_base']??'')) ?>">
              </div>
            </div>
          </div>

          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Localisation</label>
            <div class="auth-input-wrap">
              <i data-lucide="map-pin"></i>
              <input class="auth-input" type="text" name="localisation" placeholder="Tunis" value="<?= clean($data['localisation']??'') ?>">
            </div>
          </div>

          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Formation / Diplôme</label>
            <div class="auth-input-wrap">
              <i data-lucide="graduation-cap"></i>
              <input class="auth-input" type="text" name="formation" placeholder="Ex: CAP Plomberie" value="<?= clean($data['formation']??'') ?>">
            </div>
          </div>

          <div>
            <label style="display:block;font-weight:600;font-size:13px;color:#374151;margin-bottom:7px">Biographie</label>
            <div class="auth-input-wrap">
              <textarea name="bio" placeholder="Décrivez votre expérience professionnelle…"><?= clean($data['bio']??'') ?></textarea>
            </div>
          </div>
        </div>

        <button type="submit" class="auth-btn-green" style="margin-top:8px">Créer mon compte</button>
      </form>

      <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid #F1F5F9">
        <p style="font-size:14px;color:#64748B">
          Déjà inscrit ? <a href="<?= BASE_URL ?>/auth/login.php" style="color:#059669;font-weight:700;text-decoration:none">Se connecter</a>
        </p>
      </div>
    </div>
  </div>
</div>
        

<script src="https://unpkg.com/lucide@latest"></script>
<script>
lucide.createIcons();
function selectRole(role) {
    document.getElementById('roleInput').value = role;
    document.getElementById('btn-role-client').classList.toggle('active', role === 'client');
    document.getElementById('btn-role-prest').classList.toggle('active', role === 'prestataire');
    document.getElementById('prestFields').style.display = role === 'prestataire' ? 'flex' : 'none';
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
