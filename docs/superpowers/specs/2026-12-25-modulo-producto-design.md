# Módulos: Diagnóstico y Producto — diseño

Fecha: 25 de diciembre de 2026. Estado: **aprobado y construido** en la
rama `modulos`, los cinco bloques seguidos. §6 dice qué quedó distinto.

La aplicación pasa a tener dos módulos dentro de cada zona. **Diagnóstico** es
todo lo que ya existe y no cambia de contenido. **Producto** es nuevo y recoge
las matrices de los once libros de Excel entregados el 25 de diciembre.

## 1. Decisiones del usuario

- Una ficha PDF por módulo.
- Los dos módulos son **pestañas de la misma página de zona**, cada una con su
  progreso y su validación. Producto no espera a que Diagnóstico termine.
- MIER-T, Emprendimientos, Food e Indicadores admiten **varias evaluaciones por
  zona**, cada una con su nombre. Las demás, una por zona.
- MIER-T se puntúa con **5 = Muy alto**: el Excel trae la escala al revés que su
  propia tabla de resultados.
- Se empieza por las seis matrices de escala 1 a 3.

Supuestos, a confirmar con el diseño: zonas, usuarios y papeles son los mismos
en los dos módulos; en Producto también rellena el equipo y valida solo el jefe.

## 2. Qué hay en los once libros

| Libro | Qué es | Destino |
|---|---|---|
| Autenticidad | 3 hojas: autenticidad (8), satisfacción (13), lealtad (6) | Producto, rama 1 |
| Experiencias Ikim | 24 criterios, 7 categorías | Producto, rama 1 |
| Gestión pública del turismo | 24 criterios, 5 categorías | Producto, rama 1 |
| Economía social y solidaria | 2 hojas: 22 y 23 criterios | Producto, rama 1 |
| Emprendimientos sostenibles | 6 hojas, 68 criterios (la 7.ª las consolida) | Producto, rama 2 |
| Food sostenible | 4 hojas: 19, 16, 12 y 8 criterios | Producto, rama 2 |
| Análisis de la Oferta | MIER-T, 38 subcriterios | Producto, rama 3 |
| Indicadores de sostenibilidad | 2 fases: 13 y 42 preguntas, escala 1 a 5 | Producto, rama 3 |
| Análisis de Mercado | BCG, Competitividad, Ansoff, Porter, Ciclo de vida | Producto, rama 4 |
| Análisis de la Demanda | Oportunidades, propuesta de valor, segmentos, perfil, arquetipo, recorrido del cliente, pronóstico | Producto, rama 5 |
| Potencialidad turística | **La misma que ya está en Diagnóstico**; solo cambian respuestas | No se duplica |

Las dos hojas de Concentración que vienen en Análisis de la Oferta también son
las de Diagnóstico; solo añaden provincia y región. No se duplican.

Cada rama lleva su propio plan, su revisión y su fusión. Las ramas 2 a 5 tendrán
su diseño corto cuando les toque.

## 3. Rama 1: separar los módulos y primeras cuatro matrices

### 3.1 El registro

`Registro::GRUPOS` gana la clave `modulo`. El módulo de una matriz es el de su
grupo: no se declara dos veces. `Registro::MODULOS` lleva nombre y ruta de cada
módulo, y `matrices()` acepta el módulo.

Grupos de Producto en esta rama: **Experiencia del visitante** (Autenticidad,
satisfacción y lealtad; Experiencia turística) y **Gestión y sostenibilidad**
(Gestión pública; Economía social y solidaria).

### 3.2 Pantallas

- **Zona:** pestañas «Diagnóstico» y «Producto», cada una con su recuento.
  Diagnóstico conserva su dirección (`/operativo/zona/{id}`); Producto usa
  `/operativo/zona/{id}/producto`. Son enlaces, no JavaScript.
- **Migas y «volver»:** una matriz de Producto vuelve a la pestaña Producto.
- **Dashboard y panel del admin:** el progreso de cada zona se da por módulo.
  Los porcentajes de Diagnóstico no cambian. «Lo siguiente» recorre primero
  Diagnóstico y luego Producto.
- **Portada:** separa las diez matrices de Diagnóstico de las de Producto.
- **Ficha:** `/ficha.pdf` sigue siendo la de Diagnóstico y no cambia;
  `/producto/ficha.pdf` es la nueva, con resumen y una sección por matriz validada.

### 3.3 Las matrices de escala 1 a 3

Todas son iguales: criterios de 1 a 3 (poco satisfactorio, neutral,
satisfactorio) agrupados en categorías con peso. Media de la categoría,
porcentaje de cumplimiento (media / 3) y total ponderado de cada hoja.

- **Definiciones** en `app/Matrices/Producto/`, una clase por matriz: partes,
  categorías, pesos, códigos y texto de cada criterio.
- **Una sola tabla nueva**, `evaluaciones_producto`: zona, matriz, respuestas en
  JSON, observaciones, acciones de mejora, estado, usuario. Única por zona y
  matriz. No se crea una columna por criterio: son 243 entre las seis.
- **Los resultados no se guardan**: se calculan de las respuestas, así que no
  pueden quedarse atrás.
