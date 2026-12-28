# Comparar zonas, Excel y listas de gestión

Segunda parte del bloque 4. Rama: `comparar-y-excel`.

## Decisiones

- **Solo lo validado**, como en las fichas PDF. Una cifra en borrador puede cambiar.
- **Nada se calcula de nuevo:** se reutilizan `Veredictos`, `EstadoProducto`, `FichaZona` y `FichaProducto`.
- **Excel sin librería:** OpenSpout pide PHP 8.3 y PhpSpreadsheet pide GD, que no está en local.
  Un `.xlsx` es un zip con XML y `ext-zip` está en local y en producción.
- **El mapa queda fuera:** no se guardan coordenadas.

## Tareas

### 1. Comparar zonas (`GET /comparar`)

- `App\Servicios\Comparacion::de($zonas, $usuario)`: filas por matriz, una columna por zona, en
  Diagnóstico y Producto. Lo que ninguna zona tiene validado va en una frase, no en filas vacías.
- Barras en vocación, paisaje, percepción e irritación, sacadas de la misma cifra que enseña la
  tabla: el gráfico no puede decir otra cosa.
- Entre 2 y 6 zonas, elegidas en la dirección (`?zonas[]=`). Sin elegir, las que tienen más
  matrices validadas. Cada persona ve solo las suyas; el superadmin no entra.

### 2. Excel

- `App\Servicios\Excel`: hojas, textos, números con su formato y colores de lectura.
- `ExcelZona`: hoja Resumen, una hoja por matriz validada y el inventario.
- La comparación también se descarga (`/comparar.xlsx`).

### 3. Lugares, Usuarios y Zonas

- `<x-filtros>` común. Resumen arriba, con cada cifra enlazada a su filtro.
- Lugares: provincia y sin zonas. Usuarios: rol y sin zona. Zonas: búsqueda, lugar, jefe y avance.
- Estado vacío con el siguiente paso, distinto de «la búsqueda no encontró nada».
- `whereLike`: con `like`, PostgreSQL distingue mayúsculas. Un filtro que no es texto se ignora.

### 4. Cierre

Tests, sabotajes, Excel abierto con otro programa, recorrido en navegador a 375, 768 y 1280 px.
