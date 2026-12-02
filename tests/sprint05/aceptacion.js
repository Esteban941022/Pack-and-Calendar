// Sprint 05 – Módulo 05 Mantenimientos e historial: 21 pruebas de aceptación (CP-0501 a CP-0505), incluida la vista móvil (375 px).
// Uso: php -S 127.0.0.1:8080 -t public   y luego   node tests/sprint05/aceptacion.js evidencias/sprint05
const { ejecutar, caso, sesion, ir, texto, post, sql, programar, reprogramar, HOY, AYER, EN_7, OUT } = require('../comun');

ejecutar(async () => {
  // ═════════════════════════ MÓDULO 05 – MANTENIMIENTOS E HISTORIAL ═════════════════════════
  await caso({ hu: '0501', ca: 'CA1', escenario: 'Exitoso', rol: 'tec2', titulo: 'Registrar mantenimiento desde visita Realizada',
    precond: 'Sesión como Jhon Suárez; VIS-0000006 Realizada sobre EQ-0000002 (En mantenimiento).', datos: `Preventivo, ${HOY}, En ejecución, «Limpieza de rodillos, calibración de banda y lubricación general»`,
    pasos: 'Ficha de la visita → «+ Registrar mantenimiento» → diligenciar → «Guardar mantenimiento»', esperado: 'MNT-0000011 En ejecución y «Mantenimiento registrado correctamente»' }, async p => {
    await ir(p, 'visitas/ver&id=6'); await p.click('#btn-registrar-mnt');
    const precarga = (await p.inputValue('[name=id_equipo]')) === '2' && (await p.inputValue('[name=id_visita]')) === '6';
    await p.selectOption('#form-mnt [name=tipo]', 'Preventivo');
    await p.fill('[name=trabajo_realizado]', 'Limpieza de rodillos, calibración de banda y lubricación general');
    await p.click('#form-mnt button[type=submit]'); const t = await texto(p);
    return { ok: precarga && t.includes('Mantenimiento registrado correctamente') && t.includes('MNT-0000011') && t.includes('En ejecución'),
      obtenido: 'Se precargaron equipo y visita, y se creó MNT-0000011 En ejecución.' };
  });
  await caso({ hu: '0501', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Trabajo corto o fecha futura', precond: `Sesión como Auxiliar; fecha actual ${HOY}.`,
    datos: `(a) trabajo «Revisión»; (b) fecha ${EN_7}`, pasos: 'Diligenciar cada caso → «Guardar mantenimiento»', esperado: 'Mensajes de trabajo ≥ 10 y fecha no futura' }, async p => {
    const intento = async (trabajo, fecha) => {
      await ir(p, 'mantenimientos/nuevo&equipo=1'); await p.selectOption('#form-mnt [name=tipo]', 'Correctivo');
      await p.selectOption('#form-mnt [name=id_tecnico]', '3'); await p.fill('[name=fecha_ejecucion]', fecha);
      await p.fill('[name=trabajo_realizado]', trabajo); await p.click('#form-mnt button[type=submit]'); return texto(p);
    };
    const antes = sql('SELECT COUNT(*) FROM mantenimiento');
    const a = await intento('Revisión', HOY), b = await intento('Ajuste de mordazas y prueba de sellado', EN_7);
    return { ok: a.includes('La descripción del trabajo realizado debe tener al menos 10 caracteres') && b.includes('La fecha de ejecución no puede ser futura')
      && sql('SELECT COUNT(*) FROM mantenimiento') === antes, obtenido: 'Ambos casos se rechazan con el mensaje exacto sin alterar la base.' };
  });
  await caso({ hu: '0501', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Equipo dado de baja', precond: 'EQ-0000009 en estado Dado de baja.',
    datos: 'POST con id_equipo=9 y datos válidos', pasos: 'Intentar guardar sobre EQ-0000009', esperado: '«No se puede registrar mantenimiento a un equipo dado de baja»' }, async p => {
    await ir(p, 'mantenimientos/nuevo'); const noListado = (await p.locator('#form-mnt [name=id_equipo] option[value="9"]').count()) === 0;
    const r = await post(p, 'mantenimientos/nuevo', { id_equipo: '9', tipo: 'Correctivo', fecha_ejecucion: HOY, id_tecnico: '3', estado: 'Finalizado', trabajo_realizado: 'Cambio de resistencia de sellado' });
    return { ok: noListado && r.includes('No se puede registrar mantenimiento a un equipo dado de baja'), obtenido: 'El equipo no aparece en la lista y el envío directo se rechaza.' };
  });
  await caso({ hu: '0501', ca: 'CA4', escenario: 'Integración', rol: 'tec', titulo: 'Finalizado sincroniza el equipo a Operativo', precond: 'EQ-0000003 En mantenimiento; sesión como Carlos Ramírez.',
    datos: `Correctivo, ${HOY}, Finalizado, «Cambio de sello térmico y prueba de sellado en vacío»`, pasos: '«Nuevo mantenimiento» → diligenciar → «Guardar mantenimiento»', esperado: 'EQ-0000003 Operativo y fila en auditoria_equipo' }, async p => {
    await ir(p, 'mantenimientos/nuevo&equipo=3'); await p.selectOption('#form-mnt [name=tipo]', 'Correctivo'); await p.selectOption('#form-mnt [name=estado]', 'Finalizado');
    await p.fill('[name=trabajo_realizado]', 'Cambio de sello térmico y prueba de sellado en vacío'); await p.click('#form-mnt button[type=submit]');
    const est = sql('SELECT estado FROM equipo WHERE id_equipo=3');
    const aud = sql("SELECT valor_nuevo FROM auditoria_equipo WHERE id_equipo=3 ORDER BY id_auditoria DESC LIMIT 1");
    return { ok: est === 'Operativo' && aud.startsWith('Operativo (fin de MNT-0000012)'), obtenido: `EQ-0000003 quedó ${est}; auditoria_equipo: «${aud}».` };
  });
  await caso({ hu: '0501', ca: 'CA5', escenario: 'Trazabilidad', titulo: 'Auditoría de creación', precond: 'MNT-0000011 registrado por Jhon Suárez en CP-0501-CA1.', full: true,
    datos: 'MNT-0000011', pasos: 'Abrir la ficha → «Historial de auditoría»', esperado: 'Fila de creación con Jhon Suárez, fecha y MNT-0000011' }, async p => {
    await ir(p, 'mantenimientos/ver&id=11'); const t = await p.innerText('#tabla-auditoria-mnt');
    return { ok: t.includes('creacion') && t.includes('Jhon Suárez') && t.includes('MNT-0000011'), obtenido: 'La auditoría muestra la creación con usuario y fecha.' };
  });

  await caso({ hu: '0502', ca: 'CA1', escenario: 'Exitoso', titulo: 'Buscar por código y filtrar', precond: '10 mantenimientos de prueba.',
    datos: '(a) MNT-0000004; (b) Correctivo + Finalizado', pasos: 'Aplicar cada búsqueda → «Filtrar»', esperado: 'Solo los registros coincidentes en orden cronológico inverso' }, async p => {
    await ir(p, 'mantenimientos&q=MNT-0000004'); const a = await p.$$eval('#tabla-mnt tbody tr', t => t.map(x => x.innerText));
    await ir(p, 'mantenimientos'); await p.selectOption('#form-filtros-mnt [name=tipo]', 'Correctivo'); await p.selectOption('#form-filtros-mnt [name=estado]', 'Finalizado');
    await p.click('#form-filtros-mnt button[type=submit]'); const b = await p.$$eval('#tabla-mnt tbody tr', t => t.map(x => x.innerText));
    const fechas = b.map(f => f.split('\t')[1].split('/').reverse().join(''));
    const ok = a.length === 1 && a[0].includes('MNT-0000004') && b.length > 0 && b.every(f => f.includes('Correctivo') && f.includes('Finalizado'))
      && fechas.every((x, i) => i === 0 || fechas[i - 1] >= x);
    return { ok, obtenido: `(a) 1 resultado; (b) ${b.length} correctivos finalizados en orden descendente.` };
  });
  await caso({ hu: '0502', ca: 'CA2', escenario: 'Exitoso', titulo: 'Ficha técnica completa', precond: 'MNT-0000002 con 2 observaciones.', full: true,
    datos: 'MNT-0000002', pasos: '«Ver ficha» en el listado', esperado: 'Código, equipo, cliente, tipo, fecha, técnico, trabajo, observaciones y auditoría' }, async p => {
    await ir(p, 'mantenimientos&q=MNT-0000002'); await p.click('#tabla-mnt a:has-text("Ver ficha")'); const t = await texto(p);
    const ok = ['MNT-0000002', 'EQ-0000001', 'Alimentos La Sabana', 'Correctivo', '20/08/2026', 'Carlos Ramírez', 'Cambio de resistencia', 'Observaciones técnicas (2)', 'Historial de auditoría'].every(x => t.includes(x));
    return { ok, obtenido: 'La ficha muestra todos los bloques y enlaces.' };
  });
  await caso({ hu: '0502', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Rango de fechas invertido', precond: 'Sesión como Auxiliar.',
    datos: 'Desde 20/01/2027, hasta 10/01/2027', pasos: '«Filtrar»', esperado: '«La fecha final no puede ser anterior a la fecha inicial»' }, async p => {
    await ir(p, 'mantenimientos&desde=2027-01-20&hasta=2027-01-10');
    return { ok: (await texto(p)).includes('La fecha final no puede ser anterior a la fecha inicial'), obtenido: 'Se muestra el mensaje sin ejecutar la búsqueda.' };
  });
  await caso({ hu: '0502', ca: 'CA4', escenario: 'Alterno', rol: 'tec', titulo: 'Sin coincidencias', precond: 'Sesión como Técnico.',
    datos: 'Predictivo, 01/03/2027–15/03/2027', pasos: '«Filtrar»', esperado: '«No se encontraron mantenimientos con los filtros indicados»' }, async p => {
    await ir(p, 'mantenimientos&tipo=Predictivo&desde=2027-03-01&hasta=2027-03-15');
    return { ok: (await texto(p)).includes('No se encontraron mantenimientos con los filtros indicados'), obtenido: 'Se muestra el mensaje exacto.' };
  });

  await caso({ hu: '0503', ca: 'CA1', escenario: 'Exitoso', rol: 'tec2', titulo: 'Editar y pasar a Finalizado', precond: 'MNT-0000011 propio En ejecución sobre EQ-0000002 (En mantenimiento).',
    datos: 'Ampliar el trabajo y estado Finalizado', pasos: 'Ficha → «Modificar» → editar → «Guardar cambios»', esperado: 'EQ-0000002 Operativo, ambas auditorías y «Mantenimiento actualizado correctamente»' }, async p => {
    await ir(p, 'mantenimientos/ver&id=11'); await p.click('#btn-modificar-mnt');
    await p.fill('[name=trabajo_realizado]', 'Limpieza de rodillos, calibración de banda, lubricación general y prueba de vacío');
    await p.selectOption('#form-mnt [name=estado]', 'Finalizado'); await p.click('#form-mnt button[type=submit]'); const t = await texto(p);
    const eq = sql('SELECT estado FROM equipo WHERE id_equipo=2');
    const audM = sql("SELECT COUNT(*) FROM auditoria_mantenimiento WHERE id_mantenimiento=11 AND campo IN ('trabajo_realizado','estado')");
    const audE = sql("SELECT COUNT(*) FROM auditoria_equipo WHERE id_equipo=2 AND valor_nuevo LIKE 'Operativo (fin de MNT-0000011)%'");
    return { ok: t.includes('Mantenimiento actualizado correctamente') && eq === 'Operativo' && audM === '2' && audE === '1', obtenido: 'MNT-0000011 Finalizado, EQ-0000002 Operativo y ambas auditorías registradas.' };
  });
  await caso({ hu: '0503', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Anular sin motivo suficiente', precond: 'MNT-0000005 En ejecución.',
    datos: 'Motivo «Error»', pasos: '«Confirmar anulación»', esperado: '«El motivo de anulación debe tener al menos 10 caracteres»' }, async p => {
    await ir(p, 'mantenimientos/ver&id=5'); await p.fill('#form-anular [name=motivo]', 'Error'); await p.click('#form-anular button');
    return { ok: (await texto(p)).includes('El motivo de anulación debe tener al menos 10 caracteres') && sql('SELECT estado FROM mantenimiento WHERE id_mantenimiento=5') === 'En ejecución',
      obtenido: 'No se anula y se muestra el mensaje junto al motivo.' };
  });
  await caso({ hu: '0503', ca: 'CA3', escenario: 'Restricción', titulo: 'Mantenimiento Anulado no editable', precond: 'MNT-0000010 Anulado.',
    datos: 'URL mantenimientos/editar&id=10', pasos: '(a) abrir la ficha; (b) URL directa', esperado: 'Sin «Modificar»; «No es posible modificar un mantenimiento anulado»' }, async p => {
    await ir(p, 'mantenimientos/ver&id=10'); const sinBoton = (await p.locator('#btn-modificar-mnt').count()) === 0;
    await ir(p, 'mantenimientos/editar&id=10');
    return { ok: sinBoton && (await texto(p)).includes('No es posible modificar un mantenimiento anulado'), obtenido: 'El botón permanece oculto y la URL directa se rechaza.' };
  });
  await caso({ hu: '0503', ca: 'CA4', escenario: 'Seguridad / Alterno', rol: 'tec2', titulo: 'Permisos del Técnico y guardado sin cambios',
    precond: 'Jhon: MNT-0000001 propio Finalizado y MNT-0000006 de Carlos; luego Auxiliar en MNT-0000005.', datos: 'Sin cambios en MNT-0000005',
    pasos: '(a) editar MNT-0000001 y MNT-0000006 como Técnico; (b) «Guardar cambios» sin modificar como Auxiliar', esperado: 'Rechazo por rol y «No se detectaron cambios»' }, async p => {
    await ir(p, 'mantenimientos/editar&id=1'); const a = await texto(p);
    await ir(p, 'mantenimientos/editar&id=6'); const b = await texto(p);
    const aux = await sesion('aux'); const antes = sql('SELECT COUNT(*) FROM auditoria_mantenimiento WHERE id_mantenimiento=5');
    await ir(aux, 'mantenimientos/editar&id=5'); await aux.click('#form-mnt button[type=submit]'); const c = await texto(aux);
    const msg = 'Su rol no tiene permiso para modificar este mantenimiento';
    return { ok: a.includes(msg) && b.includes(msg) && c.includes('No se detectaron cambios') && sql('SELECT COUNT(*) FROM auditoria_mantenimiento WHERE id_mantenimiento=5') === antes,
      obtenido: 'Ambas restricciones de rol se cumplen y el guardado sin cambios no genera auditoría.' };
  });

  await caso({ hu: '0504', ca: 'CA1', escenario: 'Exitoso', titulo: 'Indicadores KPI del historial', precond: 'EQ-0000001 con 4 mantenimientos vigentes (2 preventivos, 2 correctivos) y 1 anulado.',
    datos: 'EQ-0000001', pasos: 'Ficha del equipo (M02) → «Ver historial de mantenimientos»; repetir en móvil (375 px)', esperado: 'Total 4, Preventivos 2, Correctivos 2, última 01/12/2026; tarjetas 2×2 en móvil' }, async p => {
    await ir(p, 'equipos/ver&id=1'); await p.click('#btn-historial-mnt');
    const k = [await p.innerText('#kpi-total'), await p.innerText('#kpi-preventivos'), await p.innerText('#kpi-correctivos'), await p.innerText('#kpi-ultima')];
    const bd = sql("SELECT CONCAT(COUNT(*),'|',SUM(tipo='Preventivo'),'|',SUM(tipo='Correctivo'),'|',DATE_FORMAT(MAX(fecha_ejecucion),'%d/%m/%Y')) FROM mantenimiento WHERE id_equipo=1 AND estado<>'Anulado'");
    const m = await sesion('admin', true); await ir(m, 'mantenimientos/historial&equipo=1');
    const cols = await m.$eval('#kpis', el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
    await m.screenshot({ path: `${OUT}/CP-0504-CA1_movil.jpg`, type: 'jpeg', quality: 78 });
    return { ok: k.join('|') === bd && bd === '4|2|2|01/12/2026' && cols === 2, obtenido: `KPIs ${k.join(' / ')} coinciden con la base; en 375 px las tarjetas quedan en 2 columnas.` };
  });
  await caso({ hu: '0504', ca: 'CA2', escenario: 'Exitoso', titulo: 'Orden descendente y exclusión de anulados', precond: 'Historial de EQ-0000001 abierto.', full: true,
    datos: '«Incluir anulados»', pasos: 'Verificar el orden; activar «Incluir anulados»', esperado: 'Orden de más reciente a más antiguo; el anulado aparece marcado sin cambiar los KPIs' }, async p => {
    await ir(p, 'mantenimientos/historial&equipo=1');
    const cod = await p.$$eval('#tabla-historial tbody tr td:first-child', t => t.map(x => x.innerText));
    await p.check('[name=anulados]'); await p.click('#form-historial button[type=submit]');
    const anulado = await p.locator('#tabla-historial tr.anulado:has-text("MNT-0000010")').count();
    return { ok: cod.join(',') === 'MNT-0000003,MNT-0000004,MNT-0000002,MNT-0000001' && anulado === 1 && (await p.innerText('#kpi-total')) === '4',
      obtenido: 'Orden descendente exacto; MNT-0000010 aparece marcado y el total sigue en 4.' };
  });
  await caso({ hu: '0504', ca: 'CA3', escenario: 'Exitoso', titulo: 'Filtros por tipo y fechas', precond: 'Historial de EQ-0000001.',
    datos: 'Preventivo, 01/12/2026–21/01/2027', pasos: '«Filtrar»', esperado: 'Solo preventivos del rango, sin cambiar la cabecera ni los KPIs' }, async p => {
    await ir(p, 'mantenimientos/historial&equipo=1&tipo=Preventivo&desde=2026-12-01&hasta=2027-01-21');
    const cod = await p.$$eval('#tabla-historial tbody tr td:first-child', t => t.map(x => x.innerText));
    return { ok: cod.join(',') === 'MNT-0000003' && (await p.innerText('#kpi-total')) === '4', obtenido: 'Se lista solo MNT-0000003 y los KPIs se conservan.' };
  });
  await caso({ hu: '0504', ca: 'CA4', escenario: 'Alterno', titulo: 'Equipo sin mantenimientos', precond: 'EQ-0000008 sin mantenimientos.',
    datos: 'EQ-0000008', pasos: 'Abrir el historial', esperado: '«Este equipo aún no registra mantenimientos» y KPIs en cero / «—»' }, async p => {
    await ir(p, 'mantenimientos/historial&equipo=8'); const t = await texto(p);
    const k = [await p.innerText('#kpi-total'), await p.innerText('#kpi-preventivos'), await p.innerText('#kpi-correctivos'), await p.innerText('#kpi-ultima')].join('|');
    return { ok: t.includes('Este equipo aún no registra mantenimientos') && k === '0|0|0|—', obtenido: 'Se muestran los KPIs en 0 / «—» y el mensaje exacto.' };
  });

  await caso({ hu: '0505', ca: 'CA1', escenario: 'Exitoso', rol: 'tec2', titulo: 'Registrar observación completa', precond: 'MNT-0000011 de Jhon Suárez, vigente.',
    datos: 'Fallas «Desgaste leve en rodillo tensor derecho», repuestos «Banda dentada 3M, 2 rodamientos 6204», recomendaciones «Reemplazar tensor en próximo preventivo de marzo»',
    pasos: 'Ficha → «+ Observación» → «Guardar observación»', esperado: 'Observación con autor y fecha; «Observación registrada correctamente»' }, async p => {
    await ir(p, 'mantenimientos/ver&id=11');
    await p.fill('#form-observacion [name=fallas_detectadas]', 'Desgaste leve en rodillo tensor derecho');
    await p.fill('#form-observacion [name=repuestos_usados]', 'Banda dentada 3M, 2 rodamientos 6204');
    await p.fill('#form-observacion [name=recomendaciones]', 'Reemplazar tensor en próximo preventivo de marzo');
    await p.click('#form-observacion button'); const t = await texto(p);
    const fila = sql("SELECT CONCAT(u.nombres,'|',o.repuestos_usados) FROM mantenimiento_observacion o JOIN usuario u ON u.id_usuario=o.id_usuario WHERE o.id_mantenimiento=11");
    const aud = sql("SELECT COUNT(*) FROM auditoria_mantenimiento WHERE id_mantenimiento=11 AND campo='observacion'");
    return { ok: t.includes('Observación registrada correctamente') && fila === 'Jhon|Banda dentada 3M, 2 rodamientos 6204' && aud === '1', obtenido: 'Se guardó la observación con autor y fecha y se auditó el evento.' };
  });
  await caso({ hu: '0505', ca: 'CA2', escenario: 'Error', rol: 'tec2', titulo: 'Contenido insuficiente', precond: 'Ficha de MNT-0000011 abierta.',
    datos: 'Fallas «OK», recomendaciones vacío, repuestos «Tornillo»', pasos: '«Guardar observación»', esperado: '«Debe ingresar al menos una falla o recomendación de mínimo 10 caracteres»' }, async p => {
    const antes = sql('SELECT COUNT(*) FROM mantenimiento_observacion');
    await ir(p, 'mantenimientos/ver&id=11'); await p.fill('#form-observacion [name=fallas_detectadas]', 'OK'); await p.fill('#form-observacion [name=repuestos_usados]', 'Tornillo');
    await p.click('#form-observacion button');
    return { ok: (await texto(p)).includes('Debe ingresar al menos una falla o recomendación de mínimo 10 caracteres') && sql('SELECT COUNT(*) FROM mantenimiento_observacion') === antes,
      obtenido: 'No se inserta en la base y se muestra el mensaje exacto.' };
  });
  await caso({ hu: '0505', ca: 'CA3', escenario: 'Seguridad', titulo: 'Bloqueo en Anulado e inmutabilidad', precond: 'MNT-0000010 Anulado; observación de CP-0505-CA1 en MNT-0000011.',
    datos: 'POST a mantenimientos/observacion&id=10', pasos: '(a) intentar agregar observación a MNT-0000010; (b) revisar la bitácora de MNT-0000011', esperado: 'Sin formulario y POST rechazado; observaciones sin editar ni eliminar' }, async p => {
    await ir(p, 'mantenimientos/ver&id=10'); const sinForm = (await p.locator('#form-observacion').count()) === 0;
    const r = await post(p, 'mantenimientos/observacion&id=10', { fallas_detectadas: 'Falla registrada sobre un anulado' });
    await ir(p, 'mantenimientos/ver&id=11');
    const botones = await p.locator('#bitacora button, #bitacora a, #bitacora form').count();
    return { ok: sinForm && r.includes('No se pueden registrar observaciones en un mantenimiento anulado') && botones === 0,
      obtenido: 'Se bloquea el registro sobre el anulado y la bitácora no tiene acciones de edición ni borrado.' };
  });
  await caso({ hu: '0505', ca: 'CA4', escenario: 'Seguridad / Exitoso', rol: 'tec2', titulo: 'Solo mantenimientos propios y visibilidad', precond: 'Jhon Suárez; MNT-0000006 de Carlos Ramírez.',
    datos: 'POST a mantenimientos/observacion&id=6', pasos: '(a) enviar la observación como Jhon; (b) abrir MNT-0000011 como Auxiliar', esperado: 'Rechazo en el ajeno; la bitácora de MNT-0000011 se ve completa con autor y fecha' }, async p => {
    const r = await post(p, 'mantenimientos/observacion&id=6', { fallas_detectadas: 'Observación sobre un mantenimiento ajeno' });
    const aux = await sesion('aux'); await ir(aux, 'mantenimientos/ver&id=11'); const t = await aux.innerText('#bitacora');
    return { ok: r.includes('Solo puede registrar observaciones en sus mantenimientos asignados') && t.includes('Jhon Suárez') && t.includes('Desgaste leve en rodillo tensor'),
      obtenido: 'La restricción por técnico se cumple y la ficha muestra toda la bitácora.' };
  });
});
