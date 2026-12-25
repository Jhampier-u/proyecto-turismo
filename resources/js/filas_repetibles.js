/**
 * Una lista de filas que se añaden y se quitan en un formulario.
 *
 * Cada fila lleva un `_id` propio, que no cambia al quitar otra: es la clave
 * de x-for, y con el índice Alpine reutilizaría los campos de la fila borrada.
 * El índice solo va en el `name`, que es lo que ordena el envío.
 */
export default (filas, vacia, maximo) => ({
    filas: [],
    maximo,
    siguiente: 0,

    init() {
        (filas.length ? filas : [vacia]).forEach(fila => this.meter(fila));
    },

    meter(fila) {
        this.filas.push({ _errores: {}, ...structuredClone(fila), _id: this.siguiente++ });
    },

    anadir() {
        if (this.filas.length >= this.maximo) return;

        this.meter(vacia);
        this.$dispatch('formulario-cambiado');
        this.$nextTick(() => {
            this.$root.querySelector('[data-fila]:last-of-type')?.querySelector('input, select, textarea')?.focus();
        });
    },

    quitar(id) {
        this.filas = this.filas.filter(fila => fila._id !== id);
        this.$dispatch('formulario-cambiado');

        // Sin ninguna fila no habría dónde escribir.
        if (! this.filas.length) this.meter(vacia);

        this.$nextTick(() => this.$refs.anadir?.focus());
    },
});
