<?php

namespace App\Matrices\Producto;

/**
 * Única lista de matrices del módulo Producto: el Registro de este módulo.
 *
 * Va aparte de App\Matrices\Registro porque aquí todas comparten una tabla, un
 * controlador y un formulario, y algunas admiten varias evaluaciones por zona.
 * Añadir una es una entrada en ENTRADAS y su instrumento abajo.
 */
final class Catalogo
{
    public const GRUPOS = [
        'experiencia' => ['titulo' => 'Experiencia del visitante'],
        'gestion'     => ['titulo' => 'Gestión y sostenibilidad'],
        'oferta'      => ['titulo' => 'Oferta turística'],
        'mercado'     => ['titulo' => 'Análisis de mercado'],
        'demanda'     => ['titulo' => 'Análisis de la demanda'],
    ];

    /** varias: null si hay una por zona; si no, cómo se llama lo que se evalúa. */
    public const ENTRADAS = [
        'autenticidad'      => ['nombre' => 'Autenticidad, satisfacción y lealtad', 'icono' => 'corazon', 'grupo' => 'experiencia', 'varias' => null],
        'experiencia'       => ['nombre' => 'Experiencia turística', 'icono' => 'destello', 'grupo' => 'experiencia', 'varias' => null],

        'gestion_publica'   => ['nombre' => 'Gestión pública del turismo', 'icono' => 'edificio', 'grupo' => 'gestion', 'varias' => null],
        'economia_social'   => ['nombre' => 'Economía social y solidaria', 'icono' => 'manos', 'grupo' => 'gestion', 'varias' => null],

        'mier_t'            => ['nombre' => 'Recursos y atractivos (MIER-T)', 'icono' => 'bandera', 'grupo' => 'oferta', 'varias' => ['uno' => 'recurso o atractivo', 'muchos' => 'recursos o atractivos']],
        'emprendimientos'   => ['nombre' => 'Emprendimientos sostenibles', 'icono' => 'tienda', 'grupo' => 'oferta', 'varias' => ['uno' => 'emprendimiento', 'muchos' => 'emprendimientos']],
        'food'              => ['nombre' => 'Alimentación sostenible', 'icono' => 'cubiertos', 'grupo' => 'oferta', 'varias' => ['uno' => 'establecimiento', 'muchos' => 'establecimientos']],
        'indicadores'       => ['nombre' => 'Indicadores de sostenibilidad', 'icono' => 'hoja', 'grupo' => 'oferta', 'varias' => ['uno' => 'proyecto', 'muchos' => 'proyectos']],

        'competitividad'    => ['nombre' => 'Competitividad turística', 'icono' => 'trofeo', 'grupo' => 'mercado', 'varias' => null],
        'porter'            => ['nombre' => 'Fuerzas de Porter', 'icono' => 'pentagono', 'grupo' => 'mercado', 'varias' => null],
        'ciclo_vida'        => ['nombre' => 'Ciclo de vida del destino', 'icono' => 'ciclo', 'grupo' => 'mercado', 'varias' => null],
        'bcg'               => ['nombre' => 'Matriz BCG', 'icono' => 'cuadrantes', 'grupo' => 'mercado', 'varias' => null],
        'ansoff'            => ['nombre' => 'Matriz de Ansoff', 'icono' => 'expansion', 'grupo' => 'mercado', 'varias' => null],

        'oportunidades'     => ['nombre' => 'Oportunidades', 'icono' => 'bombilla', 'grupo' => 'demanda', 'varias' => null],
        'segmentacion'      => ['nombre' => 'Segmentación de mercado', 'icono' => 'tarta', 'grupo' => 'demanda', 'varias' => null],
        'perfil_segmento'   => ['nombre' => 'Perfil de los segmentos', 'icono' => 'carnet', 'grupo' => 'demanda', 'varias' => null],
        'arquetipo'         => ['nombre' => 'Arquetipo de cliente', 'icono' => 'persona', 'grupo' => 'demanda', 'varias' => null],
        'propuesta_valor'   => ['nombre' => 'Propuesta de valor', 'icono' => 'regalo', 'grupo' => 'demanda', 'varias' => null],
        'recorrido_cliente' => ['nombre' => 'Recorrido del cliente', 'icono' => 'recorrido', 'grupo' => 'demanda', 'varias' => null],
        'pronostico'        => ['nombre' => 'Pronóstico de demanda', 'icono' => 'tendencia', 'grupo' => 'demanda', 'varias' => null],
    ];

    /** @var array<string, Instrumento> las definiciones se leen una vez por petición */
    private static array $instrumentos = [];

