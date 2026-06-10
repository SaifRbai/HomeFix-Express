<?php
// chat.php — Interface de chat dynamique
require_once 'config/db.php';
require_once 'includes/functions.php';
requireLogin();

$pdo   = getPDO();
$demId = (int)($_GET['demande'] ?? 0);

// Récupérer la demande
$st = $pdo->prepare('
    SELECT d.*, p.id_utilisateur AS prest_user_id, p.nom AS prest_nom, c.nom AS client_nom, s.titre AS svc_titre
    FROM demandes d
    JOIN prestataires p ON p.id = d.id_prestataire
    JOIN clients c ON c.id = d.id_client
    LEFT JOIN services s ON s.id  = d.id_service
    WHERE d.id = ?
');
$st->execute([$demId]);
$dem = $st->fetch();
if (!$dem) { http_response_code(404); include __DIR__ . '/errors/404.php'; exit; }

$userId   = (int)$_SESSION['user_id'];
$actorId  = (int)($_SESSION['actor_id'] ?? 0);
$isAdmin  = ($_SESSION['role'] ?? '') === 'admin';
$isClient = ($dem['id_client'] === $actorId);
$isPrest  = ($dem['prest_user_id'] === $userId);
if (!$isClient && !$isPrest && !$isAdmin) redirect(BASE_URL . '/errors/403.php');

$otherName = $isAdmin ? $dem['client_nom'] . ' ↔ ' . $dem['prest_nom'] : ($isClient ? $dem['prest_nom'] : $dem['client_nom']);

// Charger les messages initiaux
$msgs = $pdo->prepare('
    SELECT m.id, m.contenu, m.type, m.valeur_proposition, m.date_envoi, m.id_expediteur,
           COALESCE(c.nom, p.nom, a.nom) AS expediteur_nom
    FROM messages m
    JOIN utilisateurs u ON u.id = m.id_expediteur
    LEFT JOIN clients c ON c.id_utilisateur = u.id
    LEFT JOIN prestataires p ON p.id_utilisateur = u.id
    LEFT JOIN admins a ON a.id_utilisateur = u.id
    WHERE m.id_demande = ?
    ORDER BY m.date_envoi ASC
');
$msgs->execute([$demId]);
$messages = $msgs->fetchAll();

$statusLabels = [
    'en_attente'  => ['badge-pending','En attente'],
    'negociation' => ['badge-counter','Négociation en cours'],
    'acceptee'    => ['badge-accept', 'Acceptée'],
    'terminee'    => ['badge-accept', 'Terminée'],
    'refusee'     => ['badge-refuse', 'Refusée'],
];
[$badge,$statLabel] = $statusLabels[$dem['statut']] ?? ['badge-neutral','Inconnu'];

$pageTitle   = 'Chat · ' . clean($otherName) . ' · Homefix-Express';
$currentPage = $isAdmin ? 'admin' : ($isClient ? 'client' : 'prestataire');
include 'includes/head.php';
include 'includes/nav.php';

[$bg,$fg] = avatarColor($otherName);
?>

<div style="background:var(--bg-app);height:calc(100vh - 72px);overflow:hidden">
  <div style="max-width:880px;margin:0 auto;padding:24px;display:flex;flex-direction:column;height:100%;gap:12px">

    <!-- En-tête -->
    <div class="card card-p16" style="flex-shrink:0">
      <div class="flex items-center gap-14">
        <a href="javascript:history.back()" style="background:transparent;border:0;cursor:pointer;color:var(--fg-secondary);display:flex">
          <i data-lucide="arrow-left" style="width:20px;height:20px"></i>
        </a>
        <div class="avatar" style="width:44px;height:44px;font-size:16px;background:<?= $bg ?>;color:<?= $fg ?>"><?= initials($otherName) ?></div>
        <div class="flex-1">
          <div class="flex items-center gap-8">
            <div class="fw-700 text-primary" style="font-size:15px"><?= clean($otherName) ?></div>
            <?php if ($dem['svc_titre']): ?><span class="badge badge-neutral"><?= clean($dem['svc_titre']) ?></span><?php endif; ?>
          </div>
          <div class="caption mt-4"><?php if ($dem['prix_negocie']): ?><span style="color:var(--orange-600);font-weight:600">Prix négocié : <?= formatPrice((float)$dem['prix_negocie']) ?></span><?php elseif ($dem['prix_propose']): ?><span>Prix proposé : <?= formatPrice((float)$dem['prix_propose']) ?></span><?php endif; ?></div>
        </div>
        <span class="badge <?= $badge ?>"><?= $statLabel ?></span>
      </div>
    </div>

    <!-- Messages -->
    <div id="chatMessages" style="flex:1;overflow-y:auto;padding:8px 4px;display:flex;flex-direction:column;gap:10px;background:var(--bg-subtle);border-radius:12px">
      <?php foreach ($messages as $m):
        $isMine = ($m['id_expediteur'] === $userId);
        $time   = date('H \h i', strtotime($m['date_envoi']));
      ?>
      <?php if ($m['type'] === 'systeme'): ?>
        <div style="text-align:center;font-size:11px;color:var(--fg-tertiary);font-style:italic;padding:4px 0"><?= clean($m['contenu']) ?></div>
      <?php elseif (in_array($m['type'],['proposition_prix','proposition_horaire'])): ?>
        <div class="flex <?= $isMine?'justify-end':'' ?>">
          <div style="max-width:78%">
            <div class="offer-card" style="background:<?= $isMine?'linear-gradient(135deg,#FFF7ED,#FFEDD5)':'#fff' ?>;border:1.5px solid var(--orange-<?= $isMine?'300':'200' ?>);<?= $isMine?'border-bottom-right-radius:6px':'border-bottom-left-radius:6px' ?>">
              <div class="caption uppercase fw-700 mb-8 flex items-center gap-6" style="color:var(--orange-700)">
                <i data-lucide="tag" style="width:12px;height:12px;stroke-width:2.25"></i>
                <?= $isMine ? 'Votre proposition' : 'Proposition de '  . clean($m['expediteur_nom']) ?>
              </div>
              <div class="h3" style="color:var(--neutral-900)"><?= clean($m['valeur_proposition'] ?? '') ?> DT</div>
              <div class="body-sm flex items-center gap-6 mt-4">
                <i data-lucide="clock" style="width:13px;height:13px;stroke-width:2"></i>
                <?= clean($m['contenu']) ?>
              </div>
              <?php if (!$isAdmin && !$isMine && in_array($dem['statut'],['en_attente','negociation'])): ?>
              <div class="flex gap-8 mt-12">
                <form method="post" action="<?= BASE_URL ?>/ajax/action_demande.php" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                  <input type="hidden" name="action" value="accepter">
                  <input type="hidden" name="id_demande" value="<?= $demId ?>">
                  <button type="submit" class="btn btn-success btn-sm"><i data-lucide="check" style="width:14px;height:14px"></i> Accepter</button>
                </form>
                <button onclick="openOffer()" class="btn btn-secondary btn-sm" style="border-color:var(--orange-400);color:var(--orange-700)">
                  <i data-lucide="repeat" style="width:14px;height:14px"></i> Contre-proposer
                </button>
              </div>
              <?php endif; ?>
            </div>
            <div class="caption mt-4" style="text-align:<?= $isMine?'right':'left' ?>;padding:0 6px"><?= $isMine?'Vous':clean($m['expediteur_nom']) ?> · <?= $time ?></div>
          </div>
        </div>
      <?php else: ?>
        <div class="flex <?= $isMine?'justify-end':'' ?>">
          <div style="max-width:70%">
            <div class="bubble <?= $isMine?'bubble-me':'bubble-them' ?>"><?= clean($m['contenu']) ?></div>
            <div class="caption mt-4" style="text-align:<?= $isMine?'right':'left' ?>;padding:0 6px"><?= $isMine?'Vous':clean($m['expediteur_nom']) ?> · <?= $time ?></div>
          </div>
        </div>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <!-- Panneau d'offre (masqué) -->
    <div id="offerPanel" style="display:none;flex-shrink:0">
      <div class="card" style="padding:18px;border-color:var(--orange-300);background:linear-gradient(180deg,#FFF7ED,#fff)">
        <div class="flex items-center justify-between mb-14">
          <div class="caption uppercase fw-700 flex items-center gap-6" style="color:var(--orange-700)">
            <i data-lucide="tag" style="width:14px;height:14px;stroke-width:2.25"></i> Proposer un prix
          </div>
          <button onclick="closeOffer()" style="background:none;border:0;cursor:pointer;color:var(--fg-tertiary)">
            <i data-lucide="x" style="width:16px;height:16px"></i>
          </button>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1.4fr auto;gap:10px">
          <div class="input-wrap">
            <i data-lucide="tag" style="width:18px;height:18px"></i>
            <input id="offerPrice" type="number" placeholder="Prix DT" min="1">
          </div>
          <div class="input-wrap">
            <i data-lucide="calendar" style="width:18px;height:18px"></i>
            <input id="offerWhen" type="text" placeholder="mar. 14 mai · 10 h 00">
          </div>
          <button onclick="sendOffer()" class="btn btn-accent btn-md">
            <i data-lucide="send" style="width:16px;height:16px"></i> Envoyer
          </button>
        </div>
      </div>
    </div>

    <!-- Zone de saisie -->
    <?php if (!$isAdmin && in_array($dem['statut'],['en_attente','negociation','acceptee'])): ?>
    <div id="msgBar" class="card" style="padding:10px;display:flex;align-items:center;gap:8px;flex-shrink:0">
      <button onclick="openOffer()" style="background:var(--orange-50);border:1.5px solid var(--orange-200);border-radius:10px;padding:10px 14px;cursor:pointer;color:var(--orange-700);font-weight:600;font-size:13px;display:inline-flex;align-items:center;gap:6px;white-space:nowrap">
        <i data-lucide="tag" style="width:16px;height:16px;stroke-width:2.25"></i> Proposer un prix
      </button>
      <textarea id="chatInput" placeholder="Écrivez votre message… (Entrée pour envoyer)" rows="1" style="flex:1;border:0;outline:0;font-size:14px;padding:10px 8px;background:transparent;color:var(--fg-primary);resize:none;font-family:inherit"></textarea>
      <button onclick="chatSend()" class="btn btn-primary btn-md">
        <i data-lucide="send" style="width:16px;height:16px"></i> Envoyer
      </button>
    </div>
    <?php else: ?>
    <div class="card card-p16" style="text-align:center;flex-shrink:0">
      <span class="caption">Cette conversation est archivée (statut : <?= $statLabel ?>)</span>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
const DEMANDE_ID  = <?= $demId ?>;
const CSRF_TOKEN  = '<?= generateToken() ?>';
let   lastId      = <?= !empty($messages) ? end($messages)['id'] : 0 ?>;

function scrollBottom() {
    const el = document.getElementById('chatMessages');
    if (el) el.scrollTop = el.scrollHeight;
}
scrollBottom();

function openOffer()  { document.getElementById('offerPanel').style.display='block'; document.getElementById('msgBar').style.display='none'; }
function closeOffer() { document.getElementById('offerPanel').style.display='none';  document.getElementById('msgBar').style.display='flex'; }

async function postMsg(body) {
    const r = await fetch('<?= BASE_URL ?>/ajax/chat_send.php', {
        method:'POST',
        credentials:'same-origin',
        headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},
        body: new URLSearchParams(body)
    });
    return r.json();
}

async function chatSend() {
    const inp = document.getElementById('chatInput');
    const btn = document.querySelector('#msgBar button[onclick="chatSend()"]');
    const msg = inp.value.trim();
    if (!msg) return;
    inp.value = '';
    if (btn) btn.disabled = true;
    try {
        const d = await postMsg({csrf_token:CSRF_TOKEN, id_demande:DEMANDE_ID, contenu:msg, type:'texte'});
        if (!d.success) { inp.value = msg; alert('Erreur : ' + (d.message || 'envoi échoué')); }
        else await fetchMessages();
    } catch(e) { inp.value = msg; }
    finally { if (btn) btn.disabled = false; }
}

async function sendOffer() {
    const price = document.getElementById('offerPrice').value;
    const when  = document.getElementById('offerWhen').value;
    if (!price) { alert('Entrez un prix.'); return; }
    try {
        const d = await postMsg({csrf_token:CSRF_TOKEN, id_demande:DEMANDE_ID, contenu:when||'Sans horaire précisé', type:'proposition_prix', valeur_proposition:price});
        if (!d.success) { alert('Erreur : ' + (d.message || 'envoi échoué')); return; }
        closeOffer();
        await fetchMessages();
    } catch(e) { alert('Erreur réseau.'); }
}

async function fetchMessages() {
    try {
        const r = await fetch(`<?= BASE_URL ?>/ajax/chat_fetch.php?id_demande=${DEMANDE_ID}&last_id=${lastId}`, {credentials:'same-origin'});
        const d = await r.json();
        if (!d.success || !d.messages || !d.messages.length) return;
        const list = document.getElementById('chatMessages');
        d.messages.forEach(m => {
            lastId = Math.max(lastId, m.id);
            const isMine = m.id_expediteur == <?= $userId ?>;
            const div = document.createElement('div');
            div.className = 'flex ' + (isMine ? 'justify-end' : '');
            div.style.marginBottom = '10px';
            if (m.type === 'systeme') {
                div.innerHTML = `<div style="text-align:center;font-size:11px;color:var(--fg-tertiary);font-style:italic;padding:4px 0;width:100%">${esc(m.contenu)}</div>`;
            } else if (m.type === 'proposition_prix') {
                div.innerHTML = `<div style="max-width:78%"><div class="offer-card" style="background:${isMine?'linear-gradient(135deg,#FFF7ED,#FFEDD5)':'#fff'};border:1.5px solid var(--orange-${isMine?'300':'200'});${isMine?'border-bottom-right-radius:6px':'border-bottom-left-radius:6px'}">
                  <div class="caption uppercase fw-700 mb-8" style="color:var(--orange-700)">${isMine?'Votre proposition':'Proposition'}</div>
                  <div class="h3">${esc(m.valeur_proposition)} DT</div>
                  <div class="caption mt-4">${esc(m.contenu)}</div>
                </div><div class="caption mt-4" style="text-align:${isMine?'right':'left'};padding:0 6px">${isMine?'Vous':esc(m.expediteur_nom)} · maintenant</div></div>`;
            } else {
                div.innerHTML = `<div style="max-width:70%"><div class="bubble ${isMine?'bubble-me':'bubble-them'}">${esc(m.contenu)}</div><div class="caption mt-4" style="text-align:${isMine?'right':'left'};padding:0 6px">${isMine?'Vous':esc(m.expediteur_nom)} · maintenant</div></div>`;
            }
            list.appendChild(div);
        });
        scrollBottom();
        if (window.lucide) lucide.createIcons({attrs:{'stroke-width':1.75}});
    } catch(e) {}
}

function esc(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

document.getElementById('chatInput')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); chatSend(); }
});

setInterval(fetchMessages, 3000);
</script>

<?php include 'includes/footer.php'; ?>
