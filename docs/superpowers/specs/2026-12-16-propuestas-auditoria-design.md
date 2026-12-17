# Propuestas de la auditoría de diciembre — diseño

Fecha: 16 de diciembre de 2026
Origen: `docs/AUDITORIA-UX-2026-12.md`, sección 3 (propuestas 3.1 a 3.9).
Estado: aprobado en la conversación; cada decisión de abajo la eligió el
usuario entre opciones con maquetas.

Las nueve propuestas son cuatro bloques independientes. Cada bloque es **una
rama con su propio plan**, en este orden: 1 → 2 → 3 → 4. El bloque 3 depende
del 1 (reutiliza `Veredictos`); el 2 y el 4 no dependen de nadie, pero van
después para no mezclar revisiones.

Queda **fuera**, a propósito, la sección 2 de la auditoría (textos en inglés,
formatos de número, nombres de botones, títulos): es una rama aparte.

---

## Pieza común: `App\Servicios\Veredictos`

Las tres pantallas nuevas (tarjeta Diagnóstico, ficha PDF, panel del admin)
enseñan lo mismo: el resultado ya leído de cada matriz. Se calcula en un solo
sitio.

**Qué devuelve.** Para una zona, un mapa `clave de matriz → Veredicto|null`.
`Veredicto` es un objeto de valor de solo lectura con:

- `cifra` — texto corto ya formateado («1.79», «2.71 / 5», «68 %»).
- `lectura` — la categoría del instrumento («Mediana vocación», «Neutro»,
  «Territorio a Priorizar para el Turismo IV»).
- `tono` — `bueno | medio | bajo | neutro`, que la vista traduce a color.

**Regla.** Solo una matriz **validada** tiene veredicto. Borrador o sin
empezar → `null`, y la vista no enseña nada (un resultado que todavía puede
cambiar no se presenta como diagnóstico). El VTT, que es calculado, tiene
veredicto cuando FIT y FET están validados, y se deriva de ellos con
`VocacionTuristicaTerritorio::calcular()`, como hace su pantalla: el registro
guardado en `vocacion_turistica_territorio` puede quedar desfasado.

**Qué da cada matriz:**

| Matriz | cifra | lectura | tono |
|---|---|---|---|
| FIT / FET | media ponderada, 2 decimales, «/ 3» | — (solo cifra) | según la misma escala del VTT |
| VTT | 2 decimales | Baja / Mediana / Alta vocación | bajo / medio / bueno |
| Potencialidad | «FN x · FX y» | nombre del cuadrante | según cuadrante |
| Paisaje | «x / 5» | escenario (`getEscenarioAttribute`) | según escenario |
| Valoración territorial | «CT x · UC y» | cuadrante (`getCuadranteAttribute`) | IV bueno, II/III medio, No apto bajo |
| Percepción | «x %» | interpretación global | según interpretación |
| Irritación | «x · y» (visitantes · residentes) | la peor de las dos clasificaciones | Bajo bueno, Moderado medio, Crítico bajo (escala inversa) |
| Involucrados | «n actores» | «k definitivos» | neutro |
| Concentración | «n atractivos» | «m establecimientos» | neutro |
| Frecuentación | ÍEFT, 4 decimales | «n sitios» | neutro |

Donde el tono dice «según…», la regla es: la categoría más alta del
instrumento es `bueno`, la más baja `bajo` y las intermedias `medio`
(Potencialidad: Alto potencial bueno, Endógeno y Exógeno medio, Bajo
potencial bajo). El plan escribe la tabla exacta de cada matriz a partir de
las categorías que ya usa su pantalla de resultados.

**Sin fórmulas duplicadas.** `Veredictos` llama a los cálculos que ya existen
(`App\Matrices\*`, accesores de los modelos). Donde la lectura vive hoy
**dentro de una vista Blade** —la interpretación de Percepción y el cuadrante
de Potencialidad, en sus `ponderacion.blade.php`—, se mueve a su clase de
`App\Matrices` y la vista pasa a usarla. Es una mejora acotada, necesaria para
que la pantalla de resultados y el veredicto no puedan discrepar.

**Consultas.** Para una zona, un número fijo de consultas (una por matriz, como
`EstadoZona`). Para varias zonas (panel del admin) existe
`Veredictos::deZonas(Collection)` con el mismo número fijo de consultas,
independiente del número de zonas. Un test lo comprueba igual que
`AdminZonasTest::test_el_numero_de_consultas_no_crece_con_el_numero_de_zonas`.

