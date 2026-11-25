// Modelos de procesos del negocio (al menos 12 actividades verbo + sustantivo, actores en carriles, decisiones y reglas).
const fs = require('fs');
const path = require('path');
const OUT = path.join(__dirname, 'puml');

const cab = t => `@startuml
skinparam dpi 110
skinparam shadowing false
skinparam defaultFontName Arial
skinparam defaultFontSize 11
skinparam activity {
BackgroundColor #FFFFFF
BorderColor #12304F
DiamondBorderColor #F28C28
DiamondBackgroundColor #FFF7EE
}
title ${t}
`;
const CLI = '|#F7F7F7|Cliente|', AUX = '|#EAF1FB|Auxiliar administrativo|', SIS = '|#E9F6EC|Sistema PACK AND CALENDAR|', TEC = '|#FFF3E4|Técnico|', ADM = '|#EAF1FB|Administrador|';

const procesos = {
  // ───── Módulo 01 ─────
  proc_0101: ['Proceso Registrar cliente (HU-0101)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Solicitar servicio a la empresa;
:Entregar datos de identificación;
|Auxiliar administrativo|
:Iniciar sesión en el sistema;
:Seleccionar opción Nuevo cliente;
:Digitar tipo y número de documento;
:Digitar datos de contacto y ubicación;
:Enviar formulario de cliente;
|Sistema PACK AND CALENDAR|
:Validar campos obligatorios;
:Validar formato de teléfono y correo;
if (¿Datos válidos?) then (no)
  :Mostrar errores por campo;
  |Auxiliar administrativo|
  :Corregir datos del cliente;
  detach
else (sí)
endif
:Verificar documento duplicado;
if (¿Documento ya registrado?) then (sí)
  :Rechazar registro duplicado;
  |Auxiliar administrativo|
  :Informar cliente existente;
  stop
else (no)
endif
:Guardar cliente en estado Activo;
:Registrar creación en auditoría;
:Mostrar ficha del cliente;
|Auxiliar administrativo|
:Confirmar registro al cliente;
stop`],
  proc_0102: ['Proceso Consultar cliente (HU-0102)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Llamar para solicitar información;
:Indicar nombre o documento;
|Auxiliar administrativo|
:Iniciar sesión en el sistema;
:Abrir módulo Clientes;
:Digitar criterio de búsqueda;
|Sistema PACK AND CALENDAR|
:Validar criterio de búsqueda;
if (¿Criterio válido?) then (no)
  :Mostrar mensaje de criterio inválido;
  |Auxiliar administrativo|
  :Corregir criterio de búsqueda;
  detach
else (sí)
endif
:Buscar clientes por coincidencia;
if (¿Hay coincidencias?) then (no)
  :Mostrar mensaje sin resultados;
  |Auxiliar administrativo|
  :Ofrecer registro del cliente;
  stop
else (sí)
endif
:Paginar listado de clientes;
|Auxiliar administrativo|
:Seleccionar cliente del listado;
|Sistema PACK AND CALENDAR|
:Cargar ficha del cliente;
:Mostrar estado del cliente;
|Auxiliar administrativo|
:Confirmar datos al cliente;
stop`],
  proc_0103: ['Proceso Modificar información del cliente (HU-0103)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Informar cambio de datos;
|Auxiliar administrativo|
:Buscar cliente en el sistema;
:Abrir ficha del cliente;
:Seleccionar opción Modificar;
|Sistema PACK AND CALENDAR|
:Verificar permiso del usuario;
if (¿Rol autorizado?) then (no)
  :Denegar modificación;
  stop
else (sí)
endif
:Cargar datos actuales del cliente;
:Bloquear documento del cliente;
|Auxiliar administrativo|
:Actualizar datos de contacto;
:Actualizar estado del cliente;
:Confirmar cambios;
|Sistema PACK AND CALENDAR|
:Validar datos modificados;
:Detectar campos modificados;
if (¿Hay cambios?) then (no)
  :Informar ausencia de cambios;
  stop
else (sí)
endif
:Actualizar registro del cliente;
:Registrar cambios en auditoría;
:Mostrar confirmación de actualización;
stop`],
  proc_0104: ['Proceso Consultar equipos asociados (HU-0104)', `${TEC}
${SIS}
|Técnico|
start
:Recibir visita asignada;
:Iniciar sesión en el sistema;
:Buscar cliente de la visita;
:Abrir ficha del cliente;
:Seleccionar pestaña Equipos;
|Sistema PACK AND CALENDAR|
:Consultar equipos del cliente;
:Contar equipos del cliente;
if (¿Tiene equipos?) then (no)
  :Mostrar mensaje sin equipos;
  stop
else (sí)
endif
:Mostrar listado de equipos;
:Mostrar estado de cada equipo;
|Técnico|
:Seleccionar estado del filtro;
|Sistema PACK AND CALENDAR|
:Filtrar equipos por estado;
|Técnico|
:Revisar equipos en mantenimiento;
:Preparar herramientas y repuestos;
stop`],
  proc_0105: ['Proceso Consultar historial del cliente (HU-0105)', `${ADM}
${SIS}
|Administrador|
start
:Iniciar sesión en el sistema;
:Abrir ficha del cliente;
:Seleccionar pestaña Historial;
|Sistema PACK AND CALENDAR|
:Consultar servicios del cliente;
:Ordenar servicios por fecha;
:Calcular total de servicios;
:Identificar último servicio;
if (¿Tiene servicios?) then (no)
  :Mostrar mensaje sin servicios;
  stop
else (sí)
endif
:Mostrar historial del cliente;
|Administrador|
:Seleccionar tipo de servicio;
:Digitar rango de fechas;
|Sistema PACK AND CALENDAR|
:Validar rango de fechas;
if (¿Rango válido?) then (no)
  :Mostrar error de rango;
else (sí)
  :Filtrar historial del cliente;
endif
|Administrador|
:Analizar servicios repetidos;
:Imprimir historial del cliente;
stop`],

  // ───── Módulo 02 ─────
  proc_0201: ['Proceso Registrar equipo (HU-0201)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Adquirir equipo industrial;
:Entregar datos técnicos del equipo;
|Auxiliar administrativo|
:Iniciar sesión en el sistema;
:Seleccionar opción Nuevo equipo;
:Seleccionar tipo de equipo;
:Digitar marca, modelo y serie;
:Digitar ubicación e instalación;
:Seleccionar cliente propietario;
|Sistema PACK AND CALENDAR|
:Validar datos del equipo;
if (¿Datos válidos?) then (no)
  :Mostrar errores por campo;
  |Auxiliar administrativo|
  :Corregir datos del equipo;
  detach
else (sí)
endif
:Normalizar número de serie;
:Verificar serie duplicada;
if (¿Serie existente?) then (sí)
  :Rechazar equipo duplicado;
  stop
else (no)
endif
:Verificar cliente activo;
:Generar código del equipo;
:Guardar equipo en estado Operativo;
if (¿Se eligió cliente?) then (sí)
  :Registrar asociación inicial;
else (no)
endif
:Registrar creación en auditoría;
:Mostrar ficha del equipo;
stop`],
  proc_0202: ['Proceso Consultar equipo (HU-0202)', `${TEC}
${SIS}
|Técnico|
start
:Recibir reporte de falla;
:Iniciar sesión en el sistema;
:Abrir módulo Equipos;
:Digitar código, serie o marca;
:Seleccionar estado del equipo;
|Sistema PACK AND CALENDAR|
:Validar criterio de búsqueda;
if (¿Criterio válido?) then (no)
  :Mostrar mensaje de validación;
  stop
else (sí)
endif
:Buscar equipos por coincidencia;
if (¿Hay resultados?) then (no)
  :Mostrar mensaje sin resultados;
  stop
else (sí)
endif
:Mostrar listado de equipos;
|Técnico|
:Seleccionar equipo del listado;
|Sistema PACK AND CALENDAR|
:Cargar ficha técnica del equipo;
:Mostrar cliente propietario;
:Mostrar auditoría del equipo;
|Técnico|
:Verificar ubicación del equipo;
:Planear atención del equipo;
stop`],
  proc_0203: ['Proceso Modificar información del equipo (HU-0203)', `${TEC}
${AUX}
${SIS}
|Técnico|
start
:Detectar cambio en el equipo;
:Reportar cambio de ubicación o estado;
|Auxiliar administrativo|
:Abrir ficha del equipo;
:Seleccionar opción Modificar;
|Sistema PACK AND CALENDAR|
:Verificar equipo no dado de baja;
:Cargar datos actuales del equipo;
:Bloquear número de serie;
|Auxiliar administrativo|
if (¿Cambio de datos o de estado?) then (datos)
  :Actualizar datos técnicos;
  |Sistema PACK AND CALENDAR|
  :Validar datos del equipo;
  :Detectar campos modificados;
  :Actualizar registro del equipo;
else (estado)
  |Auxiliar administrativo|
  :Seleccionar nuevo estado;
  :Digitar motivo de baja;
  |Sistema PACK AND CALENDAR|
  :Validar transición de estado;
  if (¿Es baja?) then (sí)
    :Validar motivo de baja;
    :Cerrar asociación con cliente;
  else (no)
  endif
  :Actualizar estado del equipo;
endif
:Registrar cambio en auditoría;
:Mostrar confirmación de cambio;
stop`],
  proc_0204: ['Proceso Asociar equipo a un cliente (HU-0204)', `${CLI}
${ADM}
${SIS}
|Cliente|
start
:Comprar o recibir equipo;
:Solicitar traslado del equipo;
|Administrador|
:Abrir ficha del equipo;
:Seleccionar opción Asociar;
|Sistema PACK AND CALENDAR|
:Consultar cliente actual;
:Listar clientes activos;
|Administrador|
:Seleccionar cliente destino;
:Digitar motivo de reasignación;
|Sistema PACK AND CALENDAR|
:Verificar cliente activo;
:Verificar equipo no dado de baja;
if (¿Equipo con cliente?) then (sí)
  :Validar motivo de reasignación;
  if (¿Motivo válido?) then (no)
    :Mostrar motivo obligatorio;
    stop
  else (sí)
  endif
  :Cerrar asociación vigente;
else (no)
endif
:Registrar nueva asociación;
:Actualizar cliente del equipo;
:Registrar asociación en auditoría;
:Mostrar confirmación de asociación;
stop`],
  proc_0205: ['Proceso Consultar historial del equipo (HU-0205)', `${TEC}
${SIS}
|Técnico|
start
:Recibir equipo con falla repetida;
:Abrir ficha del equipo;
:Seleccionar historial técnico;
|Sistema PACK AND CALENDAR|
:Consultar servicios del equipo;
:Ordenar servicios por fecha;
:Contar servicios correctivos;
:Identificar último servicio;
:Consultar asociaciones del equipo;
if (¿Tiene servicios?) then (no)
  :Mostrar mensaje sin servicios;
else (sí)
  :Mostrar historial técnico;
endif
|Técnico|
:Seleccionar tipo de servicio;
:Digitar rango de fechas;
|Sistema PACK AND CALENDAR|
:Validar rango de fechas;
if (¿Rango válido?) then (sí)
  :Filtrar historial del equipo;
else (no)
  :Mostrar error de rango;
endif
|Técnico|
:Analizar fallas repetidas;
:Recomendar reparación o reemplazo;
stop`],

  // ───── Módulo 03 ─────
  proc_0301: ['Proceso Registrar servicio (HU-0301)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Reportar necesidad de servicio;
:Describir falla del equipo;
|Auxiliar administrativo|
:Seleccionar opción Nueva solicitud;
:Seleccionar cliente solicitante;
|Sistema PACK AND CALENDAR|
:Cargar equipos del cliente;
|Auxiliar administrativo|
:Seleccionar equipo afectado;
:Seleccionar tipo de servicio;
:Asignar prioridad del servicio;
:Digitar descripción de la solicitud;
|Sistema PACK AND CALENDAR|
:Validar datos del servicio;
:Verificar equipo del cliente;
if (¿Datos válidos?) then (no)
  :Mostrar errores por campo;
  stop
else (sí)
endif
:Generar código del servicio;
:Guardar servicio en estado Pendiente;
:Registrar estado inicial;
:Mostrar detalle del servicio;
|Auxiliar administrativo|
:Informar código al cliente;
stop`],
  proc_0302: ['Proceso Consultar servicio (HU-0302)', `${ADM}
${SIS}
|Administrador|
start
:Revisar servicios del día;
:Abrir módulo Servicios;
:Digitar criterio de búsqueda;
:Seleccionar estado y tipo;
:Seleccionar técnico y fechas;
|Sistema PACK AND CALENDAR|
:Validar filtros de búsqueda;
if (¿Filtros válidos?) then (no)
  :Mostrar mensaje de validación;
  stop
else (sí)
endif
:Buscar servicios filtrados;
:Ordenar servicios por fecha;
:Mostrar listado de servicios;
|Administrador|
:Seleccionar servicio del listado;
|Sistema PACK AND CALENDAR|
:Cargar detalle del servicio;
:Mostrar historial de estados;
:Mostrar asignaciones del servicio;
|Administrador|
:Decidir acción sobre el servicio;
stop`],
  proc_0303: ['Proceso Modificar información del servicio (HU-0303)', `${CLI}
${AUX}
${SIS}
|Cliente|
start
:Solicitar cambio del servicio;
|Auxiliar administrativo|
:Buscar servicio del cliente;
:Abrir detalle del servicio;
:Seleccionar opción Modificar;
|Sistema PACK AND CALENDAR|
:Verificar estado del servicio;
if (¿Pendiente o Programado?) then (no)
  :Rechazar modificación;
  stop
else (sí)
endif
:Cargar datos del servicio;
|Auxiliar administrativo|
:Cambiar prioridad o tipo;
:Cambiar fecha o equipo;
:Guardar cambios del servicio;
|Sistema PACK AND CALENDAR|
:Validar datos del servicio;
if (¿Cambió la fecha de un programado?) then (sí)
  :Verificar carga del técnico;
else (no)
endif
:Detectar campos modificados;
:Actualizar registro del servicio;
:Registrar cambios en auditoría;
:Mostrar confirmación de cambio;
stop`],
  proc_0304: ['Proceso Asignar empleado responsable (HU-0304)', `${ADM}
${SIS}
${TEC}
|Administrador|
start
:Revisar servicios pendientes;
:Abrir detalle del servicio;
:Seleccionar técnico responsable;
:Definir fecha programada;
|Sistema PACK AND CALENDAR|
:Verificar técnico activo;
:Validar fecha programada;
if (¿Servicio ya asignado?) then (sí)
  |Administrador|
  :Digitar motivo de reasignación;
  |Sistema PACK AND CALENDAR|
  :Validar motivo de reasignación;
else (no)
endif
:Contar servicios del técnico;
if (¿Técnico con 4 servicios ese día?) then (sí)
  :Rechazar asignación por carga;
  stop
else (no)
endif
:Cerrar asignación anterior;
:Registrar asignación vigente;
:Programar servicio;
:Registrar cambio de estado;
|Técnico|
:Consultar agenda técnica;
:Confirmar visita programada;
stop`],
  proc_0305: ['Proceso Cambiar estado del servicio (HU-0305)', `${TEC}
${SIS}
|Técnico|
start
:Consultar agenda técnica;
:Llegar a planta del cliente;
:Seleccionar servicio asignado;
:Iniciar servicio;
|Sistema PACK AND CALENDAR|
:Verificar técnico asignado;
:Validar transición de estado;
:Registrar fecha de inicio;
if (¿Es mantenimiento?) then (sí)
  :Poner equipo en mantenimiento;
else (no)
endif
:Registrar estado En proceso;
|Técnico|
:Ejecutar trabajo técnico;
:Describir trabajo realizado;
:Finalizar servicio;
|Sistema PACK AND CALENDAR|
:Validar trabajo realizado;
if (¿Descripción suficiente?) then (no)
  :Solicitar descripción del trabajo;
  stop
else (sí)
endif
:Registrar fecha de finalización;
:Devolver equipo a Operativo;
:Registrar estado Finalizado;
stop`],
};
for (const [k, [t, cuerpo]] of Object.entries(procesos)) fs.writeFileSync(path.join(OUT, k + '.puml'), cab(t) + cuerpo + '\n@enduml\n');
// Cuenta de actividades por proceso (verificación del mínimo de 12)
for (const [k, [, cuerpo]] of Object.entries(procesos)) {
  const n = (cuerpo.match(/^\s*:[^;]+;/gm) || []).length;
  if (n < 12) console.log('MENOS DE 12:', k, n);
}
module.exports = Object.fromEntries(Object.entries(procesos).map(([k, [t, c]]) => [k, { titulo: t, actividades: (c.match(/^\s*:([^;]+);/gm) || []).map(x => x.trim().slice(1, -1)) }]));
if (require.main === module) console.log('procesos ok');
