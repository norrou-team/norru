 <?php
// Exemples : adapte selon ton code
$error_message   = isset($error_message) ? $error_message : '';
$success_message = isset($success_message) ? $success_message : '';
$timeout_ms = 5500; // durée d'affichage (modifiable)
?>

<?php if ($error_message !== ''): ?>
<div class="motion-toast error" id="motion-toast" role="status" aria-live="polite" data-duration="<?= $timeout_ms ?>">
  <div class="mt-inner">
    <div class="mt-left">
      <!-- SVG animé (alerte) -->
      <svg class="mt-svg" viewBox="0 0 24 24" aria-hidden="true">
        <defs>
          <linearGradient id="gErr" x1="0" x2="1">
            <stop offset="0" stop-color="#ff6b6b"/>
            <stop offset="1" stop-color="#e53935"/>
          </linearGradient>
        </defs>
        <g class="mt-svg-group" stroke="url(#gErr)" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="9" class="mt-circle"/>
          <line x1="12" y1="7" x2="12" y2="13" class="mt-line"/>
          <circle cx="12" cy="16.5" r="0.8" class="mt-dot"/>
        </g>
      </svg>
    </div>

    <div class="mt-body">
      <div class="mt-title">Erreur</div>
      <div class="mt-text"><?= htmlspecialchars($error_message) ?></div>
    </div>

    <button class="mt-close" aria-label="Fermer la notification" title="Fermer">
      <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

  </div>
  <div class="mt-progress" aria-hidden="true"></div>
</div>

<?php elseif ($success_message !== ''): ?>
<div class="motion-toast success" id="motion-toast" role="status" aria-live="polite" data-duration="<?= $timeout_ms ?>">
  <div class="mt-inner">
    <div class="mt-left">
      <!-- SVG animé (succès) -->
      <svg class="mt-svg" viewBox="0 0 24 24" aria-hidden="true">
        <defs>
          <linearGradient id="gOk" x1="0" x2="1">
            <stop offset="0" stop-color="#6ee7b7"/>
            <stop offset="1" stop-color="#27ae60"/>
          </linearGradient>
        </defs>
        <g class="mt-svg-group" stroke="url(#gOk)" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 6L9 17l-5-5" class="mt-check"/>
        </g>
      </svg>
    </div>

    <div class="mt-body">
      <div class="mt-title">Succès</div>
      <div class="mt-text"><?= htmlspecialchars($success_message) ?></div>
    </div>

    <button class="mt-close" aria-label="Fermer la notification" title="Fermer">
      <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

  </div>
  <div class="mt-progress" aria-hidden="true"></div>
</div>
<?php endif; ?>

<style>
/* -------------------------
   Motion Pro — Haute Gamme
   ------------------------- */
:root {
  --toast-max-w: 560px;
  --bg: rgba(255,255,255,0.78);
  --glass-blur: 14px;
  --shadow: 0 18px 60px rgba(2,6,23,0.18);
  --radius: 16px;
  --accent-success-start: #6ee7b7;
  --accent-success-end: #27ae60;
  --accent-error-start: #ff6b6b;
  --accent-error-end: #e53935;
}

.motion-toast {
  position: fixed;
  left: 50%;
  top: -160px; /* animation bring-in */
  transform: translateX(-50%) translateY(0) scale(0.98);
  width: calc(92% - 24px);
  max-width: var(--toast-max-w);
  padding: 12px;
  z-index: 120000;
  border-radius: var(--radius);
  background: var(--bg);
  backdrop-filter: blur(var(--glass-blur)) saturate(140%);
  box-shadow: var(--shadow);
  color: #111827;
  transition: transform 520ms cubic-bezier(.2,.9,.3,1), top 520ms cubic-bezier(.2,.9,.3,1), opacity 360ms ease;
  opacity: 0;
  overflow: hidden;
  pointer-events: auto;
  -webkit-font-smoothing: antialiased;
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}

/* visible state */
.motion-toast.show {
  top: 28px;
  transform: translateX(-50%) translateY(0) scale(1);
  opacity: 1;
}

/* hide state */
.motion-toast.hide {
  top: -160px;
  opacity: 0;
  transform: translateX(-50%) translateY(-6px) scale(0.98);
}

/* inner layout */
.mt-inner {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 10px 14px;
  position: relative;
}

/* left icon block */
.mt-left { flex: 0 0 52px; display:flex; align-items:center; justify-content:center; }

.mt-svg { width:52px; height:52px; display:block; }

