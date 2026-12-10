{{-- FORGOT PASSWORD — 3 modals (phone number -> SMS code -> new password).
     Include once in home.blade.php, after @include('partials.otp_modal'):
     @include('partials.forgot_password_modals') --}}
<style>
  .fp-code { width: 100%; text-align: center; font-size: 28px; font-weight: 800; letter-spacing: 12px;
             padding: 12px 8px 12px 20px; border: 1.5px solid var(--border); border-radius: 6px; outline: none;
             font-family: 'Montserrat', sans-serif; }
  .fp-code:focus { border-color: var(--red); }
  .fp-meta { text-align: center; font-size: 12px; color: var(--gray); margin: 12px 0 18px; }
  .fp-link { background: none; border: none; color: var(--red); font-weight: 700; font-size: 12px; cursor: pointer; padding: 0; }
  .fp-link:disabled { color: #aaa; cursor: not-allowed; }
  .fp-back { text-align: center; font-size: 12px; margin-top: 16px; }
  .fp-info { background: #f0f8ff; border: 1px solid #bcdcf5; color: #1d5a8a; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; }
  .modal-alert-success { background: #f0fff4; border: 1px solid #b7e4c7; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; color: #1b6b3a; }
  #fpPhoneModal .modal-login-btn:disabled, #fpOtpModal .modal-login-btn:disabled, #fpResetModal .modal-login-btn:disabled { opacity: .6; cursor: not-allowed; }
</style>

<div id="fpRoot"
     data-send-url="{{ route('forgot.send') }}"
     data-resend-url="{{ route('forgot.resend') }}"
     data-verify-url="{{ route('forgot.verify') }}"
     data-reset-url="{{ route('forgot.reset') }}"></div>

<!-- FORGOT PASSWORD · STEP 1: PHONE NUMBER -->
<div class="modal-overlay" id="fpPhoneModal">
  <div class="modal-box">
    <button class="modal-close" data-fp-close aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Forgot Your Password?</div>
    <div class="modal-subtitle">Enter your registered phone number and we'll text you a verification code</div>

    <div class="modal-alert-error" data-fp-error style="display:none;"></div>

    <form id="fpPhoneForm" novalidate>
      <div class="modal-field">
        <label for="fpPhone">Phone Number</label>
        <input type="text" id="fpPhone" inputmode="tel" autocomplete="tel" placeholder="09XXXXXXXXX">
      </div>
      <button type="submit" class="modal-login-btn" id="fpPhoneSubmit">SEND CODE</button>
    </form>
    <div class="fp-back"><button type="button" class="fp-link" data-fp-to-login>&larr; Back to log in</button></div>
  </div>
</div>

<!-- FORGOT PASSWORD · STEP 2: ENTER THE SMS CODE -->
<div class="modal-overlay" id="fpOtpModal">
  <div class="modal-box">
    <button class="modal-close" data-fp-close aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Enter Verification Code</div>
    <div class="modal-subtitle">If that number is registered, we sent a {{ \App\Services\OtpService::LENGTH }}-digit code to <strong id="fpMasked">your phone</strong></div>

    <div class="modal-alert-error" data-fp-error style="display:none;"></div>
    <div class="fp-info" data-fp-info style="display:none;"></div>

    <form id="fpOtpForm" novalidate>
      <div class="modal-field">
        <input type="text" id="fpCode" class="fp-code" inputmode="numeric" autocomplete="one-time-code"
               maxlength="{{ \App\Services\OtpService::LENGTH }}" placeholder="••••••" aria-label="Verification code">
      </div>
      <button type="submit" class="modal-login-btn" id="fpOtpSubmit">VERIFY CODE</button>
    </form>
    <div class="fp-meta">
      Code expires in <strong id="fpExpiry">--:--</strong><br>
      Didn't get it? <button type="button" class="fp-link" id="fpResend" disabled>Resend code</button>
    </div>
    <div class="fp-back"><button type="button" class="fp-link" id="fpChangeNumber">Use a different number</button></div>
  </div>
</div>

<!-- FORGOT PASSWORD · STEP 3: NEW PASSWORD -->
<div class="modal-overlay" id="fpResetModal">
  <div class="modal-box">
    <button class="modal-close" data-fp-close aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Create a New Password</div>
    <div class="modal-subtitle">Your code was accepted. Choose a new password (at least 8 characters)</div>

    <div class="modal-alert-error" data-fp-error style="display:none;"></div>

    <form id="fpResetForm" novalidate>
      <div class="modal-field">
        <label for="fpNewPassword">New Password</label>
        <div class="pw-wrap">
          <input type="password" id="fpNewPassword" autocomplete="new-password" placeholder="Enter a new password">
          <button type="button" class="pw-toggle" data-target="fpNewPassword" aria-label="Show password" aria-pressed="false" title="Show password"><i class="fas fa-eye"></i></button>
        </div>
      </div>
      <div class="modal-field">
        <label for="fpNewPasswordConfirm">Confirm New Password</label>
        <div class="pw-wrap">
          <input type="password" id="fpNewPasswordConfirm" autocomplete="new-password" placeholder="Repeat the new password">
          <button type="button" class="pw-toggle" data-target="fpNewPasswordConfirm" aria-label="Show password" aria-pressed="false" title="Show password"><i class="fas fa-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="modal-login-btn" id="fpResetSubmit">SAVE NEW PASSWORD</button>
    </form>
  </div>
</div>

<script>
(function () {
  const $ = (id) => document.getElementById(id);
  const root = $('fpRoot');
  const loginM = $('loginModal');
  const phoneM = $('fpPhoneModal'), otpM = $('fpOtpModal'), resetM = $('fpResetModal');
  const steps = [phoneM, otpM, resetM];
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const CODE_LEN = {{ \App\Services\OtpService::LENGTH }};

  // ── helpers ────────────────────────────────────────────────────────────
  function showStep(modal) {
    [loginM, ...steps].forEach(m => m && m.classList.remove('open'));
    clearMessages();
    modal.classList.add('open');
  }
  function closeAll() { steps.forEach(m => m.classList.remove('open')); }
  function box(modal, sel) { return modal.querySelector(sel); }
  function say(modal, kind, text) {            // kind: 'error' | 'info'
    const e = box(modal, '[data-fp-error]'), i = box(modal, '[data-fp-info]');
    if (e) e.style.display = 'none';
    if (i) i.style.display = 'none';
    const target = kind === 'info' ? i : e;
    if (target && text) { target.textContent = text; target.style.display = ''; }
  }
  function clearMessages() { steps.forEach(m => say(m, 'error', '')); }
  async function post(url, body) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(body || {}),
    });
    let data = {};
    try { data = await res.json(); } catch (e) {}
    return { ok: res.ok, status: res.status, data };
  }
  function firstError(data, fallback) {
    if (data && data.errors) { const k = Object.keys(data.errors)[0]; if (k) return data.errors[k][0]; }
    return (data && data.message) || fallback;
  }
  function hidePasswords() {
    ['fpNewPassword', 'fpNewPasswordConfirm'].forEach(id => {
      const inp = $(id); if (!inp) return; inp.type = 'password'; inp.value = '';
      const b = resetM.querySelector('.pw-toggle[data-target="' + id + '"]');
      if (b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); const ic = b.querySelector('i'); if (ic) ic.className = 'fas fa-eye'; }
    });
  }
  function restart(message) {                  // session lost: go back to step 1
    hidePasswords();
    showStep(phoneM);
    if (message) say(phoneM, 'error', message);
  }

  // ── timers (server sends "seconds left", so a wrong device clock can't break them) ──
  let expiresAt = 0, resendAt = 0;
  function startTimers(expiresIn, resendIn) {
    expiresAt = Date.now() + (expiresIn || 0) * 1000;
    resendAt  = Date.now() + (resendIn  || 0) * 1000;
    tick();
  }
  function tick() {
    const left = Math.max(0, Math.round((expiresAt - Date.now()) / 1000));
    $('fpExpiry').textContent = left > 0
      ? String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') : 'expired';
    const wait = Math.max(0, Math.ceil((resendAt - Date.now()) / 1000));
    $('fpResend').disabled = wait > 0;
    $('fpResend').textContent = wait > 0 ? 'Resend code (' + wait + 's)' : 'Resend code';
  }
  setInterval(tick, 1000);

  // ── open the flow from the login modal ──────────────────────────────────
  document.addEventListener('click', (e) => {
    if (e.target.closest('#forgotPasswordLink')) {
      e.preventDefault();
      const loginField = $('loginEmail');
      const typed = loginField ? loginField.value.trim() : '';
      if (typed && !typed.includes('@')) $('fpPhone').value = typed;   // reuse a phone number they already typed
      showStep(phoneM);
      $('fpPhone').focus();
    }
    if (e.target.closest('[data-fp-to-login]')) { e.preventDefault(); closeAll(); loginM && loginM.classList.add('open'); }
    if (e.target.closest('[data-fp-close]')) { closeAll(); }
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
  $('fpChangeNumber').addEventListener('click', () => { showStep(phoneM); $('fpPhone').focus(); });

  // ── step 1: send the code ────────────────────────────────────────────────
  $('fpPhoneForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const phone = $('fpPhone').value.trim();
    if (!phone) return say(phoneM, 'error', 'Please enter your phone number.');
    const btn = $('fpPhoneSubmit'); btn.disabled = true;
    try {
      const r = await post(root.dataset.sendUrl, { contact_number: phone });
      if (r.ok) {
        $('fpMasked').textContent = r.data.phone_masked || 'your phone';
        $('fpCode').value = '';
        startTimers(r.data.expires_in, r.data.resend_in);
        showStep(otpM);
        $('fpCode').focus();
      } else {
        say(phoneM, 'error', r.status === 429 ? 'Too many requests. Please wait a few minutes and try again.'
                                              : firstError(r.data, 'Something went wrong. Please try again.'));
      }
    } catch (err) { say(phoneM, 'error', 'Network error. Please check your connection and try again.'); }
    finally { btn.disabled = false; }
  });

  // ── step 2: verify the code ──────────────────────────────────────────────
  $('fpCode').addEventListener('input', (e) => { e.target.value = e.target.value.replace(/\D/g, ''); });

  $('fpOtpForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const code = $('fpCode').value;
    if (code.length !== CODE_LEN) return say(otpM, 'error', 'Please enter the ' + CODE_LEN + '-digit code.');
    const btn = $('fpOtpSubmit'); btn.disabled = true;
    try {
      const r = await post(root.dataset.verifyUrl, { code });
      if (r.ok && r.data.status === 'verified') {
        hidePasswords();
        showStep(resetM);
        $('fpNewPassword').focus();
      } else if (r.data.session_expired) {
        restart(r.data.message);
      } else {
        say(otpM, 'error', r.status === 429 ? 'Too many tries. Please wait a minute and try again.'
                                            : firstError(r.data, 'Something went wrong. Please try again.'));
        $('fpCode').select();
      }
    } catch (err) { say(otpM, 'error', 'Network error. Please check your connection and try again.'); }
    finally { btn.disabled = false; }
  });

  $('fpResend').addEventListener('click', async () => {
    say(otpM, 'error', '');
    $('fpResend').disabled = true;
    try {
      const r = await post(root.dataset.resendUrl);
      if (r.data.session_expired) return restart(r.data.message);
      if (r.data.resend_in) resendAt = Date.now() + r.data.resend_in * 1000;
      if (r.ok) {
        if (r.data.expires_in) expiresAt = Date.now() + r.data.expires_in * 1000;
        $('fpCode').value = ''; $('fpCode').focus();
        say(otpM, 'info', 'A new code has been sent if the number is registered.');
      } else {
        say(otpM, 'error', r.status === 429 && !r.data.message ? 'Too many requests. Please wait a few minutes.'
                                                               : firstError(r.data, 'Could not resend the code.'));
      }
    } catch (err) { say(otpM, 'error', 'Network error. Please try again.'); }
    tick();
  });

  // ── step 3: save the new password ────────────────────────────────────────
  $('fpResetForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const pw = $('fpNewPassword').value, pw2 = $('fpNewPasswordConfirm').value;
    if (pw.length < 8) return say(resetM, 'error', 'The password must be at least 8 characters.');
    if (pw !== pw2)    return say(resetM, 'error', 'The passwords do not match.');
    const btn = $('fpResetSubmit'); btn.disabled = true;
    try {
      const r = await post(root.dataset.resetUrl, { password: pw, password_confirmation: pw2 });
      if (r.ok && r.data.status === 'reset') {
        window.location.href = r.data.redirect || '/';   // home page, login modal opens with a success note
        return;
      }
      if (r.data.session_expired) return restart(r.data.message);
      say(resetM, 'error', firstError(r.data, 'Something went wrong. Please try again.'));
    } catch (err) { say(resetM, 'error', 'Network error. Please check your connection and try again.'); }
    finally { btn.disabled = false; }
  });

  @if(session('password_reset_success'))
    // Password was just changed: show the login modal (it carries a success note).
    document.addEventListener('DOMContentLoaded', () => { loginM && loginM.classList.add('open'); });
  @endif
})();
</script>
