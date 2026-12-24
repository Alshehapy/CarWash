import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;
window.lucide = { createIcons, icons };

const renderIcons = () => {
    try {
        createIcons({ icons });
    } catch (error) {
        console.error('Lucide error', error);
    }
};

document.addEventListener('DOMContentLoaded', renderIcons);
window.addEventListener('livewire:navigated', renderIcons);
window.addEventListener('livewire:init', () => {
    window.Livewire.hook('morph.updated', () => queueMicrotask(renderIcons));
    renderIcons();
});

Alpine.start();