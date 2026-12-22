'use strict';
/* Aucune traduction ne manque : brique (FR / EN / AR), textes du moteur, bases (chaque passage existe dans les trois langues). */
const fs = require('fs'); const path = require('path'); const assert = require('assert');
const racine = path.join(__dirname, '..');
let n = 0; const ok = (c, m) => { n++; assert.ok(c, m); };

const T = require(path.join(racine, 'brique/naim.js'))._textes;
const cles = Object.keys(T.fr);
for (const l of ['en', 'ar']) {
  for (const k of cles) {
    ok(typeof T[l][k] === 'string' && T[l][k].trim() !== '', `brique : « ${k} » manque en ${l}`);
    const vars = (s) => (s.match(/\{[a-z]+\}/g) || []).sort().join();
    ok(vars(T[l][k]) === vars(T.fr[k]), `brique : variables de « ${k} » différentes en ${l}`);
  }
  ok(Object.keys(T[l]).length === cles.length, `brique : clés en trop en ${l}`);
}
ok(/[؀-ۿ]/.test(T.ar.titre + T.ar.note), 'brique : l\'arabe est en caractères arabes');

// page d'accueil (naim.jawladev.com)
const A = require(path.join(racine, 'public/accueil.js'))._textes;
for (const l of ['en', 'ar']) {
  for (const k of Object.keys(A.fr)) {
    ok(typeof A[l][k] === 'string' && A[l][k].trim() !== '', `accueil : « ${k} » manque en ${l}`);
    const vars = (x) => (x.match(/\{[a-z]+\}/g) || []).sort().join();
    ok(vars(A[l][k]) === vars(A.fr[k]), `accueil : variables de « ${k} » différentes en ${l}`);
  }
  ok(Object.keys(A[l]).length === Object.keys(A.fr).length, `accueil : clés en trop en ${l}`);
}
ok(/[؀-ۿ]/.test(A.ar.accroche + A.ar.note), 'accueil : l\'arabe est en caractères arabes');
const html = fs.readFileSync(path.join(racine, 'public/index.html'), 'utf8');
for (const [, k] of html.matchAll(/data-t(?:p|a)?="([a-zA-Z]+)"/g)) ok(A.fr[k] !== undefined, `accueil : la clé « ${k} » de index.html n'existe pas dans les textes`);

const M = JSON.parse(fs.readFileSync(path.join(racine, 'config/textes.json'), 'utf8'));
for (const [k, v] of Object.entries(M)) for (const l of ['fr', 'en', 'ar']) ok(typeof v[l] === 'string' && v[l].trim() !== '', `moteur : « ${k} » manque en ${l}`);
for (const k of ['sans_reponse', 'refus_prix', 'refus_interne', 'refus_injection']) for (const l of ['fr', 'en', 'ar']) ok(M[k][l].includes('{contact}'), `moteur : « ${k} » sans renvoi vers le contact en ${l}`);

for (const dir of fs.readdirSync(path.join(racine, 'bases'))) {
  const f = path.join(racine, 'bases', dir, 'passages.json'); if (!fs.existsSync(f)) continue;
  const par = {};
  for (const p of JSON.parse(fs.readFileSync(f, 'utf8'))) (par[p.id] = par[p.id] || {})[p.langue] = true;
  for (const [id, ls] of Object.entries(par)) ok(ls.fr && ls.en && ls.ar, `base ${dir} : « ${id} » n'existe pas dans les trois langues`);
  const syn = path.join(racine, 'bases', dir, 'synonymes.json');
  if (fs.existsSync(syn)) { const s = JSON.parse(fs.readFileSync(syn, 'utf8')); for (const l of ['fr', 'en', 'ar']) ok(Array.isArray(s[l]), `base ${dir} : synonymes ${l} absents`); }
}
console.log(`${n} vérifications de traduction : OK`);
