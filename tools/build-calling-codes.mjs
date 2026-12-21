import fs from 'node:fs';
import path from 'node:path';
import {getCountries,getCountryCallingCode} from 'libphonenumber-js';

const names=new Intl.DisplayNames(['en'],{type:'region'});
const entries=getCountries().map(country=>[country,{name:names.of(country),code:getCountryCallingCode(country)}]).sort((a,b)=>a[1].name.localeCompare(b[1].name,'en'));
fs.mkdirSync('resources/data',{recursive:true});
fs.writeFileSync('resources/data/calling-codes.json',JSON.stringify(Object.fromEntries(entries),null,2)+'\n');
fs.mkdirSync('public/assets/flags',{recursive:true});
for(const [country] of entries){
    const filename=country.toLowerCase()+'.svg';
    // Ascension and Tristan da Cunha share the SH territory entry in the flag set.
    const flagFile=['AC','TA'].includes(country)?'sh.svg':filename;
    fs.copyFileSync(path.join('node_modules/flag-icons/flags/4x3',flagFile),path.join('public/assets/flags',filename));
}
fs.copyFileSync('node_modules/flag-icons/LICENSE','public/assets/flags/LICENSE');
console.log('Calling codes and local country flags built.');
