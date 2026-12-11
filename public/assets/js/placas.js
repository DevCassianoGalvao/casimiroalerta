(function () {
  CA.$$('.qr').forEach((el) => {
    const q = qrcode(0, 'M'); q.addData(el.dataset.link); q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    const s = el.querySelector('svg'); if (s) { s.setAttribute('role', 'img'); s.setAttribute('aria-label', 'QR Code: ' + el.dataset.link); }
  });
})();
