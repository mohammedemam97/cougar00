// ==========================================================================
// LaptopZone - Shopping Cart Logic (localStorage based)
// ==========================================================================

const CART_STORAGE_KEY = 'laptopzone_cart';

window.Cart = {
  // Get all items in cart
  getItems() {
    try {
      const items = localStorage.getItem(CART_STORAGE_KEY);
      if (!items) return [];
      const parsed = JSON.parse(items);
      if (!Array.isArray(parsed)) return [];
      return parsed.slice(0, 50).map(item => ({
        id: Number(item?.id) || 0,
        name: String(item?.name || ''),
        brand: String(item?.brand || ''),
        category: String(item?.category || ''),
        price: Math.max(0, Number(item?.price) || 0),
        originalPrice: Math.max(0, Number(item?.originalPrice) || 0),
        image: String(item?.image || ''),
        specs: item?.specs && typeof item.specs === 'object' ? item.specs : null,
        quantity: Math.max(1, Math.min(10, Number(item?.quantity) || 1))
      })).filter(item => item.id > 0);
    } catch (e) {
      console.error('Error reading cart from localStorage', e);
      return [];
    }
  },

  // Save items to cart
  saveItems(items) {
    try {
      localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
      this.updateCartBadge();
      window.dispatchEvent(new CustomEvent('cart-updated', { detail: { items } }));
    } catch (e) {
      console.error('Error saving cart to localStorage', e);
    }
  },

  // Add item or increment quantity
  addItem(product, quantity = 1) {
    const items = this.getItems();
    const existingIndex = items.findIndex(item => item.id === product.id);

    if (existingIndex > -1) {
      items[existingIndex].quantity += quantity;
    } else {
      items.push({
        id: product.id,
        name: product.name,
        brand: product.brand,
        category: product.category,
        price: product.price,
        originalPrice: product.originalPrice,
        image: product.image,
        specs: product.specs ? {
          processor: product.specs.processor,
          ram: product.specs.ram,
          storage: product.specs.storage
        } : null,
        quantity: quantity
      });
    }

    this.saveItems(items);
    if (window.showToast) {
      window.showToast('Added to cart', 'success');
    }
    return items;
  },

  // Remove item by id
  removeItem(id) {
    let items = this.getItems();
    const removedItem = items.find(item => item.id === id);
    items = items.filter(item => item.id !== id);
    this.saveItems(items);
    if (window.showToast && removedItem) {
      window.showToast('Removed from cart', 'info');
    }
    return items;
  },

  // Update item quantity
  updateQuantity(id, quantity) {
    let items = this.getItems();
    if (quantity <= 0) {
      return this.removeItem(id);
    }

    const item = items.find(item => item.id === id);
    if (item) {
      item.quantity = Math.max(1, Math.min(10, Number(quantity) || 1));
      this.saveItems(items);
    }
    return items;
  },

  // Get total price
  getSubtotal() {
    const items = this.getItems();
    return items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
  },

  // Get shipping fee ($0 if >= $500, else $29)
  getShipping() {
    const subtotal = this.getSubtotal();
    if (subtotal === 0) return 0;
    const cfg = window.STORE_SETTINGS || {};
    const freeMin = Number(cfg.freeShippingMin ?? 500);
    const fee = Number(cfg.shippingFee ?? 29);
    return subtotal >= freeMin ? 0 : fee;
  },

  // Tax disabled (0%)
  getTax() {
    const subtotal = this.getSubtotal();
    const rate = 0;
    return Math.round(subtotal * (rate / 100) * 100) / 100;
  },

  // Get grand total
  getTotal() {
    const subtotal = this.getSubtotal();
    if (subtotal === 0) return 0;
    return Math.round((subtotal + this.getShipping() + this.getTax()) * 100) / 100;
  },

  // Get total count of units in cart
  getCount() {
    const items = this.getItems();
    return items.reduce((sum, item) => sum + item.quantity, 0);
  },

  // Empty cart
  clear() {
    localStorage.removeItem(CART_STORAGE_KEY);
    this.updateCartBadge();
    window.dispatchEvent(new CustomEvent('cart-updated', { detail: { items: [] } }));
  },

  // Update badge UI across navbar
  updateCartBadge() {
    const count = this.getCount();
    const badges = document.querySelectorAll('.cart-count');
    badges.forEach(badge => {
      badge.textContent = count;
      badge.classList.remove('pulse');
      // trigger reflow
      void badge.offsetWidth;
      badge.classList.add('pulse');
      if (count > 0) {
        badge.style.display = 'inline-flex';
      } else {
        badge.style.display = 'inline-flex'; // show 0
      }
    });
  }
};

