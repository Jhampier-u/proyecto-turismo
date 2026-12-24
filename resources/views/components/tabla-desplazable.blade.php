{{--
    Una tabla más ancha que la pantalla se desplaza dentro de su caja, y una
    sombra en el borde derecho dice que queda contenido por ver.

    La sombra va fuera de la caja que se desplaza: dentro se iría con la tabla.
    El margen y el borde se ponen en este componente, no en la <table>.
--}}
<div {{ $attributes->merge(['class' => 'relative']) }} x-data="tablaDesplazable">
    <div x-ref="caja" class="overflow-x-auto">
        {{ $slot }}
    </div>

    <div x-show="quedaPorVer" style="display: none" aria-hidden="true" data-sombra
         class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-gray-900/20 to-transparent print:hidden"></div>
</div>
