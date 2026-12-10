import { initMaps } from './maps';
import { initShare, initLocationButtons, initTimezone } from './ui';

document.addEventListener('DOMContentLoaded', () => {
    initTimezone();
    initMaps();
    initShare();
    initLocationButtons();
});
