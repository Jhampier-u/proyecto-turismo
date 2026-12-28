<?php

namespace App\Servicios;

use Illuminate\Http\Response;
use RuntimeException;
use ZipArchive;

/**
 * Un libro .xlsx con lo justo: textos, números y color de lectura.
 *
 * Es propio porque las librerías piden un PHP más nuevo o la extensión GD, que
 * no está en local. Un .xlsx es un zip con XML dentro.
 *
 * Una celda es un texto, un número, null o [valor, estilo].
 */
final class Excel
{
    /** El orden es el índice de cada estilo en styles.xml. */
    private const ESTILOS = ['texto', 'titulo', 'cabecera', 'fuerte', 'bueno', 'medio', 'bajo', 'neutro',
        'n0', 'n1', 'n2', 'n3', 'n4', 'p0', 'p1', 'p2'];

    private const ESPACIO = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const RELACIONES = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @var array<string, list<list<mixed>>> nombre => filas */
    private array $hojas = [];

    /** @param list<list<mixed>> $filas */
    public function hoja(string $nombre, array $filas): void
    {
        $this->hojas[$this->nombreLibre($nombre)] = $filas;
    }

    /**
     * Un texto de la ficha como celda: si es una cifra, el número con los
     * decimales que se enseñan, para que en Excel se pueda sumar.
     */
    public static function dato(string $texto): string|array
    {
        $limpio = str_replace("\u{00A0}", '', trim($texto));

        // Un cero delante es un código o un teléfono, no una cantidad.
        if (! preg_match('/^-?(?:0|[1-9]\d{0,14})(?:\.(\d{1,6}))?( %)?$/', $limpio, $partes)) {
            return $texto;
        }

        $decimales = strlen($partes[1] ?? '');

        return isset($partes[2])
            ? [round((float) $limpio / 100, $decimales + 2), 'p' . min(2, $decimales)]
            : [(float) $limpio, 'n' . min(4, $decimales)];
    }

