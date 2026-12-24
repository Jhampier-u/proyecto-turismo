{{--
    Va dentro del <form> que protege, justo tras @csrf. No pinta nada: el
    comportamiento está en resources/js/aviso_cambios.js.

    Con errores de validación nace sucio: lo que se ve en pantalla viene de
    old() y no está guardado en ninguna parte.
--}}
<div hidden data-aviso-cambios x-data="avisoCambios({{ $errors->any() ? 'true' : 'false' }})"></div>
