(() => {
  const panel = document.getElementById('scanner-panel');
  const toggle = document.getElementById('scan-toggle');
  const close = document.getElementById('scan-close');
  const promoForm = document.getElementById('promo-token-form');
  if (!panel || !toggle) return;

  let scanner;
  const stop = async () => {
    if (scanner) {
      try {
        await scanner.stop();
        scanner.clear();
      } catch (error) {
        console.warn('QR scanner stopped:', error.message);
      }
      scanner = null;
    }
    panel.hidden = true;
  };

  toggle.addEventListener('click', async () => {
    if (!window.Html5Qrcode) {
      window.alert('The scanner is unavailable. Search by name, phone, or member code instead.');
      return;
    }
    panel.hidden = false;
    scanner = new window.Html5Qrcode('qr-reader');
    try {
      await scanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 220, height: 220 } },
        async (qrValue) => {
          await stop();
          if (qrValue.startsWith('PROMO:')) {
            if (!promoForm) {
              window.alert('Promo scanning is unavailable. Reload the counter page and try again.');
              return;
            }
            promoForm.elements.token.value = qrValue;
            promoForm.submit();
            return;
          }
          const search = new URLSearchParams({ q: qrValue });
          window.location.assign(`${window.location.pathname}?${search.toString()}`);
        },
        () => {}
      );
    } catch (error) {
      await stop();
      window.alert('Camera access is not available. You can still search by member code.');
    }
  });

  close?.addEventListener('click', stop);
  window.addEventListener('pagehide', () => { if (scanner) stop(); });
})();
