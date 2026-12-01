const API_URL = 'http://localhost/pole-draft-api'

async function pedir(ruta, opciones = {}) {
  const respuesta = await fetch(`${API_URL}${ruta}`, opciones)
  const texto = await respuesta.text()
  let datos
  try { datos = texto ? JSON.parse(texto) : {} } catch { throw new Error('La API no devolvió JSON. Revisá Apache, PHP y la base de datos.') }
  if (!respuesta.ok) throw new Error(datos.error || `Error HTTP ${respuesta.status}`)
  return datos
}

export const obtenerNiveles = () => pedir('/niveles.php')
export const obtenerCategorias = () => pedir('/categorias.php')
export const sortearCategoria = (nivelId, partidaId) => pedir(`/sorteo.php?nivel_id=${encodeURIComponent(nivelId)}&partida_id=${encodeURIComponent(partidaId)}`)
export const resortearCategoria = (nivel_id, partida_id, categoria_actual_id) => pedir('/sorteo.php', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({nivel_id,partida_id,categoria_actual_id})})
export const obtenerMovimientos = (nivelId,categoriaId,partidaId) => pedir(`/movimientos.php?nivel_id=${encodeURIComponent(nivelId)}&categoria_id=${encodeURIComponent(categoriaId)}&partida_id=${encodeURIComponent(partidaId)}`)
export const crearPartida = (nombre_rutina,nivel_id) => pedir('/partidas.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({nombre_rutina,nivel_id})})
export const guardarMovimiento = (partida_id,movimiento_id,slot) => pedir('/guardar_movimiento.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({partida_id,movimiento_id,slot})})
export const quitarMovimiento = (partida_id,slot) => pedir('/quitar_movimiento.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({partida_id,slot})})
export const reemplazarEquipo = (partida_id,movimientos) => pedir('/reemplazar_equipo.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({partida_id,movimientos})})
export const obtenerEquipo = partidaId => pedir(`/equipo.php?partida_id=${encodeURIComponent(partidaId)}`)
export const obtenerPartida = partidaId => pedir(`/partida.php?partida_id=${encodeURIComponent(partidaId)}`)
export const guardarResultado = datos => pedir('/guardar_resultado.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(datos)})
export const obtenerEstadisticas = () => pedir('/estadisticas.php')
