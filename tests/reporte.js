// Reporte HTML consolidado de las suites (lee <carpeta>/*/resultados.json y escribe <carpeta>/reporte.html).
const fs = require('fs');
const path = require('path');
const base = process.argv[2] || 'evidencias';
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const suites = fs.readdirSync(base).filter(d => fs.existsSync(path.join(base, d, 'resultados.json')));
let total = 0, ok = 0, cuerpo = '';
for (const s of suites) {
  const casos = JSON.parse(fs.readFileSync(path.join(base, s, 'resultados.json'), 'utf8'));
  const n = casos.filter(c => c.ok).length;
  total += casos.length; ok += n;
  cuerpo += `<h2>${esc(s)} – ${n}/${casos.length}</h2><table><tr><th>Caso</th><th>Escenario</th><th>Título</th><th>Resultado obtenido</th><th>Cumple</th><th>Evidencia</th></tr>`;
  for (const c of casos) {
    cuerpo += `<tr class="${c.ok ? 'si' : 'no'}"><td>${esc(c.id)}</td><td>${esc(c.escenario)}</td><td>${esc(c.titulo)}</td><td>${esc(c.obtenido)}</td>`
      + `<td>${c.ok ? 'SÍ' : 'NO'}</td><td><a href="${esc(s)}/${esc(c.evidencia)}">captura</a></td></tr>`;
  }
  cuerpo += '</table>';
}
const html = `<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Reporte de pruebas – PACK AND CALENDAR</title>
<style>body{font:14px Arial,sans-serif;margin:24px;color:#1b2430}h1{color:#12304f}table{border-collapse:collapse;width:100%;margin-bottom:24px}
th,td{border:1px solid #c4ccd6;padding:6px 8px;text-align:left;vertical-align:top}th{background:#12304f;color:#fff}tr.no td{background:#fdecec}</style></head>
<body><h1>Reporte de pruebas de aceptación – PACK AND CALENDAR</h1><p>${ok}/${total} casos exitosos · generado ${new Date().toLocaleString('es-CO')}</p>${cuerpo}</body></html>`;
fs.writeFileSync(path.join(base, 'reporte.html'), html);
console.log(`Reporte: ${path.join(base, 'reporte.html')} (${ok}/${total})`);
