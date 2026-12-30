const LADO = 2000;
const PESO = 1.5 * 1024 * 1024;

/** Una foto de móvil pesa varios megas: con cobertura de campo no llega a subir. */
async function reducir(archivo) {
    if (!archivo.type.startsWith('image/')) return archivo;

    try {
        const imagen = await createImageBitmap(archivo);
        const escala = Math.min(1, LADO / Math.max(imagen.width, imagen.height));

        if (escala === 1 && archivo.size <= PESO) return archivo;

        const lienzo = Object.assign(document.createElement('canvas'), {
            width: Math.round(imagen.width * escala), height: Math.round(imagen.height * escala),
        });
        const pincel = lienzo.getContext('2d');
        // Un PNG transparente saldría negro en JPG.
        pincel.fillStyle = '#fff';
        pincel.fillRect(0, 0, lienzo.width, lienzo.height);
        pincel.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
        imagen.close();

        const chica = await new Promise((listo) => lienzo.toBlob(listo, 'image/jpeg', 0.85));

        return chica && chica.size < archivo.size
            ? new File([chica], archivo.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })
            : archivo;
    } catch {
        // El navegador no la sabe leer: el servidor explica cuáles valen.
        return archivo;
    }
}

/** Va en el <input type="file">. El formulario no se puede enviar hasta que termina. */
export default () => ({
    preparando: false,

    init() {
        this.$root.closest('form').addEventListener('submit', (e) => {
            if (!this.preparando) return;
            e.preventDefault();
            e.stopImmediatePropagation();
        }, true);
    },

    async elegir(evento) {
        const campo = evento.target;
        this.preparando = true;

        try {
            const lista = new DataTransfer();
            // De una en una: quince fotos a la vez agotan la memoria de un móvil.
            for (const archivo of [...campo.files]) lista.items.add(await reducir(archivo));
            campo.files = lista.files;
        } finally {
            this.preparando = false;
        }
    },
});
