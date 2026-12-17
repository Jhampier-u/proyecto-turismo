# Auditoría de pantallas y funcionamiento — diciembre 2026

Revisión completa de la aplicación desde el navegador, con los tres roles
(admin, jefe de zona y equipo), en escritorio (1440 px) y en móvil (375 px).
Se usó una base de datos aparte, creada desde cero con `migrate --seed`. En
ella se llenaron y validaron las diez matrices y el inventario de la zona de
prueba, para ver todas las pantallas de resultados con datos reales.

Los hallazgos van de más grave a menos grave. Cada uno dice **dónde** está,
**qué pasa** y **qué proponemos**.

---

## 1. Errores (algo no funciona)

### 1.1 Tres direcciones del admin dan error 500
`admin/zonas/{id}`, `admin/users/{id}` y `admin/lugares/{id}` responden con un
error del servidor (*Call to undefined method …::show()*). El problema está en
`routes/web.php:46-48`: `Route::resource(...)` registra la ruta `show`, pero los
tres controladores no tienen ese método. Nadie llega a esas direcciones desde
un botón, pero sí escribiéndolas a mano o desde un enlace viejo.
**Propuesta:** añadir `->except('show')` a las tres líneas y un test que lo
compruebe. Es un arreglo de una línea por ruta.

### 1.2 Cualquier usuario puede borrar su propia cuenta desde «Perfil»
La sección *Delete Account* del perfil (`ProfileController::destroy`) deja que
cualquiera borre su cuenta, admin incluido. `UserController::destroy` sí impide
que el admin se borre a sí mismo, pero el perfil se salta esa protección. Dos
casos concretos:
- el **último admin** puede dejar el sistema sin nadie que lo administre;
- un **jefe de zona** puede borrarse y dejar su zona sin nadie que valide.

**Propuesta:** quitar la sección del perfil, porque las cuentas ya las gestiona
el admin. Si se quiere conservar, bloquearla para el admin y para los jefes con
zonas asignadas.

### 1.3 Borrar una zona se lleva todo su trabajo con una confirmación mínima
`admin/zonas/index.blade.php:77` y `:141` solo preguntan «¿Eliminar esta
zona?». La base de datos borra en cascada las diez matrices, el inventario y
sus fotos, sin vuelta atrás.
**Propuesta:** que la confirmación diga lo que se pierde, por ejemplo «Se
borrarán 10 matrices validadas y 1 recurso del inventario». Mejor aún, pedir
que se escriba el nombre de la zona para confirmar, o archivar la zona en lugar
de borrarla.

### 1.4 Valoración territorial: la barra lateral nombra mal un bloque
En el formulario, la barra lateral muestra **«Recursos Turísticos (RTT)»**,
pero el bloque se llama **Contenido Territorial (CT)**. Viene de un texto puesto
a mano en `evaluacion_valoracion_territorial/form.blade.php:28`, seguramente
copiado del FIT.
**Propuesta:** cambiar la etiqueta por «Contenido Territorial (CT)».

---

## 2. Cosas que funcionan de forma extraña o incoherente