/* body text */
.mt-body { flex:1 1 auto; min-width:0; }
.mt-title { font-weight:700; font-size:15px; letter-spacing: -0.01em; margin-bottom:4px; color:#0f172a; }
.mt-text { font-size:14px; line-height:1.25; color:#334155; margin:0; max-height:3.5em; overflow:hidden; text-overflow:ellipsis; }

/* close button */
.mt-close {
  flex: 0 0 34px;
  width:34px; height:34px;
  border-radius:10px;
  border:0;
  background:rgba(15,23,42,0.04);
  display:flex; align-items:center; justify-content:center;
  cursor:pointer;
  transition: transform 180ms ease, background 180ms ease, opacity 160ms ease;
  opacity:0.9;
}
.mt-close:hover { transform: translateY(-2px) scale(1.03); background: rgba(15,23,42,0.06); opacity:1; }
.mt-close svg { stroke:#374151; stroke-width:1.8; }

/* progress bar (thin) */
.mt-progress {
  position: absolute;
  left:0; right:0; bottom:0;
  height:5px;
  background: linear-gradient(90deg, rgba(0,0,0,0.06), rgba(0,0,0,0.03));
  overflow:hidden;
}

/* animated filling bar (from full to zero) */
.mt-progress::after {
  content: "";
  display:block;
  height:100%;
  width:100%;
  transform-origin: left center;
  animation: mt-progress var(--mt-duration) linear forwards;
  border-radius: 0 0 12px 12px;
  background: linear-gradient(90deg, var(--accent-start, #6ee7b7), var(--accent-end, #27ae60));
}

/* variant colors */
.motion-toast.success { --accent-start: var(--accent-success-start); --accent-end: var(--accent-success-end); border-left:4px solid rgba(39,174,96,0.12); }
.motion-toast.error   { --accent-start: var(--accent-error-start);   --accent-end: var(--accent-error-end);   border-left:4px solid rgba(229,57,53,0.12); }

/* SVG subtle animation */
.mt-svg-group { stroke-linecap: round; stroke-linejoin: round; }
.mt-circle { stroke-dasharray: 60; stroke-dashoffset: 60; animation: mt-circle-draw 700ms cubic-bezier(.2,.9,.3,1) forwards; transform-origin:center; }
.mt-line, .mt-check, .mt-dot { opacity:0; transform-origin:center; animation: mt-fade-in 420ms ease forwards; animation-delay: 420ms; }

/* touch hint: allow swipe */
.motion-toast.touch-swipe { touch-action: pan-y; }

/* keyframes */
@keyframes mt-circle-draw {
  to { stroke-dashoffset: 0; transform: rotate(0deg); }
}
@keyframes mt-fade-in {
  to { opacity:1; transform: translateY(0) scale(1); }
}
@keyframes mt-progress {
  from { transform: scaleX(1); }
  to   { transform: scaleX(0); }
}

/* reduced motion */
@media (prefers-reduced-motion: reduce) {
  .motion-toast, .mt-circle, .mt-progress::after { transition: none !important; animation: none !important; transform:none !important; }
  .motion-toast { top: 24px; opacity:1; }
}
</style>

<script>
/* Motion Pro — control JS
   - apparition/disparition
   - son (WebAudio)
   - pause on hover
   - close button
   - swipe to dismiss (touch)
   - accessibility focus management
*/

(function(){
  const toast = document.getElementById('motion-toast');
  if (!toast) return;

  // Duration from data attribute (fallback)
  const defaultDuration = parseInt(toast.dataset.duration || 5500, 10);
  const mtDurationSec = Math.max(800, defaultDuration);
  // store to css variable for animation
  toast.style.setProperty('--mt-duration', `${mtDurationSec}ms`);

  // Set accent colors for progress via computed CSS variable (already in CSS using --accent-start/end)

  // Play subtle sound (only if not reduced-motion and allowed)
  function playTone(type='soft') {
    try {
      if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const now = ctx.currentTime;
      const o = ctx.createOscillator();
      const g = ctx.createGain();
      // soft short "pop" or success chirp
      if (type === 'success') {
        o.type = 'sine';
        o.frequency.setValueAtTime(880, now);
        o.frequency.exponentialRampToValueAtTime(660, now + 0.09);
        g.gain.setValueAtTime(0.0001, now);
        g.gain.exponentialRampToValueAtTime(0.12, now + 0.01);
      } else {
        o.type = 'sine';
        o.frequency.setValueAtTime(520, now);
        o.frequency.exponentialRampToValueAtTime(420, now + 0.09);
        g.gain.setValueAtTime(0.0001, now);
        g.gain.exponentialRampToValueAtTime(0.14, now + 0.01);
      }
      o.connect(g); g.connect(ctx.destination);
      o.start(now);
      g.gain.exponentialRampToValueAtTime(0.0001, now + 0.28);
      o.stop(now + 0.3);
      // close context after a little while to free resources
      setTimeout(()=> { try{ ctx.close(); } catch(e){} }, 800);
    } catch(e){ /* ignore audio errors (autoplay/sandbox) */ }
  }

  // choose type by variant
  if (toast.classList.contains('success')) playTone('success');
  else playTone('soft');

  // Show
  requestAnimationFrame(()=> {
    toast.classList.add('show');
  });

  // Pause/Resume logic for progress bar and hiding
  let hideTimeout = null;
  let startTime = performance.now();
  let remaining = mtDurationSec;
  let paused = false;

  function scheduleHide(ms) {
    clearTimeout(hideTimeout);
    hideTimeout = setTimeout(hideNow, ms);
  }
  function hideNow() {
    toast.classList.remove('show'); toast.classList.add('hide');
    // after transition remove
    setTimeout(()=> { if (toast && toast.parentNode) toast.remove(); }, 520);
  }

  scheduleHide(remaining);

  // Pause on hover/focus
  const progressEl = toast.querySelector('.mt-progress::after'); // doesn't fetch pseudo, so we manage timings manually

  function pauseTimer() {
    if (paused) return;
    paused = true;
    // compute remaining
    remaining = Math.max(0, mtDurationSec - (performance.now() - startTime));
    clearTimeout(hideTimeout);
    // freeze CSS animation: set inline style to pause
    toast.querySelector('[style]').style = toast.querySelector('[style]').style; // noop to avoid linter
    toast.style.animationPlayState = 'paused';
    // also pause pseudo by injecting a paused class
    toast.classList.add('paused');
  }
  function resumeTimer() {
    if (!paused) return;
    paused = false;
    startTime = performance.now();
    scheduleHide(remaining);
    toast.style.animationPlayState = 'running';
    toast.classList.remove('paused');
  }

  // hover & focus
  toast.addEventListener('mouseenter', pauseTimer);
  toast.addEventListener('mouseleave', resumeTimer);
  toast.addEventListener('focusin', pauseTimer);
  toast.addEventListener('focusout', resumeTimer);

  // close button
  const closeBtn = toast.querySelector('.mt-close');
  if (closeBtn) {
    closeBtn.addEventListener('click', (e) => { e.preventDefault(); hideNow(); });
  }

  // keyboard: Esc to close
  document.addEventListener('keydown', function onEsc(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      hideNow();
      document.removeEventListener('keydown', onEsc);
    }
  });

  // touch swipe to dismiss
  let startY = null;
  let currentY = null;
  let touching = false;
  function onTouchStart(e) {
    if (e.touches.length !== 1) return;
    touching = true;
    startY = e.touches[0].clientY;
    currentY = startY;
    toast.classList.add('touch-swipe');
    pauseTimer();
  }
  function onTouchMove(e) {
    if (!touching) return;
    currentY = e.touches[0].clientY;
    const diff = currentY - startY;
    if (diff < -6) { // dragging up
      toast.style.transform = `translateX(-50%) translateY(${diff}px) scale(${1 - Math.min(0.06, Math.abs(diff)/120)})`;
      toast.style.opacity = `${Math.max(0.4, 1 - Math.abs(diff)/160)}`;
    }
  }
  function onTouchEnd(e) {
    if (!touching) return;
    touching = false;
    const diff = currentY - startY;
    toast.classList.remove('touch-swipe');
    // if pulled enough -> dismiss
    if (diff < -56) {
      hideNow();
    } else {
      // restore
      toast.style.transition = 'transform 280ms cubic-bezier(.2,.9,.3,1), opacity 240ms ease';
      toast.style.transform = '';
      toast.style.opacity = '';
      setTimeout(()=> { toast.style.transition = ''; }, 300);
      resumeTimer();
    }
  }
  toast.addEventListener('touchstart', onTouchStart, {passive:true});
  toast.addEventListener('touchmove', onTouchMove, {passive:true});
  toast.addEventListener('touchend', onTouchEnd);

  // Focus management: allow screen reader users to get focus
  toast.setAttribute('tabindex', '-1');
  setTimeout(()=> { try{ toast.focus(); } catch(e){} }, 500);

  // Ensure removal if user navigates away quickly
  window.addEventListener('pagehide', ()=> { try{ if (toast && toast.parentNode) toast.remove(); } catch(e){} });

  // Accessibility: announce via ARIA live already set on element role=status aria-live=polite
})();
</script>