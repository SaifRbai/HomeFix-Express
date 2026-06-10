<?php
// profil_prestataire.php — Profil prestataire dynamique
require_once 'config/db.php';
require_once 'includes/functions.php';

$pdo = getPDO();
$id  = (int)($_GET['id'] ?? 0);

// Récupérer le prestataire
$st = $pdo->prepare('
    SELECT p.id, p.type, p.bio, p.tarif_base, p.localisation, p.note_moyenne, p.nombre_avis, p.valide,
           p.nom, p.telephone, p.photo, u.email
    FROM prestataires p
    JOIN utilisateurs u ON u.id = p.id_utilisateur
    WHERE p.id = ? AND p.valide = 1 AND u.actif = 1
');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { header('Location: ' . BASE_URL . '/errors/404.php'); exit; }

// Services
$services = $pdo->prepare('SELECT s.*, c.nom AS categorie FROM services s LEFT JOIN categories c ON c.id=s.id_categorie WHERE s.id_prestataire=? AND s.actif=1');
$services->execute([$id]);
$services = $services->fetchAll();

// Avis (10 derniers, non bloqués)
$avisStmt = $pdo->prepare('
    SELECT a.note, a.commentaire, a.date, c.nom AS client_nom
    FROM avis a JOIN clients c ON c.id=a.id_client
    WHERE a.id_prestataire=? AND a.bloque=0
    ORDER BY a.date DESC LIMIT 10
');
$avisStmt->execute([$id]);
$avisList = $avisStmt->fetchAll();

$pageTitle   = clean($p['nom']) . ' · Homefix-Express';
$currentPage = 'search';
include 'includes/head.php';
include 'includes/nav.php';

[$bg,$fg]  = avatarColor($p['nom']);
$photoUrl  = getPhotoUrl($p['photo'] ?? null);
?>

<div style="background:var(--bg-app);min-height:100vh">

  <!-- Bandeau -->
  <div style="background:#fff;border-bottom:1px solid var(--border-subtle)">
    <div class="container" style="padding-top:40px;padding-bottom:32px">
      <div class="mb-16">
        <a href="<?= BASE_URL ?>/recherche.php" class="text-brand fw-600" style="font-size:13px">
          <i data-lucide="arrow-left" style="width:14px;height:14px;vertical-align:middle"></i> Retour aux résultats
        </a>
      </div>
      <div class="flex gap-28 items-center" style="flex-wrap:wrap">
        <?php if ($photoUrl): ?>
        <img id="liveAvatar" src="<?= $photoUrl ?>" alt="" style="width:120px;height:120px;border-radius:50%;object-fit:cover;flex-shrink:0;box-shadow:0 0 0 4px var(--blue-100)">
        <?php else: ?>
        <div id="liveAvatar" class="avatar" style="width:120px;height:120px;font-size:42px;background:<?= $bg ?>;color:<?= $fg ?>;box-shadow:0 0 0 4px var(--blue-100)"><?= initials($p['nom']) ?></div>
        <?php endif; ?>
        <div class="flex-1">
          <div class="flex items-center gap-10 mb-6" style="flex-wrap:wrap">
            <h1 class="h2 mb-0"><?= clean($p['nom']) ?></h1>
            <span class="badge <?= $p['type']==='agence'?'badge-orange':'badge-blue' ?>"><?= $p['type']==='agence' ? 'Agence' : 'Indépendant' ?></span>
            <span class="badge badge-green"><i data-lucide="shield-check" style="width:11px;height:11px;stroke-width:2.25"></i> Profil vérifié</span>
          </div>
          <div class="flex items-center gap-16 caption" style="flex-wrap:wrap">
            <span id="liveStars"><?= renderStars((float)$p['note_moyenne'], true, (int)$p['nombre_avis']) ?></span>
            <?php if ($services): ?><span class="flex items-center gap-6"><i data-lucide="briefcase" style="width:14px;height:14px"></i> <?= clean($services[0]['categorie'] ?? '') ?></span><?php endif; ?>
            <span class="flex items-center gap-6"><i data-lucide="map-pin" style="width:14px;height:14px"></i> <?= clean($p['localisation'] ?? '') ?></span>
          </div>
        </div>
        <div style="text-align:right">
          <div class="caption uppercase mb-4">Tarif à partir de</div>
          <div id="liveTarif" style="font-family:var(--font-display);font-weight:800;font-size:36px;color:var(--fg-primary);letter-spacing:-.02em;line-height:1"><?= number_format($p['tarif_base'],0,'','') ?> DT<span class="text-tertiary fw-500" style="font-size:16px">/h</span></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Corps -->
  <div class="container" style="padding-top:32px;padding-bottom:120px;display:grid;grid-template-columns:1.5fr 1fr;gap:32px">
    <div class="flex flex-col gap-20">

      <!-- Bio -->
      <div class="card card-p28">
        <div class="h4 mb-12">Présentation</div>
        <p class="body mb-0"><?= clean($p['bio'] ?? 'Aucune présentation disponible pour ce prestataire.') ?></p>
      </div>

<!-- Services -->
<?php if ($services): ?>
<div class="card card-p28">
  <div class="h4 mb-16">Prestations proposées</div>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px">
  <?php foreach ($services as $s):
    $sImg = getServiceImageUrl($s['image'] ?? null);
  ?>
  <div style="border:1.5px solid var(--border-subtle);border-radius:12px;overflow:hidden;background:#fff;transition:box-shadow .15s"
       onmouseover="this.style.boxShadow='0 4px 20px rgba(0,0,0,.08)'" onmouseout="this.style.boxShadow='none'">
    <!-- Image du service -->
    <?php if ($sImg): ?>
    <div style="height:140px;overflow:hidden">
      <img src="<?= $sImg ?>" alt="<?= clean($s['titre']) ?>"
           style="width:100%;height:100%;object-fit:cover;display:block">
    </div>
    <?php else: ?>
    <div style="height:140px;background:linear-gradient(135deg,var(--blue-50),var(--blue-100));display:flex;align-items:center;justify-content:center">
      <i data-lucide="tool" style="width:36px;height:36px;color:var(--blue-400)"></i>
    </div>
    <?php endif; ?>
    <!-- Infos -->
    <div style="padding:14px 16px">
      <?php if ($s['categorie']): ?>
      <div class="caption mb-4" style="color:var(--blue-600);font-weight:600;text-transform:uppercase;letter-spacing:.04em;font-size:10px"><?= clean($s['categorie']) ?></div>
      <?php endif; ?>
      <div class="fw-600 text-primary mb-6" style="font-size:14px;line-height:1.35"><?= clean($s['titre']) ?></div>
      <?php if (!empty($s['description'])): ?>
      <p class="caption mb-10" style="line-height:1.5;color:var(--fg-secondary)"><?= clean(mb_substr($s['description'],0,80)) ?><?= mb_strlen($s['description'])>80?'…':'' ?></p>
      <?php endif; ?>
      <div class="flex items-center justify-between">
        <span style="font-family:var(--font-display);font-weight:800;font-size:16px;color:var(--fg-primary)"><?= formatPrice((float)$s['prix']) ?></span>
        <a href="<?= BASE_URL ?>/client/nouvelle_demande.php?prestataire_id=<?= $p['id'] ?>&service_id=<?= $s['id'] ?>"
           class="btn btn-primary btn-sm" style="font-size:12px;padding:6px 12px">Faire une demande</a>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

      <!-- Avis -->
      <div class="card card-p28">
        <div class="flex items-center justify-between mb-16">
          <div class="h4 mb-0">Avis des clients</div>
          <span class="caption" id="liveAvisCount"><?= $p['nombre_avis'] ?> avis au total</span>
        </div>
        <div id="liveAvisList">
        <?php if (empty($avisList)): ?>
        <p class="body caption">Aucun avis pour le moment. Soyez le premier à donner votre avis !</p>
        <?php endif; ?>
        <?php foreach ($avisList as $av):
          [$aBg,$aFg] = avatarColor($av['client_nom']);
        ?>
        <div style="padding-bottom:18px;border-bottom:1px solid var(--border-subtle);margin-bottom:18px">
          <div class="flex items-center gap-12 mb-8">
            <div class="avatar" style="width:36px;height:36px;font-size:12px;background:<?= $aBg ?>;color:<?= $aFg ?>"><?= initials($av['client_nom']) ?></div>
            <div class="flex-1">
              <div class="fw-600 text-primary" style="font-size:14px"><?= initials($av['client_nom']) ?>.</div>
              <div class="flex items-center gap-8 caption">
                <?= renderStars((float)$av['note'], false) ?>
                <span>· <?= timeAgo($av['date']) ?></span>
              </div>
            </div>
          </div>
          <p class="body-sm mb-0" style="line-height:1.6"><?= clean($av['commentaire'] ?? '') ?></p>
        </div>
        <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- CTA sticky -->
    <div class="sticky-cta">
      <div class="card card-p24" style="border-color:var(--orange-200)">
        <div class="caption uppercase mb-8 flex items-center gap-6" style="color:var(--orange-700)">
          <i data-lucide="message-circle" style="width:14px;height:14px;stroke-width:2.25"></i> Contact direct
        </div>
        <div class="h4 mb-8">Envoyez votre demande</div>
        <p class="body-sm mb-16">Décrivez votre besoin, proposez un tarif et un créneau horaire. Réponse rapide assurée.</p>
        <?php if (isLoggedIn() && ($_SESSION['role'] === 'client')): ?>
          <a href="<?= BASE_URL ?>/client/nouvelle_demande.php?prestataire_id=<?= $p['id'] ?>" class="btn btn-accent btn-full mb-8">
            <i data-lucide="send" style="width:16px;height:16px"></i> Faire une demande
          </a>
        <?php elseif (!isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/auth/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="btn btn-accent btn-full mb-8">
            <i data-lucide="log-in" style="width:16px;height:16px"></i> Connectez-vous pour faire une demande
          </a>
        <?php endif; ?>
        <?php if ($p['telephone']): ?>
        <a href="tel:<?= clean($p['telephone']) ?>" class="btn btn-secondary btn-full">
          <i data-lucide="phone" style="width:16px;height:16px"></i> <?= clean($p['telephone']) ?>
        </a>
        <?php endif; ?>
        <div class="flex justify-between mt-20 border-top" style="padding-top:20px">
          <div style="text-align:center">
            <div id="liveStatDem" style="font-family:var(--font-display);font-weight:700;font-size:18px;color:var(--fg-primary)"><?= $pdo->query("SELECT COUNT(*) FROM demandes WHERE id_prestataire={$p['id']}")->fetchColumn() ?></div>
            <div class="caption uppercase">Missions</div>
          </div>
          <div style="text-align:center">
            <div id="liveStatNote" style="font-family:var(--font-display);font-weight:700;font-size:18px;color:var(--fg-primary)"><?= number_format((float)$p['note_moyenne'],1,',','') ?> ★</div>
            <div class="caption uppercase">Note moyenne</div>
          </div>
          <div style="text-align:center">
            <div id="liveStatAvis" style="font-family:var(--font-display);font-weight:700;font-size:18px;color:var(--fg-primary)"><?= $p['nombre_avis'] ?></div>
            <div class="caption uppercase">Évaluations</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const PREST_ID = <?= $p['id'] ?>;
  const BASE     = '<?= BASE_URL ?>';
  const INTERVAL = 15000;

  function stars(note) {
    let s = '';
    for (let i = 1; i <= 5; i++)
      s += `<span style="color:${i <= Math.round(note) ? '#FBBF24' : '#CBD5E1'};font-size:14px">★</span>`;
    return s;
  }

  function timeAgoJS(dateStr) {
    const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
    if (diff < 60)   return 'À l\'instant';
    if (diff < 3600) return `Il y a ${Math.floor(diff/60)} min`;
    if (diff < 86400) return `Il y a ${Math.floor(diff/3600)}h`;
    return `Il y a ${Math.floor(diff/86400)}j`;
  }

  function buildAvis(av) {
    const init = av.client_nom.split(' ').map(w => w[0]).toUpperCase().join('').slice(0,2);
    const colors = [['#DBEAFE','#1D4ED8'],['#DCFCE7','#15803D'],['#FEE2E2','#B91C1C'],['#FEF3C7','#B45309']];
    const [bg, fg] = colors[av.client_nom.charCodeAt(0) % colors.length];
    return `
    <div style="padding-bottom:18px;border-bottom:1px solid var(--border-subtle);margin-bottom:18px">
      <div class="flex items-center gap-12 mb-8">
        <div class="avatar" style="width:36px;height:36px;font-size:12px;background:${bg};color:${fg}">${init}</div>
        <div class="flex-1">
          <div class="fw-600 text-primary" style="font-size:14px">${init}.</div>
          <div class="flex items-center gap-8 caption">
            ${stars(av.note)} <span>· ${timeAgoJS(av.date)}</span>
          </div>
        </div>
      </div>
      <p class="body-sm mb-0" style="line-height:1.6">${av.commentaire}</p>
    </div>`;
  }

  async function fetchLive() {
    try {
      const res  = await fetch(`${BASE}/ajax/profil_live.php?id=${PREST_ID}`, {cache:'no-store'});
      if (!res.ok) throw new Error();
      const d = await res.json();
      if (d.error) return;

      // Avatar
      const avatarEl = document.getElementById('liveAvatar');
      if (avatarEl && d.photo) {
        if (avatarEl.tagName === 'IMG') {
          avatarEl.src = d.photo;
        } else {
          const img = document.createElement('img');
          img.id = 'liveAvatar';
          img.src = d.photo;
          img.alt = '';
          img.style.cssText = 'width:120px;height:120px;border-radius:50%;object-fit:cover;flex-shrink:0;box-shadow:0 0 0 4px var(--blue-100)';
          avatarEl.replaceWith(img);
        }
      }

      // Tarif
      const tarifEl = document.getElementById('liveTarif');
      if (tarifEl) tarifEl.innerHTML = `${Math.round(d.tarif_base)} DT<span class="text-tertiary fw-500" style="font-size:16px">/h</span>`;

      // Stars header
      const starsEl = document.getElementById('liveStars');
      if (starsEl) starsEl.innerHTML = `${stars(d.note_moyenne)} <span style="color:var(--fg-tertiary);font-size:12px;margin-left:4px">(${d.nombre_avis} avis)</span>`;

      // Compteur avis
      const cntEl = document.getElementById('liveAvisCount');
      if (cntEl) cntEl.textContent = `${d.nombre_avis} avis au total`;

      // Stats CTA
      const elDem  = document.getElementById('liveStatDem');
      const elNote = document.getElementById('liveStatNote');
      const elAvis = document.getElementById('liveStatAvis');
      if (elDem)  elDem.textContent  = d.nb_demandes;
      if (elNote) elNote.textContent = d.note_moyenne.toFixed(1).replace('.',',') + ' ★';
      if (elAvis) elAvis.textContent = d.nombre_avis;

      // Liste avis
      const avisList = document.getElementById('liveAvisList');
      if (avisList && d.avis.length > 0) {
        avisList.innerHTML = d.avis.map(buildAvis).join('');
      }

    } catch(e) { /* silencieux */ }
  }

  setInterval(fetchLive, INTERVAL);
})();
</script>

<?php include 'includes/footer.php'; ?>
