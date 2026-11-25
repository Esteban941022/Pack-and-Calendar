// Casos de uso, estados, dominio, análisis, lógico (desde el código), físico, base de datos (desde el SQL), navegación y arquitectura.
const fs = require('fs');
const path = require('path');
const OUT = path.join(__dirname, 'puml');
const SRC = '/home/claude/pack-and-calendar/src';
const SQL = fs.readFileSync('/home/claude/pack-and-calendar/database/01_pack_and_calendar.sql', 'utf8');
const w = (n, t) => fs.writeFileSync(path.join(OUT, n + '.puml'), t);
const base = `skinparam dpi 110
skinparam shadowing false
skinparam defaultFontName Arial
skinparam defaultFontSize 11
skinparam ArrowColor #12304F
skinparam class {
BackgroundColor #FFFFFF
BorderColor #12304F
HeaderBackgroundColor #EAF1FB
}
`;

// ═════════════ Casos de uso ═════════════
const actores = `left to right direction
skinparam packageStyle rectangle
skinparam usecase {
BackgroundColor #FFF7EE
BorderColor #F28C28
}
actor "Usuario" as U
actor "Técnico" as T
actor "Auxiliar administrativo" as AX
actor "Administrador" as AD
T -up-|> U
AX -up-|> U
AD -up-|> AX
`;
w('cu_s1', `@startuml\n${base}${actores}
rectangle "PACK AND CALENDAR – Módulo 01 Gestión de clientes" {
  usecase "CU01 Iniciar sesión" as C1
  usecase "CU02 Cerrar sesión" as C2
  usecase "CU03 Registrar cliente" as C3
  usecase "CU04 Validar datos del cliente" as C4
  usecase "CU05 Consultar cliente" as C5
  usecase "CU06 Modificar información del cliente" as C6
  usecase "CU07 Cambiar estado del cliente" as C7
  usecase "CU08 Consultar equipos asociados" as C8
  usecase "CU09 Consultar historial del cliente" as C9
  usecase "CU10 Consultar auditoría del cliente" as C10
}
U --> C1
U --> C2
U --> C5
U --> C8
U --> C9
U --> C10
AX --> C3
AX --> C6
C3 ..> C4 : <<include>>
C6 ..> C4 : <<include>>
C7 .up.> C6 : <<extend>>
C8 .up.> C5 : <<extend>>
C9 .up.> C5 : <<extend>>
C10 .up.> C5 : <<extend>>
@enduml`);
w('cu_s2', `@startuml\n${base}${actores}
rectangle "PACK AND CALENDAR – Módulo 02 Gestión de equipos" {
  usecase "CU11 Registrar equipo" as C11
  usecase "CU12 Validar datos del equipo" as C12
  usecase "CU13 Buscar equipo" as C13
  usecase "CU14 Consultar ficha del equipo" as C14
  usecase "CU15 Modificar información del equipo" as C15
  usecase "CU16 Cambiar estado del equipo" as C16
  usecase "CU17 Dar de baja equipo" as C17
  usecase "CU18 Asociar equipo a cliente" as C18
  usecase "CU19 Reasignar equipo a otro cliente" as C19
  usecase "CU20 Consultar historial del equipo" as C20
}
U --> C13
U --> C14
U --> C20
AX --> C11
AX --> C15
AX --> C18
C11 ..> C12 : <<include>>
C15 ..> C12 : <<include>>
C16 .up.> C15 : <<extend>>
C17 .up.> C16 : <<extend>>
C19 .up.> C18 : <<extend>>
C14 .up.> C13 : <<extend>>
@enduml`);
w('cu_s3', `@startuml\n${base}${actores}
rectangle "PACK AND CALENDAR – Módulo 03 Gestión de servicios" {
  usecase "CU21 Registrar solicitud de servicio" as C21
  usecase "CU22 Validar datos del servicio" as C22
  usecase "CU23 Buscar servicio" as C23
  usecase "CU24 Consultar detalle del servicio" as C24
  usecase "CU25 Modificar información del servicio" as C25
  usecase "CU26 Asignar técnico responsable" as C26
  usecase "CU27 Verificar disponibilidad del técnico" as C27
  usecase "CU28 Reasignar técnico" as C28
  usecase "CU29 Cambiar estado del servicio" as C29
  usecase "CU30 Consultar agenda del técnico" as C30
}
U --> C23
U --> C24
T --> C29
T --> C30
AX --> C21
AX --> C25
AX --> C26
AX --> C29
AD --> C30
C21 ..> C22 : <<include>>
C25 ..> C22 : <<include>>
C26 ..> C27 : <<include>>
C28 ..> C27 : <<include>>
C28 .up.> C26 : <<extend>>
C24 .up.> C23 : <<extend>>
@enduml`);

