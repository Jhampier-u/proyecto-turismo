# Estilo ordenado: diseño aprobado

Pedido: «Que se vea más bonito y organizado», para Producto y para toda la aplicación.
Elegida la opción A (preguntas en filas) sobre la B (en bloques).

1. **Una sola cabecera.** Migas, título, zona, estado y pestañas van en la
   cabecera blanca. Antes había cinco franjas antes de la primera pregunta.
2. **Formularios en filas.** Pregunta a la izquierda y respuestas a la derecha, en
   columnas de ancho fijo. El color solo aparece en la respuesta elegida; el nombre
   del nivel está siempre escrito. Con cinco o seis niveles, o etiquetas largas, las
   respuestas van debajo, a todo el ancho.
3. **Sin cajas dentro de cajas.** Una tarjeta por categoría (`<x-seccion-formulario>`),
   numerada, sin fondo gris ni franja lateral de color decorativo.
4. **Página de zona.** Los resultados pendientes en una línea; la lista de matrices más
   baja y con el estado en su insignia.
5. **Resultados, listas y paneles.** Mismos títulos, tablas y espacios.

No cambian preguntas, cálculos, permisos, rutas, color principal ni tipografía.

## Ajustes pedidos al verlo

6. **Negrita solo en títulos.** También en cabeceras de tabla, totales, cifras grandes y
   botones. Preguntas, respuestas y etiquetas van en peso normal, y los títulos llevan
   más aire alrededor.
7. **Fuera lo que estorba.** Sin fuentes bibliográficas, pesos ni siglas en los
   formularios, y sin avisos que repiten lo que ya dice la insignia de estado. Siguen en
   el código de cada matriz, y los pesos, en Resultados.
8. **Definiciones plegadas.** Una frase corta se ve bajo la pregunta; por encima de 190
   letras va en «Qué significa». Si el texto es la propia pregunta, solo se pliega la
   explicación que la sigue («Más detalle»).
9. **Aprovechar el ancho.** Tablas y gráficas lado a lado desde 1280 px, listas cortas en
   columnas, y una sola columna en el móvil. 
10. **«Volver», siempre.** Toda pantalla menos las dos de inicio lleva arriba un botón
    «← Volver» (`<x-volver>`; en las de zona lo ponen las migas). Sube a la pantalla de
    la que cuelga, no a la última visitada: tras guardar, el historial llevaría al mismo
    formulario.
11. **Criterios de dos en dos.** Desde 1280 px, la pregunta arriba y las respuestas debajo,
    dos por fila (`<x-seccion-formulario columnas>`). Si las etiquetas no caben en media
    página (Competitividad, Recorrido del cliente), el criterio ocupa todo el ancho.
12. **Validar, solo completa.** «Validar» con huecos no pregunta: dice cuántas respuestas
    faltan y lleva a la primera (`resources/js/faltantes.js`). El servidor lo comprueba igual.
