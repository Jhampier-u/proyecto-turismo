{{-- CSS en línea y tablas: dompdf no admite flex ni grid.
     La familia hay que declararla: sin ella dompdf toma «serif» (Times, sin
     «—» ni «·»), y su defaultFont no lo evita. La comparten las
     fichas de los dos módulos; TipografiaUnicaTest admite font-family solo
     aquí y solo con DejaVu Sans: el PDF no pasa por el navegador ni puede usar Inter. --}}
<style>
    @page { margin: 22mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #111827; }
    h1 { font-size: 18pt; margin: 0 0 4pt; }
    h2 { font-size: 13pt; margin: 16pt 0 6pt; border-bottom: 1px solid #d1d5db; padding-bottom: 3pt; }
    .sub { color: #6b7280; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
    th, td { border: 1px solid #d1d5db; padding: 4pt 6pt; text-align: left; vertical-align: top; }
    th { background: #f3f4f6; font-size: 9pt; }
    .tono { padding: 1pt 6pt; border-radius: 8pt; font-weight: bold; }
    .bueno { background: #dcfce7; color: #166534; }
    .medio { background: #fef3c7; color: #92400e; }
    .bajo  { background: #fee2e2; color: #991b1b; }
    .neutro{ background: #f3f4f6; color: #374151; }
    .salto { page-break-before: always; }
    .grafico { margin-top: 6pt; }
    /* Cada sección entera en una página si cabe; si no (una tabla larga), se
       parte la tabla, nunca una fila, y <thead> repite las columnas. */
    .seccion { page-break-inside: avoid; }
    h2 { page-break-after: avoid; }
    tr { page-break-inside: avoid; }
    .num { white-space: nowrap; }
    table.sinborde { margin-top: 0; }
    table.sinborde td { border: none; padding: 2pt 4pt; vertical-align: middle; }
    .muestra { display: inline-block; width: 9pt; height: 9pt; border: 1px solid #9ca3af; margin-right: 3pt; }
    .leyenda td { font-size: 8.5pt; }
</style>
