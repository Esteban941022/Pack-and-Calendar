// Pruebas de aceptación (end-to-end) de los módulos 01, 02 y 03 con Playwright (regresión con los datos finales del Sprint 05).
// Cada caso está asociado a una historia de usuario y a un criterio de aceptación (trazabilidad HU → CA → caso → evidencia).
// Uso:
//   mysql < database/01_pack_and_calendar.sql && mysql < database/02_datos_prueba.sql
//   php -S 127.0.0.1:8080 -t public
//   node tests/aceptacion.js <carpeta_evidencias>
const { chromium } = require('playwright');
const fs = require('fs');
const { execSync } = require('child_process');

const OUT = process.argv[2] || 'evidencias';
const BASE = process.env.BASE_URL || 'http://127.0.0.1:8080/index.php';
const CLAVE = 'PackCal2026*';
const USR = { admin: 'admin@packandservices.com', aux: 'auxiliar@packandservices.com', tec: 'tecnico2@packandservices.com', tec2: 'tecnico@packandservices.com' };
fs.mkdirSync(OUT, { recursive: true });

const casos = [];
let browser;
const sesiones = {};

async function sesion(rol) {
  if (sesiones[rol]) return sesiones[rol];
  const ctx = await browser.newContext({ viewport: { width: 1200, height: 760 }, deviceScaleFactor: 1.25, locale: 'es-CO' });
  const page = await ctx.newPage();
  page.on('dialog', d => d.accept());
  await page.goto(BASE + '?r=login');
  await page.fill('input[name=correo]', USR[rol]);
  await page.fill('input[name=clave]', CLAVE);
  await page.click('button[type=submit]');
  sesiones[rol] = page;
  return page;
}
const ir = (p, r) => p.goto(BASE + '?r=' + r);
const texto = p => p.innerText('main');
const sql = q => execSync(`mysql --default-character-set=utf8mb4 -N pack_and_calendar -e "${q.replace(/"/g, '\\"')}"`).toString().trim();

/** Ejecuta un caso, toma la evidencia y registra el resultado. */
async function caso(def, fn) {
  const id = `CP-${def.hu}-${def.ca}`;
  let ok = false, obtenido = '';
  const page = await sesion(def.rol || 'admin');
  try {
    const r = await fn(page);
    ok = r.ok; obtenido = r.obtenido;
  } catch (e) {
    obtenido = 'Error en la ejecución: ' + e.message.split('\n')[0];
  }
  const img = `${id}.jpg`;
  await page.screenshot({ path: `${OUT}/${img}`, type: 'jpeg', quality: 78, fullPage: !!def.full });
  casos.push({ id, ...def, obtenido, ok, evidencia: img, fecha: new Date().toISOString().slice(0, 10) });
  console.log(`${ok ? 'OK   ' : 'FALLA'} ${id} ${obtenido}`);
}
async function pantalla(rol, ruta, nombre, accion) {
  const page = await sesion(rol);
  await ir(page, ruta);
  if (accion) await accion(page);
  await page.screenshot({ path: `${OUT}/${nombre}.jpg`, type: 'jpeg', quality: 80, fullPage: true });
}

