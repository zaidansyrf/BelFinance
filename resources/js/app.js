import './bootstrap';

import Alpine from 'alpinejs';
import { initAjaxTables } from './ajax-table';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', initAjaxTables);
