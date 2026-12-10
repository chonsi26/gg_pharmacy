/**
 * public/js/cart.js
 *
 * Shared "add to cart" behavior for the product page and product cards.
 * Talks to CartController@add / CartController@count and reports back
 * to whatever page includes it via custom events, so each page can
 * decide how to show its own login modal / toast / cart badge:
 *
 *   cart:guest  — visitor isn't logged in; show the login modal
 *   cart:added  — item was added; detail = { message, cart_count, cart_quantity }
 *   cart:limit  — stock limit reached / out of stock; cart.js shows its own
 *                 modal (CartUI.showLimitModal). detail = { status, message,
 *                 max?, in_cart?, can_add? }
 *   cart:error  — any other failure; detail = { message }
 */
(function () {
  const script = document.currentScript;
  const addUrl = script?.dataset.addUrl || '/cart/add';
  const countUrl = script?.dataset.countUrl || '/cart/count';
  const cartUrl = script?.dataset.cartUrl || '/cart';

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  }

  function updateCartBadges(count) {
    document.querySelectorAll('.cart-badge').forEach((el) => {
      el.textContent = count;
    });
  }

  function addToCart(productId, quantity, triggerEl) {
    if (!productId) return;

    if (triggerEl) {
      triggerEl.disabled = true;
      triggerEl.classList.add('is-loading');
    }

    fetch(addUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
      },
      body: JSON.stringify({ product_id: productId, quantity: quantity || 1 }),
    })
      .then(async (res) => {
        const data = await res.json().catch(() => ({}));

        if (res.status === 401 || data.status === 'guest') {
          document.dispatchEvent(new CustomEvent('cart:guest', { detail: data }));
          return;
        }

        if (res.status === 422 && (data.status === 'limit' || data.status === 'out_of_stock')) {
          // Stock cap reached: nothing was added, so don't touch the badge.
          // Shown in a modal (cart:limit) instead of the generic error toast.
          document.dispatchEvent(new CustomEvent('cart:limit', { detail: data }));
          return;
        }

        if (!res.ok) {
          document.dispatchEvent(new CustomEvent('cart:error', { detail: data }));
          return;
        }

        updateCartBadges(data.cart_count ?? 0);
        document.dispatchEvent(new CustomEvent('cart:added', { detail: data }));
      })
      .catch(() => {
        document.dispatchEvent(
          new CustomEvent('cart:error', { detail: { message: 'Network error. Please try again.' } })
        );
      })
      .finally(() => {
        if (triggerEl) {
          triggerEl.disabled = false;
          triggerEl.classList.remove('is-loading');
        }
      });
  }


  // ── Limit-reached modal ───────────────────────────────────────────────────
  // Self-contained (injects its own markup + styles once), so it works on
  // every page that loads cart.js without touching the blade files.
  let limitModal = null;
  let lastFocus = null;

  function buildLimitModal() {
    const style = document.createElement('style');
    style.textContent = `
      .cart-limit-overlay{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.5)}
      .cart-limit-overlay.is-open{display:flex}
      .cart-limit-box{background:#fff;color:#222;width:100%;max-width:380px;border-radius:14px;padding:24px 22px 20px;text-align:center;box-shadow:0 12px 40px rgba(0,0,0,.25);font-family:inherit}
      .cart-limit-icon{width:52px;height:52px;margin:0 auto 12px;border-radius:50%;background:#fdecea;color:#dc2626;font-size:26px;font-weight:700;line-height:52px}
      .cart-limit-title{margin:0 0 8px;font-size:18px;font-weight:700}
      .cart-limit-msg{margin:0 0 18px;font-size:14px;line-height:1.5;color:#555}
      .cart-limit-actions{display:flex;gap:10px;justify-content:center}
      .cart-limit-btn{flex:1;border:0;border-radius:8px;padding:10px 14px;font-size:14px;font-weight:600;cursor:pointer;background:#16a34a;color:#fff;text-decoration:none;display:inline-block}
      .cart-limit-btn.secondary{background:#eee;color:#333}
    `;
    document.head.appendChild(style);

    const overlay = document.createElement('div');
    overlay.className = 'cart-limit-overlay';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'cartLimitTitle');
    overlay.innerHTML = `
      <div class="cart-limit-box">
        <div class="cart-limit-icon" aria-hidden="true">&#10005;</div>
        <h3 class="cart-limit-title" id="cartLimitTitle"></h3>
        <p class="cart-limit-msg"></p>
        <div class="cart-limit-actions">
          <button type="button" class="cart-limit-btn secondary js-limit-close">OK</button>
          <a class="cart-limit-btn js-limit-cart" href="${cartUrl}">View cart</a>
        </div>
      </div>`;
    document.body.appendChild(overlay);

    overlay.addEventListener('click', (e) => {
      if (e.target === overlay || e.target.closest('.js-limit-close')) hideLimitModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay.classList.contains('is-open')) hideLimitModal();
    });

    return overlay;
  }

  function showLimitModal(detail) {
    detail = typeof detail === 'string' ? { message: detail } : detail || {};
    if (!limitModal) limitModal = buildLimitModal();

    const outOfStock = detail.status === 'out_of_stock';
    limitModal.querySelector('.cart-limit-title').textContent = detail.title || (outOfStock ? 'Out of stock' : 'Limit reached');
    limitModal.querySelector('.cart-limit-msg').textContent =
      detail.message || 'You have reached the maximum available quantity for this product.';

    // Already on the cart page? No need to offer a link to it.
    const cartLink = limitModal.querySelector('.js-limit-cart');
    cartLink.style.display = location.pathname.replace(/\/$/, '') === new URL(cartLink.href).pathname.replace(/\/$/, '') ? 'none' : '';

    lastFocus = document.activeElement;
    limitModal.classList.add('is-open');
    limitModal.querySelector('.js-limit-close').focus();
  }

  function hideLimitModal() {
    if (!limitModal) return;
    limitModal.classList.remove('is-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  document.addEventListener('cart:limit', (e) => showLimitModal(e.detail));

  function refreshCartCount() {
    fetch(countUrl, { headers: { Accept: 'application/json' } })
      .then((res) => res.json())
      .then((data) => updateCartBadges(data.cart_count ?? 0))
      .catch(() => {});
  }

  // Delegate from document so this works for cards rendered inside
  // carousels, search results, or anything added to the page later.
  document.addEventListener('click', function (e) {
    const addBtn = e.target.closest('.js-add-to-cart');
    if (addBtn) {
      e.preventDefault();
      e.stopPropagation();

      const productId = addBtn.dataset.productId;
      const qtyTarget = addBtn.dataset.qtyTarget;
      const qtyInput = qtyTarget ? document.querySelector(qtyTarget) : null;
      const quantity = qtyInput
        ? parseInt(qtyInput.value, 10) || 1
        : parseInt(addBtn.dataset.quantity || '1', 10);

      addToCart(productId, quantity, addBtn);
      return;
    }

    const qtyBtn = e.target.closest('.js-qty-btn');
    if (qtyBtn) {
      e.preventDefault();
      e.stopPropagation();

      const target = document.querySelector(qtyBtn.dataset.qtyTarget);
      if (!target) return;

      const min = parseInt(target.min || '1', 10);
      const max = (target.max ? parseInt(target.max, 10) : Infinity);
      let value = parseInt(target.value, 10) || min;
      value += qtyBtn.dataset.qtyStep === 'minus' ? -1 : 1;
      target.value = Math.max(min, Math.min(max, value));
    }
  });

  window.CartUI = { addToCart, refreshCartCount, updateCartBadges, showLimitModal, hideLimitModal };

  document.addEventListener('DOMContentLoaded', refreshCartCount);
})();