    public static function instrumento(string $clave): Instrumento
    {
        return self::$instrumentos[$clave] ??= match ($clave) {
            'autenticidad', 'experiencia', 'gestion_publica',
            'economia_social', 'emprendimientos', 'food' => new Cumplimiento($clave, Escala::SATISFACCION),
            'indicadores'       => new IndicadoresSostenibilidad($clave, IndicadoresSostenibilidad::NIVELES),
            'mier_t'            => new Rango($clave, self::NIVELES_MIER, self::RANGOS_MIER),
            'competitividad'    => new Rango($clave, self::NIVELES_COMPETITIVIDAD, self::RANGOS_COMPETITIVIDAD),
            'porter'            => new Porter($clave, Porter::NIVELES, neutra: true),
            'ciclo_vida'        => new CicloVida($clave, CicloVida::NIVELES, neutra: true),
            'recorrido_cliente' => new Recorrido($clave, Recorrido::NIVELES),
            'bcg'               => new Bcg($clave),
            'ansoff'            => new Ansoff($clave),
            'oportunidades'     => new Oportunidades($clave),
            'segmentacion'      => new Segmentacion($clave),
            'perfil_segmento'   => new PerfilSegmento($clave),
            'arquetipo'         => new Arquetipo($clave),
            'propuesta_valor'   => new PropuestaValor($clave),
            'pronostico'        => new Pronostico($clave),
        };
    }

    /** Entradas de un grupo, conservando sus claves y el orden de declaración. */
    public static function deGrupo(string $grupo): array
    {
        return array_filter(self::ENTRADAS, fn(array $entrada) => $entrada['grupo'] === $grupo);
    }

    /** El Excel pone 1 = Muy alto, al revés que su propia tabla de resultados. */
    private const NIVELES_MIER = [1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'];

    private const RANGOS_MIER = [
        ['desde' => 4.1, 'tono' => 'bueno', 'nombre' => 'Recurso consolidado', 'texto' => 'Presenta alto valor turístico, con condiciones óptimas de accesibilidad, infraestructura, servicios y gestión. Cuenta con posicionamiento en el mercado, flujo constante de visitantes y un adecuado manejo sostenible.'],
        ['desde' => 3.1, 'tono' => 'bueno', 'nombre' => 'Recurso competitivo', 'texto' => 'Dispone de características favorables para el turismo, con buena calidad en servicios e infraestructura. Tiene aceptación en el mercado, aunque requiere mejoras puntuales para consolidarse plenamente.'],
        ['desde' => 2.1, 'tono' => 'medio', 'nombre' => 'Recurso en desarrollo', 'texto' => 'Posee potencial turístico, pero presenta limitaciones en infraestructura, promoción o gestión. Su aprovechamiento es parcial y requiere planificación e inversión para fortalecerse.'],
        ['desde' => 1.1, 'tono' => 'bajo', 'nombre' => 'Recurso con limitaciones significativas', 'texto' => 'Presenta deficiencias importantes en accesibilidad, servicios básicos o condiciones de uso, lo que restringe su aprovechamiento turístico y reduce su atractivo.'],
        ['desde' => 0.0, 'tono' => 'bajo', 'nombre' => 'Recurso no apto para turismo', 'texto' => 'No cuenta con condiciones mínimas para el desarrollo turístico, ya sea por falta de valor turístico, inaccesibilidad, riesgos o ausencia total de servicios e infraestructura.'],
    ];

    private const NIVELES_COMPETITIVIDAD = [0 => 'Ausencia', 1 => 'Deficiente', 2 => 'Bajo', 3 => 'Moderado', 4 => 'Bueno', 5 => 'Excelente'];

    /**
     * El total se redondea a dos decimales, así que «más de 4» es «desde 4.01».
     * Son los cortes de la fórmula (≤ 4, ≤ 3, ≤ 2, < 1): su tabla dice «de 3,1
     * a 4» y dejaría sin nombre a un 3.05.
     */
    private const RANGOS_COMPETITIVIDAD = [
        ['desde' => 4.01, 'tono' => 'bueno', 'nombre' => 'Destino competitivo óptimo', 'texto' => 'El destino presenta una oferta turística consolidada, con altos estándares de calidad, infraestructura adecuada, posicionamiento en el mercado y gestión eficiente y sostenible.'],
        ['desde' => 3.01, 'tono' => 'bueno', 'nombre' => 'Destino altamente competitivo', 'texto' => 'El destino cuenta con condiciones favorables y una oferta bien estructurada, aunque con oportunidades de mejora para alcanzar niveles óptimos de desempeño.'],
        ['desde' => 2.01, 'tono' => 'medio', 'nombre' => 'Competitividad moderada', 'texto' => 'El destino dispone de recursos con potencial, pero presenta limitaciones en aspectos clave como infraestructura, promoción o gestión.'],
        ['desde' => 1.0, 'tono' => 'bajo', 'nombre' => 'Baja competitividad', 'texto' => 'El destino evidencia deficiencias significativas en servicios, accesibilidad o gestión, lo que restringe su capacidad de atraer y satisfacer a los visitantes.'],
        ['desde' => 0.0, 'tono' => 'bajo', 'nombre' => 'Destino no competitivo', 'texto' => 'El destino no cumple con las condiciones mínimas necesarias para el desarrollo turístico o su aprovechamiento es muy limitado.'],
    ];
}
