const mix = require('laravel-mix');

mix.js('resources/js/app.js', 'public/js')
    .options({ terser: { extractComments: false } })
    .setPublicPath('./public')
    .version()
    .vue({ version: 2 })
    .webpackConfig({ externals: { vue: 'Vue' } });
