// Pruebas de aceptación (end-to-end) del Módulo 01 con Playwright.
// Uso: php -S 127.0.0.1:8080 -t public  &&  node tests/aceptacion.js <carpeta_capturas>
const { chromium } = require('playwright');
const out = process.argv[2] || 'capturas';
const BASE = 'http://127.0.0.1:8080/index.php';
const fs = require('fs'); fs.mkdirSync(out, { recursive: true });
const resultados = [];

async function sesion(browser, correo) {
  const ctx = await browser.newContext({ viewport: { width: 1100, height: 680 }, deviceScaleFactor: 1.5 });
  const page = await ctx.newPage();
  page.on('dialog', d => d.accept());
  await page.goto(BASE + '?r=login');
  await page.fill('input[name=correo]', correo);
  await page.fill('input[name=clave]', 'PackCal2026*');
  await page.click('button[type=submit]');
  return { ctx, page };
}
async function shot(page, nombre) { await page.screenshot({ path: `${out}/${nombre}.png` }); }
function check(id, desc, cond) { resultados.push({ id, desc, ok: !!cond }); console.log(`${cond ? 'OK   ' : 'FALLA'} ${id} ${desc}`); }

(async () => {
  const browser = await chromium.launch();

  // Interfaz de inicio de sesión
  { const ctx = await browser.newContext({ viewport: { width: 1100, height: 680 }, deviceScaleFactor: 1.5 });
    const p = await ctx.newPage(); await p.goto(BASE + '?r=login'); await shot(p, 'ui_login');
    await p.fill('input[name=correo]', 'admin@packandservices.com'); await p.fill('input[name=clave]', 'mala');
    await p.click('button[type=submit]'); check('LOGIN', 'Credenciales erróneas rechazadas', await p.isVisible('text=Correo o contraseña incorrectos')); await ctx.close(); }

  const { ctx, page } = await sesion(browser, 'admin@packandservices.com');
  await shot(page, 'ui_listado');

  // HU-0101
  await page.click('#btn-nuevo');
  await page.selectOption('select[name=tipo_documento]', 'NIT');
  await page.fill('input[name=num_documento]', '901777888-5');
  await page.fill('input[name=razon_social]', 'Metalmecánica Los Andes S.A.S.');
  await page.fill('input[name=nombre_contacto]', 'Ricardo Peña');
  await page.fill('input[name=telefono]', '6017001122');
  await page.fill('input[name=correo]', 'compras@metalandes.co');
  await page.fill('input[name=ciudad]', 'Bogotá');
  await page.fill('input[name=direccion]', 'Calle 13 # 65-21 Zona Industrial');
  await shot(page, 'ui_formulario');
  await page.click('button[type=submit]');
  check('HU0101-1', 'Registro exitoso', await page.isVisible('text=Cliente registrado correctamente'));
  await shot(page, 'hu0101_1');

  await page.goto(BASE + '?r=clientes/nuevo');
  await page.fill('input[name=num_documento]', '901888999-1');
  await page.fill('input[name=telefono]', '31A');
  await page.fill('input[name=correo]', 'correo-sin-arroba');
  await page.click('button[type=submit]');
  check('HU0101-2', 'Obligatorios y formatos validados', await page.isVisible('text=El campo Razón social / nombre es obligatorio') && await page.isVisible('text=El correo electrónico no tiene un formato válido'));
  await shot(page, 'hu0101_2');

  await page.goto(BASE + '?r=clientes/nuevo');
  await page.selectOption('select[name=tipo_documento]', 'NIT');
  await page.fill('input[name=num_documento]', '900456123-1');
  await page.fill('input[name=razon_social]', 'Otra empresa');
  await page.fill('input[name=telefono]', '6011112233');
  await page.fill('input[name=correo]', 'otra@empresa.co');
  await page.fill('input[name=ciudad]', 'Bogotá');
  await page.fill('input[name=direccion]', 'Calle 1 # 1-1');
  await page.click('button[type=submit]');
  check('HU0101-3', 'Documento duplicado rechazado', await page.isVisible('text=Ya existe un cliente registrado con ese documento'));
  await shot(page, 'hu0101_3');

  // HU-0102
  await page.goto(BASE + '?r=clientes');
  await page.fill('input[name=q]', 'sabana'); await page.click('text=Buscar');
  check('HU0102-1', 'Búsqueda parcial', (await page.locator('table.grid tbody tr').count()) === 1);
  await shot(page, 'hu0102_1');
  await page.fill('input[name=q]', 'Cartagena'); await page.click('text=Buscar');
  check('HU0102-2', 'Sin resultados', await page.isVisible('text=No se encontraron clientes'));
  await shot(page, 'hu0102_2');
  await page.fill('input[name=q]', 'sabana'); await page.click('text=Buscar');
  await page.click('text=Ver ficha');
  check('HU0102-3', 'Ficha del cliente', await page.isVisible('text=compras@lasabana.com.co'));
  await shot(page, 'hu0102_3'); await shot(page, 'ui_ficha');

  // HU-0103
  await page.goto(BASE + '?r=clientes/editar&id=2');
  await page.fill('input[name=telefono]', '6014120000');
  await page.fill('input[name=direccion]', 'Calle 17 # 69-40 Bodega 2');
  await shot(page, 'ui_editar');
  await page.click('button[type=submit]');
  check('HU0103-1', 'Modificación con auditoría', await page.isVisible('text=Cliente actualizado correctamente') && await page.isVisible('td:has-text("Calle 17 # 69-20")'));
  await shot(page, 'hu0103_1');
  await page.goto(BASE + '?r=clientes/editar&id=2'); await page.click('button[type=submit]');
  check('HU0103-2', 'Sin cambios detectados', await page.isVisible('text=No se detectaron cambios'));
  await shot(page, 'hu0103_2');

  // HU-0104
  await page.goto(BASE + '?r=clientes/equipos&id=1');
  check('HU0104-1', 'Equipos del cliente', (await page.locator('table.grid tbody tr').count()) === 3);
  await shot(page, 'hu0104_1'); await shot(page, 'ui_equipos');
  await page.selectOption('select[name=estado]', 'En mantenimiento'); await page.click('text=Filtrar');
  check('HU0104-2', 'Filtro por estado', (await page.locator('table.grid tbody tr').count()) === 1);
  await shot(page, 'hu0104_2');
  await page.goto(BASE + '?r=clientes/equipos&id=4');
  check('HU0104-3', 'Cliente sin equipos', await page.isVisible('text=El cliente no tiene equipos asociados'));
  await shot(page, 'hu0104_3');

  // HU-0105
  await page.goto(BASE + '?r=clientes/historial&id=1');
  const fechas = await page.locator('table.grid tbody tr td:first-child').allTextContents();
  check('HU0105-1', 'Historial ordenado', fechas.length === 6 && fechas[0] === '25/11/2026');
  await shot(page, 'hu0105_1'); await shot(page, 'ui_historial');
  await page.selectOption('select[name=tipo]', 'Mantenimiento correctivo');
  await page.fill('input[name=desde]', '2026-08-01'); await page.fill('input[name=hasta]', '2026-08-31');
  await page.click('text=Filtrar');
  check('HU0105-2', 'Filtro tipo y fechas', (await page.locator('table.grid tbody tr').count()) === 1);
  await shot(page, 'hu0105_2');
  await page.goto(BASE + '?r=clientes/historial&id=1&tipo=&desde=2026-09-30&hasta=2026-08-01');
  check('HU0105-3', 'Rango invertido', await page.isVisible('text=La fecha inicial no puede ser mayor que la fecha final'));
  await shot(page, 'hu0105_3');
  await ctx.close();

  // HU-0103 escenario 3: técnico sin permiso
  const t = await sesion(browser, 'tecnico@packandservices.com');
  await t.page.goto(BASE + '?r=clientes/editar&id=2');
  check('HU0103-3', 'Técnico no puede modificar', await t.page.isVisible('text=Su rol no tiene permiso') && !(await t.page.isVisible('#btn-nuevo')));
  await shot(t.page, 'hu0103_3');
  await t.ctx.close();

  await browser.close();
  fs.writeFileSync(`${out}/resultados.json`, JSON.stringify(resultados, null, 2));
  const f = resultados.filter(r => !r.ok).length;
  console.log(`\n${resultados.length - f}/${resultados.length} escenarios exitosos`);
  process.exit(f ? 1 : 0);
})();
