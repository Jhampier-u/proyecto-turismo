<x-app-layout>
    <x-slot name="header">
        <x-migas :zona="$zona" clave="inventario" actual="Nuevo recurso" />
        <x-cabecera-matriz clave="inventario" :zona="$zona" apartado="Nuevo recurso" />
    </x-slot>

    <div class="py-6">

                <form method="POST" action="{{ route('operativo.inventarios.store', $zona->id) }}" enctype="multipart/form-data">
                    @csrf
                    <x-aviso-cambios />

                    @if ($errors->any())
                        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl">
                            <p class="mb-1">Revisa los siguientes campos:</p>
                            <ul class="list-disc list-inside text-sm">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <x-seccion-formulario numero="1" titulo="Clasificación" relleno>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Tipo (Categoría Principal)</label>
                                <select id="cat_padre" class="w-full border-gray-300 rounded shadow-sm">
                                    <option value="">Seleccione...</option>
                                    @foreach($categoriasPadre as $cat)
                                        <option value="{{ $cat->id }}" @selected($tipo === $cat->id)>{{ $cat->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Subtipo (Específico)</label>
                                <select name="categoria_id" id="cat_hijo" class="w-full border-gray-300 rounded shadow-sm bg-gray-50" @disabled(! $tipo) required>
                                    <option value="">{{ $tipo ? 'Seleccione Subtipo...' : 'Primero seleccione el tipo...' }}</option>
                                    @foreach($subcategorias as $sub)
                                        <option value="{{ $sub->id }}" @selected($categoria === $sub->id)>{{ $sub->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </x-seccion-formulario>

                    <x-seccion-formulario numero="2" titulo="Datos de Identificación" relleno>
                        
                        <div class="mb-4">
                            <label class="block mb-1 text-sm text-gray-700">Nombre del Recurso</label>
                            <input type="text" name="nombre_recurso" value="{{ old('nombre_recurso') }}" class="w-full border-gray-300 rounded shadow-sm" required placeholder="Ej: Cascada Velo de Novia">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Propietario</label>
                                <select name="propietario_id" class="w-full border-gray-300 rounded shadow-sm" required>
                                    @foreach($propietarios as $prop)
                                        <option value="{{ $prop->id }}" @selected(old('propietario_id') == $prop->id)>{{ $prop->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Estado de Conservación</label>
                                <select name="estado_conservacion" class="w-full border-gray-300 rounded shadow-sm" required>
                                    <option value="Bueno" @selected(old('estado_conservacion') === 'Bueno')>Bueno</option>
                                    <option value="Regular" @selected(old('estado_conservacion') === 'Regular')>Regular</option>
                                    <option value="Malo" @selected(old('estado_conservacion') === 'Malo')>Malo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <label class="block mb-1 text-sm text-gray-700">Ubicación Detallada</label>
                            <input type="text" name="ubicacion_detallada" value="{{ old('ubicacion_detallada') }}" class="w-full border-gray-300 rounded shadow-sm" placeholder="Ej: A 5km de la entrada principal, sector norte">
                        </div>
                    </x-seccion-formulario>

                    <x-seccion-formulario numero="3" titulo="Descripción Técnica" relleno>
                        
                        <div class="mb-4">
                            <label class="block mb-1 text-sm text-gray-700">Descripción General</label>
                            <textarea name="descripcion" rows="3" class="w-full border-gray-300 rounded shadow-sm" required>{{ old('descripcion') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Accesibilidad</label>
                                <textarea name="accesibilidad" rows="3" class="w-full border-gray-300 rounded shadow-sm" placeholder="Estado de vías, transporte...">{{ old('accesibilidad') }}</textarea>
                            </div>
                            <div>
                                <label class="block mb-1 text-sm text-gray-700">Equipamiento y Servicios</label>
                                <textarea name="equipamiento_servicios" rows="3" class="w-full border-gray-300 rounded shadow-sm" placeholder="Baños, señalética, parqueo...">{{ old('equipamiento_servicios') }}</textarea>
                            </div>
                        </div>
                    </x-seccion-formulario>

                    <x-seccion-formulario numero="4" titulo="Evidencia Fotográfica" relleno>
                        <div class="border-2 border-dashed border-gray-300 p-6 rounded-md text-center hover:bg-gray-50 transition">
                            <p class="text-gray-500 mb-2">Haga clic o arrastre imágenes aquí</p>
                            <input type="file" name="fotos[]" multiple accept="image/*" class="w-full cursor-pointer">
                            <p class="text-xs text-gray-400 mt-2">Formatos: JPG, PNG. Máx 2MB por foto.</p>
                        </div>
                    </x-seccion-formulario>

                    <div class="flex justify-end gap-3">
                        <x-boton href="{{ route('operativo.inventarios.index', $zona->id) }}" variante="secundario">Cancelar</x-boton>
                        <x-boton>Guardar Recurso</x-boton>
                    </div>

                </form>
    </div>

@vite(['resources/js/inventario_categoria.js'])
</x-app-layout>