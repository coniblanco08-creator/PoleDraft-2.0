# POLE DRAFT — Proyecto Integrador

Proyecto completo inspirado en la mecánica de draft de la consigna, adaptado a **Pole Dance**. La temática cambia, pero se conserva la arquitectura y los requisitos técnicos: Vue.js como cliente, PHP como intermediario, MySQL como fuente de datos, `fetch()` para la comunicación, consultas relacionadas y almacenamiento de partidas/resultados.

## 1. Arquitectura

```text
Vue.js (Vite)
     │ fetch()
     ▼
PHP / Apache (XAMPP)
     │ PDO + SQL
     ▼
MySQL (pole_draft)
     │ JSON
     ▼
Vue actualiza la interfaz
```

Vue nunca contiene credenciales de MySQL. Las credenciales están únicamente en `api/conexion.php`.

## 2. Instalación en XAMPP

1. Instalar XAMPP y Node.js.
2. Copiar la carpeta `api` como:
   `C:\xampp\htdocs\pole-draft-api\`
3. Iniciar Apache y MySQL desde XAMPP.
4. Abrir `http://localhost/phpmyadmin`.
5. Importar `database/pole_draft.sql` (instalación nueva). Si ya tenés una base con partidas que querés conservar, ejecutá una sola vez `database/actualizar_pole_draft.sql` en phpMyAdmin.
6. Probar `http://localhost/pole-draft-api/niveles.php`.
7. Abrir una terminal en `frontend`.
8. Ejecutar `npm install`.
9. Ejecutar `npm run dev`.
10. Abrir la URL indicada por Vite, normalmente `http://localhost:5173/`.

## 3. Juego

1. El usuario escribe el nombre de la rutina.
2. Selecciona un nivel.
3. Se crea una partida en MySQL.
4. PHP/SQL sortea una categoría que tiene movimientos disponibles para ese nivel.
5. Vue solicita a PHP los movimientos de esa categoría.
6. El usuario elige un movimiento para el siguiente `slot` de la rutina.
7. La elección se guarda en MySQL.
8. La base impide repetir movimiento o posición dentro de la misma partida.
9. El usuario dispone de 3 resortes manuales por partida; los sorteos automáticos no consumen esos intentos.
10. Se repite hasta completar 8 movimientos.
11. Vue calcula técnica, expresión artística, dificultad y variedad.
12. PHP guarda el resultado y marca la partida como finalizada.
13. La pantalla de estadísticas obtiene información mediante consultas SQL.

## 4. Base de datos

- `niveles`: niveles disponibles.
- `categorias`: categorías de movimientos.
- `movimientos`: datos que antes podrían haber sido listas hardcodeadas.
- `partidas`: cada rutina iniciada.
- `equipo_partida`: puente entre partida y movimientos; `slot` representa el lugar concreto de la secuencia.
- `resultados`: evaluación final de una partida.

## 5. Correspondencia con la consigna

| Concepto de la consigna | Implementación Pole Draft |
|---|---|
| selecciones | niveles |
| mundiales | categorías |
| planteles | relación nivel/categoría mediante movimientos |
| jugadores | movimientos |
| plantel_jugadores | movimiento asociado a nivel y categoría |
| partidas | partidas |
| equipo_partida | equipo_partida |
| resultados | resultados |
| formación/slot | orden de la rutina (`slot` 1–8) |
| valoración | dificultad, técnica y artística |

La consigna permite que cada grupo diseñe su propia base mientras mantenga claves, relaciones coherentes, datos fuera de Vue, consultas relacionadas y comunicación mediante PHP.

## 6. Consultas importantes

La API usa:
- `JOIN`
- `LEFT JOIN`
- `COUNT`
- `AVG`
- `ROUND`
- `GROUP BY`
- `HAVING`
- `ORDER BY`
- consultas preparadas con parámetros

## 7. Endpoints

- `GET niveles.php`
- `GET categorias.php`
- `GET sorteo.php?nivel_id=1&partida_id=1` (sorteo automático)
- `POST sorteo.php` (resorteo manual; máximo 3 por partida)
- `GET movimientos.php?nivel_id=1&categoria_id=1&partida_id=1`
- `GET partidas.php`
- `POST partidas.php`
- `POST guardar_movimiento.php`
- `POST quitar_movimiento.php`
- `POST reemplazar_equipo.php`
- `GET equipo.php?partida_id=1`
- `GET partida.php?partida_id=1`
- `POST guardar_resultado.php`
- `GET estadisticas.php`

## 8. Datos de prueba

La base contiene 3 niveles, 5 categorías y 45 movimientos: 15 por nivel, distribuidos entre las cinco categorías. Cada partida permite 3 resortes manuales; el contador queda guardado en MySQL. Los sorteos automáticos no consumen intentos.

## 9. DER

El DER está en `docs/DER.svg` y también explicado en `docs/DER.md`.