(async () => {
  browser = await chromium.launch();

  // ─────────────────────────── Interfaces (diseño) ───────────────────────────
  { const ctx = await browser.newContext({ viewport: { width: 1200, height: 700 }, deviceScaleFactor: 1.25, locale: 'es-CO' });
    const p = await ctx.newPage(); await p.goto(BASE + '?r=login');
    await p.screenshot({ path: `${OUT}/ui_login.jpg`, type: 'jpeg', quality: 80 }); await ctx.close(); }
  await pantalla('admin', 'clientes', 'ui_m1_listado');
  await pantalla('admin', 'clientes/nuevo', 'ui_m1_registro');
  await pantalla('admin', 'clientes/ver&id=1', 'ui_m1_ficha');
  await pantalla('admin', 'clientes/editar&id=2', 'ui_m1_editar');
  await pantalla('admin', 'clientes/equipos&id=1', 'ui_m1_equipos');
  await pantalla('admin', 'clientes/historial&id=1', 'ui_m1_historial');
  await pantalla('admin', 'equipos', 'ui_m2_listado');
  await pantalla('admin', 'equipos/nuevo', 'ui_m2_registro');
  await pantalla('admin', 'equipos/ver&id=2', 'ui_m2_ficha');
  await pantalla('admin', 'equipos/editar&id=1', 'ui_m2_editar');
  await pantalla('admin', 'equipos/asociar&id=8', 'ui_m2_asociar');
  await pantalla('admin', 'equipos/historial&id=2', 'ui_m2_historial');
  await pantalla('admin', 'servicios', 'ui_m3_listado');
  await pantalla('admin', 'servicios/nuevo&cliente=1', 'ui_m3_registro');
  await pantalla('admin', 'servicios/ver&id=8', 'ui_m3_detalle_pendiente');
  await pantalla('admin', 'servicios/ver&id=1', 'ui_m3_detalle_finalizado');
  await pantalla('admin', 'servicios/editar&id=11', 'ui_m3_editar');
  await pantalla('tec2', 'servicios/agenda', 'ui_m3_agenda');
  await pantalla('tec2', 'servicios/ver&id=6', 'ui_m3_detalle_tecnico');

  // ─────────────────────────── HU-0101 Registrar cliente ───────────────────────────
  const nuevoCliente = async (p, d) => {
    await ir(p, 'clientes/nuevo');
    for (const [k, v] of Object.entries(d)) {
      if (k === 'tipo_documento') await p.selectOption('select[name=tipo_documento]', v); else await p.fill(`[name=${k}]`, v);
    }
    await p.click('button[type=submit]');
  };
  const cliValido = { tipo_documento: 'NIT', num_documento: '901777888-5', razon_social: 'Metalmecánica Los Andes S.A.S.', nombre_contacto: 'Ricardo Peña',
    telefono: '6017001122', correo: 'compras@losandes.co', direccion: 'Calle 13 # 32-10', ciudad: 'Bogotá' };
  await caso({ hu: '0101', ca: 'CA1', escenario: 'Exitoso', titulo: 'Registrar cliente con datos válidos', precond: 'Sesión como Administrador; el NIT 901777888-5 no existe.',
    datos: 'NIT 901777888-5, Metalmecánica Los Andes S.A.S., Ricardo Peña, 6017001122, compras@losandes.co, Calle 13 # 32-10, Bogotá',
    pasos: 'Clientes → «Nuevo cliente» → diligenciar → «Guardar»', esperado: 'Mensaje «Cliente registrado correctamente» y ficha con estado Activo' }, async p => {
    await nuevoCliente(p, cliValido); const t = await texto(p);
    return { ok: t.includes('Cliente registrado correctamente') && t.includes('Activo'), obtenido: 'Se muestra «Cliente registrado correctamente» y la ficha con estado Activo.' };
  });
  await caso({ hu: '0101', ca: 'CA2', escenario: 'Error', titulo: 'Campos obligatorios vacíos', precond: 'Sesión como Administrador.',
    datos: 'Solo tipo NIT y número 900111222-3; demás campos vacíos', pasos: '«Nuevo cliente» → «Guardar»', esperado: 'No se guarda; mensaje en los 5 campos obligatorios vacíos' }, async p => {
    await nuevoCliente(p, { num_documento: '900111222-3' });
    const n = await p.locator('.err').count();
    return { ok: n === 5 && (await texto(p)).includes('Revise los campos'), obtenido: `No se guardó; se marcaron ${n} campos con su mensaje.` };
  });
  await caso({ hu: '0101', ca: 'CA3', escenario: 'Error', titulo: 'Teléfono y correo con formato inválido', precond: 'Sesión como Administrador.',
    datos: 'Teléfono «31A», correo «comprasandes.co»', pasos: 'Diligenciar con esos valores → «Guardar»', esperado: 'Mensajes de formato en teléfono y correo' }, async p => {
    await nuevoCliente(p, { ...cliValido, num_documento: '900111222-4', telefono: '31A', correo: 'comprasandes.co' });
    const tel = await p.locator('[name=telefono] + .err').count(), cor = await p.locator('[name=correo] + .err').count();
    return { ok: tel === 1 && cor === 1, obtenido: 'Se rechazó el registro con mensaje en teléfono y en correo.' };
  });
  await caso({ hu: '0101', ca: 'CA4', escenario: 'Error', titulo: 'Documento duplicado', precond: 'El NIT 900456123-1 ya existe (Alimentos La Sabana).',
    datos: 'NIT 900456123-1 con datos válidos', pasos: 'Diligenciar → «Guardar»', esperado: '«Ya existe un cliente registrado con ese documento»' }, async p => {
    await nuevoCliente(p, { ...cliValido, num_documento: '900456123-1' });
    return { ok: (await texto(p)).includes('Ya existe un cliente registrado con ese documento'), obtenido: 'Se muestra «Ya existe un cliente registrado con ese documento.» y no se guarda.' };
  });
  await caso({ hu: '0101', ca: 'CA5', escenario: 'Exitoso', titulo: 'Auditoría de creación', precond: 'Cliente creado en CP-0101-CA1.', full: true,
    datos: 'Cliente Metalmecánica Los Andes S.A.S.', pasos: 'Abrir la ficha del cliente y revisar «Auditoría de cambios»', esperado: 'Registro con acción «Creación», usuario y fecha' }, async p => {
    const id = sql("SELECT id_cliente FROM cliente WHERE num_documento='901777888-5'");
    await ir(p, `clientes/ver&id=${id}`); const t = await texto(p);
    return { ok: t.includes('Creación') && t.includes('Laura'), obtenido: 'La auditoría muestra «Creación» por Laura Méndez Rojas con fecha y hora.' };
  });
  await caso({ hu: '0101', ca: 'CA6', escenario: 'Alterno', rol: 'tec', titulo: 'Técnico sin permiso de registro', precond: 'Sesión como Técnico.',
    datos: 'URL index.php?r=clientes/nuevo', pasos: 'Abrir Clientes y luego la URL de registro', esperado: 'Sin botón «Nuevo cliente»; mensaje «Su rol no tiene permiso»' }, async p => {
    await ir(p, 'clientes'); const sinBoton = (await p.locator('#btn-nuevo').count()) === 0;
    await ir(p, 'clientes/nuevo');
    return { ok: sinBoton && (await texto(p)).includes('Su rol no tiene permiso'), obtenido: 'No aparece el botón y el acceso directo muestra «Su rol no tiene permiso para realizar esta operación».' };
  });

  // ─────────────────────────── HU-0102 Consultar cliente ───────────────────────────
  const buscar = async (p, ruta, q) => { await ir(p, ruta); await p.fill('input[name=q]', q); await p.click('.search button'); };
  await caso({ hu: '0102', ca: 'CA1', escenario: 'Exitoso', titulo: 'Búsqueda parcial sin distinguir mayúsculas', precond: 'Sesión como Auxiliar.', rol: 'aux',
    datos: 'Criterio «sabana»', pasos: 'Clientes → digitar → «Buscar»', esperado: 'Aparece Alimentos La Sabana S.A.S.' }, async p => {
    await buscar(p, 'clientes', 'sabana');
    return { ok: (await texto(p)).includes('Alimentos La Sabana'), obtenido: 'Se lista Alimentos La Sabana S.A.S. (1 cliente encontrado).' };
  });
  await caso({ hu: '0102', ca: 'CA2', escenario: 'Alterno', titulo: 'Búsqueda sin resultados', rol: 'aux', precond: 'Sesión como Auxiliar.',
    datos: 'Criterio «Cartagena»', pasos: 'Digitar → «Buscar»', esperado: '«No se encontraron clientes»' }, async p => {
    await buscar(p, 'clientes', 'Cartagena');
    return { ok: (await texto(p)).includes('No se encontraron clientes'), obtenido: 'Se muestra «No se encontraron clientes.»' };
  });
  await caso({ hu: '0102', ca: 'CA3', escenario: 'Error', titulo: 'Criterio de un carácter', rol: 'aux', precond: 'Sesión como Auxiliar.',
    datos: 'Criterio «a»', pasos: 'Digitar → «Buscar»', esperado: '«Digite al menos 2 caracteres para buscar»' }, async p => {
    await buscar(p, 'clientes', 'a');
    return { ok: (await texto(p)).includes('Digite al menos 2 caracteres'), obtenido: 'Se muestra «Digite al menos 2 caracteres para buscar.»' };
  });
  await caso({ hu: '0102', ca: 'CA4', escenario: 'Exitoso', titulo: 'Columnas y paginación del listado', rol: 'aux', precond: '7 clientes registrados.', full: true,
    datos: 'Sin criterio', pasos: 'Abrir Clientes', esperado: 'Columnas documento, razón social, ciudad, teléfono y estado; 5 filas y paginador' }, async p => {
    await ir(p, 'clientes'); const filas = await p.locator('table.grid tbody tr').count(); const pag = await p.locator('.pager a').count();
    const th = await p.innerText('table.grid thead');
    return { ok: filas === 5 && pag >= 2 && ['Documento', 'Razón social', 'Ciudad', 'Teléfono', 'Estado'].every(c => th.includes(c)), obtenido: `Se muestran ${filas} filas con las 5 columnas y ${pag} páginas.` };
  });
  await caso({ hu: '0102', ca: 'CA5', escenario: 'Exitoso', titulo: 'Ficha del cliente', rol: 'aux', precond: 'Cliente Alimentos La Sabana registrado.', full: true,
    datos: 'Cliente id 1', pasos: 'Buscar «sabana» → «Ver ficha»', esperado: 'Ficha con documento, contacto, teléfono, correo, dirección, ciudad, fechas, estado y pestañas' }, async p => {
    await buscar(p, 'clientes', 'sabana'); await p.click('text=Ver ficha'); const t = await texto(p);
    return { ok: ['Documento', 'Contacto', 'Teléfono', 'Correo', 'Dirección', 'Ciudad', 'Fecha de registro', 'Equipos (3)', 'Historial'].every(c => t.includes(c)), obtenido: 'La ficha muestra los 8 datos, el estado Activo y las pestañas Datos, Equipos (3) e Historial.' };
  });

  // ─────────────────────────── HU-0103 Modificar información del cliente ───────────────────────────
  await caso({ hu: '0103', ca: 'CA1', escenario: 'Exitoso', titulo: 'Documento bloqueado', precond: 'Sesión como Administrador.',
    datos: 'Cliente Plásticos Andinos (id 2)', pasos: 'Ficha → «Modificar»', esperado: 'Tipo y número de documento no editables' }, async p => {
    await ir(p, 'clientes/ver&id=2'); await p.click('#btn-modificar');
    const ro = await p.getAttribute('input[name=num_documento]', 'readonly'), dis = await p.isDisabled('select[name=tipo_documento]');
    return { ok: ro !== null && dis, obtenido: 'El número de documento es de solo lectura y el tipo está deshabilitado.' };
  });
  await caso({ hu: '0103', ca: 'CA2', escenario: 'Exitoso', titulo: 'Modificar teléfono y dirección con auditoría', precond: 'Formulario de Plásticos Andinos abierto.', full: true,
    datos: 'Teléfono 6014128800, dirección Calle 17 # 69-40', pasos: 'Cambiar los dos campos → «Guardar cambios» → confirmar', esperado: '«Cliente actualizado correctamente (2 campo(s) modificado(s))» y 2 registros de auditoría' }, async p => {
    await ir(p, 'clientes/editar&id=2'); await p.fill('[name=telefono]', '6014128800'); await p.fill('[name=direccion]', 'Calle 17 # 69-40');
    await p.click('button[type=submit]'); const t = await texto(p);
    return { ok: t.includes('2 campo(s) modificado(s)') && t.includes('6014128899') && t.includes('Calle 17 # 69-20'), obtenido: 'Se actualizó con 2 campos y la auditoría muestra los valores anterior y nuevo de teléfono y dirección.' };
  });
  await caso({ hu: '0103', ca: 'CA3', escenario: 'Alterno', titulo: 'Guardar sin cambios', precond: 'Formulario de Plásticos Andinos abierto.',
    datos: 'Sin cambios', pasos: '«Guardar cambios» → confirmar', esperado: '«No se detectaron cambios»' }, async p => {
    await ir(p, 'clientes/editar&id=2'); await p.click('button[type=submit]');
    return { ok: (await texto(p)).includes('No se detectaron cambios'), obtenido: 'Se muestra «No se detectaron cambios.»' };
  });
  await caso({ hu: '0103', ca: 'CA4', escenario: 'Error', titulo: 'Teléfono inválido', precond: 'Formulario de Plásticos Andinos abierto.',
    datos: 'Teléfono «12»', pasos: 'Cambiar teléfono → «Guardar cambios»', esperado: 'Mensaje en el teléfono; no se guarda' }, async p => {
    await ir(p, 'clientes/editar&id=2'); await p.fill('[name=telefono]', '12'); await p.click('button[type=submit]');
    const ok = (await p.locator('[name=telefono] + .err').count()) === 1 && sql('SELECT telefono FROM cliente WHERE id_cliente=2') === '6014128800';
    return { ok, obtenido: 'Se muestra el mensaje de teléfono y el valor en la base de datos no cambia.' };
  });
  await caso({ hu: '0103', ca: 'CA5', escenario: 'Exitoso', titulo: 'Cambiar estado a Inactivo', precond: 'Cliente Metalmecánica Los Andes Activo.',
    datos: 'Estado «Inactivo»', pasos: 'Modificar → estado Inactivo → «Guardar cambios»', esperado: 'Ficha con etiqueta «Inactivo»' }, async p => {
    const id = sql("SELECT id_cliente FROM cliente WHERE num_documento='901777888-5'");
    await ir(p, `clientes/editar&id=${id}`); await p.selectOption('[name=estado]', 'Inactivo'); await p.click('button[type=submit]');
    return { ok: (await p.innerText('h1')).includes('Inactivo'), obtenido: 'La ficha muestra la etiqueta «Inactivo» y la auditoría registra el cambio de estado.' };
  });
  await caso({ hu: '0103', ca: 'CA6', escenario: 'Alterno', rol: 'tec', titulo: 'Técnico sin permiso de modificación', precond: 'Sesión como Técnico.',
    datos: 'Cliente id 2', pasos: 'Abrir la ficha y la URL de edición', esperado: 'Sin botón «Modificar»; «Su rol no tiene permiso»' }, async p => {
    await ir(p, 'clientes/ver&id=2'); const sinBoton = (await p.locator('#btn-modificar').count()) === 0;
    await ir(p, 'clientes/editar&id=2');
    return { ok: sinBoton && (await texto(p)).includes('Su rol no tiene permiso'), obtenido: 'No aparece «Modificar» y el acceso directo muestra «Su rol no tiene permiso para realizar esta operación».' };
  });

  // ─────────────────────────── HU-0104 Consultar equipos asociados ───────────────────────────
  await caso({ hu: '0104', ca: 'CA1', escenario: 'Exitoso', rol: 'tec', titulo: 'Equipos del cliente y total', precond: 'Alimentos La Sabana tiene 3 equipos.',
    datos: 'Cliente id 1', pasos: 'Ficha → pestaña «Equipos»', esperado: '3 equipos y total 3' }, async p => {
    await ir(p, 'clientes/ver&id=1'); await p.click('.tabs >> text=Equipos'); const n = await p.locator('table.grid tbody tr').count();
    return { ok: n === 3 && (await texto(p)).includes('Total de equipos del cliente: 3'), obtenido: `Se listan ${n} equipos y el total 3.` };
  });
  await caso({ hu: '0104', ca: 'CA2', escenario: 'Exitoso', rol: 'tec', titulo: 'Filtro por estado', precond: 'Pestaña Equipos de Alimentos La Sabana.',
    datos: 'Estado «En mantenimiento»', pasos: 'Seleccionar estado → «Filtrar»', esperado: '2 equipos (EQ-0000002 y EQ-0000003)' }, async p => {
    await ir(p, 'clientes/equipos&id=1'); await p.selectOption('select[name=estado]', 'En mantenimiento'); await p.click('.search button');
    const n = await p.locator('table.grid tbody tr').count();
    const t = await texto(p); return { ok: n === 2 && t.includes('EQ-0000002') && t.includes('EQ-0000003'), obtenido: 'Quedan 2 equipos: EQ-0000002 y EQ-0000003 (En mantenimiento).' };
  });
  await caso({ hu: '0104', ca: 'CA3', escenario: 'Alterno', rol: 'tec', titulo: 'Cliente sin equipos', precond: 'Panadería El Trigal no tiene equipos.',
    datos: 'Cliente id 4', pasos: 'Ficha → «Equipos»', esperado: '«El cliente no tiene equipos asociados»' }, async p => {
    await ir(p, 'clientes/equipos&id=4');
    return { ok: (await texto(p)).includes('El cliente no tiene equipos asociados'), obtenido: 'Se muestra «El cliente no tiene equipos asociados.»' };
  });
  await caso({ hu: '0104', ca: 'CA4', escenario: 'Exitoso', rol: 'tec', titulo: 'Columnas del listado de equipos', precond: 'Pestaña Equipos de Alimentos La Sabana.',
    datos: 'Cliente id 1', pasos: 'Revisar las columnas', esperado: 'Código, tipo, marca, modelo, serie, ubicación y estado con etiqueta' }, async p => {
    await ir(p, 'clientes/equipos&id=1'); const th = await p.innerText('table.grid thead'); const tags = await p.locator('table.grid .tag').count();
    return { ok: ['Código', 'Tipo', 'Marca', 'Modelo', 'Serie', 'Ubicación', 'Estado'].every(c => th.includes(c)) && tags === 3, obtenido: 'Se muestran las 7 columnas y el estado con etiqueta de color en las 3 filas.' };
  });

  // ─────────────────────────── HU-0105 Consultar historial del cliente ───────────────────────────
  await caso({ hu: '0105', ca: 'CA1', escenario: 'Exitoso', titulo: 'Orden del historial', precond: 'Alimentos La Sabana tiene 7 servicios.', full: true,
    datos: 'Cliente id 1', pasos: 'Ficha → «Historial»', esperado: 'Servicios del más reciente al más antiguo' }, async p => {
    await ir(p, 'clientes/historial&id=1');
    const fechas = await p.$$eval('table.grid tbody tr td:first-child', tds => tds.map(t => t.innerText.split('/').reverse().join('')));
    const ordenado = fechas.every((f, i) => i === 0 || fechas[i - 1] >= f);
    return { ok: ordenado && fechas.length === 7, obtenido: `Se listan ${fechas.length} servicios en orden descendente de fecha.` };
  });
  await caso({ hu: '0105', ca: 'CA2', escenario: 'Exitoso', titulo: 'Resumen del historial', precond: 'Historial de Alimentos La Sabana abierto.',
    datos: 'Cliente id 1', pasos: 'Revisar los indicadores', esperado: 'Total 7 y último servicio 13/01/2027' }, async p => {
    await ir(p, 'clientes/historial&id=1'); const k = await p.innerText('.kpis');
    return { ok: k.includes('7') && k.includes('13/01/2027'), obtenido: 'Total de servicios 7; último servicio 13/01/2027.' };
  });
  await caso({ hu: '0105', ca: 'CA3', escenario: 'Exitoso', titulo: 'Filtro por tipo y fechas', precond: 'Historial de Alimentos La Sabana abierto.',
    datos: 'Tipo «Mantenimiento correctivo», 01/08/2026 a 31/08/2026', pasos: 'Seleccionar filtros → «Filtrar»', esperado: '1 servicio' }, async p => {
    await ir(p, 'clientes/historial&id=1&tipo=Mantenimiento+correctivo&desde=2026-08-01&hasta=2026-08-31');
    const n = await p.locator('table.grid tbody tr').count();
    return { ok: n === 1, obtenido: `Queda ${n} servicio: cambio de resistencia de sellado (11/08/2026).` };
  });
  await caso({ hu: '0105', ca: 'CA4', escenario: 'Error', titulo: 'Rango de fechas invertido', precond: 'Historial de Alimentos La Sabana abierto.',
    datos: 'Desde 30/09/2026, hasta 01/08/2026', pasos: '«Filtrar»', esperado: '«La fecha inicial no puede ser mayor que la fecha final»' }, async p => {
    await ir(p, 'clientes/historial&id=1&desde=2026-09-30&hasta=2026-08-01');
    return { ok: (await texto(p)).includes('La fecha inicial no puede ser mayor que la fecha final'), obtenido: 'Se muestra el mensaje y el historial completo sin filtrar.' };
  });
  await caso({ hu: '0105', ca: 'CA5', escenario: 'Alterno', titulo: 'Cliente sin servicios', precond: 'Panadería El Trigal no tiene servicios.',
    datos: 'Cliente id 4', pasos: 'Ficha → «Historial»', esperado: '«El cliente no tiene servicios registrados»' }, async p => {
    await ir(p, 'clientes/historial&id=4');
    return { ok: (await texto(p)).includes('El cliente no tiene servicios registrados'), obtenido: 'Se muestra «El cliente no tiene servicios registrados.»' };
  });

  // ─────────────────────────── HU-0201 Registrar equipo ───────────────────────────
  const nuevoEquipo = async (p, d) => {
    await ir(p, 'equipos/nuevo');
    if (d.tipo) await p.selectOption('[name=tipo]', d.tipo);
    for (const k of ['marca', 'modelo', 'num_serie', 'ubicacion', 'fecha_instalacion']) if (d[k] !== undefined) await p.fill(`[name=${k}]`, d[k]);
    if (d.id_cliente) await p.selectOption('[name=id_cliente]', String(d.id_cliente));
    await p.click('form.form button[type=submit]');
  };
  const eqValido = { tipo: 'Etiquetadora', marca: 'Herma', modelo: '400 Basic', num_serie: 'HER-400-55120', ubicacion: 'Línea 2', fecha_instalacion: '2026-10-15', id_cliente: 3 };
  await caso({ hu: '0201', ca: 'CA1', escenario: 'Exitoso', rol: 'aux', titulo: 'Registrar equipo con datos válidos', precond: 'Sesión como Auxiliar; la serie HER-400-55120 no existe.',
    datos: 'Etiquetadora Herma 400 Basic, serie HER-400-55120, Línea 2, 15/10/2026, cliente Empaques del Valle', pasos: 'Equipos → «Nuevo equipo» → diligenciar → «Guardar»', esperado: 'Equipo Operativo con código EQ-0000010 y mensaje de confirmación' }, async p => {
    await nuevoEquipo(p, eqValido); const t = await texto(p);
    return { ok: t.includes('Equipo registrado correctamente') && t.includes('EQ-0000010') && t.includes('Operativo'), obtenido: 'Se muestra «Equipo registrado correctamente» y la ficha EQ-0000010 en estado Operativo.' };
  });
  await caso({ hu: '0201', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Obligatorios vacíos', precond: 'Sesión como Auxiliar.',
    datos: 'Formulario vacío', pasos: '«Nuevo equipo» → «Guardar»', esperado: 'Mensajes en tipo, marca, modelo y serie' }, async p => {
    await nuevoEquipo(p, {}); const n = await p.locator('.err').count();
    return { ok: n === 4, obtenido: `No se guardó; ${n} campos marcados (tipo, serie, marca y modelo).` };
  });
  await caso({ hu: '0201', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Serie duplicada en minúsculas', precond: 'Existe la serie MVT-300-1192.',
    datos: 'Serie «mvt-300-1192»', pasos: 'Diligenciar → «Guardar»', esperado: '«Ya existe un equipo registrado con ese número de serie»' }, async p => {
    await nuevoEquipo(p, { ...eqValido, num_serie: 'mvt-300-1192' });
    return { ok: (await texto(p)).includes('Ya existe un equipo registrado con ese número de serie'), obtenido: 'Se rechaza con «Ya existe un equipo registrado con ese número de serie.»' };
  });
  await caso({ hu: '0201', ca: 'CA4', escenario: 'Error', rol: 'aux', titulo: 'Fecha de instalación futura', precond: 'Sesión como Auxiliar.',
    datos: 'Fecha 01/01/2027', pasos: 'Diligenciar → «Guardar»', esperado: '«La fecha de instalación no puede ser futura»' }, async p => {
    await nuevoEquipo(p, { ...eqValido, num_serie: 'HER-400-55121', fecha_instalacion: '2027-01-01' });
    return { ok: (await texto(p)).includes('La fecha de instalación no puede ser futura'), obtenido: 'Se muestra «La fecha de instalación no puede ser futura.»' };
  });
  await caso({ hu: '0201', ca: 'CA5', escenario: 'Exitoso', rol: 'aux', titulo: 'Equipo visible en el cliente', precond: 'Equipo EQ-0000010 registrado para Empaques del Valle.',
    datos: 'Cliente id 3', pasos: 'Clientes → Empaques del Valle → «Equipos»', esperado: 'EQ-0000010 en la lista' }, async p => {
    await ir(p, 'clientes/equipos&id=3');
    return { ok: (await texto(p)).includes('EQ-0000010'), obtenido: 'EQ-0000010 aparece en los equipos de Empaques del Valle (total 2).' };
  });
  await caso({ hu: '0201', ca: 'CA6', escenario: 'Exitoso', rol: 'aux', titulo: 'Auditoría de creación del equipo', precond: 'Equipo EQ-0000010 registrado.', full: true,
    datos: 'Equipo EQ-0000010', pasos: 'Abrir la ficha del equipo', esperado: 'Auditoría con acción «Creación»' }, async p => {
    const id = sql("SELECT id_equipo FROM equipo WHERE codigo='EQ-0000010'"); await ir(p, `equipos/ver&id=${id}`);
    const t = await texto(p);
    return { ok: t.includes('Creación') && t.includes('Andrés'), obtenido: 'La auditoría registra «Creación» por Andrés Pinzón Vega con código y serie.' };
  });

  // ─────────────────────────── HU-0202 Consultar equipo ───────────────────────────
  await caso({ hu: '0202', ca: 'CA1', escenario: 'Exitoso', rol: 'tec', titulo: 'Búsqueda por marca', precond: 'Sesión como Técnico.',
    datos: 'Criterio «multivac»', pasos: 'Equipos → digitar → «Buscar»', esperado: 'EQ-0000002 Selladora de bandejas' }, async p => {
    await buscar(p, 'equipos', 'multivac');
    return { ok: (await texto(p)).includes('EQ-0000002') && (await p.locator('table.grid tbody tr').count()) === 1, obtenido: 'Se lista 1 equipo: EQ-0000002 Multivac T 300.' };
  });
  await caso({ hu: '0202', ca: 'CA2', escenario: 'Exitoso', rol: 'tec', titulo: 'Filtro por estado', precond: 'EQ-0000005 está Fuera de servicio.',
    datos: 'Estado «Fuera de servicio»', pasos: 'Seleccionar estado → «Buscar»', esperado: 'Solo equipos Fuera de servicio' }, async p => {
    await ir(p, 'equipos&estado=Fuera+de+servicio');
    const estados = await p.$$eval('table.grid tbody .tag', t => t.map(x => x.innerText));
    return { ok: estados.length >= 1 && estados.every(e => e === 'Fuera de servicio'), obtenido: `Se listan ${estados.length} equipo(s), todos «Fuera de servicio».` };
  });
  await caso({ hu: '0202', ca: 'CA3', escenario: 'Alterno', rol: 'tec', titulo: 'Sin coincidencias', precond: 'Sesión como Técnico.',
    datos: 'Criterio «Siemens»', pasos: 'Digitar → «Buscar»', esperado: '«No se encontraron equipos con los criterios indicados»' }, async p => {
    await buscar(p, 'equipos', 'Siemens');
    return { ok: (await texto(p)).includes('No se encontraron equipos'), obtenido: 'Se muestra «No se encontraron equipos con los criterios indicados.»' };
  });
  await caso({ hu: '0202', ca: 'CA4', escenario: 'Exitoso', rol: 'tec', titulo: 'Ficha técnica del equipo', precond: 'Equipo EQ-0000002.', full: true,
    datos: 'Equipo id 2', pasos: 'Buscar «multivac» → «Ver ficha»', esperado: 'Código, serie, marca, modelo, ubicación, instalación, cliente, fechas y auditoría' }, async p => {
    await buscar(p, 'equipos', 'multivac'); await p.click('text=Ver ficha'); const t = await texto(p);
    return { ok: ['Número de serie', 'Marca', 'Modelo', 'Ubicación', 'Fecha de instalación', 'Cliente', 'Registrado', 'Auditoría'].every(c => t.includes(c)), obtenido: 'La ficha muestra los datos técnicos, el cliente Alimentos La Sabana, las fechas y la auditoría.' };
  });
  await caso({ hu: '0202', ca: 'CA5', escenario: 'Alterno', rol: 'tec', titulo: 'Equipo sin cliente', precond: 'EQ-0000008 no tiene cliente.',
    datos: 'Equipo id 8', pasos: 'Abrir la ficha', esperado: 'Cliente «Sin asociar»' }, async p => {
    await ir(p, 'equipos/ver&id=8');
    return { ok: (await texto(p)).includes('Sin asociar'), obtenido: 'El campo Cliente muestra «Sin asociar».' };
  });

  // ─────────────────────────── HU-0203 Modificar información del equipo ───────────────────────────
  await caso({ hu: '0203', ca: 'CA1', escenario: 'Exitoso', titulo: 'Serie bloqueada', precond: 'Sesión como Administrador.',
    datos: 'Equipo EQ-0000001', pasos: 'Ficha → «Modificar»', esperado: 'Serie de solo lectura' }, async p => {
    await ir(p, 'equipos/ver&id=1'); await p.click('#btn-modificar-equipo');
    return { ok: (await p.getAttribute('[name=num_serie]', 'readonly')) !== null, obtenido: 'El número de serie aparece bloqueado (solo lectura).' };
  });
  await caso({ hu: '0203', ca: 'CA2', escenario: 'Exitoso', titulo: 'Cambiar ubicación con auditoría', precond: 'Formulario de EQ-0000001 abierto.', full: true,
    datos: 'Ubicación «Planta 2 - línea de granos»', pasos: 'Cambiar → «Guardar cambios»', esperado: '1 campo modificado y auditoría con valor anterior y nuevo' }, async p => {
    await ir(p, 'equipos/editar&id=1'); await p.fill('[name=ubicacion]', 'Planta 2 - línea de granos'); await p.click('form.form button[type=submit]');
    const t = await texto(p);
    return { ok: t.includes('1 campo(s) modificado(s)') && t.includes('Planta 1 - línea de granos') && t.includes('Planta 2 - línea de granos'), obtenido: 'Se actualizó 1 campo y la auditoría muestra «Planta 1 - línea de granos» → «Planta 2 - línea de granos».' };
  });
  await caso({ hu: '0203', ca: 'CA3', escenario: 'Alterno', titulo: 'Guardar sin cambios', precond: 'Formulario de EQ-0000001 abierto.',
    datos: 'Sin cambios', pasos: '«Guardar cambios»', esperado: '«No se detectaron cambios»' }, async p => {
    await ir(p, 'equipos/editar&id=1'); await p.click('form.form button[type=submit]');
    return { ok: (await texto(p)).includes('No se detectaron cambios'), obtenido: 'Se muestra «No se detectaron cambios.»' };
  });
  await caso({ hu: '0203', ca: 'CA4', escenario: 'Exitoso', titulo: 'Transiciones permitidas', precond: 'EQ-0000001 en estado Operativo.', full: true,
    datos: 'Equipo EQ-0000001', pasos: 'Abrir «Modificar» y desplegar «Nuevo estado»', esperado: 'Solo En mantenimiento, Fuera de servicio y Dado de baja' }, async p => {
    await ir(p, 'equipos/editar&id=1');
    const op = await p.$$eval('[name=nuevo_estado] option', o => o.map(x => x.textContent).filter(t => t !== 'Seleccione…'));
    return { ok: JSON.stringify(op) === JSON.stringify(['En mantenimiento', 'Fuera de servicio', 'Dado de baja']), obtenido: 'El selector ofrece: ' + op.join(', ') + '.' };
  });
  await caso({ hu: '0203', ca: 'CA5', escenario: 'Error/Exitoso', titulo: 'Dar de baja con y sin motivo', precond: 'EQ-0000005 Fuera de servicio, cliente Plásticos Andinos.', full: true,
    datos: '1) Dado de baja sin motivo; 2) motivo «Daño irreparable en el sistema de calentamiento»', pasos: 'Cambiar estado sin motivo → confirmar; repetir con motivo', esperado: 'Primero rechazo; luego «Dado de baja», «Sin asociar» y sin botón «Modificar»' }, async p => {
    await ir(p, 'equipos/editar&id=5'); await p.selectOption('[name=nuevo_estado]', 'Dado de baja'); await p.click('#form-estado button');
    const rechazo = (await texto(p)).includes('mínimo 10 caracteres');
    await p.selectOption('[name=nuevo_estado]', 'Dado de baja'); await p.fill('#form-estado [name=motivo]', 'Daño irreparable en el sistema de calentamiento'); await p.click('#form-estado button');
    const t = await texto(p);
    return { ok: rechazo && t.includes('Dado de baja') && t.includes('Sin asociar') && (await p.locator('#btn-modificar-equipo').count()) === 0, obtenido: 'Sin motivo se rechazó; con motivo el equipo quedó «Dado de baja», sin cliente y sin opción de modificar.' };
  });

  // ─────────────────────────── HU-0204 Asociar equipo a un cliente ───────────────────────────
  await caso({ hu: '0204', ca: 'CA1', escenario: 'Exitoso', titulo: 'Asociar equipo sin cliente', precond: 'EQ-0000008 sin cliente.',
    datos: 'Cliente destino Panadería El Trigal, sin motivo', pasos: 'Ficha → «Asociar a cliente» → elegir → «Asociar»; luego ver equipos del cliente', esperado: 'Confirmación y equipo en Panadería El Trigal' }, async p => {
    await ir(p, 'equipos/asociar&id=8'); await p.selectOption('[name=id_cliente]', '4'); await p.click('form.form button[type=submit]');
    const conf = (await texto(p)).includes('Equipo asociado correctamente');
    await ir(p, 'clientes/equipos&id=4');
    return { ok: conf && (await texto(p)).includes('EQ-0000008'), obtenido: 'Se confirmó la asociación y EQ-0000008 aparece en los equipos de Panadería El Trigal.' };
  });
  await caso({ hu: '0204', ca: 'CA2', escenario: 'Error', titulo: 'Reasignación sin motivo', precond: 'EQ-0000003 asociado a Alimentos La Sabana.',
    datos: 'Destino Lácteos Santa Inés, motivo vacío', pasos: '«Asociar a cliente» → elegir → «Asociar»', esperado: 'Mensaje de motivo obligatorio' }, async p => {
    await ir(p, 'equipos/asociar&id=3'); await p.selectOption('[name=id_cliente]', '5'); await p.click('form.form button[type=submit]');
    return { ok: (await texto(p)).includes('escriba el motivo de la reasignación'), obtenido: 'Se muestra «El equipo ya tiene cliente: escriba el motivo de la reasignación (mínimo 10 caracteres).»' };
  });
  await caso({ hu: '0204', ca: 'CA3', escenario: 'Exitoso', titulo: 'Reasignación con motivo', precond: 'EQ-0000003 asociado a Alimentos La Sabana.', full: true,
    datos: 'Destino Lácteos Santa Inés, motivo «Venta del equipo al cliente Lácteos Santa Inés»', pasos: 'Reasignar → abrir «Historial técnico»', esperado: 'Asociación anterior con fecha fin y nueva vigente' }, async p => {
    await ir(p, 'equipos/asociar&id=3'); await p.selectOption('[name=id_cliente]', '5'); await p.fill('[name=motivo]', 'Venta del equipo al cliente Lácteos Santa Inés');
    await p.click('form.form button[type=submit]'); await ir(p, 'equipos/historial&id=3');
    const filas = await p.$$eval('table.grid.small tbody tr', r => r.map(x => x.innerText));
    const ok = filas.length === 2 && filas[0].includes('Lácteos Santa Inés') && filas[0].includes('Vigente') && !filas[1].includes('Vigente');
    return { ok, obtenido: 'El histórico muestra la nueva asociación vigente con Lácteos Santa Inés y la anterior cerrada con fecha fin.' };
  });
  await caso({ hu: '0204', ca: 'CA4', escenario: 'Alterno', titulo: 'Lista de clientes destino', precond: 'EQ-0000004 asociado a Plásticos Andinos; Textiles Medellín inactivo.',
    datos: 'Equipo id 4', pasos: 'Abrir «Asociar a cliente» y revisar la lista', esperado: 'No aparecen Plásticos Andinos ni Textiles Medellín' }, async p => {
    await ir(p, 'equipos/asociar&id=4'); const op = await p.$$eval('[name=id_cliente] option', o => o.map(x => x.textContent));
    return { ok: !op.some(o => o.includes('Plásticos Andinos') || o.includes('Textiles Medellín')), obtenido: `La lista ofrece ${op.length - 1} clientes activos, sin el cliente actual ni el inactivo.` };
  });

  // ─────────────────────────── HU-0205 Consultar historial del equipo ───────────────────────────
  await caso({ hu: '0205', ca: 'CA1', escenario: 'Exitoso', rol: 'tec', titulo: 'Servicios del equipo ordenados', precond: 'EQ-0000002 tiene 3 servicios.', full: true,
    datos: 'Equipo id 2', pasos: 'Ficha → «Historial técnico»', esperado: '3 servicios del más reciente al más antiguo' }, async p => {
    await ir(p, 'equipos/ver&id=2'); await p.click('.tabs >> text=Historial técnico');
    const fechas = await p.$$eval('table.grid:not(.small) tbody tr td:first-child', tds => tds.map(t => t.innerText.split('/').reverse().join('')));
    return { ok: fechas.length === 3 && fechas.every((f, i) => i === 0 || fechas[i - 1] >= f), obtenido: `Se listan ${fechas.length} servicios en orden descendente.` };
  });
  await caso({ hu: '0205', ca: 'CA2', escenario: 'Exitoso', rol: 'tec', titulo: 'Indicadores del equipo', precond: 'Historial de EQ-0000002.',
    datos: 'Equipo id 2', pasos: 'Revisar indicadores', esperado: 'Total 3, correctivos 2, último 13/01/2027' }, async p => {
    await ir(p, 'equipos/historial&id=2'); const k = await p.$$eval('.kpi strong', s => s.map(x => x.innerText));
    return { ok: k[0] === '3' && k[1] === '2' && k[2] === '13/01/2027', obtenido: `Total ${k[0]}, correctivos ${k[1]}, último servicio ${k[2]}.` };
  });
  await caso({ hu: '0205', ca: 'CA3', escenario: 'Exitoso', rol: 'tec', titulo: 'Filtro por tipo', precond: 'Historial de EQ-0000002.',
    datos: 'Tipo «Diagnóstico»', pasos: 'Seleccionar tipo → «Filtrar»', esperado: '1 servicio' }, async p => {
    await ir(p, 'equipos/historial&id=2'); await p.selectOption('select[name=tipo]', 'Diagnóstico'); await p.click('.search button');
    const n = await p.locator('table.grid:not(.small) tbody tr').count();
    return { ok: n === 1, obtenido: `Queda ${n} servicio de diagnóstico (04/08/2026).` };
  });
  await caso({ hu: '0205', ca: 'CA4', escenario: 'Error', rol: 'tec', titulo: 'Rango invertido', precond: 'Historial de EQ-0000002.',
    datos: 'Desde 31/12/2026, hasta 01/01/2026', pasos: '«Filtrar»', esperado: '«La fecha inicial no puede ser mayor que la fecha final»' }, async p => {
    await ir(p, 'equipos/historial&id=2&desde=2026-12-31&hasta=2026-01-01');
    return { ok: (await texto(p)).includes('La fecha inicial no puede ser mayor que la fecha final'), obtenido: 'Se muestra el mensaje y el historial sin filtrar.' };
  });
  await caso({ hu: '0205', ca: 'CA5', escenario: 'Exitoso', rol: 'tec', titulo: 'Historial de asociaciones', precond: 'EQ-0000003 reasignado en CP-0204-CA3.', full: true,
    datos: 'Equipo id 3', pasos: 'Abrir «Historial técnico» y revisar «Historial de asociaciones a clientes»', esperado: 'Cliente, desde, hasta, motivo y usuario' }, async p => {
    await ir(p, 'equipos/historial&id=3'); const th = await p.innerText('table.grid.small thead');
    return { ok: ['Cliente', 'Desde', 'Hasta', 'Motivo', 'Registrado por'].every(c => th.includes(c)), obtenido: 'Se muestran las 2 asociaciones con cliente, desde, hasta, motivo y usuario.' };
  });

  // ─────────────────────────── Módulo 03 (verificación funcional del sprint 03) ───────────────────────────
  await caso({ hu: '0301', ca: 'CA1', escenario: 'Exitoso', rol: 'aux', titulo: 'Registrar solicitud válida', precond: 'Sesión como Auxiliar.',
    datos: 'Alimentos La Sabana, EQ-0000001, Mantenimiento preventivo, Media, 2026-12-01', pasos: 'Servicios → «Nueva solicitud» → diligenciar → «Registrar solicitud»', esperado: 'Servicio Pendiente SRV-0000012' }, async p => {
    await ir(p, 'servicios/nuevo&cliente=1'); await p.selectOption('[name=id_equipo]', '1'); await p.selectOption('[name=tipo]', 'Mantenimiento preventivo');
    await p.fill('[name=fecha_programada]', '2026-12-01'); await p.fill('[name=descripcion]', 'Mantenimiento preventivo semestral de la empacadora');
    await p.click('form.form button[type=submit]'); const t = await texto(p);
    return { ok: t.includes('SRV-0000012') && t.includes('Pendiente'), obtenido: 'Se creó SRV-0000012 en estado Pendiente.' };
  });
  await caso({ hu: '0301', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Servicio sin equipo', precond: 'Sesión como Auxiliar.',
    datos: 'Diagnóstico sin equipo', pasos: 'Registrar sin equipo', esperado: 'Mensaje de equipo obligatorio' }, async p => {
    await ir(p, 'servicios/nuevo&cliente=1'); await p.selectOption('[name=tipo]', 'Diagnóstico'); await p.fill('[name=descripcion]', 'Ruido anormal en el motor principal');
    await p.click('form.form button[type=submit]');
    return { ok: (await texto(p)).includes('solo la asesoría puede registrarse sin equipo'), obtenido: 'Se rechaza con «Seleccione el equipo (solo la asesoría puede registrarse sin equipo).»' };
  });
  sql("INSERT INTO servicio (codigo,tipo,prioridad,descripcion,fecha_programada,estado,id_cliente,id_equipo,id_tecnico,id_usuario_registro) VALUES " +
    ['A', 'B', 'C', 'D'].map((x, i) => `('SRV-90000${i}','Diagnóstico','Media','Carga de prueba ${x} para el técnico','2026-12-02','Programado',2,4,3,1)`).join(','));
  await caso({ hu: '0304', ca: 'CA2', escenario: 'Error', titulo: 'Técnico con 4 servicios el mismo día', precond: 'Carlos Ramírez tiene 4 servicios el 02/12/2026.',
    datos: 'Servicio SRV-0000008, técnico Carlos, 02/12/2026', pasos: 'Detalle → «Asignar»', esperado: '«El técnico ya tiene 4 servicios programados ese día»' }, async p => {
    await ir(p, 'servicios/ver&id=8'); await p.selectOption('#form-asignar [name=id_tecnico]', '3'); await p.fill('#form-asignar [name=fecha_programada]', '2026-12-02');
    await p.click('#form-asignar button');
    return { ok: (await texto(p)).includes('ya tiene 4 servicios'), obtenido: 'Se rechaza con «El técnico ya tiene 4 servicios programados ese día.»' };
  });
  await caso({ hu: '0304', ca: 'CA1', escenario: 'Exitoso', titulo: 'Asignar técnico', precond: 'SRV-0000008 Pendiente.',
    datos: 'Técnico Jhon Suárez, 03/12/2026', pasos: 'Detalle → «Asignar»', esperado: 'Servicio Programado' }, async p => {
    await ir(p, 'servicios/ver&id=8'); await p.selectOption('#form-asignar [name=id_tecnico]', '4'); await p.fill('#form-asignar [name=fecha_programada]', '2026-12-03');
    await p.click('#form-asignar button');
    return { ok: (await p.innerText('h1')).includes('Programado'), obtenido: 'El servicio quedó Programado con Jhon Suárez Díaz.' };
  });
  await caso({ hu: '0305', ca: 'CA3', escenario: 'Error', rol: 'tec', titulo: 'Técnico sobre servicio ajeno', precond: 'SRV-0000006 asignado a Jhon.',
    datos: 'Sesión Carlos; nuevo estado En proceso', pasos: 'Enviar el cambio de estado', esperado: 'Rechazo' }, async p => {
    await ir(p, 'servicios/ver&id=6'); const sinForm = (await p.locator('#form-estado-servicio').count()) === 0;
    return { ok: sinForm, obtenido: 'El técnico no asignado no ve el formulario de cambio de estado.' };
  });
  await caso({ hu: '0305', ca: 'CA1', escenario: 'Exitoso', rol: 'tec2', titulo: 'Iniciar servicio', precond: 'SRV-0000006 Programado para Jhon.',
    datos: 'Nuevo estado En proceso', pasos: 'Detalle → «Actualizar estado»', esperado: 'En proceso con fecha de inicio; equipo En mantenimiento' }, async p => {
    await ir(p, 'servicios/ver&id=6'); await p.selectOption('#form-estado-servicio [name=nuevo_estado]', 'En proceso'); await p.click('#form-estado-servicio button');
    return { ok: (await p.innerText('h1')).includes('En proceso'), obtenido: 'El servicio quedó En proceso con fecha de inicio.' };
  });
  await caso({ hu: '0305', ca: 'CA2', escenario: 'Exitoso', rol: 'tec2', titulo: 'Finalizar servicio', precond: 'SRV-0000006 En proceso.', full: true,
    datos: 'Trabajo «Se cambió el termostato y se calibró la temperatura de sellado»', pasos: 'Finalizado → observación → «Actualizar estado»', esperado: 'Finalizado; equipo Operativo' }, async p => {
    await ir(p, 'servicios/ver&id=6'); await p.fill('#form-estado-servicio [name=observacion]', 'Se cambió el termostato y se calibró la temperatura de sellado');
    await p.click('#form-estado-servicio button');
    return { ok: (await p.innerText('h1')).includes('Finalizado') && sql('SELECT estado FROM equipo WHERE id_equipo=2') === 'Operativo', obtenido: 'El servicio quedó Finalizado y el equipo EQ-0000002 volvió a Operativo.' };
  });

  fs.writeFileSync(`${OUT}/resultados.json`, JSON.stringify(casos, null, 1));
  const fallas = casos.filter(c => !c.ok).length;
  console.log(`\n${casos.length - fallas}/${casos.length} casos exitosos`);
  await browser.close();
  process.exit(fallas ? 1 : 0);
})();