**Tests.** Uno por matriz con datos conocidos (incluidos los bordes: VTT 2.1,
CT = UC = 1.00, irritación justo en 3 y en 7), uno de «borrador no da
veredicto», y uno que compare veredicto y pantalla de resultados para la misma
evaluación (la cifra y la lectura que enseña el veredicto aparecen en la
pantalla de resultados).

---

## Bloque 1 — Resultados de la zona (rama `resultados-zona`)

### 1a. Tarjeta «Diagnóstico» en la página de la zona

- Va **encima** de los grupos de matrices de `operativo/zona/panel`.
- Seis casillas: Vocación, Potencialidad, Valoración, Paisaje, Percepción,
  Irritación. Cada una con su nombre, su cifra y una etiqueta de color con la
  lectura. Debajo, una línea con los tres de recuento (Involucrados,
  Concentración, Frecuentación).
- Una casilla sin veredicto dice «pendiente», en gris.
- La tarjeta **no aparece** si la zona no tiene ningún veredicto.
- Botón «Descargar ficha (PDF)» en la cabecera de la tarjeta.
- **Además**, cada fila de matriz de la página lleva la misma etiqueta junto a
  «Ver» cuando tiene veredicto.
- Componente nuevo `<x-veredicto :veredicto="..." />` para la etiqueta, usado
  en la tarjeta, en las filas y (bloque 3) en el panel del admin.

### 1b. Ficha de la zona en PDF

- **Generada en el servidor** con `barryvdh/laravel-dompdf` (dependencia
  nueva). Antes de escribir código, consultar su documentación actual.
- Ruta `GET operativo/zona/{zona}/ficha.pdf`, nombre
  `operativo.zona.ficha`, dentro del grupo con `PerteneceAZona`: la descargan
  los tres roles en las zonas a las que tienen acceso; una zona ajena da 403.
- Respuesta de descarga, nombre de archivo `ficha-<slug-de-la-zona>.pdf`.
- Contenido, en este orden:
  1. **Portada**: nombre de la zona, lugar y provincia, jefe, equipo, fecha
     de generación, y el diagnóstico (los mismos veredictos de la tarjeta).
  2. **Una sección por matriz validada**: su veredicto y su tabla **por
     bloques** (no criterio a criterio): las variables del FIT/FET con peso,
     media y aporte; FN/FX por factor en Potencialidad; categorías de Paisaje
     y Percepción; CT/UC de Valoración; visitantes/residentes de Irritación;
     actores con relevancia y tipo de Mitchell; totales y sectores de
     Concentración; sitios con ÍETP de Frecuentación.
  3. **Inventario**: tabla (recurso, categoría, estado), sin fotos.
  - Las matrices no validadas aparecen en una lista final «Pendientes».
- **Gráficos** en SVG en línea, dibujados por la plantilla (dompdf no ejecuta
  JavaScript): el medidor del VTT y los planos de cuadrantes de Potencialidad
  y Valoración territorial. Nada más.
- Plantilla Blade propia `operativo/zona/ficha-pdf.blade.php` con CSS en línea
  sencillo (dompdf soporta un subconjunto de CSS: sin Tailwind, sin flex/grid).
- **Producción**: dompdf es PHP puro; hay que comprobar que la imagen Docker
  (`php:8.2-apache`) tiene las extensiones que pide (`dom`, `mbstring`, `gd`
  si hay imágenes) y que genera el PDF. Se comprueba con `docker run --rm`
  sobre la imagen construida, nunca tocando contenedores existentes.
- **Tests**: la ruta responde `application/pdf` para jefe, equipo y admin; 403
  en zona ajena; la vista HTML de la ficha (renderizada sin pasar por dompdf)
  contiene el nombre de la zona, cada veredicto y la lista de pendientes.

---

## Bloque 2 — Ayuda al llenar (rama `ayuda-al-llenar`)

### 2a. Descripción de cada nivel en FIT y FET

- Fuente: hojas «Escala Valorativa (FIT)» y «Escala Valorativa (FET)» de
  `Documentación/IMPLEMENTADA MATRIZ DE VOCACIÓN TURISTICA RURAL .xlsx`:
  cuatro frases por criterio (0 a 3) y una **fuente del dato** por criterio,
  para los 18 del FIT y los 9 del FET. Se copian **literalmente** a
  `App\Matrices\Fit` y `App\Matrices\Fet` (un array `descripciones` y un
  `fuente` por criterio), corrigiendo solo erratas evidentes de tecleo
  («demuestras» → «demuestran»), anotadas en el plan.
- Se corrige el comentario de `Fit.php` que afirma que no existen
  descripciones por criterio.
