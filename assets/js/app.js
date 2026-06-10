// Sticky nav blur on scroll
(function () {
  const nav = document.querySelector('.site-nav');
  if (!nav) return;
  window.addEventListener('scroll', function () {
    nav.classList.toggle('scrolled', window.scrollY > 24);
  }, { passive: true });
})();

// Chat send message
function chatSend() {
  const input = document.getElementById('chatInput');
  if (!input || !input.value.trim()) return;
  const list = document.getElementById('chatMessages');
  const msg = input.value.trim();
  input.value = '';
  const now = new Date();
  const time = now.getHours().toString().padStart(2, '0') + ' h ' + now.getMinutes().toString().padStart(2, '0');
  const div = document.createElement('div');
  div.className = 'flex justify-end';
  div.style.marginBottom = '10px';
  div.innerHTML = `
    <div style="max-width:70%">
      <div class="bubble bubble-me">${escapeHtml(msg)}</div>
      <div class="text-xs text-tertiary mt-4" style="text-align:right;padding:0 6px">Vous · ${time}</div>
    </div>`;
  list.appendChild(div);
  list.scrollTop = list.scrollHeight;
}

function escapeHtml(str) {
  return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

// Chat enter key
document.addEventListener('DOMContentLoaded', function () {
  const inp = document.getElementById('chatInput');
  if (inp) inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') chatSend(); });

  // Offer panel toggle
  const offerBtn = document.getElementById('offerToggleBtn');
  const offerPanel = document.getElementById('offerPanel');
  const msgBar = document.getElementById('msgBar');
  if (offerBtn) {
    offerBtn.addEventListener('click', function () {
      offerPanel.style.display = 'block';
      msgBar.style.display = 'none';
    });
  }
  const cancelOffer = document.getElementById('cancelOffer');
  if (cancelOffer) {
    cancelOffer.addEventListener('click', function () {
      offerPanel.style.display = 'none';
      msgBar.style.display = 'flex';
    });
  }
  const sendOffer = document.getElementById('sendOffer');
  if (sendOffer) {
    sendOffer.addEventListener('click', function () {
      const price = document.getElementById('offerPrice').value || '50';
      const when = document.getElementById('offerWhen').value || 'mar. 14 mai · 10 h 00';
      const list = document.getElementById('chatMessages');
      const div = document.createElement('div');
      div.className = 'flex justify-end';
      div.style.marginBottom = '10px';
      div.innerHTML = `
        <div style="max-width:78%">
          <div class="offer-card" style="background:linear-gradient(135deg,#FFF7ED,#FFEDD5);border:1.5px solid var(--orange-300);border-bottom-right-radius:6px">
            <div class="text-xs fw-700 uppercase mb-8" style="color:var(--orange-700);display:flex;align-items:center;gap:5px">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
              Votre proposition
            </div>
            <div class="h3" style="color:var(--neutral-900)">${escapeHtml(price)} DT</div>
            <div class="text-sm text-secondary flex items-center gap-6 mt-4">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              ${escapeHtml(when)}
            </div>
          </div>
          <div class="text-xs text-tertiary mt-4" style="text-align:right;padding:0 6px">Vous · maintenant</div>
        </div>`;
      list.appendChild(div);
      list.scrollTop = list.scrollHeight;
      offerPanel.style.display = 'none';
      msgBar.style.display = 'flex';
    });
  }

  // Scroll chat to bottom on load
  const chatList = document.getElementById('chatMessages');
  if (chatList) chatList.scrollTop = chatList.scrollHeight;

  // Admin sidebar active link
  document.querySelectorAll('.sidebar-link').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
      link.classList.add('active');
    });
  });

  // Filter range value display
  const priceRange = document.getElementById('priceRange');
  const priceDisplay = document.getElementById('priceDisplay');
  if (priceRange && priceDisplay) {
    priceRange.addEventListener('input', function () {
      priceDisplay.textContent = priceRange.value + ' DT/h';
    });
  }

  // Role selector buttons
  document.querySelectorAll('.role-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    });
  });
});
