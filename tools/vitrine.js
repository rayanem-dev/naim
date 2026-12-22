#!/usr/bin/env node
/* Fiche de la vitrine → document au format naim-kb.json (contenu PUBLIC seulement : textes déjà publiés dans assets/data.js).
 * Usage : node tools/vitrine.js <assets/data.js> [sortie.json]
 * Aucun prix, aucun client, aucun document : l'ingestion (tools/ingerer.php) filtre encore avec config/interdits.json. */
'use strict';
const fs = require('fs'); const vm = require('vm');

const LANGUES = ['fr', 'en', 'ar'];
const RACINE = 'https://jawladev.com/';

function charger(fichier) {
  const sandbox = { window: {} };
  vm.createContext(sandbox);
  vm.runInContext(fs.readFileSync(fichier, 'utf8'), sandbox, { timeout: 5000 });
  return sandbox.window.PORTAL;
}
const t = (o, l) => (o && typeof o === 'object' ? (o[l] || o.fr || '') : (o || '')).toString().trim();
function nomCourt(a, l) { const s = String(a.name || a.id); const p = s.split(' / '); return l === 'ar' && p[1] ? p[1].trim() : p[0].trim(); }
function coupe(s, max) { s = s.replace(/\s+/g, ' ').trim(); if (s.length <= max) return s; const c = s.slice(0, max); const i = Math.max(c.lastIndexOf('. '), c.lastIndexOf('؛ '), c.lastIndexOf('; ')); return (i > 200 ? c.slice(0, i + 1) : c.replace(/\s+\S*$/, '') + '…'); }
const point = (s) => (/[.!?؟…]$/.test(s) ? s : s + '.');

// Une conclusion qui parle encore de démo, d'essai ou d'évaluation décrit l'ancien parcours : écartée tant que la vitrine ne l'a pas mise à jour
// (le seul parcours actuel est « Essayer gratuitement » : inscription, puis démo).
const ESSAI_PERIME = /d[eé]mo|d[eé]monstration|essai gratuit|free trial|trial|évaluation gratuite|عرض تجريبي|تجربة مجانية|تقييم مجاني/i;

const TEXTES = {
  essai: {
    fr: (n, gratuit) => gratuit ? n + ' est gratuit. Vous pouvez écrire à l\'équipe depuis la fiche de ' + n + ' pour poser une question.' : 'Pour essayer ' + n + ' gratuitement, utilisez le bouton « Essayer gratuitement » sur la fiche de ' + n + ' : une courte inscription, puis l\'accès à la démo vous est donné. Vous pouvez aussi écrire à l\'équipe pour poser une question.',
    en: (n, gratuit) => gratuit ? n + ' is free. You can write to the team from the ' + n + ' page to ask a question.' : 'To try ' + n + ' for free, use the "Try for free" button on the ' + n + ' page: a short sign-up, then you are given access to the demo. You can also write to the team to ask a question.',
    ar: (n, gratuit) => gratuit ? n + ' مجاني. يمكنكم مراسلة الفريق من صفحة ' + n + ' لطرح سؤال.' : 'لتجربة ' + n + ' مجانًا، استعملوا زر «جرّب مجانًا» في صفحة ' + n + ': تسجيل قصير ثم يُمنح لكم الوصول إلى العرض التجريبي. ويمكنكم أيضًا مراسلة الفريق لطرح سؤال.',
  },
  essaiGeneral: {
    titre: { fr: 'Comment essayer gratuitement ?', en: 'How to try for free?', ar: 'كيف أجرّب مجانًا؟' },
    texte: { fr: 'Pour essayer une application gratuitement, ouvrez sa fiche sur jawladev.com et utilisez le bouton « Essayer gratuitement » : une courte inscription, puis l\'accès à la démo vous est donné. Il n\'y a pas de démo ouverte sans inscription.', en: 'To try an application for free, open its page on jawladev.com and use the "Try for free" button: a short sign-up, then you are given access to the demo. There is no open demo without signing up.', ar: 'لتجربة تطبيق مجانًا، افتحوا صفحته في موقع jawladev.com واستعملوا زر «جرّب مجانًا»: تسجيل قصير ثم يُمنح لكم الوصول إلى العرض التجريبي. لا يوجد عرض تجريبي مفتوح دون تسجيل.' },
  },
  titreEssai: { fr: (n) => 'Essayer ' + n + ' gratuitement', en: (n) => 'Try ' + n + ' for free', ar: (n) => 'جرّب ' + n + ' مجانًا' },
  titreFonc: { fr: (n) => 'Ce que fait ' + n, en: (n) => 'What ' + n + ' does', ar: (n) => 'ماذا يقدم ' + n },
  titrePour: { fr: (n) => n + ' : pour qui ?', en: (n) => n + ': who is it for?', ar: (n) => n + ': لمن هو؟' },
  contact: {
    titre: { fr: 'Contacter l\'équipe JawlaDev', en: 'Contact the JawlaDev team', ar: 'التواصل مع فريق JawlaDev' },
    texte: { fr: 'Pour une question ou un essai gratuit, utilisez le formulaire de contact du site jawladev.com (choisissez l\'application concernée) ou écrivez à contact@jawladev.com. Il n\'y a pas d\'autre moyen de contact public.', en: 'For a question or a free trial, use the contact form on jawladev.com (choose the application concerned) or write to contact@jawladev.com. There is no other public way to get in touch.', ar: 'لطرح سؤال أو لتجربة مجانية، استعملوا نموذج الاتصال في موقع jawladev.com (اختاروا التطبيق المعني) أو راسلوا contact@jawladev.com. لا توجد وسيلة اتصال عمومية أخرى.' },
  },
  orient: { fr: 'Quelle application choisir ?', en: 'Which application should I choose?', ar: 'أي تطبيق أختار؟' },
};