- **Presentación (elegida: opción B)**: se mantienen los botones actuales
  0–3 con sus etiquetas. Debajo de los botones, una línea con la descripción
  del nivel **marcado**; al pasar el ratón (o enfocar con teclado) por otro
  botón, la línea muestra la de ese nivel mientras dure. Sin nivel marcado, la
  línea invita: «Elige el nivel que describe el territorio».
- Debajo del nombre del criterio, en gris pequeño: «Fuente: …».
- Funciona también en solo lectura (validada): la línea muestra la descripción
  del nivel guardado.
- Un test por matriz comprueba que las 4 descripciones de cada criterio llegan
  a la página, y uno que las claves de `descripciones` coinciden con los
  criterios (ninguno sin texto).

### 2b. Aviso de cambios sin guardar

- En los ocho formularios de matriz y en los de actor, sitio e inventario.
- Alpine: se marca «sucio» al cambiar cualquier campo; `beforeunload` avisa
  si está sucio; enviar el formulario (Guardar, Validar) lo limpia.
- Un componente o directiva única, no ocho copias.
- Test: la directiva está presente en las once vistas (patrón de
  `DirectivasAlpineEnComponentesTest`).

### 2c. Ayudas «?» en los términos difíciles

- Componente `<x-ayuda termino="DET" />`: icono «?» que al pulsar o enfocar
  muestra dos líneas. Accesible por teclado.
- Textos en un solo sitio, `App\Matrices\Glosario` (término → explicación),
  tomados del glosario del documento de estudio.
- Términos: DET, ST, ÍETP, ÍEFT, Sia, Pi, ICT, normalizado, tipo de Mitchell,
  FN, FX, CT, UC.
- Se colocan donde aparecen como encabezado de campo o de columna en
  formularios y resultados de Frecuentación, Concentración, Involucrados,
  Potencialidad y Valoración territorial.

---

## Bloque 3 — Panel del admin (rama `panel-admin`)

Elegida la opción B.

- Línea de cifras arriba (usuarios, jefes, lugares, zonas) con el plural bien
  hecho («1 jefe de zona»).
- **«Necesita atención»**: lista de avisos, cada uno con enlace a la zona:
  - zona sin jefe — «nadie puede validar sus matrices»;
  - zona con matrices en borrador — «n matrices por validar · jefe X»;
  - zona sin ningún cambio en más de 30 días, si tiene alguna matriz empezada
    y no está completa.
  Si no hay avisos: «Todo al día».
- **Tabla «Avance de las zonas»**: zona, jefe, avance x/10 con barra,
  borradores, última edición (quién y cuándo) y veredicto del VTT con
  `<x-veredicto>`. Paginada como la lista de zonas.
- Datos: `EstadoZona::progresoDe` (ya existe) y `Veredictos::deZonas`. La
  «última edición» sale de los `updated_at`/`user_id` que ya guardan las
  evaluaciones.
- Test de consultas fijas con 1 y con 5 zonas.

---

## Bloque 4 — Pulido visual (rama `pulido-visual`)

- **Tablas anchas en el móvil**: componente `<x-tabla-desplazable>` que
  envuelve la tabla con `overflow-x-auto` y una sombra en el borde derecho
  mientras quede contenido por ver. Se aplica a las tablas de resultados.
  No se convierten tablas en tarjetas.
- **Tarjetas de zona sin foto** (Mis Zonas y lista del admin): franja baja en
  lugar del bloque alto, con las iniciales de las dos primeras palabras
  distintivas del nombre, ignorando «Zona», «Sector», artículos y
  preposiciones («Zona El Cajas - Sector Test» → «EC»). Función en un solo
  sitio, con test.
- **Confirmaciones**: componente `<x-confirmar>` (Alpine) con el diseño de la
  app: título, frase de consecuencia y dos botones. Sustituye los `confirm()`
  de validar (las diez matrices) y de borrar (usuarios, lugares, zonas,
  actores, sitios, inventario). La frase de borrar zona es la que ya construye
  `admin/zonas/index`. Si el JavaScript no carga, el formulario sigue
  pidiendo `confirm()` nativo: el atributo `onsubmit` actual queda como
  respaldo.

---

## Método

Cada rama: plan con el código de cada tarea → tests antes del código, vistos
fallar → revisión entre tareas → revisión de la rama entera → suite sobre el
resultado fusionado → traspaso al día y subida (reglas de `CLAUDE.md`).
Verificación en el navegador de cada pantalla nueva, con los tres roles y en
375 px.
