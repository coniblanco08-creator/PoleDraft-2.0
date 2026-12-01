<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  obtenerNiveles, obtenerCategorias, sortearCategoria, resortearCategoria, obtenerMovimientos,
  crearPartida, guardarMovimiento, quitarMovimiento, reemplazarEquipo, obtenerEquipo, obtenerPartida,
  guardarResultado, obtenerEstadisticas
} from './services/api'

const vista = ref('inicio')
const niveles = ref([])
const categorias = ref([])
const nivelId = ref('')
const nombreRutina = ref('')
const partidaId = ref(null)
const ronda = ref(1)
const resortesUsados = ref(0)
const maxResortes = 3
const totalSlots = 8
const sorteo = ref(null)
const movimientos = ref([])
const seleccionados = ref([])
const cargando = ref(false)
const error = ref('')
const resultado = ref(null)
const stats = ref(null)
const menuAbierto = ref(false)

const nivelActual = computed(() => niveles.value.find(n => n.id === Number(nivelId.value)))
const progreso = computed(() => Math.round((seleccionados.value.length / totalSlots) * 100))
const slots = computed(() => Array.from({length: totalSlots}, (_,i) => seleccionados.value.find(m => m.slot === i+1) || null))
const categoriasUsadas = computed(() => new Set(seleccionados.value.map(m => m.categoria)).size)
const promedioActual = computed(() => seleccionados.value.length ? seleccionados.value.reduce((s,m)=>s+Number(m.dificultad),0)/seleccionados.value.length : 0)


onMounted(async () => {
  try {
    niveles.value = await obtenerNiveles()
    categorias.value = await obtenerCategorias()

    const guardada = Number(localStorage.getItem('partidaId'))

    if (guardada) {
      partidaId.value = guardada
      nivelId.value = localStorage.getItem('nivelId') || ''
      nombreRutina.value = localStorage.getItem('nombreRutina') || 'Mi rutina de Pole Draft'

      const partidaGuardada = await obtenerPartida(guardada)

      resortesUsados.value = Number(partidaGuardada.sorteos_usados || 0)
      seleccionados.value = await obtenerEquipo(guardada)

      if (seleccionados.value.length > 0) {
        ronda.value = seleccionados.value.length + 1
        vista.value = 'juego'

        const sorteoGuardado = localStorage.getItem('sorteoActual')
        const movimientosGuardados = localStorage.getItem('movimientosActuales')

        if (sorteoGuardado && movimientosGuardados) {
          sorteo.value = JSON.parse(sorteoGuardado)
          movimientos.value = JSON.parse(movimientosGuardados)
        } else {
          await sortear()
        }
      }
    }
  } catch (e) {
    error.value = e.message
  }
})

function limpiarError(){ error.value='' }
function abrirVista(v){ vista.value=v; menuAbierto.value=false; if(v==='estadisticas') cargarStats() }

async function cargarStats(){
  try { stats.value = await obtenerEstadisticas() } catch(e){ error.value=e.message }
}

async function comenzar(){
  limpiarError()
  if(!nivelId.value){ error.value='Elegí un nivel antes de comenzar.'; return }
  cargando.value=true
  try{
    const r=await crearPartida((nombreRutina.value.trim() || 'Mi rutina de Pole Draft'),Number(nivelId.value))
    partidaId.value=r.partida_id
    localStorage.setItem('partidaId', partidaId.value)
    localStorage.setItem('nivelId', nivelId.value)
localStorage.setItem('nombreRutina', nombreRutina.value)
    nombreRutina.value=nombreRutina.value.trim() || 'Mi rutina de Pole Draft'
    ronda.value=1; resortesUsados.value=0; seleccionados.value=[]; resultado.value=null; sorteo.value=null; movimientos.value=[]
    vista.value='juego'
    cargando.value=false
    await sortear()
  }catch(e){error.value=e.message}
  finally{cargando.value=false}
}


async function sortear(esResorteo = false){
  limpiarError()

  if (cargando.value) return

  if (esResorteo && resortesUsados.value >= maxResortes) {
    error.value = 'Ya utilizaste los 3 resortes disponibles en esta partida.'
    return
  }

  cargando.value = true

  try {
    const nivel = Number(nivelId.value)
    const partida = Number(partidaId.value)
    const categoriaActual = Number(sorteo.value?.categoria_id || 0)

    const nuevoSorteo = esResorteo
      ? await resortearCategoria(nivel, partida, categoriaActual)
      : await sortearCategoria(nivel, partida)

    const nuevosMovimientos = await obtenerMovimientos(
      nivel,
      Number(nuevoSorteo.categoria_id),
      partida
    )

    if (!nuevosMovimientos.length) {
      throw new Error('No quedan movimientos disponibles en esta categoría.')
    }

    sorteo.value = nuevoSorteo
    movimientos.value = nuevosMovimientos

    if (esResorteo) {
      resortesUsados.value++
      await obtenerPartida(partida).then(p => {
        resortesUsados.value = Number(p.sorteos_usados || 0)
      })
    }

    localStorage.setItem('sorteoActual', JSON.stringify(sorteo.value))
    localStorage.setItem('movimientosActuales', JSON.stringify(movimientos.value))

  } catch(e) {
    error.value = e.message
  } finally {
    cargando.value = false
  }
}

