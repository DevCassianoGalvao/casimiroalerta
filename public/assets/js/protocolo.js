/* Página do protocolo: mapa do local e atualização automática a cada minuto. */
(function () {
  const m = document.getElementById('mapa-prot');
  if (!m) return;
  window.addEventListener('load', function () {
    if (window.CA && CA.mapa) {
      const lat = +m.dataset.lat, lng = +m.dataset.lng;
      const mp = CA.mapa('mapa-prot', { lat: lat, lng: lng, zoom: 16 });
      if (mp) L.marker([lat, lng], { icon: CA.pino('alta'), title: 'Local do aviso' }).addTo(mp);
    }
    setTimeout(function () { location.replace(location.href); }, 60000);
  });
})();
