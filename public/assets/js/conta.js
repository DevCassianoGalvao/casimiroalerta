(function () {
  const el = document.getElementById('qr-2fa');
  if (!el || typeof qrcode === 'undefined') return;
  const q = qrcode(0, 'M'); q.addData(el.dataset.otpauth); q.make();
  el.innerHTML = q.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
})();
