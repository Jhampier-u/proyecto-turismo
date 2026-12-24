import './bootstrap';

import Alpine from 'alpinejs';
import avisoCambios from './aviso_cambios.js';
import ayuda from './ayuda.js';

window.Alpine = Alpine;

Alpine.data('avisoCambios', avisoCambios);
Alpine.data('ayuda', ayuda);

Alpine.start();

import './inventario_categoria.js';