async function elegirMovimiento(mov){
  limpiarError(); cargando.value=true
  try{
    await guardarMovimiento(Number(partidaId.value),Number(mov.id),ronda.value)
    seleccionados.value.push({...mov,slot:ronda.value})
    if(ronda.value===totalSlots){ await finalizar() }
    else { ronda.value++; cargando.value=false; await sortear() }
  }catch(e){error.value=e.message}
  finally{cargando.value=false}
}

async function quitar(slot){
  limpiarError(); cargando.value=true
  try{
    seleccionados.value=seleccionados.value.filter(m=>m.slot!==slot).map((m,i)=>({...m,slot:i+1}))
    await reemplazarEquipo(Number(partidaId.value), seleccionados.value.map(m=>({movimiento_id:Number(m.id),slot:m.slot})))
    ronda.value=seleccionados.value.length+1
    vista.value='juego'
    cargando.value=false
    await sortear()
  }catch(e){error.value=e.message}
  finally{cargando.value=false}
}

function calcularResultado(){
  const tecnica=seleccionados.value.reduce((s,m)=>s+Number(m.tecnica),0)/totalSlots
  const artistica=seleccionados.value.reduce((s,m)=>s+Number(m.artistica),0)/totalSlots
  const dificultad=seleccionados.value.reduce((s,m)=>s+Number(m.dificultad),0)/totalSlots
  const variedad=Math.min(100,(categoriasUsadas.value/5)*100)
  const final=tecnica*0.30+artistica*0.25+dificultad*0.25+variedad*0.20
  let comentario='Buena combinación de elementos.'
  if(final>=90) comentario='Rutina muy completa: excelente combinación de técnica, dificultad y expresión.'
  else if(final>=75) comentario='Rutina sólida y equilibrada, con buena variedad de elementos.'
  else if(final>=60) comentario='Rutina correcta; todavía hay margen para mejorar variedad y dificultad.'
  else comentario='Rutina inicial; conviene trabajar técnica y variedad.'
  return {puntuacion_final:final,tecnica,artistica,dificultad,variedad,comentario}
}

async function finalizar(){
  const r=calcularResultado()
  try{
    await guardarResultado({partida_id:Number(partidaId.value),...r})
    resultado.value=r
    vista.value='resultado'
  }catch(e){error.value=e.message}
}

function volverInicio(){
  vista.value='inicio'; partidaId.value=null; seleccionados.value=[]; resultado.value=null; sorteo.value=null; movimientos.value=[]; ronda.value=1
}
</script>

