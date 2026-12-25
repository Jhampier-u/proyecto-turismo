<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Arquetipo extends Formulario
{
    public const ROLES = [
        'usuario'    => 'Es el usuario final',
        'decide'     => 'Es quien toma la decisión de compra',
        'paga'       => 'Es la persona que paga por el producto o servicio',
        'influencia' => 'Es quien influencia o recomienda la compra',
        'sabotea'    => 'Es quien podría sabotear la compra',
    ];

    public function tamano(): string
    {
        return '10 apartados de texto';
    }

    public function secciones(): array
    {
        $parrafo = fn(string $etiqueta) => ['etiqueta' => $etiqueta, 'tipo' => 'parrafo'];

        return [
            'proyecto' => ['tipo' => 'campos', 'titulo' => 'Proyecto', 'campos' => [
                'proyecto'    => ['etiqueta' => 'Proyecto', 'tipo' => 'texto', 'opcional' => true],
                'emprendedor' => ['etiqueta' => 'Emprendedor', 'tipo' => 'texto', 'opcional' => true],
                'fecha'       => ['etiqueta' => 'Fecha', 'tipo' => 'fecha', 'opcional' => true],
                'version'     => ['etiqueta' => 'Versión', 'tipo' => 'texto', 'opcional' => true],
            ]],
            'persona' => ['tipo' => 'campos', 'titulo' => 'Quién es', 'campos' => [
                'nombre'           => ['etiqueta' => 'Nombre', 'tipo' => 'texto', 'ayuda' => 'Un nombre inventado que represente a este tipo de cliente.'],
                'rol'              => ['etiqueta' => 'Rol en la compra', 'tipo' => 'casillas', 'opciones' => self::ROLES],
                'sociodemografica' => $parrafo('Información sociodemográfica'),
                'descripcion'      => $parrafo('Describe a tu cliente de manera concisa'),
            ]],
            'conducta' => ['tipo' => 'campos', 'titulo' => 'Cómo se comporta', 'campos' => [
                'comportamiento' => $parrafo('Describe su comportamiento'),
                'alternativas'   => $parrafo('¿Qué alternativas usa para satisfacer sus necesidades o solucionar su problema?'),
                'quejas'         => $parrafo('¿Cuáles son sus quejas o frustraciones constantes con esas alternativas?'),
            ]],
            'expectativas' => ['tipo' => 'campos', 'titulo' => 'Qué espera', 'campos' => [
                'necesidades' => $parrafo('Describe sus necesidades y expectativas'),
                'alegrias'    => $parrafo('Describe qué le causaría alegría o aliviaría sus miedos o malestares'),
                'retos'       => $parrafo('Describe sus retos, miedos y malestares'),
            ]],
        ];
    }

    protected function calcular(array $respuestas): array
    {
        $filas = [];
        foreach ($this->secciones() as $clave => $seccion) {
            $filas = array_merge($filas, $this->tablaDeTexto($seccion['campos'], $respuestas[$clave]));
        }

        return [new Bloque(
            titulo:    'Arquetipo de cliente',
            veredicto: new Veredicto($respuestas['persona']['nombre'], null, 'neutro'),
            columnas:  ['Apartado', 'Contenido'],
            filas:     $filas,
        )];
    }
}
