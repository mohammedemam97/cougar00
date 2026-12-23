// COUGAR — direct Network International checkout return/status page.

document.addEventListener('DOMContentLoaded', async () => {
  const params = new URLSearchParams(window.location.search);
  const payment = params.get('payment');

  // If a visitor opens checkout.html manually, do not show a local checkout form.
  // Send them directly to Network International using the current cart.
  if (payment !== 'return') {
    if (payment === 'cancelled') {
      window.location.replace('cart.html?payment=cancelled');
      return;
    }
    await window.startNetworkCheckout();
    return;
  }

  await verifyNetworkPayment(params);
});

async function verifyNetworkPayment(params) {
  const ref = params.get('ref') || sessionStorage.getItem('cougar_last_network_order') || '';
  const token = params.get('token') || sessionStorage.getItem('cougar_last_network_token') || '';
  if (!ref || !token) {
    renderResult(false, 'Payment reference missing', 'We could not verify this payment. Your cart has not been cleared.');
    return;
  }

  try {
    const response = await fetch('/api/network-order.php?ref=' + encodeURIComponent(ref) + '&token=' + encodeURIComponent(token), { cache: 'no-store' });
    const order = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(order.error || 'Could not verify payment.');

    if (order.paid) {
      const amount = order.amount?.value != null
        ? new Intl.NumberFormat('en-AE', { style: 'currency', currency: order.amount.currencyCode || 'AED' }).format(Number(order.amount.value) / 100)
        : (window.Cart ? window.formatCurrency(window.Cart.getTotal()) : '');

      if (window.Cart) window.Cart.clear();
      sessionStorage.removeItem('cougar_last_network_order');
      sessionStorage.removeItem('cougar_last_network_token');
      renderSuccess(order, amount);
      history.replaceState({}, '', 'checkout.html?payment=success');
    } else {
      renderResult(false, 'Payment not completed', `Network International status: ${order.state || 'Pending'}. Your cart is still saved.`);
    }
  } catch (error) {
    renderResult(false, 'Could not verify payment', error?.message || 'Please try again from your cart.');
  }
}

function renderSuccess(order, amount) {
  const spinner = document.getElementById('payment-verification');
  const result = document.getElementById('payment-result');
  if (spinner) spinner.style.display = 'none';
  if (!result) return;

  result.innerHTML = `
    <div style="width:68px;height:68px;margin:0 auto 18px;border-radius:50%;display:grid;place-items:center;background:#16a34a;color:#fff;font-size:1.6rem;">
      <i class="fa-solid fa-check"></i>
    </div>
    <h1 style="font-size:1.7rem;margin:0 0 8px;">Payment Successful</h1>
    <p style="margin:0 0 24px;color:var(--text-secondary);">Your Network International payment has been verified.</p>
    <div style="text-align:left;border:1px solid var(--border-color);border-radius:16px;padding:16px;margin-bottom:20px;">
      <div style="display:flex;justify-content:space-between;gap:16px;margin-bottom:10px;"><span>Order</span><strong>${escapeHtml(order.merchantOrderReference || order.reference || '')}</strong></div>
      <div style="display:flex;justify-content:space-between;gap:16px;"><span>Total Paid</span><strong>${escapeHtml(amount)}</strong></div>
    </div>
    <a href="index.html" class="btn btn-primary btn-block" style="display:flex;justify-content:center;">Back to Home</a>
  `;
}

function renderResult(success, title, message) {
  const spinner = document.getElementById('payment-verification');
  const result = document.getElementById('payment-result');
  if (spinner) spinner.style.display = 'none';
  if (!result) return;

  result.innerHTML = `
    <div style="width:68px;height:68px;margin:0 auto 18px;border-radius:50%;display:grid;place-items:center;background:#ef4444;color:#fff;font-size:1.6rem;">
      <i class="fa-solid fa-xmark"></i>
    </div>
    <h1 style="font-size:1.7rem;margin:0 0 8px;">${escapeHtml(title)}</h1>
    <p style="margin:0 0 24px;color:var(--text-secondary);">${escapeHtml(message)}</p>
    <a href="cart.html" class="btn btn-primary btn-block" style="display:flex;justify-content:center;">Return to Cart</a>
  `;
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>'"]/g, ch => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#39;', '"':'&quot;' }[ch]));
}