// Initialize badge when script loads
document.addEventListener('DOMContentLoaded', () => {
  window.Cart.updateCartBadge();
});



// ========================================================================== 
// Direct Network International checkout
// Clicking Checkout / Buy Now creates the N-Genius order immediately and
// redirects the customer straight to Network International's hosted pay page.
// ========================================================================== 
window.startNetworkCheckout = async function startNetworkCheckout(event) {
  if (event) event.preventDefault();

  const items = window.Cart ? window.Cart.getItems() : [];
  if (!items.length) {
    if (window.showToast) window.showToast('Your cart is empty.', 'error');
    if (window.openCartDrawer) window.openCartDrawer();
    return;
  }

  if (window.__networkCheckoutStarting) return;
  window.__networkCheckoutStarting = true;

  const trigger = event?.target?.closest?.('a,button');
  const oldHtml = trigger ? trigger.innerHTML : '';
  if (trigger) {
    trigger.setAttribute('aria-disabled', 'true');
    trigger.style.pointerEvents = 'none';
    trigger.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i><span>Opening payment...</span>';
  }

  try {
    if (window.location.protocol === 'file:') {
      throw new Error('Open the live Cloudflare website instead of a local file.');
    }

    const healthResponse = await fetch('/api/health.php', { cache: 'no-store' });
    const health = await healthResponse.json().catch(() => ({}));
    if (!healthResponse.ok || !health.ok) throw new Error('The payment service is not available.');

    const response = await fetch('/api/create-network-order.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      cache: 'no-store',
      body: JSON.stringify({
        items: items.map(item => ({ id: item.id, quantity: item.quantity }))
      })
    });

    const result = await response.json().catch(() => ({}));
    if (!response.ok || !result.url) throw new Error(result.error || 'Could not start Network International payment.');

    sessionStorage.setItem('cougar_last_network_order', result.orderReference || '');
    sessionStorage.setItem('cougar_last_network_token', result.publicToken || '');
    window.location.assign(result.url);
  } catch (error) {
    console.error('Network International checkout error:', error);
    const message = error?.message === 'Failed to fetch'
      ? 'Could not reach the payment service. Check Hostinger deployment and Network International settings.'
      : (error?.message || 'Could not open Network International payment.');
    if (window.showToast) window.showToast(message, 'error');
    else alert(message);
  } finally {
    window.__networkCheckoutStarting = false;
    if (trigger) {
      trigger.removeAttribute('aria-disabled');
      trigger.style.pointerEvents = '';
      trigger.innerHTML = oldHtml;
    }
  }
};

