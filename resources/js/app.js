import './bootstrap';

import Alpine from 'alpinejs';
import avisoCambios from './aviso_cambios.js';
import ayuda from './ayuda.js';
import confirmar from './confirmar.js';
import foto from './foto.js';
import filasRepetibles from './filas_repetibles.js';
import reducirFotos from './reducir_fotos.js';
import tablaDesplazable from './tabla_desplazable.js';

window.Alpine = Alpine;

Alpine.data('avisoCambios', avisoCambios);
Alpine.data('ayuda', ayuda);
Alpine.data('confirmar', confirmar);
Alpine.data('foto', foto);
Alpine.data('filasRepetibles', filasRepetibles);
Alpine.data('reducirFotos', reducirFotos);
Alpine.data('tablaDesplazable', tablaDesplazable);

Alpine.start();

import './inventario_categoria.js';