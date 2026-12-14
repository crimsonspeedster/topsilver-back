let NovaExtension = require('laravel-nova-devtool')
let mix = require('laravel-mix')

mix.extend('nova', new NovaExtension())
mix.setPublicPath('dist')
mix.js('resources/js/tool.js', 'js').vue({ version: 3 }).nova('cache-clear')
