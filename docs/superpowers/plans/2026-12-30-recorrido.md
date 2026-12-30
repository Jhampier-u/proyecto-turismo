# Arreglos del recorrido

Hallazgos de recorrer la aplicación como un municipio nuevo, y cómo se resolvió cada uno.

| # | Qué pasaba | Arreglo |
|---|---|---|
| 1 | Dos personas con la misma matriz: guardar borraba lo de la otra | `SinPisar` + `<x-partida>` en los formularios de matrices, actores, sitios, superficie e inventario |
| 2 | Se rechazaban las fotos de más de 2 MB, después de subirlas | `<x-campo-fotos>` las reduce antes; el servidor admite 10 MB y dice qué foto falla |
| 3 | «Nueva zona» sin lugares no tenía salida | Lleva a crear el lugar y vuelve a la zona |
| 4 | «Gestión Turística» en correos y acceso | `APP_NAME` es UDAExplore |
| 5 | Panel vacío con «Todo al día» | «Primeros pasos» |
| 6 | Sin zonas decía «Todas tienen jefe» | «Todavía no hay zonas» |
| 7 | Diez peticiones, diez correos | `Avisos::dar(agrupar: true)` |
| 8 | Al jefe se le decía que el jefe debía validar | «Ya puedes validarlo» |
| 9 | Tras validar había que volver a buscar | «Siguiente: …» en el aviso |
| 10 | Al pasarse del cupo se desmarcaba a quien tiene certificado | Se le añade siempre a la lista |
| 11 | Un curso en línea aceptaba cualquier texto como enlace | Exige http o https |
| 12 | El mismo actor dos veces | Nombre único por zona, también en sitios |

## Reglas de la fusión

Por campo, con lo que se abrió (A), lo guardado (G) y lo enviado (E): si G = A o G = E, vale E; si E = A,
vale G y se avisa; si los tres difieren, se pregunta. Una tabla de filas cuenta como una sola respuesta.
Quien valida vuelve al formulario también cuando solo se sumó algo: responde de todo lo que confirma.
