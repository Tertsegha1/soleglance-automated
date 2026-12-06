import Alpine from 'alpinejs';
import './echo';
import { initCharts } from './charts';
import { initChat } from './chat';
import { initPwa } from './pwa';

window.Alpine = Alpine;
initPwa(Alpine);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    initChat();
});