// ========================================================================== 
// Side Cart Drawer
// ========================================================================== 
(function () {
  function money(value) {
    if (typeof window.formatCurrency === 'function') return window.formatCurrency(value);
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'AED' }).format(value || 0);
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[ch]));
  }

  function safeImageUrl(value) {
    const url = String(value ?? '').trim();
    if (/^(?:assets\/|uploads\/products\/)[A-Za-z0-9._/\-]+$/i.test(url)) return url;
    if (/^https:\/\//i.test(url)) return url;
    return 'assets/images/cougar-social-hero-v33.png';
  }

  function ensureDrawer() {
    if (document.getElementById('cartDrawer')) return;

    const overlay = document.createElement('div');
    overlay.className = 'cart-drawer-overlay';
    overlay.id = 'cartDrawerOverlay';
    overlay.setAttribute('aria-hidden', 'true');

    const drawer = document.createElement('aside');
    drawer.className = 'cart-drawer';
    drawer.id = 'cartDrawer';
    drawer.setAttribute('aria-hidden', 'true');
    drawer.setAttribute('aria-label', 'Shopping cart');
    drawer.innerHTML = `
      <div class="cart-drawer-head">
        <div class="cart-drawer-title"><i class="fa-solid fa-bag-shopping"></i><span>Your Cart</span></div>
        <button type="button" class="cart-drawer-close" aria-label="Close cart"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="cart-drawer-body" id="cartDrawerBody"></div>
      <div class="cart-drawer-foot">
        <div class="cart-drawer-total"><span>Total</span><strong id="cartDrawerTotal">$0.00</strong></div>
        <a href="checkout.html" class="cart-drawer-checkout"><i class="fa-solid fa-credit-card"></i><span>Checkout</span></a>
      </div>`;

    document.body.appendChild(overlay);
    document.body.appendChild(drawer);

    overlay.addEventListener('click', closeDrawer);
    drawer.querySelector('.cart-drawer-close').addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeDrawer();
    });
  }

  function renderDrawer() {
    ensureDrawer();
    const body = document.getElementById('cartDrawerBody');
    const total = document.getElementById('cartDrawerTotal');
    if (!body || !total || !window.Cart) return;

    const items = window.Cart.getItems();
    total.textContent = money(window.Cart.getTotal());

    if (!items.length) {
      body.innerHTML = `
        <div class="cart-drawer-empty">
          <div class="cart-drawer-empty-inner">
            <i class="fa-solid fa-basket-shopping"></i>
            <h3>Your cart is empty</h3>
            <p>Add a laptop and it will appear here.</p>
          </div>
        </div>`;
      return;
    }

    body.innerHTML = `<div class="cart-drawer-list">${items.map(item => `
      <div class="cart-drawer-item">
        <img src="${escapeHtml(safeImageUrl(item.image))}" alt="${escapeHtml(item.name)}">
        <div class="cart-drawer-item-info">
          <h4>${escapeHtml(item.name)}</h4>
          <p>${escapeHtml(item.brand || '')}${item.category ? ' • ' + escapeHtml(item.category) : ''}</p>
          <div class="cart-drawer-qty">
            <button type="button" aria-label="Decrease quantity" data-cart-action="decrease" data-id="${Number(item.id)}"><i class="fa-solid fa-minus"></i></button>
            <span>${Math.max(1, Math.min(10, Number(item.quantity) || 1))}</span>
            <button type="button" aria-label="Increase quantity" data-cart-action="increase" data-id="${Number(item.id)}"><i class="fa-solid fa-plus"></i></button>
          </div>
        </div>
        <div class="cart-drawer-item-end">
          <span class="cart-drawer-price">${money(item.price * item.quantity)}</span>
          <button type="button" class="cart-drawer-remove" aria-label="Remove ${escapeHtml(item.name)}" data-cart-action="remove" data-id="${Number(item.id)}"><i class="fa-regular fa-trash-can"></i></button>
        </div>
      </div>`).join('')}</div>`;
  }

  function openDrawer(event) {
    if (event) event.preventDefault();
    ensureDrawer();
    renderDrawer();
    const overlay = document.getElementById('cartDrawerOverlay');
    const drawer = document.getElementById('cartDrawer');
    overlay.classList.add('is-open');
    drawer.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    drawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('cart-drawer-open');
  }

  function closeDrawer() {
    const overlay = document.getElementById('cartDrawerOverlay');
    const drawer = document.getElementById('cartDrawer');
    if (!overlay || !drawer) return;
    overlay.classList.remove('is-open');
    drawer.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    drawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('cart-drawer-open');
  }

  window.openCartDrawer = openDrawer;
  window.closeCartDrawer = closeDrawer;
  window.renderCartDrawer = renderDrawer;

  document.addEventListener('DOMContentLoaded', () => {
    ensureDrawer();
    renderDrawer();

    document.addEventListener('click', (event) => {
      const checkoutLink = event.target.closest('a[href="checkout.html"], .cart-drawer-checkout, [data-direct-checkout]');
      if (checkoutLink) {
        window.startNetworkCheckout(event);
        return;
      }

      const cartLink = event.target.closest('a[href="cart.html"], .nav-cart-btn');
      if (cartLink) {
        openDrawer(event);
        return;
      }

      const control = event.target.closest('[data-cart-action]');
      if (!control || !window.Cart) return;
      const id = Number(control.dataset.id);
      const item = window.Cart.getItems().find(entry => Number(entry.id) === id);
      if (!item) return;

      if (control.dataset.cartAction === 'decrease') window.Cart.updateQuantity(item.id, item.quantity - 1);
      if (control.dataset.cartAction === 'increase') window.Cart.updateQuantity(item.id, item.quantity + 1);
      if (control.dataset.cartAction === 'remove') window.Cart.removeItem(item.id);
      renderDrawer();
    });

    window.addEventListener('cart-updated', renderDrawer);
  });
})();
