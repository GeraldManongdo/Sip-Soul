(() => {
  const host = document.getElementById('promo-qr');
  if (!host || typeof window.qrcode !== 'function') return;

  const token = host.dataset.promoToken;
  const qr = window.qrcode(0, 'M');
  qr.addData(token);
  qr.make();
  host.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });

  const svg = host.querySelector('svg');
  if (svg) {
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Account-linked promo redemption code');
    svg.setAttribute('width', '116');
    svg.setAttribute('height', '116');
  }
})();
