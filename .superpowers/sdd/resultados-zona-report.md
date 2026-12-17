# resultados-zona — informe de la rama

Bloque 1 de las propuestas de `docs/AUDITORIA-UX-2026-12.md` §3. Un subagente
implementador por tarea, una revisión de spec y otra de calidad después de
cada una, y una revisión final de la rama entera.

## T1 — Lecturas a sus clases
`Potencialidad::cuadrante()` (+ `UMBRAL_CUADRANTE`, `CUADRANTES`) y
`Percepcion::interpretacion()` (+ dos umbrales). Las vistas de resultados las
usan. Revisión: textos, colores y emoji idénticos a los de antes; el cambio de
`total*100 >= 70` a `total >= 0.70` da lo mismo para los 1001 valores que caben
en `decimal(5,3)`.

## T2 — Veredictos
Revisión: aprobó el código; pidió arreglar tests. La aserción de consistencia
de Valoración pasaba siempre (su leyenda nombra los cuatro cuadrantes); dos
tests prometían dos casos y comprobaban uno; faltaban los bordes 1.1 y 2.1 del
VTT. Los `match` de tono perdieron su `default`: una categoría renombrada
revienta en vez de volverse «medio». Encontró además el borde de coma flotante
de `VocacionTuristicaTerritorio::calcular()` (anterior a la rama, §6.19).

## T3 — Tarjeta Diagnóstico
Revisión: con lecturas reales («Territorio a Priorizar para el Turismo IV»)
la etiqueta `whitespace-nowrap` se salía de su casilla y aplastaba el nombre
de la fila entre 640 y 1279 px. Ahora se ajusta (prop `ajustable`) y va bajo
el detalle por debajo de `2xl`. El test del borrador era vacío (sin
veredictos no había tarjeta). Visto en el navegador a 375, 1024, 1280 y 1600.

## T4 — dompdf y gráficos
Valoración pinta sus cuadrantes con amarillo y azul cambiados respecto a
Potencialidad: el plan los dibujaba iguales. `plano()` exige los colores.
Revisión: sin GD, dompdf dibuja los SVG como vectores.

## T5 — Ficha PDF
Visto página a página: secciones partidas entre páginas, gráficos sin leyenda
ni ejes, cifras partidas en dos líneas, hora en UTC. Arreglado con
`page-break-inside`, `<thead>` repetido, leyendas sacadas de los
clasificadores de cada matriz, `.num` sin salto y `America/Guayaquil`. Sin una
`font-family` propia dompdf caía en Times sin acentos: excepción acotada en
`TipografiaUnicaTest`. Revisión: la regla de «validada» estaba copiada en
`FichaZona`; ahora `Veredictos::validadas()` es la única y la ficha baja de 29
a 17 consultas.

## Revisión de la rama
El corte de los planos seguía siendo un `1.0` por defecto: ahora es
obligatorio y sale de la constante de cada matriz. Al correr la suite apareció
un fallo que no se repetía: `FichaZonaTest` comparaba con el HTML el nombre en
crudo que inventa la factoría, y uno con apóstrofo sale escapado. Reproducido
forzando «O'Connor», arreglado con `e()`.

## Sin verificar
La imagen Docker de producción (Docker Desktop apagado).
