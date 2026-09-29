import { createApp } from 'vue';

// Disable automatic SVG replacement to prevent DOM mutations from conflicting with Vue VDOM
window.FontAwesomeConfig = { autoReplaceSvg: false };

import Badge from './components/Badge.vue';
import Button from './components/Button.vue';
import Card from './components/Card.vue';
import DatePicker from './components/DatePicker.vue';
import EmptyState from './components/EmptyState.vue';
import Select from './components/Select.vue';
import MultiSelect from './components/MultiSelect.vue';
import Navbar from './components/Navbar.vue';
import FlashAlert from './components/FlashAlert.vue';
import QuickAdjust from './components/QuickAdjust.vue';
import InventoryManager from './components/InventoryManager.vue';
import RecipeBuilder from './components/RecipeBuilder.vue';

const app = createApp({});

// Register Vue 3 Composition API components globally
app.component('AppBadge', Badge);
app.component('Badge', Badge);

app.component('AppButton', Button);
app.component('Button', Button);

app.component('AppCard', Card);
app.component('Card', Card);

app.component('AppDatePicker', DatePicker);
app.component('DatePicker', DatePicker);

app.component('AppEmptyState', EmptyState);
app.component('EmptyState', EmptyState);

app.component('AppSelect', Select);
app.component('Select', Select);

app.component('AppMultiSelect', MultiSelect);
app.component('MultiSelect', MultiSelect);

app.component('AppNavbar', Navbar);
app.component('Navbar', Navbar);

app.component('FlashAlert', FlashAlert);
app.component('QuickAdjust', QuickAdjust);
app.component('InventoryManager', InventoryManager);
app.component('RecipeBuilder', RecipeBuilder);

// Mount to #app in layout safely
const mountApp = () => {
    const appEl = document.getElementById('app');
    if (appEl && !appEl.__vue_app__) {
        try {
            app.mount(appEl);
        } catch (e) {
            console.error('Error mounting Vue application:', e);
        }
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountApp);
} else {
    mountApp();
}