// ═════════════ Diagramas de estado (evento [condición] / acción) ═════════════
const st = (n, t, cuerpo) => w(n, `@startuml\n${base}skinparam state {\nBackgroundColor #FFF7EE\nBorderColor #F28C28\n}\nhide empty description\ntitle ${t}\n${cuerpo}\n@enduml`);
st('est_cliente', 'Estados – Cliente', `[*] --> Activo : registrarCliente() [datos válidos y documento único] / guardar, auditar Creación
Activo --> Inactivo : modificarCliente(estado=Inactivo) / auditar Modificación
Inactivo --> Activo : modificarCliente(estado=Activo) / auditar Modificación
Activo --> Activo : modificarCliente() [hay cambios] / actualizar, auditar cada campo
Activo : entry / disponible para equipos y servicios
Inactivo : entry / excluido de listas de clientes activos
Inactivo --> [*] : depuración de la base de datos [sin servicios]`);
st('est_sesion', 'Estados – Sesión de usuario', `[*] --> SinSesion
SinSesion --> Validando : enviar credenciales / iniciarSesion(correo, clave)
Validando --> Autenticada : [usuario activo y contraseña correcta] / session_regenerate_id()
Validando --> SinSesion : [credenciales inválidas] / mostrar error
Autenticada --> Autenticada : solicitar ruta protegida [rol con permiso] / mostrar vista
Autenticada --> Autenticada : solicitar edición [rol Técnico] / «Su rol no tiene permiso»
Autenticada --> SinSesion : seleccionar Salir / session_destroy()
SinSesion --> [*]
Validando : entry / consultar usuario por correo
Autenticada : entry / mostrar menú según rol`);
st('est_form_cliente', 'Estados – Formulario de cliente', `[*] --> Diligenciando : seleccionar Nuevo / Modificar
Diligenciando --> Validando : seleccionar Guardar / validarDatosCliente()
Validando --> ConErrores : [errores de campo]
ConErrores --> Diligenciando : corregir datos
Validando --> Duplicado : [documento existente]
Duplicado --> Diligenciando : cambiar documento
Validando --> SinCambios : [edición sin cambios]
Validando --> Guardado : [válido] / insertar o actualizar, auditar
SinCambios --> [*]
Guardado --> [*] : mostrar ficha
Diligenciando --> [*] : Cancelar`);
st('est_consulta_cliente', 'Estados – Consulta de clientes', `[*] --> ListadoCompleto : abrir Clientes / buscarClientes("")
ListadoCompleto --> Validando : Buscar(criterio)
Validando --> CriterioInvalido : [menos de 2 caracteres o caracteres no permitidos]
Validando --> ConResultados : [coincidencias > 0] / paginar de 5 en 5
Validando --> SinResultados : [coincidencias = 0]
CriterioInvalido --> Validando : Buscar(nuevo criterio)
SinResultados --> Validando : Buscar(nuevo criterio)
ConResultados --> ConResultados : cambiar página
ConResultados --> FichaCliente : Ver ficha / consultarCliente(id)
FichaCliente --> [*]`);

st('est_equipo', 'Estados – Equipo', `[*] --> Operativo : registrarEquipo() [serie única] / generar código EQ-NNNNNNN
Operativo --> EnMantenimiento : cambiarEstadoEquipo() o servicio de mantenimiento En proceso
EnMantenimiento --> Operativo : cambiarEstadoEquipo() o servicio Finalizado
EnMantenimiento --> FueraDeServicio : cambiarEstadoEquipo() / auditar
Operativo --> FueraDeServicio : cambiarEstadoEquipo() / auditar
FueraDeServicio --> EnMantenimiento : cambiarEstadoEquipo() / auditar
Operativo --> DadoDeBaja : dar de baja [motivo >= 10] / cerrar asociación, id_cliente = NULL
FueraDeServicio --> DadoDeBaja : dar de baja [motivo >= 10] / cerrar asociación, id_cliente = NULL
state "En mantenimiento" as EnMantenimiento
state "Fuera de servicio" as FueraDeServicio
state "Dado de baja" as DadoDeBaja
DadoDeBaja : entry / bloquear modificación y asociación
DadoDeBaja --> [*]`);
st('est_asociacion', 'Estados – Asociación equipo–cliente', `[*] --> SinAsociar : registrarEquipo() [sin cliente]
[*] --> Vigente : registrarEquipo() [con cliente activo] / insertarAsociacion()
SinAsociar --> Vigente : asociarEquipoCliente() [cliente activo] / insertarAsociacion()
Vigente --> Cerrada : reasignar [motivo >= 10] / fecha_fin = NOW()
Vigente --> Cerrada : dar de baja el equipo / fecha_fin = NOW()
Cerrada : entry / conservar en el histórico
Cerrada --> [*]
state "Sin asociar" as SinAsociar`);
st('est_registro_equipo', 'Estados – Registro de equipo', `[*] --> Diligenciando : Nuevo equipo
Diligenciando --> Validando : Guardar / validarDatosEquipo()
Validando --> ConErrores : [obligatorios, formato o fecha futura]
Validando --> SerieDuplicada : [existeSerie(serie)]
Validando --> ClienteInvalido : [cliente inactivo]
ConErrores --> Diligenciando : corregir
SerieDuplicada --> Diligenciando : corregir serie
ClienteInvalido --> Diligenciando : elegir otro cliente
Validando --> Registrado : [válido] / insertarEquipo(), auditar
Registrado --> [*] : mostrar ficha`);
st('est_historial_equipo', 'Estados – Historial técnico del equipo', `[*] --> Consultando : abrir Historial técnico / listarHistorial()
Consultando --> SinServicios : [total = 0]
Consultando --> HistorialCompleto : [total > 0] / calcular indicadores
HistorialCompleto --> Filtrado : Filtrar [rango válido] / listarHistorial(tipo, desde, hasta)
HistorialCompleto --> RangoInvalido : Filtrar [desde > hasta] / mostrar error
RangoInvalido --> HistorialCompleto : mostrar sin filtrar
Filtrado --> SinCoincidencias : [0 filas]
Filtrado --> HistorialCompleto : limpiar filtros
SinCoincidencias --> HistorialCompleto : limpiar filtros
SinServicios --> [*]
HistorialCompleto --> [*]`);

