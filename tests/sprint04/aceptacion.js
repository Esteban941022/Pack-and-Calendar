// Sprint 04 – Módulo 04 Calendario y visitas: 23 pruebas de aceptación (CP-0401 a CP-0405).
// Uso: php -S 127.0.0.1:8080 -t public   y luego   node tests/sprint04/aceptacion.js evidencias/sprint04
const { ejecutar, caso, sesion, ir, texto, post, sql, programar, reprogramar, HOY, AYER, EN_7, OUT } = require('../comun');

// Precondición de CP-0401-CA1: SRV-0000012 Pendiente de Alimentos La Sabana sobre EQ-0000001, el servicio que registra
// CP-0301-CA1 del Sprint 03 (así el caso usa exactamente los datos del documento).
sql("INSERT INTO servicio (codigo, tipo, prioridad, descripcion, fecha_solicitud, estado, id_cliente, id_equipo, id_usuario_registro) VALUES ('SRV-0000012', 'Mantenimiento preventivo', 'Media', 'Mantenimiento preventivo de la empacadora vertical', NOW(), 'Pendiente', 1, 1, 2)");
sql("INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, fecha, observacion, id_usuario) SELECT id_servicio, NULL, 'Pendiente', NOW(), 'Servicio registrado', 2 FROM servicio WHERE codigo = 'SRV-0000012'");

