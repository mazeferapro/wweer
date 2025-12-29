const mix = require('laravel-mix');

mix.options({ terser: { extractComments: false } })
    .setPublicPath('./public')
    .js('resources/js/app.js', 'public/js')
    .js('resources/js/scripts/chart.js', 'public/js')
    .vue()
    .sass('resources/sass/app.scss', 'public/css')
    .extract(['chart.js', 'vue-chartjs'], 'js/vendor~chart.js')
    .extract()
    .version();
