<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class PerfilSegmento extends Formulario
{
    public function tamano(): string
    {
        return 'Hasta 6 segmentos';
    }

    public function secciones(): array
    {
        $campos = ['nombre' => ['etiqueta' => 'Nombre del segmento', 'tipo' => 'texto']];

        foreach (Segmentacion::DESCRIPTORES as $clave => [$nombre, $definicion]) {
            $campos[$clave] = ['etiqueta' => $nombre, 'tipo' => 'parrafo', 'opcional' => true, 'ayuda' => $definicion];
        }

        return ['segmentos' => [
            'tipo'   => 'tabla',
            'titulo' => 'Segmentos resultantes',
            'ayuda'  => 'Explica solo los descriptores que distinguen a cada segmento; los demás se pueden dejar en blanco.',
            'fila'   => 'Segmento',
            'maximo' => 6,
            'campos' => $campos,
        ]];
    }

    protected function calcular(array $respuestas): array
    {
        $campos = array_slice($this->secciones()['segmentos']['campos'], 1, null, true);

        return array_map(function (array $segmento) use ($campos) {
            $filas = $this->tablaDeTexto($campos, $segmento);
            $n     = count($filas);

            return new Bloque(
                titulo:    $segmento['nombre'],
                veredicto: new Veredicto($n . ($n === 1 ? ' descriptor' : ' descriptores'), null, 'neutro'),
                columnas:  $filas ? ['Descriptor', 'Explicación'] : [],
                filas:     $filas,
            );
        }, $respuestas['segmentos']);
    }

    public function resultado(array $respuestas): ?Resultado
    {
        if (! $this->completa($respuestas)) {
            return null;
        }

        $n = count($respuestas['segmentos']);

        return new Resultado(
            $this->calcular($respuestas),
            new Veredicto($n . ($n === 1 ? ' segmento' : ' segmentos'), null, 'neutro')
        );
    }
}
