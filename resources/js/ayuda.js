/**
 * El globo de <x-ayuda>.
 *
 * Va en position: fixed y con las coordenadas a mano porque casi todos sus
 * sitios son cabeceras de tabla dentro de un overflow-x-auto, que recortaría
 * uno absoluto. Al ser fijo no acompaña a la página: se cierra al desplazar,
 * pero solo si el botón se ha movido. Al llegar con Tab a un botón fuera de
 * la vista el navegador desplaza y avisa DESPUÉS del foco; cerrar con
 * cualquier scroll dejaría sin globo justo a quien usa el teclado.
 *
 * Abrir es siempre abrir, no conmutar: pulsar el botón con el ratón primero
 * lo enfoca y luego hace clic, y un conmutador se cerraría en el mismo gesto.
 */
const ANCHO  = 288;
const MARGEN = 8;

export default () => ({
    abierta: false,
    estilo: '',
    posicion: null,

    abrir() {
        const boton = this.$refs.boton.getBoundingClientRect();
        // clientWidth y no innerWidth: este último cuenta la barra de scroll.
        const { clientWidth, clientHeight } = document.documentElement;
        const ancho = Math.min(ANCHO, clientWidth - MARGEN * 2);
        const izquierda = Math.min(
            Math.max(boton.left + boton.width / 2 - ancho / 2, MARGEN),
            clientWidth - ancho - MARGEN
        );
        // En la mitad de abajo de la pantalla se abre hacia arriba.
        const vertical = boton.top > clientHeight / 2
            ? `bottom:${clientHeight - boton.top + MARGEN}px`
            : `top:${boton.bottom + MARGEN}px`;

        this.estilo = `width:${ancho}px;left:${izquierda}px;${vertical}`;
        this.posicion = boton;
        this.abierta = true;
    },

    alDesplazar() {
        if (! this.abierta) return;

        const { top, left } = this.$refs.boton.getBoundingClientRect();

        if (Math.abs(top - this.posicion.top) > 1 || Math.abs(left - this.posicion.left) > 1) {
            this.cerrar();
        }
    },

    cerrar() {
        this.abierta = false;
    },
});
