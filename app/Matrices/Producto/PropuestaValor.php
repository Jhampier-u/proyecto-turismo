<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class PropuestaValor extends Formulario
{
    public function tamano(): string
    {
        return '10 apartados de texto';
    }

    public function secciones(): array
    {
        $parrafo = fn(string $etiqueta, ?string $ayuda = null) => ['etiqueta' => $etiqueta, 'tipo' => 'parrafo', 'ayuda' => $ayuda];

        return [
            'proyecto' => ['tipo' => 'campos', 'titulo' => 'Proyecto', 'campos' => [
                'proyecto'    => ['etiqueta' => 'Proyecto', 'tipo' => 'texto', 'opcional' => true],
                'emprendedor' => ['etiqueta' => 'Emprendedor', 'tipo' => 'texto', 'opcional' => true],
                'fecha'       => ['etiqueta' => 'Fecha', 'tipo' => 'fecha', 'opcional' => true],
                'version'     => ['etiqueta' => 'Versión', 'tipo' => 'texto', 'opcional' => true],
            ]],
            'clientes' => ['tipo' => 'campos', 'titulo' => 'Segmento de clientes', 'campos' => [
                'tareas'       => $parrafo('Tareas del cliente', 'Qué hace el cliente para adquirir el producto o servicio.'),
                'alegrias'     => $parrafo('Alegrías'),
                'frustraciones' => $parrafo('Frustraciones y miedos'),
            ]],
            'valor' => ['tipo' => 'campos', 'titulo' => 'Propuesta', 'campos' => [
                'productos'   => $parrafo('Productos, servicios o experiencia'),
                'creadores'   => $parrafo('Creadores de alegrías'),
                'aliviadores' => $parrafo('Aliviadores de frustraciones'),
            ]],
            'sintesis' => ['tipo' => 'campos', 'titulo' => 'Producto y clientes', 'campos' => [
                'razon'     => $parrafo('Razón de ser del emprendimiento'),
                'propuesta' => $parrafo('Propuesta de valor'),
                'cliente'   => $parrafo('Cliente potencial'),
                'sustitutos' => $parrafo('Productos sustitutos'),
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
            titulo:    'Propuesta de valor',
            veredicto: new Veredicto('Propuesta definida', null, 'neutro'),
            columnas:  ['Apartado', 'Contenido'],
            filas:     $filas,
        )];
    }
}
