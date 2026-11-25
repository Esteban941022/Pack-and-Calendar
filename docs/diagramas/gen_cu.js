// Genera diagramas de secuencia y de actividad (PlantUML) y las tablas de responsabilidades a partir de cu.js.
// También verifica que cada método invocado exista en la clase destino del código fuente (trazabilidad diseño ↔ código).
const fs = require('fs');
const path = require('path');
const { CU, P } = require('./cu');

const SRC = '/home/claude/pack-and-calendar/src';
const OUT = path.join(__dirname, 'puml');
fs.mkdirSync(OUT, { recursive: true });

// Métodos reales por clase (leídos del código fuente).
const metodos = {};
for (const capa of ['Presentacion', 'Logica', 'Persistencia']) {
  for (const f of fs.readdirSync(path.join(SRC, capa))) {
    const txt = fs.readFileSync(path.join(SRC, capa, f), 'utf8');
    metodos[f.replace('.php', '')] = new Set([...txt.matchAll(/function\s+(\w+)\s*\(/g)].map(m => m[1]));
  }
}
for (const k of ['AuthController', 'ClienteController', 'EquipoController', 'ServicioController']) for (const m of metodos.Controller) metodos[k].add(m);

// Rutas → método del controlador (para la tabla de responsabilidades).
const rutas = {};
const idx = fs.readFileSync('/home/claude/pack-and-calendar/public/index.php', 'utf8');
for (const m of idx.matchAll(/'([a-z/]+)'\s*=>\s*\['(\w+)',\s*'(\w+)'/g)) rutas[m[1]] = m[3];

const nombre = k => (k === 'ACT' ? null : P[k][0]);
const capa = k => P[k][1];
const esc = s => s.replace(/"/g, "'");

function participantes(cu) {
  const usados = [];
  const visitar = pasos => pasos.forEach(p => {
    if (p.t === 'alt') p.ramas.forEach(r => visitar(r[1]));
    else if (p.t === 'loop') visitar(p.pasos);
    else for (const k of [p.from, p.to]) if (k && k !== 'ACT' && !usados.includes(k)) usados.push(k);
  });
  visitar(cu.flujo);
  const orden = { P: 1, L: 2, D: 3, B: 4 };
  return usados.sort((x, y) => orden[capa(x)] - orden[capa(y)] || (capa(x) === 'P' ? (P[x][0].includes('/') ? 0 : 1) - (P[y][0].includes('/') ? 0 : 1) : 0));
}

// ───────────── Secuencia ─────────────
function secuencia(cu) {
  const L = ['@startuml', 'skinparam dpi 110', 'skinparam shadowing false', 'skinparam defaultFontName Arial', 'skinparam defaultFontSize 11',
    'skinparam sequenceMessageAlign left', 'skinparam responseMessageBelowArrow true', 'skinparam ParticipantPadding 6', 'skinparam BoxPadding 4',
    'skinparam sequence {\nLifeLineBorderColor #8A97A6\nParticipantBorderColor #12304F\nParticipantBackgroundColor #FFFFFF\nActorBorderColor #12304F\nArrowColor #12304F }',
    `title ${cu.id} ${cu.nombre} – diagrama de secuencia`, 'autonumber "<b>0."'];
  const ps = participantes(cu);
  const tieneActor = JSON.stringify(cu.flujo).includes('"ACT"') || cu.flujo.some(p => p.t === 'a');
  if (tieneActor) L.push(`actor "${cu.actor.split(' (')[0]}" as ACT`);
  const cajas = { P: ['Capa de presentación', '#EAF1FB'], L: ['Capa lógica (negocio)', '#FFF3E4'], D: ['Capa de persistencia', '#E9F6EC'] };
  for (const cp of ['P', 'L', 'D']) {
    const del = ps.filter(k => capa(k) === cp);
    if (!del.length) continue;
    L.push(`box "${cajas[cp][0]}" ${cajas[cp][1]}`);
    for (const k of del) {
      const tipo = cp === 'P' ? (P[k][0].includes('/') || k === 'V_layout' ? 'boundary' : 'control') : cp === 'L' ? (k === 'VAL' ? 'control' : 'entity') : (k === 'DRV' ? 'participant' : 'participant');
      L.push(`${tipo} "${P[k][0]}" as ${k}`);
    }
    L.push('end box');
  }
  if (ps.includes('BD')) L.push(`database "${P.BD[0]}" as BD`);
  const emit = pasos => pasos.forEach(p => {
    if (p.t === 'a') L.push(`ACT -> ${p.to} : ${esc(p.txt)}`);
    else if (p.t === 'c') {
      L.push(`${p.from} -> ${p.to} : ${esc(p.call)}`);
      if (p.ret && p.from !== p.to) L.push(`${p.to} --> ${p.from} : ${esc(p.ret)}`);
    } else if (p.t === 'n') L.push(`${p.from} --> ${p.to} : ${esc(p.txt)}`);
    else if (p.t === 'alt') {
      p.ramas.forEach((r, i) => L.push(`${i === 0 ? (p.ramas.length === 1 ? 'opt' : 'alt') : 'else'} ${esc(r[0])}`) && emit(r[1]) || null);
      L.push('end');
    } else if (p.t === 'loop') { L.push(`loop ${esc(p.cond)}`); emit(p.pasos); L.push('end'); }
    else if (p.t === 'fin') L.push('note over ' + (ps[0] || 'ACT') + ' : terminar');
  });
  // emit con alt requiere orden: reescribir sin el truco anterior
  return { L, ps, emit };
}
function textoSecuencia(cu) {
  const { L, ps } = secuencia(cu);
  const out = L.slice();
  const emit = pasos => {
    for (const p of pasos) {
      if (p.t === 'a') out.push(`ACT -> ${p.to} : ${esc(p.txt)}`);
      else if (p.t === 'c') {
        out.push(`${p.from} -> ${p.to} : ${esc(p.call)}`);
        if (p.ret && p.from !== p.to) out.push(`${p.to} --> ${p.from} : ${esc(p.ret)}`);
      } else if (p.t === 'n') out.push(`${p.from} --> ${p.to} : ${esc(p.txt)}`);
      else if (p.t === 'alt') {
        p.ramas.forEach((r, i) => { out.push(`${i === 0 ? (p.ramas.length === 1 ? 'opt' : 'alt') : 'else'} ${esc(r[0])}`); emit(r[1]); });
        out.push('end');
      } else if (p.t === 'loop') { out.push(`loop ${esc(p.cond)}`); emit(p.pasos); out.push('end'); }
      else if (p.t === 'fin') out.push(`note over ${ps[0]} : terminar caso de uso`);
    }
  };
  emit(cu.flujo);
  out.push('@enduml');
  return out.join('\n');
}

// ───────────── Actividad (con carriles por clase) ─────────────
function textoActividad(cu) {
  const vistas = participantes(cu).filter(k => k.startsWith('V_'));
  const etVistas = 'Interfaz: ' + vistas.map(k => P[k][0]).join(', ');
  const V = k => (k && k.startsWith('V_') ? 'VIEW' : k);
  const ps = [...(vistas.length ? ['VIEW'] : []), ...participantes(cu).filter(k => k !== 'BD' && !k.startsWith('V_'))];
  const lane = k => (k === 'ACT' ? cu.actor.split(' (')[0] : k === 'VIEW' ? etVistas : P[k][0]);
  const color = k => (k === 'ACT' ? '#FFFFFF' : k === 'VIEW' ? '#EAF1FB' : { P: '#EAF1FB', L: '#FFF3E4', D: '#E9F6EC' }[capa(k)]);
  // carriles realmente usados por actividades
  const usados = new Set();
  const marcar = pasos => pasos.forEach(p => {
    if (p.t === 'alt') p.ramas.forEach(r => marcar(r[1])); else if (p.t === 'loop') marcar(p.pasos);
    else if (p.t === 'a') usados.add('ACT');
    else if (p.act) usados.add(V(p.t === 'n' ? (p.to === 'ACT' ? p.from : (p.to.startsWith('V_') ? p.to : p.from)) : p.to));
  });
  marcar(cu.flujo);
  const orden = ['ACT', ...ps].filter(k => usados.has(k));
  const out = ['@startuml', 'skinparam dpi 110', 'skinparam shadowing false', 'skinparam defaultFontName Arial', 'skinparam defaultFontSize 11',
    'skinparam activity {\nBackgroundColor #FFFFFF\nBorderColor #12304F\nDiamondBorderColor #F28C28\nDiamondBackgroundColor #FFF7EE }', 'skinparam swimlaneWrapTitleWidth 160',
    `title ${cu.id} ${cu.nombre} – diagrama de actividad`];
  for (const k of orden) out.push(`|${color(k)}|${lane(k)}|`);
  out.push(`|${lane(orden[0])}|`, 'start');
  let actual = orden[0];
  let terminado = false;
  const ir = k0 => { const k = V(k0); if (k !== actual) { out.push(`|${lane(k)}|`); actual = k; } };
  const emit = pasos => {
    for (const p of pasos) {
      if (p.t === 'a') { ir('ACT'); out.push(`:${p.act};`); }
      else if (p.t === 'c' && p.act) { ir(p.to); out.push(`:${p.act};`); }
      else if (p.t === 'n' && p.act) { ir(p.to === 'ACT' ? p.from : (p.to.startsWith('V_') ? p.to : p.from)); out.push(`:${p.act};`); }
      else if (p.t === 'fin') { out.push('stop'); }
      else if (p.t === 'loop') { out.push(`while (${p.cond}?) is (sí)`); emit(p.pasos); out.push('endwhile (no)'); }
      else if (p.t === 'alt') {
        const previo = actual;
        p.ramas.forEach((r, i) => {
          if (i > 0 && actual !== previo) { out.push(`|${lane(previo)}|`); actual = previo; }
          if (i === 0) out.push(`if (${r[0]}?) then (sí)`);
          else if (i === p.ramas.length - 1 && p.ramas.length > 1) out.push(`else (${r[0]})`);
          else out.push(`elseif (${r[0]}?) then (sí)`);
          emit(r[1]);
        });
        if (p.ramas.length === 1) out.push('else (no)');
        out.push('endif');
        if (actual !== previo) { out.push(`|${lane(previo)}|`); actual = previo; }
      }
    }
  };
  emit(cu.flujo);
  out.push('stop', '@enduml');
  return out.join('\n');
}

// ───────────── Responsabilidades ─────────────
const avisos = [];
function responsabilidades(cu) {
  const filas = [];
  const visitar = pasos => pasos.forEach(p => {
    if (p.t === 'alt') return p.ramas.forEach(r => visitar(r[1]));
    if (p.t === 'loop') return visitar(p.pasos);
    if (p.t !== 'c' || p.from === 'ACT') return;
    const de = P[p.from][0], a = P[p.to][0];
    let metodo = null;
    const ruta = p.call.match(/^(GET|POST) ([a-z/]+)/);
    if (ruta) metodo = (rutas[ruta[2]] || '?') + '()';
    else if (p.to === 'BD') metodo = 'prepare() / execute() [PDO]';
    else {
      const m = p.call.match(/^([a-zA-Z_]+)\(/);
      if (m && metodos[a] && metodos[a].has(m[1])) metodo = m[1] + '()';
      else if (m && metodos[a] && !metodos[a].has(m[1]) && !['in_array', 'preg_match', 'filter_var', 'mb_strtoupper', 'mb_strlen', 'session_regenerate_id', 'esFecha', 'count'].includes(m[1])) avisos.push(`${cu.id}: ${a}.${m[1]}() no existe en el código`);
      else if (m && m[1] === 'esFecha') metodo = 'esFecha()';
    }
    if (ruta && rutas[ruta[2]] && !metodos[a].has(rutas[ruta[2]])) avisos.push(`${cu.id}: ruta ${ruta[2]} → ${a}.${rutas[ruta[2]]}() no existe`);
    if (metodo) filas.push({ clase: de, metodo, responsable: p.to === 'BD' ? 'PDO / MySQL' : a });
  });
  visitar(cu.flujo);
  return filas;
}

const resp = {};
for (const cu of CU) {
  fs.writeFileSync(path.join(OUT, `sec_${cu.id}.puml`), textoSecuencia(cu));
  fs.writeFileSync(path.join(OUT, `act_${cu.id}.puml`), textoActividad(cu));
  resp[cu.id] = responsabilidades(cu);
}
// Tabla consolidada por sprint: clase → métodos invocados → clase responsable.
const consolidado = {};
for (const cu of CU) {
  consolidado[cu.sprint] = consolidado[cu.sprint] || {};
  for (const f of resp[cu.id]) {
    const key = `${f.clase}|${f.responsable}`;
    const reg = consolidado[cu.sprint][key] = consolidado[cu.sprint][key] || { clase: f.clase, responsable: f.responsable, metodos: new Set(), cus: new Set() };
    reg.metodos.add(f.metodo); reg.cus.add(cu.id);
  }
}
const tablas = {};
for (const [s, regs] of Object.entries(consolidado)) {
  tablas[s] = Object.values(regs).map(r => ({ clase: r.clase, metodos: [...r.metodos], responsable: r.responsable, cus: [...r.cus] }))
    .sort((x, y) => x.clase.localeCompare(y.clase) || x.responsable.localeCompare(y.responsable));
}
fs.writeFileSync(path.join(__dirname, 'responsabilidades.json'), JSON.stringify(tablas, null, 1));
fs.writeFileSync(path.join(__dirname, 'cu_meta.json'), JSON.stringify(CU.map(c => ({ sprint: c.sprint, id: c.id, nombre: c.nombre, actor: c.actor, hu: c.hu })), null, 1));
console.log(`Generados ${CU.length * 2} diagramas.`);
console.log(avisos.length ? 'AVISOS:\n' + [...new Set(avisos)].join('\n') : 'Todos los métodos existen en el código.');
