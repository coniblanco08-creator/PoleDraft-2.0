# DER — Pole Draft

```text
NIVELES 1 ─────── N MOVIMIENTOS N ─────── 1 CATEGORIAS
                     │
                     │
                     N
                     │
                     1
                  PARTIDAS
                     │
                     │ 1
                     │
                     N
              EQUIPO_PARTIDA
                     │
                     N
                     │
                     1
                 MOVIMIENTOS

PARTIDAS 1 ───── 1 RESULTADOS
```

## Relaciones

- Un nivel tiene muchos movimientos.
- Una categoría tiene muchos movimientos.
- Cada movimiento pertenece a un nivel y una categoría.
- Una partida pertenece a un nivel.
- `partidas.sorteos_usados` registra los resortes manuales utilizados en esa partida.
- Una partida contiene muchos movimientos a través de `equipo_partida`.
- Un movimiento puede aparecer en muchas partidas.
- `equipo_partida.slot` representa el lugar concreto de la secuencia.
- Una partida finalizada tiene un resultado.

## Restricciones

`UNIQUE(partida_id, slot)` evita dos movimientos en el mismo lugar.

`UNIQUE(partida_id, movimiento_id)` evita elegir dos veces el mismo movimiento en una partida.

`partidas.sorteos_usados` permite controlar un máximo de 3 resortes manuales por partida. Los sorteos automáticos no incrementan ese contador.