function construire(P) {
  const passages = []; const applis = {};
  const add = (id, langue, titre, texte, url, cible) => {
    texte = coupe(texte, 1190); if (texte.length < 40 || titre.length < 3) return;
    const p = { id, langue, titre: coupe(titre, 118), texte, url, audience: 'utilisateur' }; if (cible) p.cible = cible; passages.push(p);
  };
  for (const a of P.apps) {
    applis[a.id] = { id: a.id, nom: nomCourt(a, 'fr'), url: a.url || '', gratuit: !!a.gratuit, nodemo: !!a.nodemo };
    const fiche = RACINE + '#' + a.id;
    for (const l of LANGUES) {
      const n = nomCourt(a, l);
      add(a.id + '-presentation', l, n + ' : ' + t(a.tagline, l), t(a.desc, l), fiche, a.id);
      const pts = (a.points || []).map((x) => point(t(x, l))).filter(Boolean);
      if (pts.length) add(a.id + '-points', l, TEXTES.titreFonc[l](n), pts.join(' '), fiche, a.id);
      if (a.pitch && a.pitch.intro) add(a.id + '-pour-qui', l, TEXTES.titrePour[l](n), t(a.pitch.intro, l), fiche, a.id);
      ((a.pitch && a.pitch.groups) || []).forEach((g, i) => {
        const items = (g.items || []).map((x) => point(t(x, l))).filter(Boolean);
        if (items.length) add(a.id + '-fonction-' + (i + 1), l, n + ' : ' + t(g.t, l), items.join(' '), fiche, a.id);
      });
      if (a.pitch && a.pitch.outro && !ESSAI_PERIME.test(LANGUES.map((x) => t(a.pitch.outro, x)).join(' '))) add(a.id + '-conclusion', l, n + ' : ' + t(a.tagline, l), t(a.pitch.outro, l), fiche, a.id);
      add(a.id + '-essai', l, TEXTES.titreEssai[l](n), TEXTES.essai[l](n, !!a.gratuit), fiche, a.id);
    }
  }
  for (const l of LANGUES) {
    // orientation : une ligne par application (accroche publiée)
    const lignes = P.apps.map((a) => nomCourt(a, l) + ' : ' + point(t(a.tagline, l)));
    for (let i = 0, k = 1; i < lignes.length; i += 4, k++) add('orientation-' + k, l, TEXTES.orient[l], lignes.slice(i, i + 4).join(' '), RACINE, null);
    (P.services || []).forEach((s, i) => add('service-' + (i + 1), l, t(s.name, l), t(s.desc, l), RACINE + '#services', null));
    const ligne = (s) => t(s.name, l) + ' : ' + point(t(s.desc, l));
    if ((P.why || []).length) add('pourquoi', l, { fr: 'Pourquoi choisir JawlaDev ?', en: 'Why choose JawlaDev?', ar: 'لماذا تختار JawlaDev؟' }[l], P.why.map(ligne).join(' '), RACINE, null);
    if ((P.process || []).length) add('methode', l, { fr: 'Comment travaillons-nous ?', en: 'How do we work?', ar: 'كيف نعمل؟' }[l], P.process.map(ligne).join(' '), RACINE, null);
    add('essai-gratuit', l, TEXTES.essaiGeneral.titre[l], TEXTES.essaiGeneral.texte[l], RACINE, null);
    add('contact', l, TEXTES.contact.titre[l], TEXTES.contact.texte[l], RACINE + '#contact', null);
  }
  // chaque passage doit exister dans les trois langues (sinon il est écarté, avec un avertissement)
  const par = {}; passages.forEach((p) => { (par[p.id] = par[p.id] || {})[p.langue] = true; });
  const complets = passages.filter((p) => { const ok = LANGUES.every((l) => par[p.id][l]); if (!ok && p.langue === 'fr') console.error('avertissement : ' + p.id + ' écarté (traduction manquante)'); return ok; });
  return { schema: 1, appli: 'vitrine', version: String(P.version), passages: complets, applis };
}

if (require.main === module) {
  const [, , src, out] = process.argv;
  if (!src) { console.error('usage : node tools/vitrine.js <data.js> [sortie.json]'); process.exit(2); }
  const doc = construire(charger(src));
  const s = JSON.stringify(doc, null, 1);
  if (out) fs.writeFileSync(out, s + '\n'); else process.stdout.write(s + '\n');
  console.error('vitrine : ' + doc.passages.length + ' passages, version ' + doc.version);
}
module.exports = { construire, charger };
