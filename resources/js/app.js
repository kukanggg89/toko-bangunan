import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import morph from '@alpinejs/morph';
import ajax from '@imacrayon/alpine-ajax';
import { registerOwner } from './owner';
import { initStore, registerStore } from './store';
import { initUi, registerUi } from './ui';

Alpine.plugin(focus);
Alpine.plugin(collapse);
Alpine.plugin(morph);
Alpine.plugin(ajax);

registerUi(Alpine);
registerStore(Alpine);
registerOwner(Alpine);

window.Alpine = Alpine;
Alpine.start();

initUi();
initStore();
