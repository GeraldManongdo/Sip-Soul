(() => {
  const host = document.getElementById('member-qr');
  if (!host || typeof window.qrcode !== 'function') return;

  const code = host.dataset.memberCode;
  const qr = window.qrcode(0, 'M');
  qr.addData(code);
  qr.make();
  host.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });

  const svg = host.querySelector('svg');
  if (svg) {
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', `Member code ${code}`);
    svg.setAttribute('width', '116');
    svg.setAttribute('height', '116');
  }
})();
