/**
 * Avisa antes de salir de un formulario con cambios sin guardar.
 *
 * Escucha al <form> entero y no campo a campo: los eventos suben, así que un
 * campo nuevo queda cubierto sin acordarse de él. Lo que cambia el estado de
 * Alpine a mano -«Borrar respuesta», «Todos», «Ninguno»- no emite ninguno de
 * los dos eventos nativos y despacha `formulario-cambiado`.
 *
 * El texto del aviso lo pone el navegador: desde hace años ninguno deja
 * escribir uno propio.
 */
export default (sucio = false) => ({
    sucio,

    init() {
        const form = this.$root.closest('form');
        const marcar = () => { this.sucio = true; };

        ['input', 'change', 'formulario-cambiado'].forEach(
            evento => form.addEventListener(evento, marcar)
        );

        // «Validar» pide confirmación y se puede cancelar. Con onclick no
        // llega a haber submit; con onsubmit sí, pero ya anulado.
        form.addEventListener('submit', (e) => {
            if (! e.defaultPrevented) this.sucio = false;
        });

        window.addEventListener('beforeunload', (e) => {
            if (! this.sucio) return;

            e.preventDefault();
            e.returnValue = '';
        });
    },
});
