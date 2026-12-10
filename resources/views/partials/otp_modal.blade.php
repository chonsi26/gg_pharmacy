{{-- OTP MODAL — include once in home.blade.php, right after the REGISTER MODAL block:
     @include('partials.otp_modal')
     It must come BEFORE the big <script> that defines openModal()/loginModal, or after it; either works,
     because this partial carries its own script and only uses openModal() when the page loads. --}}
@php($otp = session('otp'))
@if($otp)
<style>
  .otp-input { width: 100%; text-align: center; font-size: 28px; font-weight: 800; letter-spacing: 12px;
               padding: 12px 8px 12px 20px; border: 1.5px solid var(--border); border-radius: 6px; outline: none;
               font-family: 'Montserrat', sans-serif; }
  .otp-input:focus { border-color: var(--red); }
  .otp-meta { text-align: center; font-size: 12px; color: var(--gray); margin: 12px 0 18px; }
  .otp-resend { background: none; border: none; color: var(--red); font-weight: 700; font-size: 12px; cursor: pointer; padding: 0; }
  .otp-resend:disabled { color: #aaa; cursor: not-allowed; }
  .modal-login-btn:disabled { opacity: .6; cursor: not-allowed; }
  .otp-info { background: #f0f8ff; border: 1px solid #bcdcf5; color: #1d5a8a; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 12px; }
</style>

<!-- OTP MODAL -->
<div class="modal-overlay" id="otpModal"
     data-expires-in="{{ max(0, $otp['expires_at'] - now()->timestamp) }}"
     data-resend-in="{{ max(0, $otp['resend_at'] - now()->timestamp) }}"
     data-verify-url="{{ route('otp.verify') }}"
     data-resend-url="{{ route('otp.resend') }}">
  <div class="modal-box">
    <button class="modal-close" id="otpModalClose" aria-label="Close" type="button">&times;</button>
    <div class="modal-logo"><span>{{ strtoupper($settings['site_name'] ?? 'NO PHARMACY NAME') }}</span></div>
    <div class="modal-title">Verify Your Phone Number</div>
    <div class="modal-subtitle">Enter the {{ \App\Services\OtpService::LENGTH }}-digit code we sent to <strong>{{ $otp['phone_masked'] }}</strong></div>

    <div class="modal-alert-error" id="otpError" style="display:none;"></div>
    <div class="otp-info" id="otpInfo" style="display:none;"></div>

    <form id="otpForm" novalidate>
      <div class="modal-field">
        <input type="text" id="otpCode" class="otp-input" inputmode="numeric" autocomplete="one-time-code"
               maxlength="{{ \App\Services\OtpService::LENGTH }}" placeholder="••••••" aria-label="Verification code">
      </div>
      <button type="submit" class="modal-login-btn" id="otpSubmit">VERIFY</button>
    </form>

    <div class="otp-meta">
      Code expires in <strong id="otpExpiry">--:--</strong><br>
      Didn't get it? <button type="button" class="otp-resend" id="otpResend" disabled>Resend code</button>
    </div>
  </div>
</div>

<script>
(function () {
  const modal = document.getElementById('otpModal');
  if (!modal) return;

  const input = document.getElementById('otpCode');
  const form = document.getElementById('otpForm');
  const submitBtn = document.getElementById('otpSubmit');
  const errBox = document.getElementById('otpError');
  const infoBox = document.getElementById('otpInfo');
  const expiryEl = document.getElementById('otpExpiry');
  const resendBtn = document.getElementById('otpResend');
  const csrf = document.querySelector('meta[name="csrf-token"]').content;

  // The server sends "seconds left", so a wrong device clock can't break the timers.
  let expiresAt = Date.now() + Number(modal.dataset.expiresIn) * 1000;
  let resendAt = Date.now() + Number(modal.dataset.resendIn) * 1000;

  function show(box, text) {
    errBox.style.display = 'none'; infoBox.style.display = 'none';
    if (text) { box.textContent = text; box.style.display = ''; }
  }

  function tick() {
    const left = Math.max(0, Math.round((expiresAt - Date.now()) / 1000));
    expiryEl.textContent = left > 0
      ? String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')
      : 'expired';
    const wait = Math.max(0, Math.ceil((resendAt - Date.now()) / 1000));
    resendBtn.disabled = wait > 0;
    resendBtn.textContent = wait > 0 ? 'Resend code (' + wait + 's)' : 'Resend code';
  }
  setInterval(tick, 1000); tick();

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

  input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, ''); });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    show(errBox, '');
    if (input.value.length !== {{ \App\Services\OtpService::LENGTH }}) {
      return show(errBox, 'Please enter the {{ \App\Services\OtpService::LENGTH }}-digit code.');
    }
    submitBtn.disabled = true;
    try {
      const r = await post(modal.dataset.verifyUrl, { code: input.value });
      if (r.ok && r.data.status === 'verified') {
        window.location.href = r.data.redirect || '/';   // full reload: now logged in
        return;
      }
      show(errBox, r.status === 429 ? 'Too many tries. Please wait a minute and try again.'
                                    : (r.data.message || 'Something went wrong. Please try again.'));
      input.select();
    } catch (err) {
      show(errBox, 'Network error. Please check your connection and try again.');
    } finally {
      submitBtn.disabled = false;
    }
  });

  resendBtn.addEventListener('click', async () => {
    show(errBox, '');
    resendBtn.disabled = true;
    try {
      const r = await post(modal.dataset.resendUrl);
      if (r.data.resend_in) resendAt = Date.now() + r.data.resend_in * 1000;
      if (r.data.expires_in && (r.ok)) expiresAt = Date.now() + r.data.expires_in * 1000;
      if (r.ok) { input.value = ''; input.focus(); show(infoBox, 'A new code has been sent to your phone.'); }
      else show(errBox, r.status === 429 && !r.data.message ? 'Too many requests. Please wait a few minutes.'
                                                            : (r.data.message || 'Could not resend the code.'));
    } catch (err) {
      show(errBox, 'Network error. Please try again.');
    }
    tick();
  });

  document.getElementById('otpModalClose').addEventListener('click', () => modal.classList.remove('open'));

  @if(session('otp_modal'))
    document.addEventListener('DOMContentLoaded', () => {
      if (typeof openModal === 'function') openModal(modal); else modal.classList.add('open');
      @if(session('otp_sent') === false)
        show(errBox, 'We could not send the SMS right now. Please tap "Resend code" in a moment.');
      @endif
      input.focus();
    });
  @endif
})();
</script>
@endif