st('est_servicio', 'Estados – Servicio', `[*] --> Pendiente : registrarServicio() / código SRV-NNNNNNN, historial
Pendiente --> Programado : asignarTecnico() [técnico activo y carga < 4] / crear asignación vigente
Programado --> Programado : reasignar [motivo >= 10] / cerrar asignación anterior
Programado --> EnProceso : iniciar [técnico asignado] / fecha_inicio, equipo En mantenimiento
EnProceso --> Finalizado : finalizar [trabajo >= 10] / fecha_fin, equipo Operativo
Pendiente --> Cancelado : cancelar [motivo >= 10, no Técnico]
Programado --> Cancelado : cancelar [motivo >= 10, no Técnico] / cerrar asignación
state "En proceso" as EnProceso
Finalizado --> [*]
Cancelado --> [*]`);
st('est_asignacion', 'Estados – Asignación de técnico', `[*] --> Vigente : asignarTecnico() / insertarAsignacion(vigente = TRUE)
Vigente --> NoVigente : reasignar técnico [motivo] / cerrarAsignacionVigente()
Vigente --> NoVigente : cancelar servicio / cerrarAsignacionVigente()
Vigente --> Cumplida : servicio Finalizado
state "No vigente" as NoVigente
NoVigente --> [*]
Cumplida --> [*]`);
st('est_carga_tecnico', 'Estados – Carga diaria del técnico', `[*] --> Disponible : 0 servicios en la fecha
Disponible --> ConCarga : asignar servicio [n < 4] / n = n + 1
ConCarga --> ConCarga : asignar servicio [n + 1 < 4] / n = n + 1
ConCarga --> Completo : asignar servicio [n + 1 = 4]
Completo --> Completo : asignar servicio / rechazar «ya tiene 4 servicios»
Completo --> ConCarga : reasignar, cancelar o finalizar [n - 1 > 0]
ConCarga --> Disponible : reasignar o cancelar [n - 1 = 0]
state "Con carga (1 a 3)" as ConCarga
state "Completo (4)" as Completo`);
st('est_equipo_servicio', 'Estados – Equipo durante la atención del servicio', `[*] --> Operativo
Operativo --> EnMantenimiento : servicio de mantenimiento pasa a En proceso
EnMantenimiento --> Operativo : servicio Finalizado / trabajo_realizado registrado
EnMantenimiento --> EnMantenimiento : servicio Cancelado [sin iniciar] / sin cambio
Operativo --> Operativo : servicio de Diagnóstico, Asesoría o Instalación / sin cambio
state "En mantenimiento" as EnMantenimiento`);

// ═════════════ Modelos de dominio (solo relaciones evidenciadas en los procesos) ═════════════
const dom = (n, t, cuerpo) => w(n, `@startuml\n${base}hide methods\nhide circle\ntitle ${t}\n${cuerpo.replace(/\{ /g, "{\n ").replace(/ \}/g, "\n}")}\n@enduml`);
dom('dom_s1', 'Modelo de dominio – Módulo 01 Gestión de clientes', `class Usuario { nombres\n apellidos\n correo\n rol\n estado }
class Cliente { tipoDocumento\n numDocumento\n razonSocial\n nombreContacto\n telefono\n correo\n direccion\n ciudad\n estado\n fechaRegistro }
class AuditoriaCliente { fecha\n accion\n campo\n valorAnterior\n valorNuevo }
class Equipo { codigo\n tipo\n marca\n modelo\n numSerie\n ubicacion\n estado }
class Servicio { fechaServicio\n tipo\n descripcion\n estado }
Usuario "1" -- "0..*" Cliente : registra >
Usuario "1" -- "0..*" AuditoriaCliente : genera >
Cliente "1" *-- "1..*" AuditoriaCliente : tiene >
Cliente "1" -- "0..*" Equipo : posee >
Cliente "1" -- "0..*" Servicio : recibe >
Servicio "0..*" -- "0..1" Equipo : se presta a >
Servicio "0..*" -- "0..1" Usuario : atiende <`);
dom('dom_s2', 'Modelo de dominio – Módulo 02 Gestión de equipos', `class Usuario { nombres\n rol }
class Cliente { razonSocial\n estado }
class Equipo { codigo\n tipo\n marca\n modelo\n numSerie\n ubicacion\n fechaInstalacion\n estado\n motivoBaja }
class AsociacionEquipo { fechaInicio\n fechaFin\n motivo }
class AuditoriaEquipo { fecha\n accion\n campo\n valorAnterior\n valorNuevo }
class Servicio { fechaServicio\n tipo\n descripcion\n estado }
Usuario "1" -- "0..*" Equipo : registra >
Cliente "0..1" -- "0..*" Equipo : es propietario actual >
Equipo "1" *-- "0..*" AsociacionEquipo : historial de propietarios >
Cliente "1" -- "0..*" AsociacionEquipo : participa >
Usuario "1" -- "0..*" AsociacionEquipo : registra >
Equipo "1" *-- "1..*" AuditoriaEquipo : tiene >
Usuario "1" -- "0..*" AuditoriaEquipo : genera >
Equipo "0..1" -- "0..*" Servicio : recibe >`);
dom('dom_s3', 'Modelo de dominio – Módulo 03 Gestión de servicios', `class Usuario { nombres\n rol }
class Tecnico
class Cliente { razonSocial\n estado }
class Equipo { codigo\n estado }
class Servicio { codigo\n tipo\n prioridad\n descripcion\n fechaSolicitud\n fechaProgramada\n estado\n fechaInicio\n fechaFin\n trabajoRealizado\n motivoCancelacion }
class AsignacionServicio { fechaAsignacion\n vigente\n motivo }
class HistorialEstadoServicio { estadoAnterior\n estadoNuevo\n fecha\n observacion }
class AuditoriaServicio { fecha\n campo\n valorAnterior\n valorNuevo }
Tecnico -up-|> Usuario
Cliente "1" -- "0..*" Servicio : solicita >
Equipo "0..1" -- "0..*" Servicio : es atendido en >
Usuario "1" -- "0..*" Servicio : registra >
Servicio "1" *-- "0..*" AsignacionServicio : tiene >
Tecnico "1" -- "0..*" AsignacionServicio : es responsable >
Tecnico "0..1" -- "0..*" Servicio : atiende >
Servicio "1" *-- "1..*" HistorialEstadoServicio : registra >
Servicio "1" *-- "0..*" AuditoriaServicio : tiene >
Usuario "1" -- "0..*" HistorialEstadoServicio : cambia >`);

