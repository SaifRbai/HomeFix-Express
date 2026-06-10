<?php
// admin/categories.php — Gestion des catégories
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || ($_SESSION['role'] ?? '') !== 'admin') {
    redirect(BASE_URL . '/admin/login.php');
}
$pdo = getPDO();

$errors = [];

// ── POST : ajout, modification ou suppression ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $catId   = (int)($_POST['cat_id'] ?? 0);
        $nom     = trim($_POST['nom']     ?? '');
        $icone   = trim($_POST['icone']   ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $couleur = $_POST['couleur'] ?? '#2563EB';

        if (mb_strlen($nom) < 2) $errors[] = 'Nom minimum 2 caractères.';

        if (empty($errors)) {
            if ($catId) {
                $pdo->prepare('UPDATE categories SET nom=?,icone=?,description=?,couleur=? WHERE id=?')
                    ->execute([$nom,$icone,$desc,$couleur,$catId]);
                setFlash('success','Catégorie mise à jour.');
            } else {
                $pdo->prepare('INSERT INTO categories (nom,icone,description,couleur) VALUES (?,?,?,?)')
                    ->execute([$nom,$icone,$desc,$couleur]);
                setFlash('success','Catégorie ajoutée.');
            }
            redirect(BASE_URL . '/admin/categories.php');
        }

    } elseif ($action === 'delete') {
        $catId = (int)($_POST['cat_id'] ?? 0);
        $stCheck = $pdo->prepare('SELECT COUNT(*) FROM services WHERE id_categorie = ?');
        $stCheck->execute([$catId]);
        if ((int)$stCheck->fetchColumn() > 0) {
            setFlash('error', 'Impossible de supprimer : des services utilisent cette catégorie.');
        } else {
            $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$catId]);
            setFlash('success','Catégorie supprimée.');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}

