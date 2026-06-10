<?php
// prestataire/profil.php — Modifier le profil prestataire
$pageTitle   = 'Mon profil · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

$errors     = [];
$pwErrors   = [];
$successMsg = '';
$pwSuccess  = '';

// Charger données actuelles
$stUser = $pdo->prepare('SELECT id, email FROM utilisateurs WHERE id = ?');
$stUser->execute([$userId]);
$user = $stUser->fetch();

$stPrest = $pdo->prepare('
    SELECT p.*, s.titre AS service_titre, c.nom AS cat_nom
    FROM prestataires p
    LEFT JOIN services s ON s.id = p.id_service
    LEFT JOIN categories c ON c.id = s.id_categorie
    WHERE p.id = ?
');
$stPrest->execute([$prestId]);
$prest = $stPrest->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? 'profil';

    if ($action === 'profil') {
        $nom          = trim($_POST['nom']          ?? '');
        $telephone    = trim($_POST['telephone']    ?? '');
        $adresse      = trim($_POST['adresse']      ?? '');
        $formation    = trim($_POST['formation']    ?? '');
        $bio          = trim($_POST['bio']          ?? '');
        $localisation = trim($_POST['localisation'] ?? '');
        $tarif_base   = (float)($_POST['tarif_base'] ?? 0);

        if (mb_strlen($nom) < 3)   $errors[] = 'Nom minimum 3 caractères.';
        if (mb_strlen($bio) < 20)  $errors[] = 'Bio minimum 20 caractères.';
        if ($tarif_base <= 0)      $errors[] = 'Tarif doit être supérieur à 0.';
        if (empty($localisation))  $errors[] = 'Localisation requise.';

        $newPhoto = null;
        if (!empty($_FILES['photo']['name'])) {
            $newPhoto = securizeUpload($_FILES['photo'], ['image/jpeg','image/png','image/webp'], 2*1024*1024, BASE_PATH . '/images/');
            if (!$newPhoto) $errors[] = 'Photo invalide (jpg/png/webp, max 2 Mo).';
        }

        if (empty($errors)) {
            if ($newPhoto && $prest['photo']) {
                @unlink(BASE_PATH . '/images/' . $prest['photo']);
            }
            $pdo->prepare('UPDATE prestataires SET nom=?, telephone=?, adresse=?, bio=?, localisation=?, tarif_base=?, formation=?'.($newPhoto?', photo=?':'').' WHERE id=?')
                ->execute($newPhoto
                    ? [$nom,$telephone,$adresse,$bio,$localisation,$tarif_base,$formation,$newPhoto,$prestId]
                    : [$nom,$telephone,$adresse,$bio,$localisation,$tarif_base,$formation,$prestId]);

            unset($_SESSION['user_cache']);
            $successMsg = 'Profil mis à jour avec succès.';

            // Recharger les données fraîches
            $stPrest->execute([$prestId]);
            $prest = $stPrest->fetch();
        }

    } elseif ($action === 'password') {
        $old     = $_POST['old_password']     ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $hash = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
        $hash->execute([$userId]);
        $hash = $hash->fetchColumn();

        if (!password_verify($old, $hash))   $pwErrors[] = 'Ancien mot de passe incorrect.';
        if (mb_strlen($new) < 8)             $pwErrors[] = 'Nouveau mot de passe minimum 8 caractères.';
        if ($new !== $confirm)               $pwErrors[] = 'Les mots de passe ne correspondent pas.';

        if (empty($pwErrors)) {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe=? WHERE id=?')
                ->execute([password_hash($new, PASSWORD_BCRYPT), $userId]);
            $pwSuccess = 'Mot de passe modifié avec succès.';
        }
    }
}

$photoUrl = getPhotoUrl($prest['photo'] ?? null);
[$bg,$fg] = avatarColor($prest['nom'] ?? '');
?>