// ═════════════ Modelos de análisis (interfaz, control, entidad) ═════════════
const an = (n, t, cuerpo) => w(n, `@startuml\n${base}hide empty members\nskinparam class {\nBackgroundColor<<interfaz>> #EAF1FB\nBackgroundColor<<control>> #FFF3E4\nBackgroundColor<<entidad>> #E9F6EC\n}\nleft to right direction\ntitle ${t}\n${cuerpo}\n@enduml`);
an('ana_s1', 'Modelo de análisis – Módulo 01', `package "Interfaz" {
class "auth/login" <<interfaz>>\nclass "clientes/index" <<interfaz>>\nclass "clientes/form" <<interfaz>>\nclass "clientes/ficha" <<interfaz>>\nclass "clientes/equipos" <<interfaz>>\nclass "clientes/historial" <<interfaz>>
}
package "Control" {
class AuthController <<control>> {\n iniciarSesion()\n cerrarSesion()\n}
class ClienteController <<control>> {\n listarClientes()\n registrarCliente()\n verCliente()\n modificarCliente()\n consultarEquiposAsociados()\n consultarHistorialCliente()\n}
class Validacion <<control>> {\n validarDatosCliente()\n validarCriterio()\n validarRangoFechas()\n}
}
package "Entidad" {
class Usuario <<entidad>> {\n iniciarSesion()\n puedeEditar()\n}
class Cliente <<entidad>> {\n registrarCliente()\n consultarClientes()\n modificarCliente()\n detectarCambios()\n consultarEquiposAsociados()\n consultarHistorialCliente()\n}
class AuditoriaCliente <<entidad>>\nclass Equipo <<entidad>>\nclass Servicio <<entidad>>
}
"auth/login" --> AuthController
"clientes/index" --> ClienteController
"clientes/form" --> ClienteController
"clientes/ficha" --> ClienteController
"clientes/equipos" --> ClienteController
"clientes/historial" --> ClienteController
AuthController --> Usuario
ClienteController --> Cliente
ClienteController --> Usuario
Cliente --> Validacion
Cliente --> AuditoriaCliente
Cliente --> Equipo
Cliente --> Servicio`);
an('ana_s2', 'Modelo de análisis – Módulo 02', `package "Interfaz" {
class "equipos/index" <<interfaz>>\nclass "equipos/form" <<interfaz>>\nclass "equipos/ficha" <<interfaz>>\nclass "equipos/asociar" <<interfaz>>\nclass "equipos/historial" <<interfaz>>
}
package "Control" {
class EquipoController <<control>> {\n listarEquipos()\n registrarEquipo()\n verEquipo()\n modificarEquipo()\n asociarEquipo()\n consultarHistorialEquipo()\n}
class Validacion <<control>> {\n validarDatosEquipo()\n validarCriterio()\n validarRangoFechas()\n}
}
package "Entidad" {
class Equipo <<entidad>> {\n registrarEquipo()\n consultarEquipos()\n consultarEquipo()\n modificarEquipo()\n cambiarEstadoEquipo()\n asociarEquipoCliente()\n consultarHistorialEquipo()\n}
class Cliente <<entidad>> {\n listarClientesActivos()\n}
class Usuario <<entidad>> {\n puedeEditar()\n}
class AsociacionEquipo <<entidad>>\nclass AuditoriaEquipo <<entidad>>\nclass Servicio <<entidad>>
}
"equipos/index" --> EquipoController
"equipos/form" --> EquipoController
"equipos/ficha" --> EquipoController
"equipos/asociar" --> EquipoController
"equipos/historial" --> EquipoController
EquipoController --> Equipo
EquipoController --> Cliente
EquipoController --> Usuario
Equipo --> Validacion
Equipo --> AsociacionEquipo
Equipo --> AuditoriaEquipo
Equipo --> Cliente
Equipo --> Servicio`);
an('ana_s3', 'Modelo de análisis – Módulo 03', `package "Interfaz" {
class "servicios/index" <<interfaz>>\nclass "servicios/form" <<interfaz>>\nclass "servicios/ficha" <<interfaz>>\nclass "servicios/agenda" <<interfaz>>
}
package "Control" {
class ServicioController <<control>> {\n listarServicios()\n registrarServicio()\n verServicio()\n modificarServicio()\n asignarTecnico()\n cambiarEstadoServicio()\n consultarAgenda()\n}
class Validacion <<control>> {\n validarDatosServicio()\n validarCriterio()\n validarRangoFechas()\n esFecha()\n}
}
package "Entidad" {
class Servicio <<entidad>> {\n registrarServicio()\n consultarServicios()\n consultarServicio()\n modificarServicio()\n asignarTecnico()\n cambiarEstadoServicio()\n consultarAgendaTecnico()\n verificarCargaTecnico()\n}
class Usuario <<entidad>> {\n puedeEditar()\n esTecnico()\n listarTecnicos()\n}
class Cliente <<entidad>>\nclass Equipo <<entidad>>\nclass AsignacionServicio <<entidad>>\nclass HistorialEstadoServicio <<entidad>>\nclass AuditoriaServicio <<entidad>>
}
"servicios/index" --> ServicioController
"servicios/form" --> ServicioController
"servicios/ficha" --> ServicioController
"servicios/agenda" --> ServicioController
ServicioController --> Servicio
ServicioController --> Usuario
ServicioController --> Cliente
Servicio --> Validacion
Servicio --> Usuario
Servicio --> Cliente
Servicio --> Equipo
Servicio --> AsignacionServicio
Servicio --> HistorialEstadoServicio
Servicio --> AuditoriaServicio`);

