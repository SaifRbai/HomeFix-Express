<?php
// recherche.php — Recherche dynamique avec filtres
$pageTitle   = 'Recherche · Homefix-Express';
$currentPage = 'search';
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn() && ($_SESSION['role'] ?? '') === 'prestataire') {
    redirect(BASE_URL . '/prestataire/dashboard.php');
}

include 'includes/head.php';
include 'includes/nav.php';

$pdo = getPDO();

// Paramètres GET
$q         = trim($_GET['q']      ?? '');
$catId     = (int)($_GET['cat']   ?? 0);
$ville     = trim($_GET['ville']  ?? '');
$prixMax   = isset($_GET['prix'])   ? (int)$_GET['prix']   : 100;
$noteMin   = isset($_GET['rating']) ? (float)$_GET['rating']: 0;
$typeF     = $_GET['type']          ?? 'all';
$triF      = $_GET['tri']           ?? 'note_desc';
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 12;

// Construire la requête dynamique
$where  = ['p.valide = 1', 'u.actif = 1', 'p.tarif_base <= ?'];
$params = [$prixMax];

if ($q) {
    $where[]  = '(p.nom LIKE ? OR p.bio LIKE ? OR p.localisation LIKE ?
                  OR EXISTS(SELECT 1 FROM services sv
                            LEFT JOIN categories cv ON cv.id = sv.id_categorie
                            WHERE sv.id_prestataire = p.id AND sv.actif = 1
                            AND (sv.titre LIKE ? OR sv.description LIKE ? OR cv.nom LIKE ?)))';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($catId) {
    $where[]  = 'EXISTS(SELECT 1 FROM services s2 WHERE s2.id_prestataire=p.id AND s2.id_categorie=? AND s2.actif=1)';
    $params[] = $catId;
}
if ($ville) {
    $where[]  = 'p.localisation LIKE ?';
    $params[] = "%$ville%";
}
if ($noteMin > 0) {
    $where[]  = 'p.note_moyenne >= ?';
    $params[] = $noteMin;
}
if ($typeF === 'ind') { $where[] = "p.type='individu'"; }
if ($typeF === 'ag')  { $where[] = "p.type='agence'"; }

$orderBy = match($triF) {
    'prix_asc'  => 'p.tarif_base ASC',
    'prix_desc' => 'p.tarif_base DESC',
    'note_desc' => 'p.note_moyenne DESC',
    default     => 'p.note_moyenne DESC, p.nombre_avis DESC',
};

$whereStr = implode(' AND ', $where);
$baseSQL  = "FROM prestataires p JOIN utilisateurs u ON u.id = p.id_utilisateur WHERE $whereStr";

$totalRow = $pdo->prepare("SELECT COUNT(*) $baseSQL");
$totalRow->execute($params);
$total = (int)$totalRow->fetchColumn();
$pg    = paginate($total, $perPage, $page);