<template>
  <div class="app-shell">
    <header class="topbar">
      <button class="brand" @click="volverInicio"><span class="brand-mark">PD</span><span>POLE<span>DRAFT</span></span></button>
      <nav><button :class="{active:vista==='inicio'}" @click="abrirVista('inicio')">Inicio</button><button :class="{active:vista==='estadisticas'}" @click="abrirVista('estadisticas')">Estadísticas</button></nav>
      <button class="menu" @click="menuAbierto=!menuAbierto">☰</button>
    </header>

    <div v-if="error" class="error"><b>Atención:</b> {{error}} <button @click="limpiarError">×</button></div>

    <main>
      <section v-if="vista==='inicio'" class="hero screen">
        <div class="hero-copy">
          <span class="eyebrow">DRAFT • RUTINAS • POLE DANCE</span>
          <h1>CONSTRUÍ<br><em>TU RUTINA.</em></h1>
          <p>Elegí un nivel, sorteá categorías y armá una secuencia de 8 movimientos.</p>
          <div class="start-panel">
            <label>Nombre de la rutina<input v-model="nombreRutina" maxlength="80" placeholder="Ej. Eclipse" /></label>
            <label>Nivel<select v-model="nivelId"><option value="" disabled>Seleccionar nivel</option><option v-for="n in niveles" :key="n.id" :value="n.id">{{n.nombre}}</option></select></label>
            <button class="primary" :disabled="cargando" @click="comenzar">{{cargando?'CARGANDO...':'COMENZAR DRAFT'}} <span>→</span></button>
          </div>
        </div>
        <div class="hero-art"><div class="pole"></div><div class="orb orb-a"></div><div class="orb orb-b"></div><div class="art-card"><small>POLE DRAFT</small><strong>08</strong><span>MOVIMIENTOS</span></div></div>
      </section>

      <section v-else-if="vista==='juego'" class="game screen">
        <div class="game-head"><div><span class="eyebrow">{{nivelActual?.nombre}} · RONDA {{ronda}}/8</span><h2>{{nombreRutina}}</h2></div><div class="progress"><span :style="{width:progreso+'%'}"></span></div><button class="secondary" @click="volverInicio">Salir</button></div>
        <div class="game-layout">
          <aside class="routine-panel"><div class="panel-title"><span>TU SECUENCIA</span><b>{{progreso}}%</b></div><div class="sequence"><div v-for="(m,i) in slots" :key="i" class="sequence-slot" :class="{filled:!!m}"><span>{{String(i+1).padStart(2,'0')}}</span><div v-if="m"><b>{{m.nombre}}</b><small>{{m.categoria}}</small></div><div v-else class="empty">Elegí un movimiento</div><button v-if="m" @click="quitar(i+1)" title="Quitar">×</button></div></div><div class="mini-stats"><div><span>CATEGORÍAS</span><b>{{categoriasUsadas}}/5</b></div><div><span>DIFICULTAD</span><b>{{promedioActual.toFixed(0)}}</b></div></div></aside>
          <section class="draft-panel"><div class="draw-box"><div><span class="eyebrow">CATEGORÍA SORTEADA</span><h3>{{sorteo?.categoria}}</h3><p>{{sorteo?.descripcion}}</p></div><div class="reroll-control"><small>RESORTES DISPONIBLES: {{maxResortes - resortesUsados}}/{{maxResortes}}</small><button class="secondary" :disabled="cargando || resortesUsados >= maxResortes" @click="sortear(true)">↻ VOLVER A SORTEAR</button></div></div>
            <div class="moves-grid"><article v-for="m in movimientos" :key="m.id" class="move-card"><div class="move-top"><span class="tag">{{m.categoria}}</span><span class="difficulty">{{m.dificultad}} DFC</span></div><h4>{{m.nombre}}</h4><p>{{m.descripcion}}</p><div class="metrics"><span>Técnica <b>{{m.tecnica}}</b></span><span>Artística <b>{{m.artistica}}</b></span></div><button class="choose" :disabled="cargando" @click="elegirMovimiento(m)">ELEGIR <span>→</span></button></article></div>
          </section>
        </div>
      </section>

      <section v-else-if="vista==='resultado'" class="result screen"><div class="result-card"><span class="eyebrow">RUTINA FINALIZADA</span><h2>{{nombreRutina}}</h2><div class="final-score"><span>PUNTUACIÓN FINAL</span><strong>{{resultado.puntuacion_final.toFixed(1)}}</strong><small>/100</small></div><p class="comment">{{resultado.comentario}}</p><div class="result-metrics"><div><span>Técnica</span><b>{{resultado.tecnica.toFixed(1)}}</b></div><div><span>Artística</span><b>{{resultado.artistica.toFixed(1)}}</b></div><div><span>Dificultad</span><b>{{resultado.dificultad.toFixed(1)}}</b></div><div><span>Variedad</span><b>{{resultado.variedad.toFixed(1)}}</b></div></div><div class="chosen-list"><h3>Secuencia</h3><div v-for="m in seleccionados" :key="m.slot"><span>{{String(m.slot).padStart(2,'0')}}</span><b>{{m.nombre}}</b><small>{{m.categoria}}</small></div></div><button class="primary" @click="volverInicio">NUEVA RUTINA <span>→</span></button></div></section>

      <section v-else class="stats screen"><div class="section-head"><span class="eyebrow">POLE DRAFT</span><h2>Estadísticas</h2><p>Recopilando las Rutinas.</p></div><div class="stat-cards"><div><span>PARTIDAS</span><b>{{stats?.generales?.partidas ?? '—'}}</b></div><div><span>PROMEDIO</span><b>{{stats?.generales?.promedio ?? '—'}}</b></div><div><span>MÁXIMA</span><b>{{stats?.generales?.maxima ?? '—'}}</b></div><div><span>MÍNIMA</span><b>{{stats?.generales?.minima ?? '—'}}</b></div></div><div class="table-card"><table><thead><tr><th>Categoría</th><th>Movimientos</th><th>Dificultad</th><th>Técnica</th><th>Artística</th></tr></thead><tbody><tr v-for="r in stats?.categorias" :key="r.categoria"><td>{{r.categoria}}</td><td>{{r.cantidad_movimientos}}</td><td>{{r.dificultad_promedio}}</td><td>{{r.tecnica_promedio}}</td><td>{{r.artistica_promedio}}</td></tr></tbody></table></div><div class="table-card"><table><thead><tr><th>Nivel</th><th>Movimientos</th><th>Dificultad promedio</th></tr></thead><tbody><tr v-for="r in stats?.niveles" :key="r.nivel"><td>{{r.nivel}}</td><td>{{r.cantidad_movimientos}}</td><td>{{r.dificultad_promedio}}</td></tr></tbody></table></div></section>
    </main>
    <footer>POLE DRAFT · Constanza Kimey</footer>
  </div>
</template>
