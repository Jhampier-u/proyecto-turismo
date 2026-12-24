import './bootstrap';

import Alpine from 'alpinejs';
import avisoCambios from './aviso_cambios.js';

window.Alpine = Alpine;

Alpine.data('avisoCambios', avisoCambios);

Alpine.start();

import './inventario_categoria.js';