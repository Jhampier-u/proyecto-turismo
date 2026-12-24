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

        // Al validar, confirmar.js retiene el envío hasta que se acepta: si se
        // cancela, este oyente no llega a enterarse y el formulario sigue sucio.
        //
        // Límite aceptado: se limpia al enviar, sin saber aún si se guardó. Si
        // el envío falla (419, red) y se vuelve atrás, no avisa. Nacer sucio al
        // volver por el historial lo cubriría, pero avisaría de más tras cada
        // guardado correcto.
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