| # | Dónde | Qué pasa | Propuesta |
|---|---|---|---|
| 2.1 | Login, recuperar contraseña, Perfil, menú de usuario | Todo está **en inglés** y con el aspecto por defecto de Breeze: «Log in», «Remember me», «Profile», «Log Out», «Delete Account». El error de acceso también sale en inglés. Además, la pantalla de login no muestra el nombre de la aplicación. | Crear `lang/es.json` con esas frases y `lang/es/auth.php`. Rediseñar el login con la identidad de la app. Es la primera pantalla que ve todo el mundo. |
| 2.2 | Página 403 | Muestra la pantalla mínima de Laravel, con el título «Forbidden» y sin enlace para volver. | Crear `resources/views/errors/403.blade.php`, `404` y `500` con el diseño de la app y un botón «Volver a mis zonas». |
| 2.3 | Resultado VTT | El mismo número sale con tres formatos distintos: **1.7850** en el medidor, **1.785000** en grande y 6 decimales en la tabla. Además, el FIT vale **1.98** en su propia pantalla y **1.975000** en la del VTT. | Usar 2 decimales en todo el sistema (como el FIT) y, si acaso, 4 en las tablas de detalle. |
| 2.4 | Rangos del VTT | La leyenda dice «0–1 / 1.1–2 / 2.1–3». Con esos rangos, un valor como 1.05 o 2.05 no cae en ninguna franja (el código sí lo clasifica). | Escribir los rangos sin huecos: «menos de 1.1 / de 1.1 a menos de 2.1 / 2.1 o más». |
| 2.5 | Plano de Valoración territorial | La leyenda dice «CT > 1 · UC > 1», pero el código usa ≥ 1. Una zona con CT = 1.00 y UC = 1.00 sale «a Priorizar», aunque la leyenda no lo dice. | Escribir «≥ 1» en la leyenda. |
| 2.6 | Botón de validar | En casi todas las matrices se llama «Validar y Finalizar». En Potencialidad se llama «Confirmar evaluación», y en Involucrados y Frecuentación «Validar y Cerrar la Lista». | Usar un solo nombre, «Validar», con el mismo color y en el mismo sitio. |
| 2.7 | Títulos de cabecera | Cada pantalla usa un patrón distinto: «Ponderación Variable (FIT) - Zona…», «Resultados — Paisaje: Zona…», «Resultados Matriz de Percepción — Zona…», «Reporte Final de Vocación Turística — …». | Usar un solo patrón: «Matriz · Formulario/Resultados», con la zona en el subtítulo, como ya hace Potencialidad. |
| 2.8 | Formularios de escala | FIT, Paisaje, Percepción y Valoración usan botones de colores. Irritación e Involucrados usan desplegables «— sin responder —», más lentos de llenar y sin la franja de leyenda. | Usar en Irritación (0–10) una fila de 11 botones o un deslizador. En Involucrados, botones 0–3 como en el FIT. |
| 2.9 | Mensaje de validación | Percepción, Irritación y Concentración muestran el aviso «VALIDADA correctamente…» dentro de la página de resultados. Potencialidad lo deja en el formulario («✅ Evaluación CONFIRMADA. FN: 1.03…»). | Que todas lleven a Resultados con el mismo aviso. |
| 2.10 | Pluralización | «1 jefes de zona», «1 lugares en el catálogo», «1 miembros». | Usar `trans_choice` o un pequeño helper. |
| 2.11 | Admin: rol del usuario | El desplegable muestra los códigos internos: `admin`, `jefe_zona`, `equipo`. | Mostrar «Administrador», «Jefe de zona» y «Equipo de campo». |
| 2.12 | Admin: propia fila | En la lista de usuarios, el admin ve «Eliminar» en su propia fila. El servidor lo rechaza, pero el botón no debería estar. | Ocultar el botón en la fila propia. |
| 2.13 | Navegación del admin | Dentro de una zona, la barra superior no marca «Zonas» como activa. | Marcar «Zonas» también en las rutas `operativo.*`. |
| 2.14 | Concentración | Erratas en etiquetas del instrumento: «civíl», «Bósques», «Lacústres» (`app/Matrices/Concentracion.php:38, 84, 102`). | Corregirlas: «civil», «Bosques», «Lacustres». |
| 2.15 | Frecuentación | El campo DET no dice en qué unidad se mide. La ST se muestra como «1,500.0000» (coma de miles en inglés y 4 decimales). El ÍEFT (0.1100) no lleva interpretación. | Añadir la unidad y una ayuda bajo cada campo, mostrar los números en formato local (1.500) y añadir una frase o franja que diga qué significa el índice. |
| 2.16 | Documentación | `README.md` dice que el admin es «solo lectura», pero la aplicación le deja guardar borradores (es intencional, según el diseño de permisos de agosto). Los materiales de la feria (diapositivas 5 y 12, guion y documento de estudio §5.1) repiten el error: «Mira los resultados, pero no los cambia». | Corregir el README y esos tres documentos: el admin **sí** puede llenar borradores; solo el jefe valida. |
| 2.17 | Página pública `/` | Textos de plantilla genérica («organización líder», pasos «Investigación de mercado»), enlaces sociales vacíos (`href="#"`) y un teléfono (408 8000) distinto del que da el informe de pasantía (409 1000). Su estilo (degradado azul) no es el de la app. | Reescribir la portada con lo que hace la herramienta de verdad, quitar los enlaces vacíos y verificar los datos de contacto. |

---

## 3. Propuestas para hacerla más intuitiva

Ordenadas por lo que creemos que más aporta.

### 3.1 Que la página de la zona muestre los resultados, no solo el estado
Hoy, con las diez matrices validadas, la página de la zona solo dice
«Validada» diez veces. Para conocer el resultado de cada matriz hay que entrar
en ellas una por una.
**Propuesta:** junto a cada matriz, mostrar su veredicto en una etiqueta de
color, por ejemplo:
- Vocación · **1.79 Mediana**
- Potencialidad · **Endógeno, demanda limitada**
- Paisaje · **Neutro 2.71/5**
- Valoración · **Priorizar IV**
- Percepción · **68 % Moderada**
- Irritación · **Moderado / Moderado**

Así se ve la zona entera de un vistazo.

### 3.2 Una «ficha de la zona» imprimible o exportable a PDF
La aplicación no tiene ninguna forma de exportar ni imprimir; en las vistas no
aparece ni una sola vez «pdf», «print» ni «export». Y el producto final del
método es un **diagnóstico** que hay que entregar a alguien: un GAD, un tutor o
un informe.
**Propuesta:** una página «Ficha de la zona» con los veredictos de las diez
matrices, los gráficos principales y el inventario, con estilos de impresión
(`@media print`) para «Guardar como PDF» desde el navegador. Más adelante,
exportar las tablas a Excel.

