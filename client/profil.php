<?php
// client/profil.php — Modification du profil client
$pageTitle   = 'Mon Profil · Homefix-Express';
$currentPage = 'profil';

require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/security.php';

requireRole('client');

$pdo = getPDO();
$user = getCurrentUser();
$errors = [];
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profil') {
        $nom       = trim($_POST['nom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse   = trim($_POST['adresse'] ?? '');
        
        if (mb_strlen($nom) < 3) {
            $errors['profil'] = "Le nom doit comporter au moins 3 caractères.";
        } else {
            // Gestion de la photo
            $photoName = $user['photo'];
            if (!empty($_FILES['photo']['name'])) {
                $uploaded = securizeUpload(
                    $_FILES['photo'],
                    ['image/jpeg', 'image/png', 'image/webp'],
                    2 * 1024 * 1024,
                    '../images/'
                );

                if ($uploaded) {
                    if ($user['photo'] && file_exists('../images/' . $user['photo'])) {
                        unlink('../images/' . $user['photo']);
                    }
                    $photoName = $uploaded;
                } else {
                    $errors['profil'] = "Erreur lors de l'upload de l'image (max 2Mo, JPG/PNG/WEBP).";
                }
            }

            if (empty($errors)) {
                $st = $pdo->prepare("UPDATE clients SET nom = ?, telephone = ?, adresse = ?, photo = ? WHERE id = ?");
                $st->execute([$nom, $telephone, $adresse, $photoName, $user['id']]);
                
                unset($_SESSION['user_cache']);
                setFlash('success', "Profil mis à jour avec succès.");
                redirect(BASE_URL . '/client/profil.php');
            }
        }
    } 
    elseif ($action === 'password') {
        $old_password     = $_POST['old_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Récupérer le hash actuel
        $st = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
        $st->execute([$user['id_utilisateur']]);
        $currentHash = $st->fetchColumn();

        if (!password_verify($old_password, $currentHash)) {
            $errors['password'] = "L'ancien mot de passe est incorrect.";
        } elseif (mb_strlen($new_password) < 8) {
            $errors['password'] = "Le nouveau mot de passe doit faire au moins 8 caractères.";
        } elseif ($new_password !== $confirm_password) {
            $errors['password'] = "Les deux mots de passe ne correspondent pas.";
        } else {
            $newHash = password_hash($new_password, PASSWORD_DEFAULT);
            $st = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
            $st->execute([$newHash, $user['id_utilisateur']]);
            
            setFlash('success', "Mot de passe modifié avec succès.");
            redirect(BASE_URL . '/client/profil.php');
        }
    }
}

include '../includes/head.php';
include '../includes/nav.php';
?>

<div style="background:var(--bg-app);min-height:calc(100vh - 70px)">
    <div class="container" style="padding-top:40px;padding-bottom:80px;max-width:860px">
        
        <div class="mb-32">
            <div class="caption uppercase text-brand fw-700 mb-8" style="letter-spacing:1px">Mon Profil</div>
            <h2 class="h2">Paramètres du compte</h2>
            <?php showFlash(); ?>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
            
            <!-- Informations générales -->
            <div class="card card-p28">
                <h3 class="h5 mb-24">Informations générales</h3>
                
                <form action="" method="POST" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profil">

                    <div class="flex items-center gap-16 mb-24">
                        <?php [$bg,$fg] = avatarColor($user['nom']); ?>
                        <?php $photoUrl = getPhotoUrl($user['photo'] ?? null); ?>
                        <div style="position:relative;flex-shrink:0">
                            <?php if ($photoUrl): ?>
                                <img id="photoPreview" src="<?= $photoUrl ?>" alt="" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--blue-200);display:block">
                            <?php else: ?>
                                <div id="photoPreview" class="avatar" style="width:80px;height:80px;font-size:28px;background:<?= $bg ?>;color:<?= $fg ?>"><?= initials($user['nom']) ?></div>
                            <?php endif; ?>
                            <label style="position:absolute;bottom:0;right:0;width:26px;height:26px;border-radius:50%;background:var(--blue-600);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.2)">
                                <i data-lucide="camera" style="width:13px;height:13px"></i>
                                <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" style="display:none">
                            </label>
                        </div>
                        <div class="flex-1">
                            <div class="fw-600 text-primary mb-4"><?= clean($user['nom']) ?></div>
                            <div class="caption">Cliquez sur l'icône appareil photo pour changer</div>
                            <div class="caption mt-2" style="color:var(--fg-tertiary)">JPG, PNG ou WEBP · Max 2 Mo</div>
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
                                    img.style = 'width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--blue-200);display:block';
                                    img.src = e.target.result;
                                    preview.replaceWith(img);
                                }
                            };
                            reader.readAsDataURL(this.files[0]);
                        }
                    });
                    </script>

                    <div class="field mb-20">
                        <label class="label">Nom complet</label>
                        <div class="input-wrap">
                            <input type="text" name="nom" value="<?= clean($user['nom']) ?>" required minlength="3">
                        </div>
                    </div>

                    <div class="field mb-20">
                        <label class="label">Téléphone</label>
                        <div class="input-wrap">
                            <input type="tel" name="telephone" value="<?= clean($user['telephone'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="field mb-24">
                        <label class="label">Adresse</label>
                        <div class="input-wrap">
                            <input type="text" name="adresse" value="<?= clean($user['adresse'] ?? '') ?>">
                        </div>
                    </div>

                    <?php if (isset($errors['profil'])): ?>
                        <p class="caption text-error mb-16"><?= $errors['profil'] ?></p>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-md btn-full">Enregistrer les modifications</button>
                </form>
            </div>

            <!-- Mot de passe -->
            <div class="card card-p28">
                <h3 class="h5 mb-24">Changer le mot de passe</h3>

                <form action="" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="password">

                    <div class="field mb-20">
                        <label class="label">Ancien mot de passe</label>
                        <div class="input-wrap">
                            <input type="password" name="old_password" required>
                        </div>
                    </div>

                    <div class="field mb-20">
                        <label class="label">Nouveau mot de passe</label>
                        <div class="input-wrap">
                            <input type="password" name="new_password" required minlength="8">
                        </div>
                        <div class="caption mt-4">8 caractères minimum</div>
                    </div>

                    <div class="field mb-24">
                        <label class="label">Confirmer le nouveau mot de passe</label>
                        <div class="input-wrap">
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>

                    <?php if (isset($errors['password'])): ?>
                        <p class="caption text-error mb-16"><?= $errors['password'] ?></p>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-secondary btn-md btn-full">Mettre à jour le mot de passe</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
