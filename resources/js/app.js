import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Chart.js dimuat hanya saat dibutuhkan (halaman Dashboard)
window.loadChart = () => import('chart.js/auto').then((m) => m.default);

Alpine.start();