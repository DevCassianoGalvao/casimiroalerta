(function () {
  const el = CA.$('#qr'); if (!el || typeof qrcode === 'undefined') return;
  const q = qrcode(0, 'M'); q.addData(el.dataset.sms); q.make(); el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
  const s = el.querySelector('svg'); if (s) { s.setAttribute('role', 'img'); s.setAttribute('aria-label', 'QR Code para enviar SMS ao 40199'); }
})();
