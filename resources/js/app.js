import './bootstrap';

import Alpine from 'alpinejs';
import avisoCambios from './aviso_cambios.js';
import ayuda from './ayuda.js';
import tablaDesplazable from './tabla_desplazable.js';

window.Alpine = Alpine;

Alpine.data('avisoCambios', avisoCambios);
Alpine.data('ayuda', ayuda);
Alpine.data('tablaDesplazable', tablaDesplazable);

Alpine.start();

import './inventario_categoria.js';