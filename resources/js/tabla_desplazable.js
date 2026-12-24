/**
 * Dice si a una tabla le queda contenido por ver a la derecha.
 *
 * Observa la caja y la tabla, no la ventana: la vista «Lista» nace oculta, con
 * ancho cero, y solo cambia de tamaño al conmutar.
 */
export default () => ({
    quedaPorVer: false,

    init() {
        const caja = this.$refs.caja;
        // Más de 1 y no de 0: con zoom, scrollLeft trae decimales.
        const medir = () => {
            this.quedaPorVer = caja.scrollWidth - caja.clientWidth - caja.scrollLeft > 1;
        };

        caja.addEventListener('scroll', medir, { passive: true });

        const observador = new ResizeObserver(medir);
        [caja, ...caja.children].forEach(el => observador.observe(el));
    },
});