- **Un solo controlador y un solo formulario** para todas, con las piezas que ya
  existen (píldoras, barra lateral, cabecera, pestañas, aviso de cambios).
- Mismas reglas que hoy: borrador parcial, todo respondido para validar, solo
  valida el jefe, se puede reabrir, no se pierde lo escrito al rechazarse.

**Lectura del resultado.** Estos Excel no dicen qué porcentaje es bueno o malo.
Se propone usar los cortes de Percepción: desde 70 % alto, desde 40 % medio,
por debajo bajo. En los libros con varias hojas se da **un resultado por hoja**;
no se inventa una nota conjunta que el instrumento no define.

### 3.4 Errores de los Excel que no se copian

| Dónde | Error | Qué se hace |
|---|---|---|
| Gestión pública | N4 lee la respuesta de N3 | Cada criterio lee la suya |
| Economía social | Código T1 repetido | El segundo pasa a T5 |
| Economía social | I1 (Innovación) repite el texto de F1 (Educación) | Se conserva; **preguntar el texto correcto** |
| Food | CT3 copia la respuesta de CT2 | Cada criterio lee la suya |
| Emprendimientos | Un peso vale 3,05 (los otros son 0,4 y 0,3) | 0,30, para sumar 100 % |
| Emprendimientos | Categoría de Comunidades con el nombre de otra | «Compartir los beneficios con los propietarios tradicionales» |
| MIER-T | Infraestructura no suma «De apoyo» | Se suman las tres |
| Pronóstico | El índice de 2020 usa los datos de 2021 | Cada año usa los suyos |
| Ciclo de vida | «Declive» no tiene lectura | «Destino en declive», tono bajo; **confirmar con quien hizo la matriz** |
| Porter | «Sin información» no puntúa: la fórmula espera «Sin evidencia» | Se usa «Sin evidencia», que vale 0; **confirmar** |

## 4. Pruebas

- Los cálculos se comprueban contra los valores que trae cada Excel (salvo donde
  se corrige un error, con el valor corregido a mano).
- Diagnóstico no cambia: mismos recuentos, mismos veredictos y misma ficha con
  Producto vacío, a medias y completo.
- El equipo no puede validar en Producto y nadie entra en zonas ajenas.
- El número de consultas del dashboard sigue siendo fijo, no por zona.
- Todas las matrices del registro siguen pasando los tests que lo recorren.
- Comprobación en navegador a 375 y 1280 px.

## 5. Fuera de esta rama

Las otras matrices; encuestas a visitantes con varias respuestas por persona;
copiar resultados de Diagnóstico a Producto.

## 6. Lo que quedó distinto de este diseño

**El catálogo va aparte.** Producto no entra en `Registro`: tiene
`App\Matrices\Producto\Catalogo`. El Registro describe matrices con modelo,
tabla, rutas y recuento propios; las de Producto comparten las cuatro cosas, y
meterlas allí obligaba a cada código que recorre el Registro a distinguirlas.
`Registro::MODULOS` solo nombra los dos módulos y su página.

**Instrumentos.** Todo pasa por `Instrumento` (limpiar, reglas, avance,
resultado). Hay dos familias:

- `Escala`: criterios puntuados, con los textos en `definiciones/{clave}.php`.
  Subclases según cómo se lee el total: `Cumplimiento`, `IndicadoresSostenibilidad`,
  `Rango` (MIER-T, Competitividad), `Porter`, `CicloVida`, `Recorrido`.
- `Formulario`: secciones de campos sueltos, filas que se añaden y se quitan, o
  una rejilla de números. Subclases: `Bcg`, `Ansoff`, `Oportunidades`,
  `Segmentacion`, `PerfilSegmento`, `Arquetipo`, `PropuestaValor`, `Pronostico`.

**La tabla** es única por zona, matriz y **nombre**: vacío en las que admiten una
sola evaluación, porque dos `null` no chocan en un índice único.

**Son veinte matrices**, en cinco grupos: experiencia del visitante, gestión y
sostenibilidad, oferta turística, análisis de mercado y análisis de la demanda.

**Decisiones de Mercado y Demanda:**

- Porter y Ciclo de vida se pintan en un color neutro: puntuar alto no es mejor.
- En Ciclo de vida gana la etapa con la media más alta; en un empate, la primera,
  como hace la fórmula, y se dice que hay empate.
- Los cortes de Competitividad son los de la fórmula, no los de su tabla, que
  deja huecos entre rangos.
- MIER-T, Competitividad y Porter clasifican con los dos decimales que se
  enseñan, como las de Diagnóstico: 4,099 se ve como 4.10 y cae en el rango de
  4.10, aunque la fórmula del Excel no redondee.
- Indicadores: el Excel pide «igual o superar» el 50 % en la fase uno y «superar»
  en la dos. Se usa «igual o superar» en las dos; **confirmar**.
- BCG, Ansoff y las de Demanda no tienen un resultado bueno o malo: su lectura es
  neutra.
- El Pronóstico admite meses a cero; sin ocupación el primer año no hay tasa, y
  se dice.
- Una matriz con varias evaluaciones cuenta como validada cuando lo están todas.

**El siguiente paso** del dashboard propone Producto cuando no queda nada
pendiente de Diagnóstico en ninguna zona; «sigue por aquí» sí mira los dos.