// ═════════════ Modelo lógico (leído del código fuente) ═════════════
function firmas(capa, clase) {
  const txt = fs.readFileSync(`${SRC}/${capa}/${clase}.php`, 'utf8');
  const met = [...txt.matchAll(/(public|private|protected)\s+(static\s+)?function\s+(\w+)\s*\(([^)]*)\)\s*(?::\s*([?\w\\]+))?/g)].map(m => ({
    vis: { public: '+', private: '-', protected: '#' }[m[1]], est: !!m[2], nombre: m[3],
    params: m[4].split(',').map(p => p.trim()).filter(Boolean).map(p => { const mm = p.match(/^([?\w\\]+)?\s*\$(\w+)(\s*=\s*(.+))?$/); return mm ? `${mm[2]}: ${mm[1] || 'mixed'}${mm[4] ? ' = ' + mm[4] : ''}` : p; }).join(', '),
    ret: (m[5] || 'void').replace(/^\\/, ''),
  }));
  const ctes = [...txt.matchAll(/public const (\w+)\s*=\s*([^;]+);/g)].map(m => ({ nombre: m[1], valor: m[2].replace(/\s+/g, ' ') }));
  const props = [...txt.matchAll(/(public|private|protected)\s+(static\s+)?(\??[\w]+)?\s*\$(\w+)/g)].map(m => ({ vis: { public: '+', private: '-', protected: '#' }[m[1]], tipo: m[3] || 'mixed', nombre: m[4] }));
  return { met, ctes, props };
}
function claseUML(capa, clase, filtro, estereotipo) {
  const f = firmas(capa, clase);
  const L = [`class ${clase}${estereotipo ? ` <<${estereotipo}>>` : ''} {`];
  for (const c of f.ctes) L.push(`  {static} +${c.nombre} : array = ${c.valor.length > 60 ? c.valor.slice(0, 57) + '…]' : c.valor}`);
  for (const p of f.props) L.push(`  ${p.vis}${p.nombre} : ${p.tipo}`);
  for (const m of f.met) if (!filtro || filtro.includes(m.nombre)) L.push(`  ${m.est ? '{static} ' : ''}${m.vis}${m.nombre}(${m.params}) : ${m.ret}`);
  L.push('}');
  return L.join('\n');
}
const logico = {
  log_s1: ['Modelo lógico – Módulo 01 (capa lógica)', [
    ['Logica', 'Usuario', ['iniciarSesion', 'puedeEditar', 'esTecnico']],
    ['Logica', 'Cliente', null],
    ['Logica', 'Validacion', ['validarObligatorios', 'validarLongitudes', 'validarDatosCliente', 'validarCriterio', 'validarRangoFechas', 'esFecha']],
    ['Logica', 'ReglaNegocioException', null],
  ], `Cliente ..> Validacion : <<use>>\nCliente ..> ReglaNegocioException : <<throw>>\nUsuario ..> ReglaNegocioException\nCliente ..> Usuario : idUsuario`],
  log_s2: ['Modelo lógico – Módulo 02 (capa lógica)', [
    ['Logica', 'Equipo', null],
    ['Logica', 'Validacion', ['validarObligatorios', 'validarLongitudes', 'validarDatosEquipo', 'validarCriterio', 'validarRangoFechas', 'esFecha']],
    ['Logica', 'Cliente', ['listarClientesActivos', 'consultarEquiposAsociados']],
    ['Logica', 'Usuario', ['puedeEditar', 'esTecnico']],
    ['Logica', 'ReglaNegocioException', null],
  ], `Equipo ..> Validacion : <<use>>\nEquipo ..> ReglaNegocioException : <<throw>>\nCliente ..> Equipo : ESTADOS\nEquipo ..> Cliente : cliente activo`],
  log_s3: ['Modelo lógico – Módulo 03 (capa lógica)', [
    ['Logica', 'Servicio', null],
    ['Logica', 'Validacion', ['validarObligatorios', 'validarLongitudes', 'validarDatosServicio', 'validarCriterio', 'validarRangoFechas', 'esFecha']],
    ['Logica', 'Usuario', ['puedeEditar', 'esTecnico', 'listarTecnicos']],
    ['Logica', 'Cliente', ['listarClientesActivos']],
    ['Logica', 'ReglaNegocioException', null],
  ], `Servicio ..> Validacion : <<use>>\nServicio ..> Usuario : esTecnico()\nServicio ..> ReglaNegocioException : <<throw>>\nValidacion ..> Servicio : TIPOS, PRIORIDADES`],
};
for (const [n, [t, clases, rel]] of Object.entries(logico)) {
  w(n, `@startuml\n${base}skinparam classAttributeIconSize 0\nhide circle\ntitle ${t}\n${clases.map(c => claseUML(...c)).join('\n')}\nclass ReglaNegocioException --|> RuntimeException\nclass RuntimeException\n${rel}\n@enduml`.replace('class ReglaNegocioException --|> RuntimeException', 'ReglaNegocioException --|> RuntimeException'));
}

