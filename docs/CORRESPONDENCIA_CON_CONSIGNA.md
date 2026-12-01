# Auditoría de la consigna — Pole Draft

Este documento sirve para defender oralmente la implementación.

| Requisito de la consigna | Dónde se cumple |
|---|---|
| Datos fuera de Vue | `database/pole_draft.sql` + endpoints PHP |
| MySQL | Base `pole_draft` |
| Claves primarias | Todas las tablas |
| Claves foráneas | Movimientos, partidas, equipo_partida y resultados |
| JOIN | `sorteo.php`, `movimientos.php`, `equipo.php`, `partida.php`, `estadisticas.php` |
| Vue no conecta directo a MySQL | `frontend/src/services/api.js` llama a PHP |
| Credenciales fuera del frontend | `api/conexion.php` |
| JSON | Todos los endpoints PHP responden JSON |
| Preparadas | Endpoints que reciben IDs usan PDO prepare/execute |
| Sortear datos desde la base | `sorteo.php` usa `ORDER BY RAND()` |
| Obtener elementos relacionados | `movimientos.php` usa JOIN y filtros |
| Guardar partida | `partidas.php` |
| Guardar selección | `guardar_movimiento.php` |
| No repetir slot | `UNIQUE(partida_id, slot)` |
| No repetir movimiento | `UNIQUE(partida_id, movimiento_id)` |
| Recuperar partida/equipo | `partida.php` y `equipo.php` |
| Guardar resultado | `guardar_resultado.php` |
| Estadísticas | `estadisticas.php` |
| SQL con agregaciones | `COUNT`, `AVG`, `ROUND`, `GROUP BY`, `HAVING`, `ORDER BY` |
| SQL para entregar | `database/pole_draft.sql` |
| DER para entregar | `docs/DER.svg` y `docs/DER.md` |

## Adaptación temática

La consigna original utiliza fútbol como ejemplo. Este proyecto conserva el problema técnico de un juego de draft, pero reemplaza los datos de fútbol por datos de Pole Dance. El modelo sigue teniendo una fuente de datos, relaciones, selección por sorteo, elementos seleccionables, una partida persistente, restricciones para evitar duplicados y resultados almacenados.
