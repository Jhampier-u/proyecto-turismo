/**
 * Pregunta antes de enviar un formulario que lleve data-confirmar, en él o en
 * el botón pulsado.
 *
 * Escucha en document y en fase de captura para ir antes que nadie: mientras
 * no se acepte, los demás oyentes del envío -el aviso de cambios sin guardar-
 * no deben enterarse. Al ser el evento submit y no el clic, el navegador ya ha
 * comprobado los campos obligatorios.
 */
export default () => ({
    titulo: '',
    frase: '',
    boton: '',
    peligro: false,

    init() {
        this.pendiente = null;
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

        const datos = origen.dataset;
        this.titulo = datos.confirmarTitulo;
        this.frase = datos.confirmar;
        this.boton = datos.confirmarBoton;
        this.peligro = 'confirmarPeligro' in datos;
        this.pendiente = { form: e.target, submitter: e.submitter };

        this.$root.showModal();
    },

    aceptar() {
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