// ═════════════ SQL → tablas ═════════════
const tablas = {};
for (const m of SQL.matchAll(/CREATE TABLE (\w+) \(([\s\S]*?)\) ENGINE=InnoDB;/g)) {
  const cols = [], pk = [], fk = {}, uk = [], ck = [];
  for (let linea of m[2].split('\n')) {
    linea = linea.replace(/--.*$/, '').trim().replace(/,$/, '');
    if (!linea) continue;
    let mm;
    if ((mm = linea.match(/^CONSTRAINT (\w+)\s+FOREIGN KEY \((\w+)\)\s+REFERENCES (\w+)\((\w+)\)/))) fk[mm[2]] = mm[3];
    else if ((mm = linea.match(/^CONSTRAINT (\w+)\s+UNIQUE \(([^)]+)\)/))) uk.push(mm[2].split(',').map(s => s.trim()));
    else if ((mm = linea.match(/^CONSTRAINT (\w+)\s+CHECK \((.+)\)$/))) ck.push(mm[2]);
    else if ((mm = linea.match(/^(\w+)\s+([A-Z]+)(\((\d+)\))?\s*(.*)$/))) {
      cols.push({ nombre: mm[1], tipo: mm[2], tam: mm[4] || '', nulo: !/NOT NULL|PRIMARY KEY/.test(mm[5]), extra: mm[5] });
      if (/PRIMARY KEY/.test(mm[5])) pk.push(mm[1]);
    }
  }
  tablas[m[1]] = { cols, pk, fk, uk, ck };
}
const desc = JSON.parse(fs.readFileSync(path.join(__dirname, 'descripciones.json'), 'utf8'));
const tablasSprint = {
  1: ['usuario', 'cliente', 'auditoria_cliente', 'equipo', 'servicio'],
  2: ['usuario', 'cliente', 'equipo', 'equipo_asociacion', 'auditoria_equipo', 'servicio'],
  3: ['usuario', 'cliente', 'equipo', 'servicio', 'servicio_asignacion', 'servicio_historial_estado', 'auditoria_servicio'],
  0: Object.keys(tablas),
};
const tipoTxt = c => c.tipo + (c.tam ? `(${c.tam})` : '');
function er(n, t, lista) {
  const L = [`@startuml\n${base}hide circle\nskinparam linetype ortho\ntitle ${t}`];
  for (const tb of lista) {
    const T = tablas[tb];
    L.push(`entity ${tb} {`);
    for (const c of T.cols.filter(c => T.pk.includes(c.nombre))) L.push(`  {field} * <b>${c.nombre}</b> : ${tipoTxt(c)} <<PK>>`);
    L.push('  --');
    for (const c of T.cols.filter(c => !T.pk.includes(c.nombre))) {
      const marcas = [T.fk[c.nombre] ? 'FK' : '', T.uk.some(u => u.includes(c.nombre)) ? 'UK' : ''].filter(Boolean).join(',');
      L.push(`  {field} ${c.nulo ? '' : '* '}${c.nombre} : ${tipoTxt(c)}${marcas ? ` <<${marcas}>>` : ''}`);
    }
    L.push('}');
  }
  const ya = new Set();
  for (const tb of lista) for (const [col, ref] of Object.entries(tablas[tb].fk)) {
    if (!lista.includes(ref)) continue;
    const nulo = tablas[tb].cols.find(c => c.nombre === col).nulo;
    const key = `${ref}-${tb}-${col}`; if (ya.has(key)) continue; ya.add(key);
    L.push(`${ref} ||--o{ ${tb} : ${col}${nulo ? ' (opcional)' : ''}`);
  }
  L.push('@enduml');
  w(n, L.join('\n'));
}
er('bd_s1', 'Modelo de base de datos – Módulo 01', tablasSprint[1]);
er('bd_s2', 'Modelo de base de datos – Módulo 02', tablasSprint[2]);
er('bd_s3', 'Modelo de base de datos – Módulo 03', tablasSprint[3]);
er('bd_total', 'Modelo relacional completo – pack_and_calendar (módulos 01 a 03)', tablasSprint[0]);

