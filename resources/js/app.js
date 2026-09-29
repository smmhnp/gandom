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
import RecipeCatalog from './components/RecipeCatalog.vue';
import MealSuggestions from './components/MealSuggestions.vue';
import UserManager from './components/UserManager.vue';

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
app.component('RecipeCatalog', RecipeCatalog);
app.component('MealSuggestions', MealSuggestions);
app.component('UserManager', UserManager);
app.component('user-manager', UserManager);

// Universal dynamic AJAX filtering & pagination handler
const initAjaxFilters = () => {
    // Intercept form submissions for dynamic filters
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!form || !form.matches('form[data-ajax-filter="true"]')) return;

        e.preventDefault();

        const formData = new FormData(form);
        const params = new URLSearchParams();

        for (const [key, value] of formData.entries()) {
            if (value !== '' && value !== null && value !== undefined) {
                params.append(key, value);
            }
        }

        const actionUrl = form.getAttribute('action') || window.location.pathname;
        const targetUrl = actionUrl + (params.toString() ? '?' + params.toString() : '');
        const containerSelector = form.getAttribute('data-target') || '#ajax-history-container';
        const targetContainer = document.querySelector(containerSelector);

        if (targetContainer) {
            targetContainer.style.opacity = '0.4';
            targetContainer.style.pointerEvents = 'none';
        }

        try {
            const res = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!res.ok) throw new Error('Dynamic filter request failed');
            const htmlText = await res.text();

            const parser = new DOMParser();
            const doc = parser.parseFromString(htmlText, 'text/html');
            const newContent = doc.querySelector(containerSelector);

            if (newContent && targetContainer) {
                targetContainer.innerHTML = newContent.innerHTML;
            }

            window.history.pushState(null, '', targetUrl);
        } catch (err) {
            console.error('Error during dynamic filter request:', err);
        } finally {
            if (targetContainer) {
                targetContainer.style.opacity = '1';
                targetContainer.style.pointerEvents = '';
            }
        }
    });

    // Intercept pagination clicks inside dynamic AJAX containers
    document.addEventListener('click', async (e) => {
        const link = e.target.closest('#ajax-history-container a.page-link, #ajax-history-container nav a');
        if (!link || !link.getAttribute('href')) return;

        const url = link.getAttribute('href');
        if (!url || url === '#' || url.startsWith('javascript:')) return;

        e.preventDefault();
        const containerSelector = '#ajax-history-container';
        const targetContainer = document.querySelector(containerSelector);

        if (targetContainer) {
            targetContainer.style.opacity = '0.4';
            targetContainer.style.pointerEvents = 'none';
        }

        try {
            const res = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!res.ok) throw new Error('Pagination request failed');
            const htmlText = await res.text();

            const parser = new DOMParser();
            const doc = parser.parseFromString(htmlText, 'text/html');
            const newContent = doc.querySelector(containerSelector);

            if (newContent && targetContainer) {
                targetContainer.innerHTML = newContent.innerHTML;
            }

            window.history.pushState(null, '', url);
        } catch (err) {
            console.error('Error during pagination request:', err);
        } finally {
            if (targetContainer) {
                targetContainer.style.opacity = '1';
                targetContainer.style.pointerEvents = '';
            }
        }
    });
};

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
    initAjaxFilters();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountApp);
} else {
    mountApp();
}