$st = $pdo->prepare("
    SELECT p.id, p.nom, p.photo, p.type, p.tarif_base, p.localisation,
           p.note_moyenne, p.nombre_avis, p.bio,
           (SELECT c.nom FROM categories c JOIN services s ON s.id_categorie=c.id
            WHERE s.id_prestataire=p.id AND s.actif=1 LIMIT 1) AS categorie
    $baseSQL
    ORDER BY $orderBy
    LIMIT $perPage OFFSET {$pg['offset']}
");
$st->execute($params);
$results = $st->fetchAll();

// Toutes les catégories pour le filtre
$allCats = $pdo->query('SELECT id,nom FROM categories ORDER BY nom')->fetchAll();

$iconMap = ['Plomberie'=>'wrench','Électricité'=>'zap','Peinture'=>'paint-roller','Médecin'=>'stethoscope','Mécanicien'=>'cog','Ménage'=>'spray-can','Jardinage'=>'leaf','Agences'=>'building-2'];
?>

<div style="background:var(--bg-app);min-height:100vh">
  <div class="container" style="padding-top:32px;padding-bottom:80px">
    <div class="mb-24">
      <div class="caption mb-8">
        <a href="<?= BASE_URL ?>/index.php" class="text-brand">Accueil</a> · <span class="text-secondary">Résultats</span>
      </div>
      <h1 class="h2 mb-6">Prestataires disponibles</h1>
      <p class="body mb-0"><?= $total ?> résultat<?= $total>1?'s':'' ?> · Tunis &amp; alentours</p>
    </div>

    <div style="display:grid;grid-template-columns:280px 1fr;gap:24px">

      <!-- Sidebar filtres -->
      <aside class="filters">
        <form method="get" action="<?= BASE_URL ?>/recherche.php" id="filterForm">
          <div class="card card-p20">
            <div class="flex items-center justify-between mb-16">
              <div class="h5 flex items-center gap-8">
                <i data-lucide="filter" style="width:16px;height:16px;color:var(--blue-600)"></i> Filtres
              </div>
              <a href="<?= BASE_URL ?>/recherche.php" class="text-brand fw-600" style="font-size:12px">Réinitialiser</a>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Mots-clés</div>
              <div class="input-wrap">
                <i data-lucide="search" style="width:16px;height:16px"></i>
                <input name="q" placeholder="Plomberie, Karim…" value="<?= clean($q) ?>">
              </div>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Catégorie</div>
              <label class="radio-label"><input type="radio" name="cat" value="0" <?= $catId===0?'checked':'' ?>><span>Toutes</span></label>
              <?php foreach ($allCats as $c): ?>
              <label class="radio-label"><input type="radio" name="cat" value="<?= $c['id'] ?>" <?= $catId===$c['id']?'checked':'' ?>><span><?= clean($c['nom']) ?></span></label>
              <?php endforeach; ?>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Type</div>
              <label class="radio-label"><input type="radio" name="type" value="all" <?= $typeF==='all'?'checked':'' ?>><span>Tous</span></label>
              <label class="radio-label"><input type="radio" name="type" value="ind" <?= $typeF==='ind'?'checked':'' ?>><span>Individu</span></label>
              <label class="radio-label"><input type="radio" name="type" value="ag"  <?= $typeF==='ag' ?'checked':'' ?>><span>Agence</span></label>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Localisation</div>
              <div class="input-wrap">
                <i data-lucide="map-pin" style="width:16px;height:16px"></i>
                <input name="ville" placeholder="Tunis, La Marsa…" value="<?= clean($ville) ?>">
              </div>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Tarif maximum</div>
              <input type="range" id="priceRange" name="prix" min="20" max="300" value="<?= $prixMax ?>">
              <div class="flex justify-between mt-4 caption">
                <span>20 DT/h</span><b class="text-primary" id="priceDisplay"><?= $prixMax ?> DT/h</b>
              </div>
            </div>

            <div class="filter-group">
              <div class="filter-group-title">Note minimale</div>
              <div class="flex gap-6">
                <?php foreach([['0','Toutes'],['3','3+'],['4','4+'],['4.5','4,5+']] as [$v,$l]): ?>
                <button type="submit" name="rating" value="<?= $v ?>" style="flex:1;padding:8px 0;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;border:1.5px solid <?= (string)$noteMin===$v?'var(--orange-500)':'var(--border-strong)' ?>;background:<?= (string)$noteMin===$v?'var(--orange-50)':'#fff' ?>;color:<?= (string)$noteMin===$v?'var(--orange-700)':'var(--fg-secondary)' ?>"><?= $l ?></button>
                <?php endforeach; ?>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full mt-8">Appliquer</button>
          </div>
        </form>
      </aside>

      <!-- Résultats -->
      <div>
        <div class="flex items-center justify-between mb-12">
          <div class="flex gap-8" style="flex-wrap:wrap">
            <?php if ($q): ?><span class="badge badge-blue"><?= clean($q) ?></span><?php endif; ?>
            <?php if ($catId): ?><span class="badge badge-blue">Cat. #<?= $catId ?></span><?php endif; ?>
            <?php if ($typeF!=='all'): ?><span class="badge badge-orange"><?= $typeF==='ind'?'Individu':'Agence' ?></span><?php endif; ?>
            <?php if ($noteMin>0): ?><span class="badge badge-amber">≥ <?= str_replace('.',',',$noteMin) ?> ★</span><?php endif; ?>
          </div>
          <form method="get" class="flex items-center gap-8">
            <?php foreach($_GET as $k=>$v): if($k==='tri') continue; ?>
            <input type="hidden" name="<?= clean($k) ?>" value="<?= clean($v) ?>">
            <?php endforeach; ?>
            <span class="caption">Trier par</span>
            <select name="tri" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid var(--border-strong);border-radius:8px;background:#fff;font-size:13px;color:var(--fg-primary)">
              <option value="note_desc"  <?= $triF==='note_desc' ?'selected':'' ?>>Meilleure note</option>
              <option value="prix_asc"   <?= $triF==='prix_asc'  ?'selected':'' ?>>Prix croissant</option>
              <option value="prix_desc"  <?= $triF==='prix_desc' ?'selected':'' ?>>Prix décroissant</option>
            </select>
          </form>
        </div>

        <!-- Barre statut temps réel -->
        <div id="liveBar" style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--fg-tertiary);margin-bottom:12px">
          <span id="liveDot" style="width:8px;height:8px;border-radius:50%;background:#10B981;display:inline-block;animation:livePulse 2s ease-in-out infinite"></span>
          <span id="liveLabel">Données en temps réel</span>
          <span id="liveCount" style="margin-left:auto;font-weight:600;color:var(--fg-secondary)"><?= $total ?> prestataire<?= $total>1?'s':'' ?></span>
        </div>
        <style>
        @keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(.75)} }
        .prest-card{transition:opacity .3s}
        .prest-card.updating{opacity:.5}
        </style>

        <div class="flex flex-col gap-12" id="resultsList">
          <?php if (empty($results)): ?>
          <div class="card card-p32" style="text-align:center">
            <i data-lucide="search-x" style="width:48px;height:48px;color:var(--fg-tertiary);margin:0 auto 16px"></i>
            <div class="h4 mb-8">Aucun prestataire trouvé</div>
            <p class="body mb-20">Aucun prestataire ne correspond. Élargissez votre recherche ou changez de filtre.</p>
            <a href="<?= BASE_URL ?>/recherche.php" class="btn btn-primary btn-md">Voir tous les prestataires</a>
          </div>
          <?php endif; ?>

          <?php
          $avatarColors = [
            ['#DBEAFE','#1D4ED8'],['#DCFCE7','#15803D'],
            ['#FEE2E2','#B91C1C'],['#FEF3C7','#B45309'],['#F3E8FF','#7E22CE']
          ];
          foreach ($results as $p):
            $photoUrl = null;
            if (!empty($p['photo'])) {
                if (file_exists(BASE_PATH . '/images/' . $p['photo']))
                    $photoUrl = BASE_URL . '/images/' . $p['photo'];
                elseif (file_exists(BASE_PATH . '/uploads/profils/' . $p['photo']))
                    $photoUrl = BASE_URL . '/uploads/profils/' . $p['photo'];
            }
            $c       = $avatarColors[ord($p['nom'][0]) % count($avatarColors)];
            $initials = implode('', array_map(fn($w) => mb_strtoupper(mb_substr($w,0,1)), array_slice(explode(' ', $p['nom']), 0, 2)));
          ?>
          <div class="card prest-card" style="padding:0;overflow:hidden" data-id="<?= $p['id'] ?>">
            <div class="flex">
              <!-- Photo bannière latérale -->
              <div style="width:120px;flex-shrink:0;position:relative">
                <?php if ($photoUrl): ?>
                <img src="<?= $photoUrl ?>" alt="<?= clean($p['nom']) ?>"
                     style="width:120px;height:100%;min-height:140px;object-fit:cover;display:block">
                <?php else: ?>
                <div style="width:120px;min-height:140px;background:<?= $c[0] ?>;color:<?= $c[1] ?>;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700">
                  <?= clean($initials) ?>
                </div>
                <?php endif; ?>
                <!-- Badge type en overlay -->
                <span style="position:absolute;bottom:8px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;background:rgba(0,0,0,.55);color:#fff;backdrop-filter:blur(4px)"><?= ucfirst($p['type']) ?></span>
              </div>
              <!-- Contenu -->
              <div class="flex-1 min-w-0" style="padding:18px 20px">
                <div class="flex items-start justify-between gap-12" style="flex-wrap:wrap">
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-8 mb-4" style="flex-wrap:wrap">
                      <div class="fw-700 text-primary" style="font-size:17px"><?= clean($p['nom']) ?></div>
                      <span class="badge badge-green" style="font-size:10px"><i data-lucide="shield-check" style="width:10px;height:10px;stroke-width:2.5"></i> Vérifié</span>
                    </div>
                    <div class="flex items-center gap-12 mb-8 caption" style="flex-wrap:wrap">
                      <?= renderStars((float)$p['note_moyenne'], true, (int)$p['nombre_avis']) ?>
                      <?php if ($p['categorie']): ?>
                      <span class="flex items-center gap-4"><i data-lucide="briefcase" style="width:12px;height:12px"></i> <?= clean($p['categorie']) ?></span>
                      <?php endif; ?>
                      <span class="flex items-center gap-4"><i data-lucide="map-pin" style="width:12px;height:12px"></i> <?= clean($p['localisation'] ?? '') ?></span>
                    </div>
                    <p class="body-sm mb-0" style="line-height:1.5;color:var(--fg-secondary)"><?= clean(mb_substr($p['bio'] ?? '', 0, 130)) ?><?= mb_strlen($p['bio'] ?? '')>130 ? '…' : '' ?></p>
                  </div>
                  <!-- Prix + Actions -->
                  <div class="flex flex-col items-end gap-12" style="flex-shrink:0">
                    <div style="text-align:right">
                      <div class="caption uppercase mb-1" style="font-size:10px">À partir de</div>
                      <div class="live-tarif" style="font-family:var(--font-display);font-weight:800;font-size:22px;color:var(--fg-primary);letter-spacing:-.02em;white-space:nowrap"><?= number_format($p['tarif_base'],0,'','') ?> DT<span class="text-tertiary fw-500" style="font-size:13px">/h</span></div>
                    </div>
                    <div class="flex gap-8">
                      <a href="<?= BASE_URL ?>/profil_prestataire.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Voir profil</a>
                      <a href="<?= BASE_URL ?>/client/nouvelle_demande.php?prestataire_id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">
                        <i data-lucide="message-circle" style="width:13px;height:13px"></i> Demander
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pg['pages'] > 1): ?>
        <div class="flex items-center justify-center gap-8 mt-28">
          <?php if ($pg['hasPrev']): ?>
          <a href="?<?= http_build_query(array_merge($_GET,['page'=>$pg['current']-1])) ?>" class="btn btn-secondary btn-sm">← Précédent</a>
          <?php endif; ?>
          <?php for($i=1;$i<=$pg['pages'];$i++): ?>
          <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="btn <?= $i===$pg['current']?'btn-primary':'btn-secondary' ?> btn-sm"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($pg['hasNext']): ?>
          <a href="?<?= http_build_query(array_merge($_GET,['page'=>$pg['current']+1])) ?>" class="btn btn-secondary btn-sm">Suivant →</a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const BASE    = '<?= BASE_URL ?>';
  const INTERVAL = 15000; // 15 secondes

  // --- SET STATUS FUNCTION DEFINITION ---
  function setStatus(ok, msg) {
    const dot   = document.getElementById('liveDot');
    const label = document.getElementById('liveLabel');
    if (!dot || !label) return; // Exit if elements are not found

    dot.style.background = ok ? '#10B981' : '#F59E0B'; // Green for OK, Orange for error/lost connection
    label.textContent = msg;

    // Add animation for pulsating effect if OK
    if (ok) {
        dot.style.animation = 'livePulse 2s ease-in-out infinite';
    } else {
        dot.style.animation = 'none'; // Stop animation if connection lost
    }
  }
  // --- END SET STATUS FUNCTION DEFINITION ---

  // Construire les params depuis le formulaire de filtres (ou l'URL si formulaire absent)
  function getParams() {
    const form = document.getElementById('filterForm');
    if (form) return '?' + new URLSearchParams(new FormData(form)).toString();
    return window.location.search;
  }

  function starsHtml(note, nb) {
    let s = '';
    for (let i = 1; i <= 5; i++) {
      s += `<span style="color:${i <= Math.round(note) ? '#FBBF24' : '#CBD5E1'};font-size:13px">★</span>`;
    }
    return s + ` <span style="color:var(--fg-tertiary)">(${nb} avis)</span>`;
  }

  function buildAvatar(p) {
    if (p.photo) {
      return `<img src="${p.photo}" alt="${p.nom}" style="width:120px;height:100%;min-height:140px;object-fit:cover;display:block">`;
    }
    const colors = [['#DBEAFE','#1D4ED8'],['#DCFCE7','#15803D'],['#FEE2E2','#B91C1C'],['#FEF3C7','#B45309'],['#F3E8FF','#7E22CE']];
    const c = colors[p.nom.charCodeAt(0) % colors.length];
    const initials = p.nom.split(' ').map(w => w[0]).join('').toUpperCase().slice(0,2);
    return `<div style="width:120px;min-height:140px;background:${c[0]};color:${c[1]};display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700">${initials}</div>`;
  }

  function buildCard(p) {
    const typeBadge = p.type === 'agence'
      ? '<span class="badge badge-orange">Agence</span>'
      : '<span class="badge badge-blue">Individu</span>';
    const cat = p.categorie ? `<span class="flex items-center gap-4">· ${p.categorie}</span>` : '';
    return `
    <div class="card prest-card" style="padding:0;overflow:hidden" data-id="${p.id}">
      <div class="flex">
        <!-- Photo bannière latérale -->
        <div style="width:120px;flex-shrink:0;position:relative">
          ${buildAvatar(p)}
          <!-- Badge type en overlay -->
          <span style="position:absolute;bottom:8px;left:50%;transform:translateX(-50%);white-space:nowrap;font-size:10px;font-weight:700;padding:3px 8px;border-radius:20px;background:rgba(0,0,0,.55);color:#fff;backdrop-filter:blur(4px)">${p.type.charAt(0).toUpperCase() + p.type.slice(1)}</span>
        </div>
        <!-- Contenu -->
        <div class="flex-1 min-w-0" style="padding:18px 20px">
          <div class="flex items-start justify-between gap-12" style="flex-wrap:wrap">
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-8 mb-4" style="flex-wrap:wrap">
                <div class="fw-700 text-primary" style="font-size:17px">${p.nom}</div>
                <span class="badge badge-green" style="font-size:10px"><i data-lucide="shield-check" style="width:10px;height:10px;stroke-width:2.5"></i> Vérifié</span>
              </div>
              <div class="flex items-center gap-12 mb-8 caption" style="flex-wrap:wrap">
                ${starsHtml(p.note_moyenne, p.nombre_avis)}
                ${cat}
                <span class="flex items-center gap-4"><i data-lucide="map-pin" style="width:12px;height:12px"></i> ${p.localisation}</span>
              </div>
              <p class="body-sm mb-0" style="line-height:1.5;color:var(--fg-secondary)">${p.bio}</p>
            </div>
            <!-- Prix + Actions -->
            <div class="flex flex-col items-end gap-12" style="flex-shrink:0">
              <div style="text-align:right">
                <div class="caption uppercase mb-1" style="font-size:10px">À partir de</div>
                <div class="live-tarif" style="font-family:var(--font-display);font-weight:800;font-size:22px;color:var(--fg-primary);letter-spacing:-.02em;white-space:nowrap">${Math.round(p.tarif_base)} DT<span class="text-tertiary fw-500" style="font-size:13px">/h</span></div>
              </div>
              <div class="flex gap-8">
                <a href="${BASE}/profil_prestataire.php?id=${p.id}" class="btn btn-secondary btn-sm">Voir profil</a>
                <a href="${BASE}/client/nouvelle_demande.php?prestataire_id=${p.id}" class="btn btn-primary btn-sm">
                  <i data-lucide="message-circle" style="width:13px;height:13px"></i> Demander
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>`;
  }

  async function fetchLive() {
    try {
      const res  = await fetch(\`${BASE}/ajax/recherche_live.php\${getParams()}\`, {cache:'no-store'});
      if (!res.ok) throw new Error(\`HTTP error! status: \${res.status}\`);
      const data = await res.json();

      console.log('AJAX Response:', data);
      console.log('Prestataires received:', data.prestataires);

      const list  = document.getElementById('resultsList');
      const count = document.getElementById('liveCount');
      // Select the 'no results' div, which is rendered by PHP initially
      const noResultsMsg = list ? list.querySelector('.card[style*="text-align:center"]') : null;

      if (!list) {
          console.error("resultsList element not found!");
          return;
      }

      // Clear the list first to remove any previous content (including the initial "no results" message)
      list.innerHTML = '';

      if (!data.prestataires || data.prestataires.length === 0) {
        // If no prestataires are found after fetch, display the "no results" message
        if (noResultsMsg) {
            // If the PHP-rendered message exists, ensure it's visible
            noResultsMsg.style.display = 'block';
        } else {
            // Fallback: create the "no results" message if the initial PHP element was not found or was cleared.
            list.innerHTML = \`<div class="card card-p32" style="text-align:center">
                                <i data-lucide="search-x" style="width:48px;height:48px;color:var(--fg-tertiary);margin:0 auto 16px"></i>
                                <div class="h4 mb-8">Aucun prestataire trouvé</div>
                                <p class="body mb-20">Aucun prestataire ne correspond. Élargissez votre recherche ou changez de filtre.</p>
                                <a href="\${BASE}/recherche.php" class="btn btn-primary btn-md">Voir tous les prestataires</a>
                              </div>\`;
        }
        setStatus(true, \`Aucun prestataire trouvé. \${data.total} total.\`);
      } else {
        // Hide the "no results" message if data is found
        if (noResultsMsg) {
            noResultsMsg.style.display = 'none';
        }

        // Add new prestataires
        data.prestataires.forEach((p) => {
          const tmp = document.createElement('div');
          tmp.innerHTML = buildCard(p).trim();
          const card = tmp.firstChild;
          if (card) {
              list.appendChild(card);
          }
        });
        setStatus(true, \`Mis à jour à \${new Date().toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit', second:'2-digit'})}\`);
      }

      // Update total count
      if (count) count.textContent = \`\${data.total} prestataire\${data.total > 1 ? 's' : ''}\`;

      // Re-initialiser les icones Lucide après injection du HTML dynamique
      if (window.lucide) lucide.createIcons();

    } catch(e) {
      console.error("Error fetching live data:", e);
      // Set status to indicate error and retry
      setStatus(false, 'Connexion perdue — nouvelle tentative…');
      // Optionally, re-throw or handle error display to user
    }
  }

  // Recherche en temps réel sur les champs texte
  let debounceTimer = null;
  function debounceSearch() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchLive, 350);
  }
  const qInput = document.querySelector('#filterForm input[name="q"]');
  const villeInput = document.querySelector('#filterForm input[name="ville"]');
  if (qInput)     qInput.addEventListener('input', debounceSearch);
  if (villeInput) villeInput.addEventListener('input', debounceSearch);

  // Lancer le polling
  setInterval(fetchLive, INTERVAL);

  // Initial fetch when the page loads
  fetchLive();

})();
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
