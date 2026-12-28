const LADO = 320;

/** Recorta la foto al centro y la reduce antes de subirla: pesa poco y no lleva la ubicación. */
export default () => ({
    async elegir(evento) {
        const campo = evento.target;
        const [archivo] = campo.files;

        if (!archivo) {
            return;
        }

        try {
            const imagen = await createImageBitmap(archivo);
            const lado = Math.min(imagen.width, imagen.height);
            const lienzo = Object.assign(document.createElement('canvas'), { width: LADO, height: LADO });
            const pincel = lienzo.getContext('2d');

            // Un PNG transparente saldría negro en JPG.
            pincel.fillStyle = '#fff';
            pincel.fillRect(0, 0, LADO, LADO);
            pincel.drawImage(imagen, (imagen.width - lado) / 2, (imagen.height - lado) / 2, lado, lado, 0, 0, LADO, LADO);

            const recorte = await new Promise((listo) => lienzo.toBlob(listo, 'image/jpeg', 0.88));
            const lista = new DataTransfer();
            lista.items.add(new File([recorte], 'foto.jpg', { type: 'image/jpeg' }));
            campo.files = lista.files;
        } catch {
            // No era una imagen: el servidor explica cuáles valen.
        }

        campo.form.requestSubmit();
    },
});
