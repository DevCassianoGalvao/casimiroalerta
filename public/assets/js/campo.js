/* Campo: "estou a caminho" e envio da vistoria (fotos reduzidas no celular). */
(function () {
  CA.$$('[data-caminho]').forEach((b) => b.addEventListener('click', async () => {
    try { await CA.api('ag_caminho', { corpo: { id: Number(b.dataset.caminho) } }); CA.toast('Status: equipe a caminho.'); setTimeout(() => location.reload(), 600); } catch (e) { CA.toast(e.message, true); }
  }));
  const f = CA.$('#f-vist'); if (!f) return;
  const fotos = [];
  CA.$('#fotos').addEventListener('change', async (ev) => {
    for (const x of Array.from(ev.target.files)) if (fotos.length < 6) fotos.push(await CA.comprimirImagem(x));
    ev.target.value = ''; const p = CA.$('#previa'); p.innerHTML = '';
    fotos.forEach((x, i) => { const d = document.createElement('div'); d.className = 'f'; const im = document.createElement('img'); im.src = URL.createObjectURL(x); im.alt = 'Foto ' + (i + 1); const b = document.createElement('button'); b.type = 'button'; b.textContent = '✕'; b.setAttribute('aria-label', 'Remover'); b.onclick = () => { fotos.splice(i, 1); d.remove(); }; d.append(im, b); p.appendChild(d); });
  });
  f.addEventListener('submit', async (ev) => {
    ev.preventDefault(); CA.$('#erro').textContent = '';
    const fd = new FormData(f); fd.append('id', f.dataset.id); fotos.forEach((x, i) => fd.append('fotos[]', x, 'v' + i + '.jpg'));
    try { const r = await CA.api('ag_vistoria_salvar', { corpo: fd }); location.href = r.url; } catch (e) { CA.$('#erro').textContent = e.message; }
  });
})();