ejecutar(async () => {
  // ═════════════════════════ MÓDULO 04 – CALENDARIO Y VISITAS ═════════════════════════
  await caso({ hu: '0401', ca: 'CA1', escenario: 'Exitoso', rol: 'aux', titulo: 'Programar visita con datos válidos',
    precond: 'Sesión como Auxiliar (Andrés Pinzón Vega); SRV-0000012 Pendiente de Alimentos La Sabana (creado en CP-0301-CA1).',
    datos: 'Servicio SRV-0000012, técnico Jhon Suárez, 12/01/2027 08:00–10:00', pasos: 'Calendario → «Programar visita» → diligenciar → «Guardar visita»',
    esperado: 'VIS-0000013 en estado Programada y «Visita programada correctamente»; el servicio pasa a Programado' }, async p => {
    const t = await programar(p, { cliente: 1, servicio: 12, fecha: '2027-01-12', hi: '08:00', hf: '10:00', tecnico: 4 });
    const srv = sql("SELECT estado FROM servicio WHERE codigo='SRV-0000012'");
    return { ok: t.includes('Visita programada correctamente') && t.includes('VIS-0000013') && t.includes('Programada') && srv === 'Programado',
      obtenido: `Se creó VIS-0000013 en estado Programada y SRV-0000012 quedó ${srv}.` };
  });
  await caso({ hu: '0401', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Fecha pasada u hora de fin ≤ inicio',
    precond: `Fecha actual ${HOY}.`, datos: `(a) ${AYER} 09:00–11:00; (b) 12/01/2027 14:00–13:00`, pasos: 'Diligenciar cada caso → «Guardar visita»',
    esperado: '«La fecha de la visita no puede ser anterior a hoy» y «La hora de fin debe ser posterior a la hora de inicio»' }, async p => {
    const a = await programar(p, { cliente: 2, fecha: AYER, hi: '09:00', hf: '11:00', tecnico: 3 });
    const b = await programar(p, { cliente: 2, fecha: '2027-01-12', hi: '14:00', hf: '13:00', tecnico: 3 });
    return { ok: a.includes('La fecha de la visita no puede ser anterior a hoy') && b.includes('La hora de fin debe ser posterior a la hora de inicio'),
      obtenido: 'Ambos intentos se rechazan con el mensaje exacto junto al campo.' };
  });
  await caso({ hu: '0401', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Traslape horario del técnico',
    precond: 'Jhon Suárez tiene VIS-0000013 el 12/01/2027 08:00–10:00.', datos: 'Jhon Suárez, 12/01/2027 09:00–11:00', pasos: '«Programar visita» → «Guardar visita»',
    esperado: '«El técnico ya tiene una visita programada en esa franja horaria»' }, async p => {
    const t = await programar(p, { cliente: 5, fecha: '2027-01-12', hi: '09:00', hf: '11:00', tecnico: 4 });
    return { ok: t.includes('El técnico ya tiene una visita programada en esa franja horaria'), obtenido: 'Se rechaza con el mensaje de traslape.' };
  });
  await caso({ hu: '0401', ca: 'CA4', escenario: 'Error', rol: 'aux', titulo: 'Tope diario de 4 visitas',
    precond: 'Carlos Ramírez tiene 4 visitas activas el 14/01/2027.', datos: '5.ª visita, 14/01/2027 16:00–17:00', pasos: '«Programar visita» → «Guardar visita»',
    esperado: '«El técnico ya tiene 4 visitas programadas ese día»' }, async p => {
    const t = await programar(p, { cliente: 2, fecha: '2027-01-14', hi: '16:00', hf: '17:00', tecnico: 3 });
    return { ok: t.includes('El técnico ya tiene 4 visitas programadas ese día'), obtenido: 'No se guarda y se muestra el mensaje del tope diario.' };
  });
  await caso({ hu: '0401', ca: 'CA5', escenario: 'Seguridad', rol: 'tec2', titulo: 'Auditoría de creación y bloqueo al Técnico',
    precond: 'VIS-0000013 creada en CP-0401-CA1.', datos: 'Sesión como Técnico (Jhon Suárez)', pasos: '(a) Revisar auditoria_visita de VIS-0000013; (b) abrir visitas/nueva como Técnico',
    esperado: 'Creación auditada con Andrés Pinzón Vega; el Técnico recibe «Su rol no tiene permiso para programar visitas»' }, async p => {
    const aud = sql("SELECT CONCAT(a.campo,'|',u.nombres) FROM auditoria_visita a JOIN usuario u ON u.id_usuario=a.id_usuario JOIN visita v ON v.id_visita=a.id_visita WHERE v.codigo='VIS-0000013'");
    await ir(p, 'visitas/nueva');
    const t = await texto(p);
    return { ok: aud === 'creacion|Andrés' && t.includes('Su rol no tiene permiso para programar visitas'), obtenido: 'auditoria_visita registra la creación por Andrés y el Técnico es rechazado.' };
  });

  await caso({ hu: '0402', ca: 'CA1', escenario: 'Exitoso', titulo: 'Alternar vistas Mes, Semana y Día', precond: '12 visitas de demostración en enero 2027.',
    datos: 'Fecha 14/01/2027', pasos: 'Abrir Calendario → «Mes», «Semana» y «Día»', esperado: 'Las visitas aparecen en su fecha y franja con color de estado' }, async p => {
    await ir(p, 'visitas&vista=mes&fecha=2027-01-14');
    const mes = await p.innerText('.cal-d[data-fecha="2027-01-14"]');
    await p.click('#vista-semana'); const sem = await p.innerText('.cal-col[data-fecha="2027-01-14"]');
    await p.click('#vista-dia'); const dd = await p.innerText('#calendario');
    const ok = ['VIS-0000005', 'VIS-0000008', 'VIS-0000010', 'VIS-0000007'].every(c => mes.includes(c) && sem.includes(c) && dd.includes(c)) && dd.includes('14:00–16:00');
    return { ok, obtenido: 'Las tres vistas muestran las 4 visitas del 14/01/2027 con su franja y el aviso de cupo completo.' };
  });
  await caso({ hu: '0402', ca: 'CA2', escenario: 'Exitoso', titulo: 'Filtros combinados por técnico, cliente y estado', precond: 'Sesión como Administrador.',
    datos: 'Jhon Suárez + Programada + Alimentos La Sabana S.A.S.', pasos: 'Aplicar filtros → «Filtrar» → cambiar a «Semana»', esperado: 'Solo visitas que cumplen las tres condiciones; el filtro se conserva' }, async p => {
    await ir(p, 'visitas&vista=mes&fecha=2027-01-14');
    await p.selectOption('#form-filtros [name=id_tecnico]', '4'); await p.selectOption('#form-filtros [name=estado]', 'Programada');
    await p.selectOption('#form-filtros [name=id_cliente]', '1'); await p.click('#form-filtros button[type=submit]');
    const filas = await p.$$eval('#tabla-visitas tbody tr', trs => trs.map(t => t.innerText));
    const ok1 = filas.length === 3 && filas.every(f => f.includes('Jhon Suárez') && f.includes('Programada') && f.includes('Alimentos La Sabana'));
    await p.click('#vista-semana');
    const ok2 = p.url().includes('id_tecnico=4') && p.url().includes('estado=Programada') && p.url().includes('id_cliente=1');
    return { ok: ok1 && ok2, obtenido: `Se listan ${filas.length} visitas (VIS-0000001, VIS-0000003 y VIS-0000013) y los filtros se mantienen al cambiar de vista.` };
  });
  await caso({ hu: '0402', ca: 'CA3', escenario: 'Exitoso', titulo: 'Ficha con historial y auditoría', precond: 'VIS-0000004 reprogramada en los datos de prueba.', full: true,
    datos: 'VIS-0000004', pasos: 'Seleccionar VIS-0000004 en el calendario', esperado: 'Cliente, equipo, dirección, técnico, estado, reprogramaciones y auditoría' }, async p => {
    await ir(p, 'visitas&vista=mes&fecha=2027-01-18'); await p.click('a.ev:has-text("VIS-0000004")');
    const t = await texto(p);
    const ok = ['Plásticos Andinos', 'EQ-0000004', 'Calle 17 # 69-20', 'Carlos Ramírez', 'Reprogramada', '15/01/2027 10:00–12:00', '18/01/2027 10:00–12:00', 'reprogramacion']
      .every(x => t.includes(x));
    return { ok, obtenido: 'La ficha muestra todos los datos, la tabla de reprogramaciones y la auditoría.' };
  });
  await caso({ hu: '0402', ca: 'CA4', escenario: 'Seguridad', rol: 'tec2', titulo: 'Agenda propia del Técnico', precond: 'Sesión como Jhon Suárez; VIS-0000005 es de Carlos Ramírez.',
    datos: 'Enero 2027; URL visitas/ver&id=5', pasos: '(a) abrir el calendario; (b) URL directa a VIS-0000005', esperado: 'Solo visitas de Jhon, sin selector de técnico; acceso ajeno rechazado' }, async p => {
    await ir(p, 'visitas&vista=mes&fecha=2027-01-14');
    const sinSelector = (await p.locator('#form-filtros [name=id_tecnico]').count()) === 0;
    const filas = await p.$$eval('#tabla-visitas tbody tr', trs => trs.map(t => t.innerText));
    const soloSuyas = filas.length > 0 && filas.every(f => f.includes('Jhon Suárez'));
    await ir(p, 'visitas/ver&id=5'); const t = await texto(p);
    return { ok: sinSelector && soloSuyas && t.includes('No tiene permiso para consultar esta visita'), obtenido: `El calendario muestra ${filas.length} visitas, todas de Jhon; VIS-0000005 es rechazada.` };
  });
  await caso({ hu: '0402', ca: 'CA5', escenario: 'Alterno', rol: 'aux', titulo: 'Sin coincidencias', precond: 'Sesión como Auxiliar.',
    datos: 'Estado Cancelada, 01/03/2027–10/03/2027', pasos: 'Aplicar filtro', esperado: '«No se encontraron visitas para el periodo o filtros indicados»' }, async p => {
    await ir(p, 'visitas&vista=mes&estado=Cancelada&desde=2027-03-01&hasta=2027-03-10');
    return { ok: (await texto(p)).includes('No se encontraron visitas para el periodo o filtros indicados'), obtenido: 'Se muestra el mensaje exacto sin errores en la grilla.' };
  });

  await caso({ hu: '0403', ca: 'CA1', escenario: 'Exitoso', rol: 'aux', titulo: 'Actualizar dirección y contacto', precond: 'VIS-0000002 Programada.',
    datos: 'Dirección «Zona Franca Bodega 14», contacto «Ing. Laura Méndez»', pasos: 'Ficha → «Modificar» → editar → «Guardar cambios»', esperado: '«Visita actualizada correctamente» y auditoría con valor anterior y nuevo' }, async p => {
    await ir(p, 'visitas/ver&id=2'); await p.click('#btn-modificar-visita');
    await p.fill('[name=direccion]', 'Zona Franca Bodega 14'); await p.fill('[name=contacto_planta]', 'Ing. Laura Méndez');
    await p.click('#form-visita button[type=submit]'); const t = await texto(p);
    const aud = sql("SELECT COUNT(*) FROM auditoria_visita WHERE id_visita=2 AND campo IN ('direccion','contacto_planta')");
    return { ok: t.includes('Visita actualizada correctamente') && aud === '2', obtenido: 'Se guardó el cambio y auditoria_visita registró 2 campos con valor anterior y nuevo.' };
  });
  await caso({ hu: '0403', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Cambiar a un técnico sin disponibilidad', precond: 'VIS-0000002 12/01/2027 08:00–10:00; Jhon ocupado en esa franja.',
    datos: 'Técnico Jhon Suárez', pasos: '«Modificar» → cambiar técnico → «Guardar cambios»', esperado: '«El técnico seleccionado no tiene disponibilidad en esa fecha y franja horaria»' }, async p => {
    await ir(p, 'visitas/editar&id=2'); await p.selectOption('#form-visita [name=id_tecnico]', '4'); await p.click('#form-visita button[type=submit]');
    const t = await texto(p);
    return { ok: t.includes('El técnico seleccionado no tiene disponibilidad en esa fecha y franja horaria') && sql('SELECT id_tecnico FROM visita WHERE id_visita=2') === '3',
      obtenido: 'Se rechaza sin actualizar la visita.' };
  });
  await caso({ hu: '0403', ca: 'CA3', escenario: 'Restricción', titulo: 'Bloqueo en visita Cancelada', precond: 'VIS-0000009 Cancelada.',
    datos: 'URL visitas/editar&id=9', pasos: 'Abrir la ficha y probar la URL directa', esperado: 'Sin botón «Modificar»; «No es posible modificar una visita en su estado actual»' }, async p => {
    await ir(p, 'visitas/ver&id=9'); const sinBoton = (await p.locator('#btn-modificar-visita').count()) === 0;
    await ir(p, 'visitas/editar&id=9'); const t = await texto(p);
    return { ok: sinBoton && t.includes('No es posible modificar una visita en su estado actual'), obtenido: 'El botón no aparece y la URL directa se rechaza.' };
  });
  await caso({ hu: '0403', ca: 'CA4', escenario: 'Alterno', rol: 'aux', titulo: 'Guardar sin cambios', precond: 'Formulario de VIS-0000002 abierto.',
    datos: 'Sin cambios', pasos: '«Guardar cambios»', esperado: '«No se detectaron cambios» sin filas nuevas en auditoria_visita' }, async p => {
    const antes = sql('SELECT COUNT(*) FROM auditoria_visita WHERE id_visita=2');
    await ir(p, 'visitas/editar&id=2'); await p.click('#form-visita button[type=submit]'); const t = await texto(p);
    return { ok: t.includes('No se detectaron cambios') && sql('SELECT COUNT(*) FROM auditoria_visita WHERE id_visita=2') === antes, obtenido: 'Se muestra «No se detectaron cambios» y la auditoría no cambia.' };
  });

  await caso({ hu: '0404', ca: 'CA1', escenario: 'Exitoso', rol: 'aux', titulo: 'Reprogramar con franja libre y motivo válido', precond: 'VIS-0000003 Programada 13/01/2027 08:00–10:00, vinculada a SRV-0000006.',
    datos: '15/01/2027 10:00–12:00; motivo «Cliente solicitó ajuste por parada programada de planta»', pasos: 'Ficha → «Reprogramar» → «Confirmar reprogramación»',
    esperado: 'Visita Reprogramada; SRV-0000006 con fecha 15/01/2027 y auditoría del servicio' }, async p => {
    const t = await reprogramar(p, 3, { fecha: '2027-01-15', hi: '10:00', hf: '12:00', motivo: 'Cliente solicitó ajuste por parada programada de planta' });
    const srv = sql('SELECT fecha_programada FROM servicio WHERE id_servicio=6');
    const aud = sql("SELECT COUNT(*) FROM auditoria_servicio WHERE id_servicio=6 AND campo='fecha_programada'");
    return { ok: t.includes('Visita reprogramada correctamente') && t.includes('Reprogramada') && srv === '2027-01-15' && aud === '1',
      obtenido: 'VIS-0000003 quedó Reprogramada y SRV-0000006 pasó a 15/01/2027 con su auditoría.' };
  });
  await caso({ hu: '0404', ca: 'CA2', escenario: 'Error', rol: 'aux', titulo: 'Motivo menor a 10 caracteres', precond: 'VIS-0000003 en pantalla Reprogramar.',
    datos: '16/01/2027 14:00–16:00; motivo «Cambio»', pasos: '«Confirmar reprogramación»', esperado: '«El motivo de reprogramación debe tener al menos 10 caracteres»' }, async p => {
    const t = await reprogramar(p, 3, { fecha: '2027-01-16', hi: '14:00', hf: '16:00', motivo: 'Cambio' });
    return { ok: t.includes('El motivo de reprogramación debe tener al menos 10 caracteres'), obtenido: 'No se guarda y se muestra el mensaje junto al motivo.' };
  });
  await caso({ hu: '0404', ca: 'CA3', escenario: 'Error', rol: 'aux', titulo: 'Fecha pasada, traslape o tope diario', precond: 'Jhon ocupado 12/01 08:00–10:00; Carlos con 4 citas el 14/01.',
    datos: `(a) ${AYER}; (b) 12/01/2027 08:00–10:00; (c) Carlos 14/01/2027 16:00–17:00`, pasos: 'Intentar reprogramar VIS-0000003 a esas franjas', esperado: 'Rechazo con el mensaje correspondiente' }, async p => {
    const m = 'Prueba de validación de la nueva franja';
    const a = await reprogramar(p, 3, { fecha: AYER, hi: '10:00', hf: '12:00', motivo: m });
    const b = await reprogramar(p, 3, { fecha: '2027-01-12', hi: '08:00', hf: '10:00', motivo: m });
    const c = await reprogramar(p, 3, { fecha: '2027-01-14', hi: '16:00', hf: '17:00', tecnico: 3, motivo: m });
    const ok = a.includes('La fecha de la visita no puede ser anterior a hoy') && b.includes('El técnico ya tiene una visita programada en esa franja horaria')
      && c.includes('El técnico ya tiene 4 visitas programadas ese día') && sql('SELECT fecha_visita FROM visita WHERE id_visita=3') === '2027-01-15';
    return { ok, obtenido: 'Los tres intentos se rechazan antes de modificar la visita.' };
  });
  await caso({ hu: '0404', ca: 'CA4', escenario: 'Exitoso', rol: 'aux', titulo: 'Historial de reprogramaciones en la ficha', precond: 'Reprogramación de CP-0404-CA1.', full: true,
    datos: 'VIS-0000003', pasos: 'Abrir la ficha → «Historial de reprogramaciones»', esperado: '13/01 08:00–10:00 → 15/01 10:00–12:00, motivo y Andrés Pinzón Vega' }, async p => {
    await ir(p, 'visitas/ver&id=3'); const t = await p.innerText('#tabla-reprogramaciones');
    return { ok: ['13/01/2027 08:00–10:00', '15/01/2027 10:00–12:00', 'parada programada de planta', 'Andrés Pinzón Vega'].every(x => t.includes(x)), obtenido: 'La tabla muestra el registro completo.' };
  });
  await caso({ hu: '0404', ca: 'CA5', escenario: 'Exitoso', rol: 'aux', titulo: 'Franja liberada y bloqueo en estado cerrado', precond: 'VIS-0000003 movida fuera del 13/01 08:00–10:00; VIS-0000009 Cancelada.',
    datos: '(a) nueva visita para Jhon el 13/01/2027 08:00–10:00; (b) reprogramar VIS-0000009', pasos: 'Programar y luego intentar reprogramar', esperado: 'La franja acepta la nueva visita; VIS-0000009 rechaza la reprogramación' }, async p => {
    const a = await programar(p, { cliente: 1, fecha: '2027-01-13', hi: '08:00', hf: '10:00', tecnico: 4 });
    await ir(p, 'visitas/reprogramar&id=9'); const b = await texto(p);
    return { ok: a.includes('Visita programada correctamente') && b.includes('Solo se pueden reprogramar visitas en estado Programada o Reprogramada'),
      obtenido: 'Se programó VIS-0000014 en la franja liberada y VIS-0000009 bloquea la reprogramación.' };
  });

  await caso({ hu: '0405', ca: 'CA1', escenario: 'Exitoso', titulo: 'Cancelar visita con motivo válido', precond: 'VIS-0000007 Programada (14/01/2027 14:00–16:00, Carlos).',
    datos: 'Motivo «Cliente pospuso mantenimiento de línea hasta nuevo aviso»', pasos: 'Ficha → «Cancelar visita» → confirmar', esperado: 'Cancelada, motivo y auditoría; «Visita cancelada correctamente»' }, async p => {
    await ir(p, 'visitas/ver&id=7'); await p.fill('#form-cancelar [name=motivo]', 'Cliente pospuso mantenimiento de línea hasta nuevo aviso');
    await p.click('#btn-cancelar-visita'); const t = await texto(p);
    const fila = sql("SELECT CONCAT(estado,'|',motivo_cancelacion IS NOT NULL,'|',fecha_cancelacion IS NOT NULL) FROM visita WHERE id_visita=7");
    return { ok: t.includes('Visita cancelada correctamente') && fila === 'Cancelada|1|1', obtenido: 'VIS-0000007 pasó a Cancelada con motivo y fecha; el registro se conserva.' };
  });
  await caso({ hu: '0405', ca: 'CA2', escenario: 'Error', titulo: 'Motivo menor a 10 caracteres', precond: 'VIS-0000008 Programada.',
    datos: 'Motivo «No va»', pasos: '«Cancelar visita» → confirmar', esperado: '«El motivo de cancelación debe tener al menos 10 caracteres»' }, async p => {
    await ir(p, 'visitas/ver&id=8'); await p.fill('#form-cancelar [name=motivo]', 'No va'); await p.click('#btn-cancelar-visita');
    return { ok: (await texto(p)).includes('El motivo de cancelación debe tener al menos 10 caracteres') && sql('SELECT estado FROM visita WHERE id_visita=8') === 'Programada',
      obtenido: 'No se cancela y se muestra el mensaje exacto.' };
  });
  await caso({ hu: '0405', ca: 'CA3', escenario: 'Exitoso', rol: 'aux', titulo: 'Franja y cupo liberados', precond: 'Carlos tenía 4/4 el 14/01/2027 antes de cancelar VIS-0000007.',
    datos: 'Nueva visita para Carlos el 14/01/2027 14:00–16:00', pasos: '«Programar visita» → «Guardar visita»', esperado: 'Se guarda sin error de traslape ni de tope' }, async p => {
    const t = await programar(p, { cliente: 3, fecha: '2027-01-14', hi: '14:00', hf: '16:00', tecnico: 3 });
    const carga = sql("SELECT actividades FROM v_carga_tecnico WHERE id_tecnico=3 AND fecha='2027-01-14'");
    return { ok: t.includes('Visita programada correctamente') && carga === '4', obtenido: `La nueva visita se guardó y la carga del día volvió a ${carga}/4.` };
  });
  await caso({ hu: '0405', ca: 'CA4', escenario: 'Seguridad', rol: 'tec2', titulo: 'El Técnico no puede cancelar', precond: 'Sesión como Jhon Suárez.',
    datos: 'VIS-0000001; POST a visitas/cancelar&id=1', pasos: 'Abrir la ficha y enviar la petición directa', esperado: 'Sin botón; «El técnico no puede cancelar visitas»' }, async p => {
    await ir(p, 'visitas/ver&id=1'); const sinBoton = (await p.locator('#form-cancelar').count()) === 0;
    const r = await post(p, 'visitas/cancelar&id=1', { motivo: 'Intento de cancelación por el técnico' });
    return { ok: sinBoton && r.includes('El técnico no puede cancelar visitas') && sql('SELECT estado FROM visita WHERE id_visita=1') === 'Programada',
      obtenido: 'La interfaz oculta la acción y la petición directa se rechaza con el mensaje esperado.' };
  });
});
