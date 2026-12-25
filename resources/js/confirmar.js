import faltantes from './faltantes';

/**
 * Pregunta antes de enviar un formulario que lleve data-confirmar, en él o en
 * el botón pulsado.
 *
 * Escucha en document y en fase de captura para ir antes que nadie: mientras
 * no se acepte, los demás oyentes del envío -el aviso de cambios sin guardar-
 * no deben enterarse. Al ser el evento submit y no el clic, el navegador ya ha
 * comprobado los campos obligatorios.
 *
 * Validar una matriz a medias no se pregunta: se dice cuánto falta y se ofrece
 * ir a lo primero que quedó sin responder.
 */
export default () => ({
    titulo: '',
    frase: '',
    boton: '',
    peligro: false,

    init() {
        this.pendiente = null;
        this.falta = null;
        this.aceptado = false;

        document.addEventListener('submit', e => this.interceptar(e), true);

        // Desde aquí el respaldo nativo de <x-confirmar> se calla.
        window.confirmacionPropia = true;
    },

    interceptar(e) {
        if (this.aceptado) return;

        const origen = [e.submitter, e.target].find(el => el?.dataset.confirmar);

        if (! origen) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const faltan = e.submitter?.value === 'confirmado' ? faltantes(e.target) : [];
        this.falta = faltan[0] ?? null;

        if (this.falta) {
            this.titulo = 'Aún no se puede validar';
            this.frase = faltan.length === 1 ? 'Falta 1 respuesta.' : `Faltan ${faltan.length} respuestas.`;
            this.boton = faltan.length === 1 ? 'Ir a ella' : 'Ir a la primera';
            this.peligro = false;
            this.$root.showModal();

            return;
        }

        const datos = origen.dataset;
        this.titulo = datos.confirmarTitulo;
        this.frase = datos.confirmar;
        this.boton = datos.confirmarBoton;
        this.peligro = 'confirmarPeligro' in datos;
        this.pendiente = { form: e.target, submitter: e.submitter };

        this.$root.showModal();
    },

    irALoQueFalta() {
        this.$root.close();

        // Las áreas de Potencialidad se pliegan.
        this.falta.closest('section')?.querySelector('button[aria-expanded="false"]')?.click();

        this.$nextTick(() => {
            const campo = this.falta.matches('fieldset, [data-filas]')
                ? this.falta.querySelector('input, select, textarea') ?? this.falta.querySelector('button')
                : this.falta;

            campo.focus({ preventScroll: true });
            (campo.closest('[role=radiogroup]') ?? campo).scrollIntoView({ block: 'center' });
        });
    },

    aceptar() {
        if (this.falta) return this.irALoQueFalta();

        const { form, submitter } = this.pendiente;

        this.$root.close();

        // Con el botón original: su name="accion_estado" es lo que distingue
        // validar de guardar un borrador.
        // El finally evita que un fallo al enviar deje pasar el siguiente
        // borrado sin preguntar.
        this.aceptado = true;
        try {
            form.requestSubmit(submitter);
        } finally {
            this.aceptado = false;
        }
    },
});