// ═════════════ Modelo físico: DAO + Driver + tablas ═════════════
const daoSprint = {
  1: [['ClienteDAO', null], ['UsuarioDAO', ['obtenerPorCorreo', 'obtenerPorId']], ['AuditoriaDAO', ['registrarAuditoriaCliente', 'listarAuditoriaCliente']], ['EquipoDAO', ['listarEquiposCliente', 'contarEquiposCliente']], ['ServicioDAO', ['listarHistorial']]],
  2: [['EquipoDAO', null], ['ClienteDAO', ['obtenerCliente', 'listarClientesActivos']], ['AuditoriaDAO', ['registrarAuditoriaEquipo', 'listarAuditoriaEquipo']], ['ServicioDAO', ['listarHistorial']]],
  3: [['ServicioDAO', null], ['UsuarioDAO', ['obtenerPorId', 'listarTecnicosActivos']], ['AuditoriaDAO', ['registrarAuditoriaServicio', 'listarAuditoriaServicio']], ['EquipoDAO', ['obtenerEquipo', 'listarEquiposCliente', 'actualizarEquipo']], ['ClienteDAO', ['obtenerCliente']]],
};
const daoTabla = { ClienteDAO: ['cliente'], UsuarioDAO: ['usuario'], AuditoriaDAO: ['auditoria_cliente', 'auditoria_equipo', 'auditoria_servicio'], EquipoDAO: ['equipo', 'equipo_asociacion'], ServicioDAO: ['servicio', 'servicio_asignacion', 'servicio_historial_estado'] };
for (const s of [1, 2, 3]) {
  const L = [`@startuml\n${base}skinparam classAttributeIconSize 0\nhide circle\ntitle Modelo físico – Módulo 0${s} (capa de persistencia y entidades persistentes)`];
  L.push('package "Persistencia (PHP / PDO)" {');
  L.push(claseUML('Persistencia', 'Driver', null));
  for (const [d, f] of daoSprint[s]) L.push(claseUML('Persistencia', d, f));
  L.push('}', 'package "MySQL 8 – pack_and_calendar" {');
  for (const tb of tablasSprint[s]) {
    const T = tablas[tb];
    L.push(`class ${tb} <<tabla>> {`);
    for (const c of T.cols) L.push(`  {field} ${T.pk.includes(c.nombre) ? '<b>PK</b> ' : T.fk[c.nombre] ? '<i>FK</i> ' : ''}${c.nombre} : ${tipoTxt(c)}${c.nulo ? ' [0..1]' : ''}`);
    L.push('}');
  }
  L.push('}');
  for (const [d] of daoSprint[s]) { L.push(`${d} ..> Driver : <<use>>`); for (const tb of daoTabla[d]) if (tablasSprint[s].includes(tb)) L.push(`${d} ..> ${tb} : CRUD`); }
  const ya = new Set();
  for (const tb of tablasSprint[s]) for (const [col, ref] of Object.entries(tablas[tb].fk)) if (tablasSprint[s].includes(ref) && !ya.has(ref + tb)) { ya.add(ref + tb); L.push(`${ref} "1" -- "0..*" ${tb}`); }
  L.push('@enduml');
  w(`fis_s${s}`, L.join('\n'));
}

// ═════════════ Diccionario de datos ═════════════
const dicc = {};
for (const [tb, T] of Object.entries(tablas)) {
  dicc[tb] = {
    descripcion: (desc[tb] || {})._ || '',
    restricciones: T.ck, unicas: T.uk.map(u => u.join(' + ')),
    relaciones: Object.entries(T.fk).map(([c, r]) => `${c} → ${r}`),
    cols: T.cols.map(c => ({ llave: [T.pk.includes(c.nombre) ? 'PK' : '', T.fk[c.nombre] ? 'FK' : '', T.uk.some(u => u.includes(c.nombre)) ? 'UK' : ''].filter(Boolean).join(', '),
      campo: c.nombre, tipo: c.tipo, tam: c.tam || '—', nulo: c.nulo ? 'Sí' : 'No', desc: (desc[tb] || {})[c.nombre] || '' })),
  };
  for (const c of dicc[tb].cols) if (!c.desc) console.log('SIN DESCRIPCIÓN:', tb, c.campo);
}
fs.writeFileSync(path.join(__dirname, 'diccionario.json'), JSON.stringify({ dicc, tablasSprint }, null, 1));

