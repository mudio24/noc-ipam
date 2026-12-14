import './bootstrap';
import Alpine from 'alpinejs';
import ipamApp from './ipamApp';

window.Alpine = Alpine;
window.ipamApp = ipamApp;

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
});