<div class="mb-24">
  <span class="eyebrow">MON PROFIL</span>
  <h1 class="h2 mt-6">Paramètres du compte</h1>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:900px">

  <!-- ── Infos profil ── -->
  <div class="card" style="padding:28px">
    <div class="h4 mb-20">Informations générales</div>

    <?php if ($successMsg): ?>
    <div style="background:#ECFDF5;border:1px solid #6EE7B7;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px">
      <i data-lucide="check-circle" style="width:16px;height:16px;color:#059669;flex-shrink:0"></i>
      <span style="font-size:13px;color:#065F46;font-weight:600"><?= clean($successMsg) ?></span>
    </div>
    <?php endif; ?>

    <?php if ($errors): ?>
    <div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:16px">
      <?php foreach($errors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="flex flex-col gap-14">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="profil">

      <!-- Avatar cliquable -->
      <div class="flex items-center gap-14 mb-4">
        <div style="position:relative;flex-shrink:0">
          <?php if ($photoUrl): ?>
            <img id="photoPreview" src="<?= $photoUrl ?>" alt="" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--blue-200);display:block">
          <?php else: ?>
            <div id="photoPreview" class="avatar" style="width:72px;height:72px;font-size:24px;background:<?= $bg ?>;color:<?= $fg ?>"><?= initials($prest['nom'] ?? '') ?></div>
          <?php endif; ?>
          <label style="position:absolute;bottom:0;right:0;width:24px;height:24px;border-radius:50%;background:var(--blue-600);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.2)">
            <i data-lucide="camera" style="width:12px;height:12px"></i>
            <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" style="display:none">
          </label>
        </div>
        <div>
          <div class="fw-600 text-primary mb-2"><?= clean($prest['nom'] ?? '') ?></div>
          <div class="caption" style="color:var(--fg-tertiary)">JPG, PNG ou WEBP · Max 2 Mo</div>
        </div>
      </div>

      <div class="field">
        <label>Nom complet</label>
        <div class="input-wrap">
          <i data-lucide="user" style="width:18px;height:18px"></i>
          <input type="text" name="nom" required value="<?= clean($prest['nom'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label>Téléphone</label>
        <div class="input-wrap">
          <i data-lucide="phone" style="width:18px;height:18px"></i>
          <input type="tel" name="telephone" value="<?= clean($prest['telephone'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label>Adresse</label>
        <div class="input-wrap">
          <i data-lucide="map-pin" style="width:18px;height:18px"></i>
          <input type="text" name="adresse" value="<?= clean($prest['adresse'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label>Formation / Diplôme</label>
        <div class="input-wrap">
          <i data-lucide="graduation-cap" style="width:18px;height:18px"></i>
          <input type="text" name="formation" placeholder="Ex: Plombier certifié CAP, 15 ans d'expérience" value="<?= clean($prest['formation'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label>Service principal <span style="color:var(--fg-tertiary);font-weight:400">(non modifiable)</span></label>
        <div class="input-wrap" style="background:var(--bg-subtle)">
          <i data-lucide="wrench" style="width:18px;height:18px;color:var(--fg-tertiary)"></i>
          <input type="text" disabled value="<?= clean(($prest['cat_nom'] ?? '') . ' — ' . ($prest['service_titre'] ?? 'Aucun')) ?>" style="color:var(--fg-secondary);cursor:not-allowed">
        </div>
      </div>
      <div class="field">
        <label>Bio <span style="color:var(--fg-tertiary);font-weight:400">(min. 20 car.)</span></label>
        <div class="input-wrap" style="align-items:flex-start">
          <textarea name="bio" rows="3" required><?= clean($prest['bio'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="field">
        <label>Localisation</label>
        <div class="input-wrap">
          <i data-lucide="map-pin" style="width:18px;height:18px"></i>
          <input type="text" name="localisation" required value="<?= clean($prest['localisation'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label>Tarif de base (DT/h)</label>
        <div class="input-wrap">
          <i data-lucide="tag" style="width:18px;height:18px"></i>
          <input type="number" name="tarif_base" min="1" step="0.01" required value="<?= clean((string)$prest['tarif_base']) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-md">
        <i data-lucide="save" style="width:15px;height:15px"></i> Enregistrer les modifications
      </button>
    </form>
  </div>

  <!-- ── Mot de passe ── -->
  <div class="card" style="padding:28px">
    <div class="h4 mb-20">Changer le mot de passe</div>

    <?php if ($pwSuccess): ?>
    <div style="background:#ECFDF5;border:1px solid #6EE7B7;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px">
      <i data-lucide="check-circle" style="width:16px;height:16px;color:#059669;flex-shrink:0"></i>
      <span style="font-size:13px;color:#065F46;font-weight:600"><?= clean($pwSuccess) ?></span>
    </div>
    <?php endif; ?>

    <?php if ($pwErrors): ?>
    <div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:16px">
      <?php foreach($pwErrors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="post" class="flex flex-col gap-14">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="password">
      <div class="field">
        <label>Ancien mot de passe</label>
        <div class="input-wrap">
          <i data-lucide="lock" style="width:18px;height:18px"></i>
          <input type="password" name="old_password" required placeholder="••••••••">
        </div>
      </div>
      <div class="field">
        <label>Nouveau mot de passe</label>
        <div class="input-wrap">
          <i data-lucide="lock" style="width:18px;height:18px"></i>
          <input type="password" name="new_password" required minlength="8" placeholder="••••••••">
        </div>
      </div>
      <div class="field">
        <label>Confirmer</label>
        <div class="input-wrap">
          <i data-lucide="lock" style="width:18px;height:18px"></i>
          <input type="password" name="confirm_password" required placeholder="••••••••">
        </div>
      </div>
      <button type="submit" class="btn btn-secondary btn-md">
        <i data-lucide="key" style="width:15px;height:15px"></i> Modifier le mot de passe
      </button>
    </form>
  </div>

</div>

<script>
document.getElementById('photoInput').addEventListener('change', function() {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const preview = document.getElementById('photoPreview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.id = 'photoPreview';
                img.style.cssText = 'width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--blue-200);display:block';
                img.src = e.target.result;
                preview.replaceWith(img);
            }
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