// ── Lecture pour affichage ──────────────────────────────────────────────────
$cats = $pdo->query("
    SELECT c.*, COUNT(s.id) AS nb_services
    FROM categories c LEFT JOIN services s ON s.id_categorie = c.id
    GROUP BY c.id ORDER BY c.nom
")->fetchAll();

// ── HTML ─────────────────────────────────────────────────────────────────────
$pageTitle   = 'Catégories · Administration · Homefix-Express';
$currentPage = 'admin';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/nav.php';
include __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="mb-24">
  <span class="eyebrow">ADMINISTRATION</span>
  <h1 class="h2 mt-6">Catégories</h1>
</div>

<?php showFlash(); ?>

<?php if ($errors): ?>
<div style="background:#FEF2F2;border:1px solid #EF4444;border-radius:10px;padding:12px 16px;margin-bottom:16px">
  <?php foreach($errors as $e): ?><div style="font-size:13px;color:#991B1B">• <?= clean($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Données des catégories encodées pour JS -->
<script>
const CAT_DATA = <?= json_encode(array_column($cats, null, 'id'), JSON_HEX_TAG) ?>;
</script>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px">

  <!-- Liste -->
  <div class="card" style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px">
      <thead><tr style="background:var(--bg-subtle)">
        <?php foreach(['Nom','Icône','Couleur','Services','Actions'] as $h): ?>
        <th style="padding:10px 16px;text-align:left;font-size:12px;font-weight:600;color:var(--fg-secondary);text-transform:uppercase"><?= $h ?></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
      <tr style="border-top:1px solid var(--border-subtle)" id="cat-row-<?= $c['id'] ?>">
        <td style="padding:12px 16px;font-weight:600"><?= clean($c['nom']) ?></td>
        <td style="padding:12px 16px"><?= clean($c['icone'] ?? '—') ?></td>
        <td style="padding:12px 16px">
          <div style="display:inline-flex;align-items:center;gap:8px">
            <div style="width:20px;height:20px;border-radius:4px;background:<?= clean($c['couleur'] ?? '#2563EB') ?>"></div>
            <span class="caption"><?= clean($c['couleur'] ?? '') ?></span>
          </div>
        </td>
        <td style="padding:12px 16px"><?= $c['nb_services'] ?></td>
        <td style="padding:12px 16px">
          <div class="flex gap-6">
            <button onclick="openEdit(<?= $c['id'] ?>)" class="btn btn-secondary btn-sm">
              <i data-lucide="edit-2" style="width:13px;height:13px"></i> Modifier
            </button>
            <form method="post" style="display:inline" onsubmit="return confirm('Supprimer cette catégorie ?')">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
              <button type="submit" class="btn btn-sm" style="border-color:var(--error-500);color:var(--error-500)"
                <?= $c['nb_services']>0 ? 'title="Des services utilisent cette catégorie"' : '' ?>>
                <i data-lucide="trash-2" style="width:13px;height:13px"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Formulaire ajout / modif -->
  <div id="formPanel" class="card" style="padding:24px;align-self:start;position:sticky;top:24px">
    <div class="flex items-center justify-between mb-16">
      <div id="formTitle" class="h4">Ajouter une catégorie</div>
      <button id="cancelBtn" onclick="resetForm()" style="display:none;background:none;border:none;cursor:pointer;color:var(--fg-tertiary)">
        <i data-lucide="x" style="width:18px;height:18px"></i>
      </button>
    </div>
    <form method="post" id="catForm" class="flex flex-col gap-14">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="cat_id" id="catId" value="0">
      <div class="field">
        <label>Nom *</label>
        <div class="input-wrap">
          <input type="text" name="nom" id="fNom" required placeholder="Ex: Plomberie">
        </div>
      </div>
      <div class="field">
        <label>Icône (emoji ou nom lucide)</label>
        <div class="input-wrap">
          <input type="text" name="icone" id="fIcone" placeholder="wrench">
        </div>
      </div>
      <div class="field">
        <label>Description</label>
        <div class="input-wrap" style="align-items:flex-start">
          <textarea name="description" id="fDesc" rows="2" placeholder="Description courte…"></textarea>
        </div>
      </div>
      <div class="field">
        <label>Couleur</label>
        <div class="input-wrap" style="gap:12px">
          <input type="color" name="couleur" id="fCouleur" value="#2563EB"
                 style="width:40px;height:36px;border:none;background:none;cursor:pointer">
          <span class="caption">Couleur de la catégorie</span>
        </div>
      </div>
      <button type="submit" id="submitBtn" class="btn btn-primary btn-md">Ajouter</button>
    </form>
  </div>

</div>

<script>
function openEdit(id) {
  const c = CAT_DATA[id];
  if (!c) return;

  document.getElementById('formTitle').textContent = 'Modifier la catégorie';
  document.getElementById('catId').value    = c.id;
  document.getElementById('fNom').value     = c.nom   || '';
  document.getElementById('fIcone').value   = c.icone || '';
  document.getElementById('fDesc').value    = c.description || '';
  document.getElementById('fCouleur').value = c.couleur || '#2563EB';
  document.getElementById('submitBtn').textContent = 'Enregistrer';
  document.getElementById('cancelBtn').style.display = 'flex';

  // Highlight & scroll
  document.getElementById('formPanel').style.outline = '2px solid var(--blue-500)';
  document.getElementById('formPanel').scrollIntoView({behavior:'smooth', block:'start'});
  setTimeout(() => document.getElementById('formPanel').style.outline = '', 1200);
  document.getElementById('fNom').focus();
}

function resetForm() {
  document.getElementById('formTitle').textContent  = 'Ajouter une catégorie';
  document.getElementById('catId').value    = '0';
  document.getElementById('fNom').value     = '';
  document.getElementById('fIcone').value   = '';
  document.getElementById('fDesc').value    = '';
  document.getElementById('fCouleur').value = '#2563EB';
  document.getElementById('submitBtn').textContent = 'Ajouter';
  document.getElementById('cancelBtn').style.display = 'none';
  document.getElementById('formPanel').style.outline = '';
}
</script>

</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