// ═════════════ Mapas de navegación ═════════════
const nav = (n, t, cuerpo) => w(n, `@startuml\n${base}skinparam rectangle {\nBackgroundColor #EAF1FB\nBorderColor #12304F\n}\nskinparam rectangle<<menu>> {\nBackgroundColor #12304F\nFontColor #FFFFFF\n}\nskinparam rectangle<<form>> {\nBackgroundColor #FFF3E4\n}\ntitle ${t}\n${cuerpo}\n@enduml`);
nav('nav_s1', 'Modelo de interfaz – mapa de navegación Módulo 01', `rectangle "Inicio de sesión\\n(auth/login)" as L
rectangle "Menú principal\\n(layout por rol)" <<menu>> as M
rectangle "Clientes: búsqueda y listado paginado\\n(clientes/index)" as I
rectangle "Registrar cliente\\n(clientes/form)" <<form>> as F
rectangle "Ficha del cliente – pestaña Datos\\n+ auditoría (clientes/ficha)" as FI
rectangle "Modificar cliente y estado\\n(clientes/form edición)" <<form>> as E
rectangle "Pestaña Equipos + filtro\\n(clientes/equipos)" as EQ
rectangle "Pestaña Historial + filtros\\n(clientes/historial)" as H
L --> M : credenciales válidas
M --> I : Clientes
M --> L : Salir
I --> F : + Nuevo cliente [Admin/Aux]
F --> FI : Guardar (válido)
F --> I : Cancelar
I --> FI : Ver ficha
FI --> E : Modificar [Admin/Aux]
E --> FI : Guardar cambios / Cancelar
FI --> EQ : pestaña Equipos
FI --> H : pestaña Historial
EQ --> FI : pestaña Datos
H --> FI : pestaña Datos`);
nav('nav_s2', 'Modelo de interfaz – mapa de navegación Módulo 02', `rectangle "Menú principal" <<menu>> as M
rectangle "Equipos: búsqueda, filtro de estado\\n(equipos/index)" as I
rectangle "Registrar equipo\\n(equipos/form)" <<form>> as F
rectangle "Ficha técnica + auditoría\\n(equipos/ficha)" as FI
rectangle "Modificar datos\\n+ panel Cambiar estado / baja\\n(equipos/form edición)" <<form>> as E
rectangle "Asociar / reasignar cliente\\n(equipos/asociar)" <<form>> as A
rectangle "Historial técnico + indicadores\\n+ asociaciones (equipos/historial)" as H
rectangle "Ficha del cliente\\n(Módulo 01)" as C
rectangle "Nueva solicitud de servicio\\n(Módulo 03)" as S
M --> I : Equipos
I --> F : + Nuevo equipo [Admin/Aux]
F --> FI : Guardar (válido)
I --> FI : Ver ficha
FI --> E : Modificar [no dado de baja]
E --> FI : Guardar / Cambiar estado
FI --> A : Asociar a cliente
A --> FI : Asociar / Cancelar
FI --> H : pestaña Historial técnico
H --> FI : pestaña Datos
FI --> C : enlace al cliente
FI --> S : Solicitar servicio
C --> FI : código del equipo (pestaña Equipos)`);
nav('nav_s3', 'Modelo de interfaz – mapa de navegación Módulo 03', `rectangle "Menú principal" <<menu>> as M
rectangle "Servicios: filtros por estado, tipo,\\nprioridad, técnico y fechas (servicios/index)" as I
rectangle "Registrar solicitud\\n(servicios/form)" <<form>> as F
rectangle "Detalle del servicio\\n+ historial de estados, asignaciones, auditoría\\n(servicios/ficha)" as D
rectangle "Panel Asignar / reasignar técnico" <<form>> as A
rectangle "Panel Actualizar estado" <<form>> as S
rectangle "Modificar servicio\\n(servicios/form edición)" <<form>> as E
rectangle "Agenda técnica\\n(servicios/agenda)" as G
rectangle "Ficha del equipo\\n(Módulo 02)" as EQ
M --> I : Servicios [Admin/Aux]
M --> G : Agenda técnica
I --> F : + Nueva solicitud
F --> D : Registrar (válido)
I --> D : Ver
D --> E : Modificar [Pendiente/Programado]
E --> D : Guardar / Cancelar
D --> A : Asignar
A --> D : resultado
D --> S : Actualizar estado
S --> D : resultado
G --> D : Atender
D --> EQ : enlace al equipo
EQ --> F : Solicitar servicio`);

// ═════════════ Arquitectura ═════════════
w('arquitectura', `@startuml
${base}skinparam componentStyle rectangle
skinparam rectangle {
BorderColor #12304F
}
title Arquitectura de PACK AND CALENDAR – tres capas sobre el patrón MVC
actor "Usuario\\n(Administrador, Auxiliar, Técnico)" as U
node "Navegador web\\n(HTML5 + CSS3)" as NAV
node "Servidor web Apache 2.4 (XAMPP) / PHP 8.2" as SRV {
  component "public/index.php\\nFront controller: sesión, autoload PSR-4,\\ntabla de rutas, control de acceso" as FC
  rectangle "Capa de presentación (App\\\\Presentacion + views)" #EAF1FB {
    component "Controller (base)\\nmostrarVista · mostrarMensaje\\nredirigir · exigirEdicion" as CB
    component "AuthController · ClienteController\\nEquipoController · ServicioController" as CT
    component "Vistas PHP\\nlayout, auth, clientes/*,\\nequipos/*, servicios/*" as VW
  }
  rectangle "Capa lógica (App\\\\Logica)" #FFF3E4 {
    component "Usuario · Cliente\\nEquipo · Servicio" as LN
    component "Validacion\\n(reglas de datos)" as VA
    component "ReglaNegocioException\\n(errores por campo)" as EX
  }
  rectangle "Capa de persistencia (App\\\\Persistencia)" #E9F6EC {
    component "UsuarioDAO · ClienteDAO · EquipoDAO\\nServicioDAO · AuditoriaDAO" as DAO
    component "Driver\\n(PDO, consultas preparadas,\\ntransacciones)" as DRV
  }
  component "config/config.php\\n(DSN, usuario, clave)" as CFG
}
database "MySQL 8\\npack_and_calendar\\n10 tablas · 3 vistas\\nCHECK · FK · índices" as BD
U --> NAV
NAV --> FC : HTTP GET/POST\\nindex.php?r=módulo/acción
FC --> CT : enruta
CT -up-|> CB
CT --> LN : invoca reglas de negocio
CT --> VW : datos para la vista
VW --> NAV : HTML
LN --> VA
LN ..> EX : lanza
EX ..> CT : captura y muestra
LN --> DAO : solicita datos
DAO --> DRV
DRV --> CFG
DRV --> BD : PDO_MySQL (utf8mb4)
@enduml`);
console.log('estructura ok');