### 3.3 Mostrar la descripción de cada nivel en el FIT y el FET
El formulario dice «Elige la descripción que coincide con el territorio, no el
número», pero en el FIT y el FET solo enseña «Nulo / Bajo / Medio / Alto».
Valoración territorial sí muestra la descripción de cada nivel (por ejemplo,
«El 50 % o menos del territorio cuenta con…»), y se entiende mucho mejor.
**Propuesta:** llevar las rúbricas del instrumento (las de Señalética 0–3,
etc.) a los botones del FIT, del FET, de Paisaje y de Percepción, como en
Valoración territorial.

### 3.4 Panel del admin con avance real
El panel del admin solo cuenta usuarios, lugares y zonas.
**Propuesta:** una tabla de zonas con su avance (x/10), lo último que se editó
y quién lo editó, y qué matrices están esperando la validación del jefe. Es lo
que el admin necesita para saber cómo va el trabajo.

### 3.5 Aviso de cambios sin guardar
Formularios largos como Potencialidad (156 campos) o Concentración (113) se
pueden abandonar sin guardar sin ningún aviso.
**Propuesta:** un aviso `beforeunload` cuando hay cambios sin guardar. También
se podría guardar el borrador solo cada cierto tiempo.

### 3.6 Tablas de resultados en el móvil
En el móvil, la tabla de valoración del FIT queda cortada: la columna
VALORACIÓN no se ve sin desplazar la pantalla de lado, y nada indica que se
pueda. El resto de pantallas se adapta bien.
**Propuesta:** en pantallas estrechas, convertir esas tablas en tarjetas, o al
menos añadir una sombra o pista de «desliza →».

### 3.7 Tarjetas de zona sin imagen
Cuando la zona no tiene foto, la tarjeta muestra un bloque grande con «ZO»
(las dos primeras letras de «Zona»). Ocupa espacio y no informa de nada.
**Propuesta:** usar las iniciales de la parte distintiva del nombre («EC» para
«El Cajas») o, mejor, aprovechar ese espacio para el avance y el veredicto del
VTT.

### 3.8 Ayudas en los conceptos difíciles
Varios términos (DET, Sia, Pi, ICT, normalizado, Mitchell) aparecen sin
explicación junto al campo. Involucrados y Concentración ya tienen buenos
textos de ayuda; el resto no.
**Propuesta:** un icono «?» con una explicación de dos líneas en cada concepto,
reutilizando el glosario del documento de estudio.

### 3.9 Confirmaciones con el diseño de la app
Validar y borrar usan `confirm()` del navegador, que se ve distinto en cada
navegador y no deja explicar las consecuencias.
**Propuesta:** un modal propio (ya hay Alpine) que diga qué cambia, por ejemplo
«El equipo ya no podrá editar esta matriz».

---

## 4. Lo que funciona bien (para no tocarlo)

- El **flujo borrador → validado** es claro: la franja de estado, «solo
  lectura» para el equipo una vez validado, y el aviso al jefe de que guardar
  devuelve la matriz a borrador.
- La **barra lateral de progreso** de cada formulario (n de N y bloques
  marcados con ✓) es muy útil en las matrices largas.
- Los **interruptores de Potencialidad** («Todos / Ninguno» por grupo) resuelven
  bien que no todas las zonas tengan litoral o volcanes.
- Los **mensajes de validación** de los formularios están en español y son
  claros («El campo Nombre del actor es obligatorio.»).
- Las **explicaciones** de Involucrados (por qué cambian los normalizados) y de
  Concentración («Pi baja cuando…») son un buen modelo para el resto.
- El **403** funciona: el equipo no entra al admin. Solo falta darle diseño
  (ver 2.2).
- En el **móvil**, la página de la zona y los formularios se adaptan bien.

---

## 5. Orden sugerido para arreglar

1. **Rama corta de errores:** 1.1, 1.2, 1.4, 2.14 y la confirmación de 1.3, con
   sus tests. Es poco trabajo y quita los fallos reales.
2. **Español en todo:** 2.1, 2.2, 2.10 y 2.11 (`lang/es.json`, login y perfil
   rediseñados, páginas de error).
3. **Coherencia:** 2.3 a 2.9 (formatos de número, nombres de botones, títulos,
   controles de escala).
4. **Valor nuevo:** 3.1 (veredictos en la zona) y 3.2 (ficha imprimible), que
   son lo que más se notaría en una demostración.
5. **Pulido:** 3.3 a 3.9, 2.15 y 2.17.

Aparte, y cuanto antes: corregir los materiales de la feria y el README (2.16).
