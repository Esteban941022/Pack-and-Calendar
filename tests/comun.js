// Utilidades compartidas por las pruebas de aceptación de los sprints 04 y 05 (Playwright).
// Cada suite reinstala la base con los datos de demostración, ejecuta un caso por criterio de aceptación
// (CP-<HU>-<CA>), guarda una captura por caso y escribe resultados.json.
// Usuarios de prueba: tec = Carlos Ramírez (id 3, tecnico2@), tec2 = Jhon Suárez (id 4, tecnico@), como en 9.5.4 y 10.5.4.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const OUT = process.argv[2] || 'evidencias';
const BASE = process.env.BASE_URL || 'http://127.0.0.1:8080/index.php';
const CLAVE = 'PackCal2026*';
const USR = { admin: 'admin@packandservices.com', aux: 'auxiliar@packandservices.com', tec: 'tecnico2@packandservices.com', tec2: 'tecnico@packandservices.com' };
const DB = path.join(__dirname, '..', 'database');
const estado = { browser: null };
fs.mkdirSync(OUT, { recursive: true });

const mysql = process.env.MYSQL || 'mysql --default-character-set=utf8mb4';
execSync(`${mysql} < "${DB}/01_pack_and_calendar.sql" && ${mysql} < "${DB}/02_datos_prueba.sql"`);
const sql = q => execSync(`${mysql} -N pack_and_calendar -e "${q.replace(/"/g, '\\"')}"`).toString().trim();
const dia = n => { const d = new Date(); d.setDate(d.getDate() + n); return d.toLocaleDateString('en-CA', { timeZone: 'America/Bogota' }); };
const HOY = dia(0), AYER = dia(-1), EN_7 = dia(7);

const casos = [];
const sesiones = {};
async function sesion(rol, movil = false) {
  const clave = rol + (movil ? '_m' : '');
  if (sesiones[clave]) return sesiones[clave];
  const ctx = await estado.browser.newContext({ viewport: movil ? { width: 375, height: 812 } : { width: 1200, height: 800 }, deviceScaleFactor: 1.25, locale: 'es-CO' });
  const page = await ctx.newPage();
  page.on('dialog', d => d.accept());
  await page.goto(BASE + '?r=login');
  await page.fill('input[name=correo]', USR[rol]);
  await page.fill('input[name=clave]', CLAVE);
  await page.click('button[type=submit]');
  sesiones[clave] = page;
  return page;
}
const ir = (p, r) => p.goto(BASE + '?r=' + r);
const texto = p => p.innerText('main');
const post = async (p, r, form) => (await p.request.post(BASE + '?r=' + r, { form })).text();

async function caso(def, fn) {
  const id = `CP-${def.hu}-${def.ca}`;
  let ok = false, obtenido = '';
  const page = await sesion(def.rol || 'admin', def.movil);
  try {
    const r = await fn(page);
    ok = r.ok; obtenido = r.obtenido;
  } catch (e) {
    obtenido = 'Error en la ejecución: ' + e.message.split('\n')[0];
  }
  const img = `${id}.jpg`;
  await page.screenshot({ path: `${OUT}/${img}`, type: 'jpeg', quality: 78, fullPage: !!def.full });
  casos.push({ id, ...def, obtenido, ok, evidencia: img, fecha: HOY });
  console.log(`${ok ? 'OK   ' : 'FALLA'} ${id} ${obtenido}`);
}

/** Llena y envía el formulario de programar visita. */
async function programar(p, v) {
  await ir(p, `visitas/nueva&cliente=${v.cliente}`);
  if (v.servicio) await p.selectOption('[name=id_servicio]', String(v.servicio));
  await p.fill('[name=fecha_visita]', v.fecha);
  await p.fill('[name=hora_inicio]', v.hi);
  await p.fill('[name=hora_fin]', v.hf);
  await p.selectOption('[name=id_tecnico]', String(v.tecnico));
  await p.click('#form-visita button[type=submit]');
  return texto(p);
}
async function reprogramar(p, id, v) {
  await ir(p, `visitas/reprogramar&id=${id}`);
  await p.fill('[name=fecha_visita]', v.fecha);
  await p.fill('[name=hora_inicio]', v.hi);
  await p.fill('[name=hora_fin]', v.hf);
  if (v.tecnico) await p.selectOption('#form-reprogramar [name=id_tecnico]', String(v.tecnico));
  await p.fill('[name=motivo]', v.motivo);
  await p.click('#form-reprogramar button[type=submit]');
  return texto(p);
}


/** Abre el navegador, ejecuta los casos de la suite y termina con código 1 si alguno falla. */
async function ejecutar(fn) {
  estado.browser = await chromium.launch();
  await fn();
  fs.writeFileSync(`${OUT}/resultados.json`, JSON.stringify(casos, null, 1));
  const fallas = casos.filter(c => !c.ok).length;
  console.log(`\n${casos.length - fallas}/${casos.length} casos exitosos`);
  await estado.browser.close();
  process.exit(fallas ? 1 : 0);
}

module.exports = { ejecutar, caso, sesion, ir, texto, post, sql, programar, reprogramar, HOY, AYER, EN_7, OUT };
