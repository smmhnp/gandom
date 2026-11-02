const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management (Font Awesome & Assets)
 |--------------------------------------------------------------------------
 */

mix.js('resources/js/app.js', 'public/js')
   .postCss('resources/css/app.css', 'public/css')
   .copyDirectory('node_modules/@fortawesome/fontawesome-free/webfonts', 'public/webfonts')
   .copyDirectory('node_modules/@fortawesome/fontawesome-free/css', 'public/vendor/fontawesome/css')
   .copyDirectory('node_modules/@fortawesome/fontawesome-free/js', 'public/vendor/fontawesome/js')
   .copyDirectory('node_modules/@fortawesome/fontawesome-free/webfonts', 'public/vendor/fontawesome/webfonts');
