import {build} from 'esbuild';
import './build-calling-codes.mjs';
await build({entryPoints:['tools/course-content.js'],bundle:true,minify:true,outfile:'public/assets/course-content.js',target:['es2020']});
await build({entryPoints:['tools/editor.js'],bundle:true,minify:true,outfile:'public/assets/editor.js',target:['es2020']});
await build({entryPoints:['tools/searchable-selects.js','tools/searchable-selects.css'],bundle:true,minify:true,outdir:'public/assets',target:['es2020']});
console.log('Admin editor bundle built.');
