<?php
// prestataire/service_form.php — Ajouter / modifier un service
$pageTitle   = 'Service · Espace Prestataire · Homefix-Express';
$currentPage = 'prestataire';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_prestataire.php';

$editId  = (int)($_GET['id'] ?? 0);
$service = null;
$errors  = [];
$data    = ['titre'=>'','description'=>'','id_categorie'=>0,'prix'=>'','actif'=>1];

// En mode modification : charger le service existant
if ($editId) {
    $stEdit = $pdo->prepare('SELECT * FROM services WHERE id = ? AND id_prestataire = ?');
    $stEdit->execute([$editId, $prestId]);
    $service = $stEdit->fetch();
    if (!$service) {
        setFlash('error', 'Service introuvable.');
        redirect(BASE_URL . '/prestataire/services.php');
    }
    $data = $service;
}

// Catégories pour le select
$cats = $pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $data = [
        'titre'        => trim($_POST['titre']       ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'id_categorie' => (int)($_POST['id_categorie'] ?? 0),
        'prix'         => (float)($_POST['prix']      ?? 0),
        'actif'        => 1,
    ];

    if (mb_strlen($data['titre']) < 3)        $errors[] = 'Titre minimum 3 caractères.';
    if (mb_strlen($data['description']) < 20) $errors[] = 'Description minimum 20 caractères.';
    if ($data['prix'] <= 0)                   $errors[] = 'Prix doit être supérieur à 0.';
    if (!$data['id_categorie'])               $errors[] = 'Choisissez une catégorie.';

    $newImage = null;
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = BASE_PATH . '/uploads/services/';
        $newImage  = securizeUpload($_FILES['image'], ['image/jpeg','image/png','image/webp'], 2*1024*1024, $uploadDir);
        if (!$newImage) $errors[] = 'Image invalide (jpg/png/webp, max 2 Mo).';
    }

    if (empty($errors)) {
        if ($editId) {
            if ($newImage) {
                // Supprimer l'ancienne image
                if ($service['image']) @unlink(BASE_PATH . '/uploads/services/' . $service['image']);
                $imgVal = $newImage;
            } else {
                $imgVal = $service['image'];
            }
            $st = $pdo->prepare('UPDATE services SET titre=?,description=?,id_categorie=?,prix=?,image=?,actif=? WHERE id=? AND id_prestataire=?');
            $st->execute([$data['titre'],$data['description'],$data['id_categorie'],$data['prix'],$imgVal,$data['actif'],$editId,$prestId]);
            $successMsg = 'Service mis à jour avec succès.';
            // Recharger les données du service depuis la DB
            $stEdit = $pdo->prepare('SELECT * FROM services WHERE id = ? AND id_prestataire = ?');
            $stEdit->execute([$editId, $prestId]);
            $service = $stEdit->fetch();
            $data = $service;
        } else {
            $newId = null;
            $st = $pdo->prepare('INSERT INTO services (titre,description,id_categorie,prix,image,id_prestataire,actif) VALUES (?,?,?,?,?,?,1)');
            $st->execute([$data['titre'],$data['description'],$data['id_categorie'],$data['prix'],$newImage,$prestId]);
            $newId = (int)$pdo->lastInsertId();
            $successMsg = 'Service ajouté avec succès.';
            redirect(BASE_URL . '/prestataire/service_form.php?id=' . $newId);
        }
    }
}
?>

<div class="mb-24">
  <a href="<?= BASE_URL ?>/prestataire/services.php" class="flex items-center gap-6 caption mb-12" style="color:var(--fg-tertiary);text-decoration:none">
    <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour aux services
  </a>
  <h1 class="h2"><?= $editId ? 'Modifier le service' : 'Ajouter un service' ?></h1>
</div>

<?php if (!empty($successMsg)): ?>
<div style="background:#ECFDF5;border:1px solid #6EE7B7;border-radius:10px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px">
  <i data-lucide="check-circle" style="width:18px;height:18px;color:#059669;flex-shrink:0"></i>
  <span style="font-size:14px;color:#065F46;font-weight:600"><?= clean($successMsg) ?></span>
</div>
<?php endif; ?>

<?php if ($errors): ?>
<div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:14px 18px;margin-bottom:20px">
  <?php foreach($errors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:680px">
  <form method="post" enctype="multipart/form-data" class="flex flex-col gap-18" style="padding:28px">
    <?= csrfField() ?>

    <div class="field">
      <label>Titre du service *</label>
      <div class="input-wrap">
        <i data-lucide="briefcase" style="width:18px;height:18px"></i>
        <input type="text" name="titre" required placeholder="Ex: Plomberie urgence, Cours de mathématiques…" value="<?= clean($data['titre']) ?>">
      </div>
    </div>

    <div class="field">
      <label>Description * <span style="color:var(--fg-tertiary);font-weight:400">(min. 20 caractères)</span></label>
      <div class="input-wrap" style="align-items:flex-start">
        <textarea name="description" rows="4" required placeholder="Décrivez en détail ce que vous proposez…" style="resize:vertical"><?= clean($data['description']) ?></textarea>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div class="field">
        <label>Catégorie *</label>
        <div class="input-wrap">
          <i data-lucide="tag" style="width:18px;height:18px"></i>
          <select name="id_categorie" style="flex:1;border:0;outline:0;background:transparent;font-size:14px;color:var(--fg-primary)">
            <option value="">Choisir…</option>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (int)$data['id_categorie'] === (int)$c['id'] ? 'selected' : '' ?>><?= clean($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label>Prix (DT) *</label>
        <div class="input-wrap">
          <i data-lucide="coins" style="width:18px;height:18px"></i>
          <input type="number" name="prix" min="1" step="0.01" required placeholder="50" value="<?= clean((string)$data['prix']) ?>">
        </div>
      </div>
    </div>

    <div class="field">
      <label>Image (optionnel) <span style="color:var(--fg-tertiary);font-weight:400">jpg/png/webp · max 2 Mo</span></label>
      <?php $sImgEdit = getServiceImageUrl($data['image'] ?? null); ?>
      <?php if ($editId && $sImgEdit): ?>
      <div class="mb-8">
        <img src="<?= $sImgEdit ?>" alt="" style="max-height:80px;border-radius:8px">
      </div>
      <?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" style="font-size:13px">
    </div>

    <div class="flex gap-12 justify-end border-top" style="padding-top:18px">
      <a href="<?= BASE_URL ?>/prestataire/services.php" class="btn btn-secondary btn-md">Annuler</a>
      <button type="submit" class="btn btn-primary btn-md">
        <i data-lucide="save" style="width:15px;height:15px"></i>
        <?= $editId ? 'Enregistrer les modifications' : 'Ajouter le service' ?>
      </button>
    </div>
  </form>
</div>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
