<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Las confirmaciones se declaran con data-confirmar* y las pinta un solo
 * diálogo, el del layout.
 */
class ConfirmarTest extends TestCase
{
    public function test_el_dialogo_esta_en_el_layout_una_vez(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertSame(1, substr_count($layout, '<x-confirmar'));
    }

    /** El foco nace en «Cancelar»: un Intro de más no borra nada. */
    public function test_se_anuncia_como_alerta_y_el_foco_nace_en_cancelar(): void
    {
        $html = (string) $this->blade('<x-confirmar />');

        $this->assertMatchesRegularExpression('/<dialog[^>]*role="alertdialog"[^>]*aria-labelledby="confirmar-titulo"[^>]*aria-describedby="confirmar-frase"/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*autofocus[^>]*>\s*Cancelar/s', $html);
        $this->assertSame(3, preg_match_all('/<button[^>]*type="button"/s', $html));
    }

    /** Si el bundle no carga, sigue preguntando el navegador. */
    public function test_el_respaldo_nativo_va_en_linea(): void
    {
        $html = (string) $this->blade('<x-confirmar />');

        $this->assertMatchesRegularExpression('/<script>.*window\.confirmacionPropia.*confirm\(.*<\/script>/s', $html);
    }

    /**
     * Ningún confirm() suelto, y toda confirmación completa. Se mira el
     * fuente: varias solo se pintan con una matriz a medio llenar.
     */
    public function test_ninguna_vista_pregunta_por_su_cuenta(): void
    {
        $lugares = 0;

        foreach (File::allFiles(resource_path('views')) as $vista) {
            $ruta   = str_replace('\\', '/', $vista->getRelativePathname());
            $fuente = $vista->getContents();

            if ($ruta === 'components/confirmar.blade.php') {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression('/\bconfirm\(/', $fuente, $ruta);

            $frases = substr_count($fuente, 'data-confirmar=');
            $this->assertSame($frases, substr_count($fuente, 'data-confirmar-titulo='), $ruta);
            $this->assertSame($frases, substr_count($fuente, 'data-confirmar-boton='), $ruta);

            $lugares += $frases;
        }

        // El pie común de los formularios, las 2 listas en su componente
        // común, la solicitud de validación, reconfigurar Potencialidad, 9 de borrar, retirar a alguien
        // del equipo, suspender a un cliente, anular una invitación, quitar la foto, y borrar un
        // documento, borrar un curso, emitir certificados y anular uno.
        $this->assertSame(21, $lugares);
    }

    /**
     * Sin el botón original se pierde accion_estado=confirmado, y «Validar»
     * guardaría un borrador. No hay tests de JS en el proyecto: se vigila el
     * fuente.
     */
    public function test_al_aceptar_se_envia_con_el_boton_original(): void
    {
        $this->assertStringContainsString(
            'form.requestSubmit(submitter)',
            file_get_contents(resource_path('js/confirmar.js'))
        );
    }

    /** Vale también para una vista nueva: un borrado sin confirmar falla aquí. */
    public function test_borrar_va_marcado_como_peligro_y_validar_no(): void
    {
        foreach (File::allFiles(resource_path('views')) as $vista) {
            $fuente = $vista->getContents();
            // Anular un certificado tampoco tiene vuelta atrás, aunque no borre.
            $borra  = substr_count($fuente, "@method('DELETE')") + substr_count($fuente, "'plataforma.certificados.anular'");

            if ($vista->getFilename() !== 'confirmar.blade.php') {
                $this->assertSame($borra, substr_count($fuente, 'data-confirmar-peligro'), $vista->getRelativePathname());
            }
        }
    }
}
