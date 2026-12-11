/* E11: funciona sem internet. Guarda o guia, a página inicial e os arquivos básicos depois da primeira visita. */
const VERSAO = 'ca-v1';
const BASICOS = ['./', 'guia/', 'alertas/sms.php', 'assets/css/app.css', 'assets/js/app.js', 'assets/js/home.js', 'assets/js/cadastro.js', 'assets/icons.svg', 'assets/vendor/leaflet/leaflet.js', 'assets/vendor/leaflet/leaflet.css'];
self.addEventListener('install', (e) => { e.waitUntil(caches.open(VERSAO).then((c) => Promise.all(BASICOS.map((u) => c.add(u).catch(() => {})))).then(() => self.skipWaiting())); });
self.addEventListener('activate', (e) => { e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== VERSAO).map((k) => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', (e) => {
  const r = e.request; if (r.method !== 'GET') return;
  const u = new URL(r.url); if (u.origin !== location.origin) return;           // tiles do mapa não são guardados
  if (/\/(painel|campo|demo|abrigo|secretaria)\//.test(u.pathname)) return;      // área interna: sempre online
  const rede = fetch(r).then((resp) => { if (resp.ok) { const c = resp.clone(); caches.open(VERSAO).then((ca) => ca.put(r, c)); } return resp; });
  if (r.mode === 'navigate' || u.pathname.includes('/api/')) e.respondWith(rede.catch(() => caches.match(r, { ignoreSearch: false }).then((m) => m || caches.match(r, { ignoreSearch: true })).then((m) => m || new Response('Sem internet e sem cópia salva desta página. Em emergência, ligue 199 ou 193.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } }))));
  else e.respondWith(caches.match(r).then((m) => m || rede));
});
