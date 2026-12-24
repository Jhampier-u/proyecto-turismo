{{--
    El diálogo de confirmación, uno para toda la aplicación. Lo piden, en el
    <form> o en el botón que lo envía:

        data-confirmar          la consecuencia, en una frase
        data-confirmar-titulo   la pregunta
        data-confirmar-boton    el verbo del botón que acepta
        data-confirmar-peligro  (sin valor) botón rojo, para lo que borra

    Los textos viajan en data-* y se pintan con x-text: un nombre con comillas
    no llega nunca a un contexto de JavaScript.

    Es un <dialog>: el foco atrapado, Escape y el fondo inerte los pone el
    navegador. El comportamiento está en resources/js/confirmar.js.
--}}

{{-- Respaldo: si el bundle no carga, pregunta el navegador. Va en línea y no
     en el bundle porque es justo lo que cubre. --}}
<script>
    document.addEventListener('submit', function (e) {
        if (window.confirmacionPropia) return;

        var origen = [e.submitter, e.target].find(function (el) { return el && el.dataset.confirmar; });

        if (origen && ! confirm(origen.dataset.confirmarTitulo + '\n\n' + origen.dataset.confirmar)) {
            e.preventDefault();
        }
    }, true);
</script>

<dialog x-data="confirmar" x-on:click.self="$root.close()"
        role="alertdialog" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-frase"
        class="w-[calc(100%-2rem)] max-w-md rounded-xl p-0 text-left shadow-xl backdrop:bg-gray-900/50">
    <div class="p-6">
        <h2 id="confirmar-titulo" x-text="titulo" class="text-lg font-semibold text-gray-900 [overflow-wrap:anywhere]"></h2>
        <p id="confirmar-frase" x-text="frase" class="mt-2 text-base text-gray-600 [overflow-wrap:anywhere]"></p>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-boton type="button" variante="secundario" autofocus x-on:click="$root.close()">
                Cancelar
            </x-boton>
            {{-- Con clase y no con x-show, que espera al siguiente cuadro para
                 mostrar: el botón rojo llegaría tarde. --}}
            <x-boton type="button" x-bind:class="peligro && 'hidden'" x-on:click="aceptar()"><span x-text="boton"></span></x-boton>
            <x-boton type="button" x-bind:class="peligro || 'hidden'" variante="peligro" x-on:click="aceptar()"><span x-text="boton"></span></x-boton>
        </div>
    </div>
</dialog>