    public function descargar(string $archivo): Response
    {
        return response($this->contenido(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$archivo}\"",
        ]);
    }

    public function contenido(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');

        try {
            $zip = new ZipArchive;
            if ($zip->open($ruta, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el Excel.');
            }

            foreach ($this->partes() as $nombre => $xml) {
                $zip->addFromString($nombre, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . $xml);
            }

            $zip->close();

            return file_get_contents($ruta);
        } finally {
            @unlink($ruta);
        }
    }

    /** Excel no abre un libro con nombres repetidos, de más de 31 letras o con estos signos. */
    private function nombreLibre(string $nombre): string
    {
        $base   = trim(preg_replace('/[\[\]:*?\/\\\\\'\x00-\x1F]+/u', ' ', $nombre)) ?: 'Hoja';
        $usados = array_map('mb_strtolower', array_map('strval', array_keys($this->hojas)));
        $libre  = trim(mb_substr($base, 0, 31));

        for ($n = 2; in_array(mb_strtolower($libre), $usados, true); $n++) {
            $libre = trim(mb_substr($base, 0, 30 - strlen((string) $n))) . " {$n}";
        }

        return $libre;
    }

    /** @return array<string, string> ruta dentro del zip => XML */
    private function partes(): array
    {
        $tipos = $lista = $enlaces = '';
        $partes = [];

        $i = 0;
        foreach ($this->hojas as $nombre => $filas) {
            $i++;
            $tipos   .= "<Override PartName=\"/xl/worksheets/sheet{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $lista   .= '<sheet name="' . self::xml((string) $nombre) . "\" sheetId=\"{$i}\" r:id=\"rId{$i}\"/>";
            $enlaces .= "<Relationship Id=\"rId{$i}\" Type=\"" . self::RELACIONES . "/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>";
            $partes["xl/worksheets/sheet{$i}.xml"] = self::xmlHoja($filas);
        }
        $estilos = $i + 1;

        return [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $tipos . '</Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . self::RELACIONES . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="' . self::ESPACIO . '" xmlns:r="' . self::RELACIONES . "\"><sheets>{$lista}</sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $enlaces
                . "<Relationship Id=\"rId{$estilos}\" Type=\"" . self::RELACIONES . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => self::xmlEstilos(),
        ] + $partes;
    }

    private static function xmlHoja(array $filas): string
    {
        $cuerpo = '';
        $anchos = [];

        foreach (array_values($filas) as $f => $fila) {
            $celdas = '';
            foreach (array_values($fila) as $c => $celda) {
                [$valor, $estilo] = is_array($celda) ? $celda : [$celda, 'texto'];
                if ($valor === null || $valor === '') {
                    continue;
                }

                $ref     = self::columna($c) . ($f + 1);
                $s       = array_search($estilo, self::ESTILOS, true);
                $celdas .= is_string($valor)
                    ? "<c r=\"{$ref}\" s=\"{$s}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . self::xml(mb_substr($valor, 0, 32000)) . '</t></is></c>'
                    : "<c r=\"{$ref}\" s=\"{$s}\"><v>" . json_encode($valor) . '</v></c>';

                // Un título se sale de su columna sin molestar: no la ensancha.
                if ($estilo !== 'titulo') {
                    $anchos[$c] = max($anchos[$c] ?? 12, min(60, max(array_map('mb_strlen', explode("\n", (string) $valor))) + 2));
                }
            }
            $cuerpo .= '<row r="' . ($f + 1) . "\">{$celdas}</row>";
        }

        $columnas = '';
        ksort($anchos);
        foreach ($anchos as $c => $ancho) {
            $n = $c + 1;
            $columnas .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$ancho}\" customWidth=\"1\"/>";
        }

        // Al imprimir, apaisada y sin partir las columnas entre páginas.
        return '<worksheet xmlns="' . self::ESPACIO . '"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' . ($columnas === '' ? '' : "<cols>{$columnas}</cols>") . "<sheetData>{$cuerpo}</sheetData><pageSetup paperSize=\"9\" orientation=\"landscape\" fitToHeight=\"0\"/></worksheet>";
    }

    private static function xmlEstilos(): string
    {
        $relleno = fn (string $color) => "<fill><patternFill patternType=\"solid\"><fgColor rgb=\"FF{$color}\"/></patternFill></fill>";
        $celda   = fn (int $formato, int $letra, int $fondo, bool $ajusta = true) => "<xf numFmtId=\"{$formato}\" fontId=\"{$letra}\" fillId=\"{$fondo}\" borderId=\"0\" xfId=\"0\" applyNumberFormat=\"1\" applyFont=\"1\" applyFill=\"1\" applyAlignment=\"1\"><alignment vertical=\"top\"" . ($ajusta ? ' wrapText="1"' : '') . '/></xf>';

        // En el orden de ESTILOS. Los dos primeros rellenos los reserva Excel.
        $celdas = $celda(0, 0, 0) . $celda(0, 1, 0, false) . $celda(0, 2, 2) . $celda(0, 2, 0)
            . $celda(0, 0, 3) . $celda(0, 0, 4) . $celda(0, 0, 5) . $celda(0, 0, 2)
            . $celda(1, 0, 0) . $celda(164, 0, 0) . $celda(2, 0, 0) . $celda(165, 0, 0) . $celda(166, 0, 0)
            . $celda(9, 0, 0) . $celda(167, 0, 0) . $celda(10, 0, 0);

        return '<styleSheet xmlns="' . self::ESPACIO . '">'
            . '<numFmts count="4"><numFmt numFmtId="164" formatCode="0.0"/><numFmt numFmtId="165" formatCode="0.000"/><numFmt numFmtId="166" formatCode="0.0000"/><numFmt numFmtId="167" formatCode="0.0%"/></numFmts>'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . $relleno('F3F4F6') . $relleno('DCFCE7') . $relleno('FEF3C7') . $relleno('FEE2E2') . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count(self::ESTILOS) . "\">{$celdas}</cellXfs><cellStyles count=\"1\"><cellStyle name=\"Normal\" xfId=\"0\" builtinId=\"0\"/></cellStyles></styleSheet>";
    }

    private static function columna(int $indice): string
    {
        $letras = '';
        for ($n = $indice + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + ($n - 1) % 26) . $letras;
        }

        return $letras;
    }

    /** Un carácter de control pegado en un texto dejaría el archivo entero sin abrir. */
    private static function xml(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", mb_scrub($texto, 'UTF-8'));
        $texto = preg_replace('/[^\x{9}\x{A}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);

        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
