{{-- Solo cuando el correo no salió. En la base queda la huella: esta es la única
     vez que se puede ver el enlace. --}}
@if(session('enlace'))
    <div data-enlace class="mb-6 bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-xl"
         x-data="{ copiado: false, copiar() { this.$refs.enlace.select(); (navigator.clipboard?.writeText(this.$refs.enlace.value) ?? Promise.reject()).catch(() => document.execCommand('copy')); this.copiado = true } }">
        <p class="text-sm">No se envió ningún correo. Copia este enlace y házselo llegar solo a esa persona: después no se podrá volver a ver.</p>
        <div class="mt-3 flex flex-wrap gap-3">
            <input type="text" readonly x-ref="enlace" value="{{ session('enlace') }}" aria-label="Enlace de la invitación"
                   class="flex-1 min-w-48 text-sm text-gray-900 border-amber-300 rounded-md">
            <x-boton type="button" variante="secundario" @click="copiar()"><span x-text="copiado ? 'Copiado' : 'Copiar'">Copiar</span></x-boton>
        </div>
    </div>
@endif
