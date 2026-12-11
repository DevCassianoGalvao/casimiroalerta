(function () {
  const f = CA.$('#f-vuln'); if (!f) return;
  f.addEventListener('submit', async (e) => {
    e.preventDefault(); const o = Object.fromEntries(new FormData(f)); o.aceite = f.aceite.checked; CA.$('#erro').textContent = '';
    try { await CA.api('pub_vulneravel', { corpo: o }); f.classList.add('oculto'); CA.$('#ok').classList.remove('oculto'); } catch (x) { CA.$('#erro').textContent = x.message; }
  });
})();
