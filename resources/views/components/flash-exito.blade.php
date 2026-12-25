{{--
    El aviso de «guardado» que devuelve el controlador.

    Existe porque los formularios de las matrices no pintaban session('success')
    en ninguna parte: el mensaje del guardado parcial —«Llevas 3 de 34
    criterios»— se generaba, viajaba en la sesión y no lo veía nadie. El test
    que lo cubría solo miraba la sesión, así que tampoco saltaba.
--}}

@if(session('success'))
    <div role="status" class="mb-6 bg-green-50 border border-green-200 text-green-800 p-4 rounded-xl">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div role="alert" class="mb-6 bg-red-50 border border-red-200 text-red-800 p-4 rounded-xl">
        {{ session('error') }}
    </div>
@endif
