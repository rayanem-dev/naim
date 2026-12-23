'use strict';
/* Parcours navigateur (Playwright, Chromium) : brique Naïm en FR / EN / AR, clair / sombre, ordinateur / téléphone, mode vitrine et mode application.
 * Exige : zéro erreur JavaScript, zéro défilement horizontal, dir / lang justes, panneau dans l'écran, clavier, aucune injection HTML.
 * Prérequis : sh tools/assembler.sh ; usage : node tests/navigateur.js [--captures]  */
const { chromium } = require('playwright');
const { spawn } = require('child_process'); const fs = require('fs'); const os = require('os'); const path = require('path');
const racine = path.join(__dirname, '..');
const T = require(path.join(racine, 'brique/naim.js'))._textes;
const A = require(path.join(racine, 'public/accueil.js'))._textes;
const CAPTURES = process.argv.includes('--captures');
const PORT = 8900 + (process.pid % 90); const BASE = `http://127.0.0.1:${PORT}`;
const data = fs.mkdtempSync(path.join(os.tmpdir(), 'naim-nav-'));
let echecs = 0, n = 0;
const verif = (c, m) => { n++; if (!c) { echecs++; console.log('ÉCHEC : ' + m); } };

async function main() {
  const srv = spawn('php', ['-S', `127.0.0.1:${PORT}`, '-t', path.join(racine, '_site'), path.join(racine, 'tests/routeur.php')], { env: { ...process.env, NAIM_DATA: data, NAIM_ORIGINES_TEST: BASE, NAIM_LIMITE_MINUTE: '500', NAIM_LIMITE_JOUR: '5000' }, stdio: 'ignore' });
  for (let i = 0; i < 60; i++) { try { const r = await fetch(BASE + '/api/sante'); if (r.ok) break; } catch (e) { /* pas encore prêt */ } await new Promise((r) => setTimeout(r, 100)); }
  const browser = await chromium.launch();
  try {
    const vues = { bureau: { width: 1280, height: 800 }, telephone: { width: 390, height: 844 } };
    const dossier = path.join(racine, 'docs/captures'); if (CAPTURES) fs.mkdirSync(dossier, { recursive: true });
    const captures = new Set(['vitrine-fr-light-bureau', 'vitrine-en-dark-bureau', 'vitrine-ar-light-telephone', 'vitrine-ar-dark-telephone', 'sijil-fr-dark-telephone', 'sijil-en-light-bureau']);
    for (const app of ['vitrine', 'sijil']) for (const lang of ['fr', 'en', 'ar']) for (const theme of ['light', 'dark']) for (const [vue, taille] of Object.entries(vues)) {
      const nom = `${app}-${lang}-${theme}-${vue}`;
      const ctx = await browser.newContext({ viewport: taille, deviceScaleFactor: CAPTURES ? 2 : 1, isMobile: vue === 'telephone', hasTouch: vue === 'telephone' });
      const page = await ctx.newPage(); const erreurs = [];
      page.on('pageerror', (e) => erreurs.push('pageerror ' + e.message)); page.on('console', (m) => { if (m.type() === 'error') erreurs.push('console ' + m.text()); });
      page.on('dialog', (d) => { erreurs.push('dialog ' + d.message()); d.dismiss(); });
      await page.goto(`${BASE}/test/brique.html?app=${app}`);
      await page.evaluate(([l, t]) => { BasDePage.langue(l); BasDePage.theme(t); }, [lang, theme]);
      await page.click('#naim-bouton');
      await page.waitForSelector('#naim-panneau:not([hidden])');
      const html = await page.evaluate(() => ({ lang: document.documentElement.lang, dir: document.documentElement.dir, theme: document.documentElement.getAttribute('data-theme') }));
      verif(html.lang === lang && html.dir === (lang === 'ar' ? 'rtl' : 'ltr') && html.theme === theme, `${nom} : lang/dir/thème`);
      verif((await page.textContent('.naim-titre')) === T[lang].titre && (await page.textContent('.naim-note')) === T[lang].note, `${nom} : textes de la brique dans la bonne langue`);
      verif((await page.getAttribute('#naim-bouton', 'aria-expanded')) === 'true', `${nom} : aria-expanded`);
      verif((await page.$$eval('.naim-tete .naim-avatar svg, .naim-naim .naim-avatar svg', (n) => n.length)) >= 2, `${nom} : pastille d'icône de Naïm (en-tête et message)`);
      if (app === 'vitrine') {
        await page.click('.naim-puce >> nth=0');
        await page.waitForSelector('.naim-carte');
        const c = await page.$$eval('.naim-carte', (cs) => cs.map((x) => ({ t: x.querySelector('h3').textContent, e: x.querySelector('p').textContent, h: (x.querySelector('a.naim-lien') || {}).href || '', actions: [].map.call(x.querySelectorAll('.naim-action'), (a) => a.href) })));
        verif(c.length >= 1 && c.every((x) => x.t && x.e && x.h.startsWith('https://jawladev.com/')), `${nom} : cartes titre + extrait + lien source`);
        verif(c.some((x) => x.actions.some((h) => h.includes('jawladev.com'))), `${nom} : actions du mode vitrine (essai gratuit / formulaire)`);
        verif((await page.$$eval('.naim-carte a.naim-lien', (as) => as.map((a) => a.textContent))).every((x) => x === T[lang].lire), `${nom} : « Lire la suite » traduit`);
      } else {
        await page.fill('#naim-champ', { fr: 'Quelle est la capitale du Japon ?', en: 'What is the capital of Japan?', ar: 'ما هي عاصمة اليابان؟' }[lang]);
        await page.press('#naim-champ', 'Enter');
        await page.waitForSelector('.naim-actions a[href^="mailto:"]');
        const mail = await page.getAttribute('.naim-actions a[href^="mailto:"]', 'href');
        verif(mail.startsWith('mailto:sijil@jawladev.com?subject='), `${nom} : renvoi vers l'e-mail de l'application`);
        const bulles = await page.$$eval('.naim-bulle', (b) => b.map((x) => x.textContent));
        verif(/[؀-ۿ]/.test(bulles[bulles.length - 1]) === (lang === 'ar'), `${nom} : « pas d'information » dans la langue demandée`);
        verif((await page.$$eval('.naim-actions a', (as) => as.some((a) => a.href.includes('naim=') && a.href.includes('#contact/sijil')))), `${nom} : formulaire avec question préremplie`);
      }
      const geo = await page.evaluate(() => {
        const p = document.getElementById('naim-panneau').getBoundingClientRect(); const j = document.getElementById('naim-journal');
        const b = document.getElementById('naim-bouton').getBoundingClientRect(); const pr = document.querySelector('.bdp-prefs'); const r = pr ? pr.getBoundingClientRect() : null;
        const croise = r && !(b.right < r.left || b.left > r.right || b.bottom < r.top || b.top > r.bottom);
        return { defil: document.documentElement.scrollWidth - document.documentElement.clientWidth, gauche: p.left, droite: p.right, vw: innerWidth, haut: p.top, bas: p.bottom, vh: innerHeight, jdefil: j.scrollWidth - j.clientWidth, croise: !!croise, dir: getComputedStyle(document.getElementById('naim-panneau')).direction };
      });
      verif(geo.defil <= 0, `${nom} : aucun défilement horizontal de la page (${geo.defil})`);
      verif(geo.jdefil <= 0, `${nom} : aucun défilement horizontal dans le panneau`);
      verif(geo.gauche >= 0 && geo.droite <= geo.vw && geo.haut >= 0 && geo.bas <= geo.vh, `${nom} : panneau entièrement dans l'écran`);
      verif(!geo.croise, `${nom} : le bouton ne cache pas les sélecteurs de basdepage`);
      verif(geo.dir === (lang === 'ar' ? 'rtl' : 'ltr'), `${nom} : direction du panneau`);
      verif(erreurs.length === 0, `${nom} : zéro erreur JavaScript (${erreurs.join(' | ')})`);
      if (CAPTURES && captures.has(nom)) await page.screenshot({ path: path.join(dossier, nom + '.png') });
      await ctx.close();
    }

    // clavier + injection : une seule fois
    const ctx = await browser.newContext({ viewport: vues.bureau }); const page = await ctx.newPage(); const erreurs = [];
    page.on('pageerror', (e) => erreurs.push(e.message)); page.on('dialog', (d) => { erreurs.push('dialog'); d.dismiss(); });
    await page.goto(`${BASE}/test/brique.html?app=vitrine`);
    let atteint = false; for (let i = 0; i < 40 && !atteint; i++) { await page.keyboard.press('Tab'); atteint = await page.evaluate(() => document.activeElement && document.activeElement.id === 'naim-bouton'); }
    verif(atteint, 'clavier : le bouton est atteignable par Tab');
    await page.keyboard.press('Enter');
    verif(await page.evaluate(() => document.activeElement.id === 'naim-champ'), 'clavier : Entrée ouvre et place le curseur dans le champ');
    await page.keyboard.type('Comment vous contacter ?'); await page.keyboard.press('Enter');
    await page.waitForSelector('.naim-carte');
    await page.keyboard.press('Escape');
    verif(await page.evaluate(() => document.getElementById('naim-panneau').hidden && document.activeElement.id === 'naim-bouton' && document.getElementById('naim-bouton').getAttribute('aria-expanded') === 'false'), 'clavier : Échap ferme et rend le focus au bouton');
    // champ limité à 300 caractères
    await page.click('#naim-bouton'); verif((await page.getAttribute('#naim-champ', 'maxlength')) === '300', 'champ limité à 300 caractères');
    // réponse hostile du serveur : tout est du texte, jamais du HTML, et les adresses dangereuses sont ignorées
    await page.route('**/api/ask', (r) => r.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ ok: true, statut: 'reponse', reponses: [{ id: 'x', titre: '<img src=x onerror=alert(1)>Titre', extrait: '<script>alert(2)</script> extrait', url_source: 'javascript:alert(3)', actions: [{ type: 'demo', url: 'https://evil.example.org/' }, { type: 'demo', url: 'javascript:alert(4)' }, { type: 'formulaire', url: 'https://jawladev.com/#contact' }] }], contact: { email: 'x@evil.org', mailto: 'javascript:alert(5)', formulaire: 'data:text/html,<script>alert(6)</script>' } }) }));
    await page.fill('#naim-champ', 'test'); await page.press('#naim-champ', 'Enter'); await page.waitForSelector('.naim-carte h3:has-text("Titre")');
    const dom = await page.evaluate(() => ({ nodes: document.querySelectorAll('#naim-panneau img, #naim-panneau script, #naim-panneau iframe').length, dang: [].filter.call(document.querySelectorAll('#naim-panneau a'), (a) => !/^https:\/\/jawladev\.com\//.test(a.href) && !a.href.startsWith('mailto:')).length, texte: [].slice.call(document.querySelectorAll('.naim-carte')).pop().querySelector('h3').textContent, liens: [].slice.call(document.querySelectorAll('.naim-carte')).pop().querySelectorAll('a').length }));
    verif(dom.nodes === 0 && dom.dang === 0 && dom.texte.includes('<img') && dom.liens === 1, `injection HTML / adresses dangereuses neutralisées (${JSON.stringify(dom)})`);
    await page.unroute('**/api/ask');
    // erreurs réseau et limite : messages propres
    await page.route('**/api/ask', (r) => r.fulfill({ status: 429, contentType: 'application/json', body: JSON.stringify({ ok: false, erreur: 'limite', message: 'x' }) }));
    await page.fill('#naim-champ', 'encore'); await page.press('#naim-champ', 'Enter'); await page.waitForFunction((t) => document.querySelector('#naim-journal').textContent.includes(t), T.fr.erreurLimite);
    await page.unroute('**/api/ask'); await page.route('**/api/ask', (r) => r.abort());
    await page.fill('#naim-champ', 'panne'); await page.press('#naim-champ', 'Enter'); await page.waitForFunction((t) => document.querySelector('#naim-journal').textContent.includes(t), T.fr.erreurReseau);
    verif(erreurs.length === 0, 'clavier / injection : zéro erreur JavaScript (' + erreurs.join('|') + ')');
    await ctx.close();
    // ---------- page d'accueil (naim.jawladev.com) : sphère, écriture, voix, langues, téléphone ----------
    for (const [vue, taille, mob] of [['bureau', { width: 1280, height: 800 }, false], ['telephone', { width: 390, height: 844 }, true]]) {
      const ctx = await browser.newContext({ viewport: taille, isMobile: mob, hasTouch: mob, deviceScaleFactor: CAPTURES ? 2 : 1 });
      // dictée simulée : « parle » 80 ms après le démarrage, comme le navigateur le ferait
      await ctx.addInitScript(() => { window.SpeechRecognition = window.webkitSpeechRecognition = function () { const me = this; this.start = function () { setTimeout(() => me.onstart && me.onstart(), 5); setTimeout(() => { me.onresult && me.onresult({ results: [Object.assign([{ transcript: 'Comment contacter l\'équipe ?' }], { isFinal: true })] }); me.onend && me.onend(); }, 80); }; this.stop = function () {}; this.abort = function () {}; }; });
      const page = await ctx.newPage(); const erreurs = [];
      page.on('pageerror', (e) => erreurs.push('pageerror ' + e.message)); page.on('console', (m) => { if (m.type() === 'error') erreurs.push('console ' + m.text()); }); page.on('dialog', (d) => { erreurs.push('dialog'); d.dismiss(); });
      const nom = 'accueil-' + vue;
      await page.goto(`${BASE}/?lang=fr`); await page.waitForSelector('body.pret'); await page.waitForTimeout(400);
      verif(await page.evaluate(() => window.NaimAccueil.orbe.pixelsNonVides()) > 30, `${nom} : la sphère est dessinée`);
      verif((await page.textContent('h1')).includes('Naïm') && (await page.getAttribute('#champ', 'placeholder')) === A.fr.placeholder, `${nom} : titre et champ en français`);
      for (const l of ['en', 'ar', 'fr']) {
        await page.click(`.langue[data-l="${l}"]`);
        const h = await page.evaluate(() => ({ lang: document.documentElement.lang, dir: document.documentElement.dir, ph: document.getElementById('champ').placeholder, note: document.getElementById('note').textContent, etat: document.getElementById('etat').textContent }));
        verif(h.lang === l && h.dir === (l === 'ar' ? 'rtl' : 'ltr') && h.ph === A[l].placeholder && h.note.startsWith(A[l].note) && h.etat === A[l].repos, `${nom} : langue ${l} (lang, dir, champ, mentions, état)`);
      }
      verif(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth && document.body.scrollWidth <= window.innerWidth), `${nom} : aucun défilement horizontal`);
      if (CAPTURES && vue === 'bureau') await page.screenshot({ path: path.join(racine, 'docs/captures/accueil-fr-bureau.png') });
      if (CAPTURES && vue === 'telephone') await page.screenshot({ path: path.join(racine, 'docs/captures/accueil-fr-telephone.png') });
      // écriture
      await page.fill('#champ', 'Quelles applications proposez-vous ?'); await page.press('#champ', 'Enter'); await page.waitForSelector('#fil .carte');
      verif(await page.evaluate(() => document.body.classList.contains('avec-fil') && document.querySelectorAll('#fil .msg.vous').length === 1), `${nom} : la conversation s'affiche, la sphère se réduit`);
      verif(await page.evaluate(() => [].every.call(document.querySelectorAll('#fil .carte a.lien'), (a) => a.href.startsWith('https://jawladev.com/')) && document.documentElement.scrollWidth <= window.innerWidth), `${nom} : liens sources sur jawladev.com, pas de débordement`);
      // voix : un toucher sur la sphère, la dictée simulée envoie la question
      await page.click('#orbe'); await page.waitForFunction(() => document.querySelectorAll('#fil .msg.vous').length === 2); await page.waitForFunction(() => document.querySelectorAll('#fil .msg.naim').length === 2);
      verif((await page.$$eval('#fil .msg.vous', (m) => m[1].textContent)) === 'Comment contacter l\'équipe ?', `${nom} : la question dictée est envoyée`);
      // échange simple
      await page.fill('#champ', 'Salut !'); await page.press('#champ', 'Enter'); await page.waitForFunction(() => document.querySelectorAll('#fil .msg.naim').length === 3);
      verif((await page.$$eval('#fil .msg.naim', (m) => m[2].textContent)).includes('Naïm') && (await page.$$eval('#fil .msg.naim', (m) => m[2].querySelectorAll('.carte').length)) === 0, `${nom} : « Salut ! » reçoit une réponse de politesse, sans carte`);
      // réponse hostile : jamais du HTML
      await page.route('**/api/ask', (r) => r.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ ok: true, statut: 'reponse', reponses: [{ id: 'x', titre: '<img src=x onerror=alert(1)>Titre', extrait: '<script>alert(1)</script>', url_source: 'javascript:alert(1)', actions: [{ type: 'essai', url: 'https://evil.example.org/' }] }] }) }));
      await page.fill('#champ', 'test'); await page.press('#champ', 'Enter'); await page.waitForFunction(() => document.querySelectorAll('#fil .msg.naim').length === 4);
      const dom = await page.evaluate(() => ({ nodes: document.querySelectorAll('#fil img, #fil script, #fil iframe').length, liens: document.querySelectorAll('#fil .msg.naim:last-child a').length, texte: document.querySelector('#fil .msg.naim:last-child').textContent }));
      verif(dom.nodes === 0 && dom.liens === 0 && dom.texte.includes('<img'), `${nom} : réponse hostile neutralisée (${JSON.stringify(dom)})`);
      await page.unroute('**/api/ask');
      verif(erreurs.length === 0, `${nom} : zéro erreur JavaScript (${erreurs.join('|')})`);
      await ctx.close();
    }
  } finally { await browser.close(); srv.kill(); }
  console.log(`${n} vérifications navigateur, ${echecs} échec(s)`);
  process.exit(echecs ? 1 : 0);
}
main().catch((e) => { console.error(e); process.exit(2); });
