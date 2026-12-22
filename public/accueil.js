/*! Page d'accueil de Naïm (naim.jawladev.com) : sphère interactive, voix et écriture. Aucune dépendance, aucun innerHTML avec des données.
 *  Voix : reconnaissance (SpeechRecognition) et lecture (speechSynthesis) assurées par le NAVIGATEUR, jamais par le serveur de Naïm.
 *  Phase 1 : les réponses sont les passages publiés, affichés tels quels (aucune phrase générée, aucune IA). */
(function (racine, fabrique) {
  if (typeof module === 'object' && module.exports) module.exports = fabrique(null);
  else fabrique(racine);
})(typeof self !== 'undefined' ? self : this, function (win) {
  'use strict';

  var QUESTION_MAX = 300;
  var APPLIS = { vitrine: 'JawlaDev', siraj: 'Siraj', sijil: 'Sijil', darsy: 'Darsy+', horeca: 'Horeca', boutika: 'Boutika', pompa: 'Pompa', insaat: 'Insaat', mahd: 'Mahd', domino: 'Domino' };

  var T = {
    fr: {
      baseline: 'L\'assistant de JawlaDev', accroche: 'Posez-moi une question sur nos applications.',
      repos: 'Touchez la sphère pour me parler, ou écrivez ci-dessous.', ecoute: 'Je vous écoute…', cherche: 'Je cherche dans l\'aide publiée…', trouve: 'Voici ce que j\'ai trouvé.', parle: 'Je vous réponds à voix haute…',
      vocalAbsent: 'La dictée vocale n\'est pas disponible sur ce navigateur : écrivez votre question.', vocalRefus: 'Le micro n\'est pas autorisé : écrivez votre question ou autorisez le micro.', vocalRien: 'Je n\'ai rien entendu. Touchez la sphère et réessayez.',
      erreurReseau: 'Je n\'ai pas pu joindre le moteur. Réessayez dans un instant.', erreurLimite: 'Trop de questions en peu de temps. Patientez une minute.', erreurLongue: 'Question trop longue (300 caractères au plus).',
      orbe: 'Parler à Naïm', orbeStop: 'Arrêter l\'écoute', placeholder: 'Écrivez votre question…', champ: 'Votre question', envoyer: 'Envoyer',
      voixCouper: 'Couper la voix de Naïm', voixActiver: 'Activer la voix de Naïm', lire: 'Lire la suite', vous: 'Vous', reponseDe: 'Réponse de Naïm',
      essai: 'Essayer gratuitement', ouvrir: 'Ouvrir l\'application', formulaire: 'Contacter l\'équipe', ecrire: 'Écrire à {email}', suggestions: 'Questions fréquentes',
      s1: 'Quelles applications proposez-vous ?', s2: 'Comment essayer gratuitement ?', s3: 'Quelle application pour mon commerce ?',
      savoirs: 'Je connais', savoirsBientot: 'Bientôt', choisir: 'Parler de {app}', cible: 'Je réponds maintenant sur {app}.', langues: 'Langue',
      note: 'Assistant automatique : il ne cite que l\'aide publiée. Aucune conversation conservée. Pas de données personnelles.', noteVocale: 'La dictée vocale est assurée par votre navigateur.',
      site: 'Retour à jawladev.com', version: 'version {v}', noscript: 'Naïm a besoin de JavaScript. Vous pouvez écrire à contact@jawladev.com.'
    },
    en: {
      baseline: 'JawlaDev\'s assistant', accroche: 'Ask me a question about our applications.',
      repos: 'Tap the sphere to talk to me, or type below.', ecoute: 'I\'m listening…', cherche: 'Searching the published help…', trouve: 'Here is what I found.', parle: 'Answering out loud…',
      vocalAbsent: 'Voice dictation is not available in this browser: please type your question.', vocalRefus: 'The microphone is not allowed: type your question or allow the microphone.', vocalRien: 'I didn\'t hear anything. Tap the sphere and try again.',
      erreurReseau: 'I couldn\'t reach the engine. Please try again in a moment.', erreurLimite: 'Too many questions in a short time. Please wait a minute.', erreurLongue: 'Question too long (300 characters at most).',
      orbe: 'Talk to Naïm', orbeStop: 'Stop listening', placeholder: 'Type your question…', champ: 'Your question', envoyer: 'Send',
      voixCouper: 'Mute Naïm\'s voice', voixActiver: 'Turn on Naïm\'s voice', lire: 'Read more', vous: 'You', reponseDe: 'Naïm\'s answer',
      essai: 'Try for free', ouvrir: 'Open the application', formulaire: 'Contact the team', ecrire: 'Write to {email}', suggestions: 'Frequent questions',
      s1: 'Which applications do you offer?', s2: 'How can I try for free?', s3: 'Which application for my shop?',
      savoirs: 'I know about', savoirsBientot: 'Soon', choisir: 'Talk about {app}', cible: 'I\'m now answering about {app}.', langues: 'Language',
      note: 'Automatic assistant: it only quotes the published help. No conversation kept. No personal data please.', noteVocale: 'Voice dictation is provided by your browser.',
      site: 'Back to jawladev.com', version: 'version {v}', noscript: 'Naïm needs JavaScript. You can write to contact@jawladev.com.'
    },
    ar: {
      baseline: 'مساعد JawlaDev', accroche: 'اطرحوا عليّ سؤالاً عن تطبيقاتنا.',
      repos: 'المسوا الكرة للتحدث معي، أو اكتبوا في الأسفل.', ecoute: 'أنا أسمعكم…', cherche: 'أبحث في المساعدة المنشورة…', trouve: 'هذا ما وجدته.', parle: 'أجيبكم بصوت مسموع…',
      vocalAbsent: 'الإملاء الصوتي غير متاح في هذا المتصفح: اكتبوا سؤالكم.', vocalRefus: 'الميكروفون غير مسموح به: اكتبوا سؤالكم أو اسمحوا بالميكروفون.', vocalRien: 'لم أسمع شيئًا. المسوا الكرة وأعيدوا المحاولة.',
      erreurReseau: 'تعذّر الوصول إلى المحرك. أعيدوا المحاولة بعد قليل.', erreurLimite: 'أسئلة كثيرة في وقت قصير. انتظروا دقيقة.', erreurLongue: 'السؤال طويل جدًا (300 حرف كحد أقصى).',
      orbe: 'تحدّث إلى نعيم', orbeStop: 'إيقاف الاستماع', placeholder: 'اكتبوا سؤالكم…', champ: 'سؤالكم', envoyer: 'إرسال',
      voixCouper: 'كتم صوت نعيم', voixActiver: 'تفعيل صوت نعيم', lire: 'اقرأ المزيد', vous: 'أنتم', reponseDe: 'جواب نعيم',
      essai: 'جرّب مجانًا', ouvrir: 'افتح التطبيق', formulaire: 'تواصل مع الفريق', ecrire: 'راسل {email}', suggestions: 'أسئلة شائعة',
      s1: 'ما التطبيقات التي تقدمونها؟', s2: 'كيف أجرّب مجانًا؟', s3: 'أي تطبيق يناسب متجري؟',
      savoirs: 'أعرف عن', savoirsBientot: 'قريبًا', choisir: 'تحدّث عن {app}', cible: 'أجيب الآن عن {app}.', langues: 'اللغة',
      note: 'مساعد آلي: لا يقتبس إلا من المساعدة المنشورة. لا تُحفظ أي محادثة. لا بيانات شخصية.', noteVocale: 'الإملاء الصوتي يوفّره متصفحكم.',
      site: 'العودة إلى jawladev.com', version: 'الإصدار {v}', noscript: 'يحتاج نعيم إلى جافاسكريبت. يمكنكم مراسلة contact@jawladev.com.'
    }
  };

  /* ------------------------------------------------------------------ sphère ------------------------------------------------------------------ */
  function creerOrbe(canvas, mouvement) {
    var ctx = canvas.getContext('2d'); var N = 190, pts = [], liens = [], i, j;
    for (i = 0; i < N; i++) { var y = 1 - (i / (N - 1)) * 2, r = Math.sqrt(1 - y * y), th = Math.PI * (3 - Math.sqrt(5)) * i; pts.push({ x: Math.cos(th) * r, y: y, z: Math.sin(th) * r, o: i % 13 === 0, ph: (i * 7.31) % 6.283 }); }
    for (i = 0; i < N; i++) for (j = i + 1; j < N; j++) { var dx = pts[i].x - pts[j].x, dy = pts[i].y - pts[j].y, dz = pts[i].z - pts[j].z; if (dx * dx + dy * dy + dz * dz < 0.13) liens.push([i, j]); }
    var S = { etat: 'repos', rot: 0.6, tiltX: 0.32, tiltY: 0, cx: 0.32, cy: 0, w: 0, h: 0, dpr: 1, raf: 0, t: 0, dernier: 0, energie: 0, vit: 0.16 };
    function taille() {
      var b = canvas.getBoundingClientRect(); S.dpr = Math.min(win.devicePixelRatio || 1, 2); S.w = Math.max(1, b.width); S.h = Math.max(1, b.height);
      canvas.width = Math.round(S.w * S.dpr); canvas.height = Math.round(S.h * S.dpr); dessiner();
    }
    function couleurs(e) { return e === 'reflechit' ? { halo: '232,137,43', pt: '255,196,128' } : { halo: '61,143,217', pt: '140,200,255' }; }
    function dessiner() {
      var c = ctx, w = S.w, h = S.h, e = S.etat, col = couleurs(e); c.setTransform(S.dpr, 0, 0, S.dpr, 0, 0); c.clearRect(0, 0, w, h);
      var pouls = e === 'ecoute' ? 0.045 * Math.sin(S.t * 6) + S.energie * 0.04 : e === 'parle' ? 0.05 * Math.sin(S.t * 9) : e === 'reflechit' ? 0.02 * Math.sin(S.t * 12) : 0.014 * Math.sin(S.t * 1.6);
      var R = Math.min(w, h) * 0.4 * (1 + pouls), cx = w / 2, cy = h / 2;
      var g = c.createRadialGradient(cx, cy, R * 0.1, cx, cy, R * 1.24); g.addColorStop(0, 'rgba(' + col.halo + ',.34)'); g.addColorStop(0.5, 'rgba(' + col.halo + ',.10)'); g.addColorStop(1, 'rgba(' + col.halo + ',0)');
      c.fillStyle = g; c.fillRect(0, 0, w, h);
      // corps de la sphère
      var g2 = c.createRadialGradient(cx - R * 0.3, cy - R * 0.35, R * 0.1, cx, cy, R * 1.02); g2.addColorStop(0, 'rgba(40,90,150,.55)'); g2.addColorStop(1, 'rgba(6,16,32,.78)');
      c.beginPath(); c.arc(cx, cy, R, 0, 6.2832); c.fillStyle = g2; c.fill(); c.lineWidth = 1.2; c.strokeStyle = 'rgba(' + col.halo + ',.55)'; c.stroke();
      // anneaux (écoute / parole)
      if (e === 'ecoute' || e === 'parle') {
        for (var k = 0; k < 3; k++) { var p = ((S.t * (e === 'ecoute' ? 0.7 : 1.1)) + k / 3) % 1; c.beginPath(); c.arc(cx, cy, R * (1.03 + p * 0.17), 0, 6.2832); c.strokeStyle = 'rgba(' + (e === 'ecoute' ? '232,137,43' : '61,143,217') + ',' + (0.5 * (1 - p)).toFixed(3) + ')'; c.lineWidth = 2; c.stroke(); }
      }
      // rotation + inclinaison
      var cr = Math.cos(S.rot), sr = Math.sin(S.rot), ct = Math.cos(S.tiltX), st = Math.sin(S.tiltX), cu = Math.cos(S.tiltY), su = Math.sin(S.tiltY), P = new Array(N), n, p3;
      for (n = 0; n < N; n++) {
        p3 = pts[n]; var jit = e === 'reflechit' ? 0.035 * Math.sin(S.t * 7 + p3.ph) : e === 'ecoute' ? 0.02 * Math.sin(S.t * 5 + p3.ph) * (1 + S.energie) : 0;
        var x = p3.x * (1 + jit), y2 = p3.y * (1 + jit), z = p3.z * (1 + jit);
        var x1 = x * cr + z * sr, z1 = -x * sr + z * cr; var y1 = y2 * ct - z1 * st, z2 = y2 * st + z1 * ct; var x2 = x1 * cu + z2 * su, z3 = -x1 * su + z2 * cu;
        var persp = 1 / (1 - z3 * 0.28); P[n] = { x: cx + x2 * R * persp, y: cy + y1 * R * persp, z: z3, o: p3.o };
      }
      c.lineWidth = 1; var L;
      for (n = 0; n < liens.length; n++) {
        L = liens[n]; var a = P[L[0]], b = P[L[1]]; var d = (a.z + b.z) / 2; var al = 0.05 + 0.4 * (d + 1) / 2;
        c.strokeStyle = 'rgba(' + col.pt + ',' + al.toFixed(3) + ')'; c.beginPath(); c.moveTo(a.x, a.y); c.lineTo(b.x, b.y); c.stroke();
      }
      for (n = 0; n < N; n++) {
        var q = P[n], prof = (q.z + 1) / 2, rayon = (q.o ? 2.8 : 1.6) * (0.6 + prof * 0.9) * Math.max(0.7, R / 160);
        c.beginPath(); c.arc(q.x, q.y, rayon, 0, 6.2832); c.fillStyle = q.o ? 'rgba(232,137,43,' + (0.35 + prof * 0.65).toFixed(2) + ')' : 'rgba(' + col.pt + ',' + (0.2 + prof * 0.75).toFixed(2) + ')'; c.fill();
        if (q.o && prof > 0.45) { c.beginPath(); c.arc(q.x, q.y, rayon * 3.2, 0, 6.2832); c.fillStyle = 'rgba(232,137,43,.12)'; c.fill(); }
      }
      // noyau lumineux
      var g3 = c.createRadialGradient(cx, cy, 0, cx, cy, R * 0.32); g3.addColorStop(0, e === 'reflechit' ? 'rgba(255,190,110,.9)' : 'rgba(180,225,255,.85)'); g3.addColorStop(1, 'rgba(' + col.halo + ',0)');
      c.fillStyle = g3; c.beginPath(); c.arc(cx, cy, R * 0.32, 0, 6.2832); c.fill();
    }
    function boucle(ts) {
      var dt = Math.min(0.05, (ts - (S.dernier || ts)) / 1000); S.dernier = ts; S.t += dt;
      var vit = S.etat === 'reflechit' ? 1.5 : S.etat === 'ecoute' ? 0.5 : S.etat === 'parle' ? 0.4 : 0.16; S.vit += (vit - S.vit) * Math.min(1, dt * 3); S.rot += S.vit * dt;
      S.tiltX += (S.cx - S.tiltX) * Math.min(1, dt * 4); S.tiltY += (S.cy - S.tiltY) * Math.min(1, dt * 4); S.energie += ((S.etat === 'ecoute' ? 0.5 + 0.5 * Math.sin(S.t * 3.3) : 0) - S.energie) * Math.min(1, dt * 6);
      dessiner(); S.raf = win.requestAnimationFrame(boucle);
    }
    function demarrer() { if (!mouvement || S.raf) return; S.dernier = 0; S.raf = win.requestAnimationFrame(boucle); }
    function arreter() { if (S.raf) { win.cancelAnimationFrame(S.raf); S.raf = 0; } }
    return {
      taille: taille, demarrer: demarrer, arreter: arreter,
      etat: function (e) { S.etat = e; if (!mouvement) dessiner(); },
      pointeur: function (px, py) { S.cy = (px - 0.5) * 0.7; S.cx = 0.32 + (py - 0.5) * 0.45; if (!mouvement) dessiner(); },
      pixelsNonVides: function () { var d = ctx.getImageData(0, 0, canvas.width, canvas.height).data, k = 0; for (var q = 3; q < d.length; q += 4 * 97) if (d[q] > 0) k++; return k; }
    };
  }

  function creerFond(canvas, mouvement) {
    var ctx = canvas.getContext('2d'), pts = [], w = 0, h = 0, dpr = 1, raf = 0, dernier = 0, i;
    function init() { pts = []; var n = Math.round(Math.min(90, Math.max(30, (w * h) / 24000))); for (i = 0; i < n; i++) pts.push({ x: Math.random() * w, y: Math.random() * h, vx: (Math.random() - 0.5) * 12, vy: (Math.random() - 0.5) * 12, o: Math.random() < 0.08 }); }
    function taille() { dpr = Math.min(win.devicePixelRatio || 1, 2); w = win.innerWidth; h = win.innerHeight; canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr); init(); dessiner(); }
    function dessiner() {
      var c = ctx; c.setTransform(dpr, 0, 0, dpr, 0, 0); c.clearRect(0, 0, w, h); var a, b, d, k;
      for (i = 0; i < pts.length; i++) { a = pts[i]; for (k = i + 1; k < pts.length; k++) { b = pts[k]; d = Math.hypot(a.x - b.x, a.y - b.y); if (d < 150) { c.strokeStyle = 'rgba(90,160,225,' + (0.16 * (1 - d / 150)).toFixed(3) + ')'; c.lineWidth = 1; c.beginPath(); c.moveTo(a.x, a.y); c.lineTo(b.x, b.y); c.stroke(); } } }
      for (i = 0; i < pts.length; i++) { a = pts[i]; c.beginPath(); c.arc(a.x, a.y, a.o ? 2.2 : 1.3, 0, 6.2832); c.fillStyle = a.o ? 'rgba(232,137,43,.55)' : 'rgba(140,200,255,.4)'; c.fill(); }
    }
    function boucle(ts) {
      var dt = Math.min(0.05, (ts - (dernier || ts)) / 1000); dernier = ts;
      for (i = 0; i < pts.length; i++) { var p = pts[i]; p.x += p.vx * dt; p.y += p.vy * dt; if (p.x < -10) p.x = w + 10; else if (p.x > w + 10) p.x = -10; if (p.y < -10) p.y = h + 10; else if (p.y > h + 10) p.y = -10; }
      dessiner(); raf = win.requestAnimationFrame(boucle);
    }
    return { taille: taille, demarrer: function () { if (mouvement && !raf) { dernier = 0; raf = win.requestAnimationFrame(boucle); } }, arreter: function () { if (raf) { win.cancelAnimationFrame(raf); raf = 0; } } };
  }

  /* ------------------------------------------------------------------ page ------------------------------------------------------------------ */
  function demarrerPage() {
    var doc = win.document, $ = function (id) { return doc.getElementById(id); };
    var mouvement = !(win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var etat = { langue: 'fr', app: 'vitrine', occupe: false, voixCoupee: false, ecoute: null, parle: false, historique: [], apps: {}, premiereQuestion: false, parVoix: false };
    var SR = win.SpeechRecognition || win.webkitSpeechRecognition, synth = win.speechSynthesis || null;
    var orbe = creerOrbe($('orbe-canvas'), mouvement), fond = creerFond($('fond'), mouvement);
    function t(cle, v) { var s = (T[etat.langue] && T[etat.langue][cle]) || T.fr[cle] || cle; if (v) Object.keys(v).forEach(function (k) { s = s.split('{' + k + '}').join(v[k]); }); return s; }
    function el(tag, cls, texte, attrs) { var n = doc.createElement(tag); if (cls) n.className = cls; if (texte != null) n.textContent = texte; if (attrs) Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); }); return n; }
    function urlSure(u, mail) {
      if (typeof u !== 'string' || u.length > 600) return null;
      if (mail && /^mailto:[^\s<>"']+$/i.test(u)) return u;
      try { var x = new win.URL(u, 'https://jawladev.com/'); if (x.protocol === 'https:' && /(^|\.)jawladev\.com$/.test(x.hostname)) return x.href; } catch (e) { /* adresse invalide */ }
      return null;
    }
    function lien(cls, texte, href, mail) { var h = urlSure(href, mail); if (!h) return null; var a = el('a', cls, texte, { href: h }); if (h.indexOf('mailto:') !== 0) { a.target = '_blank'; a.rel = 'noopener noreferrer'; } return a; }

    /* --- état visible (classe sur <body>, sphère, message) --- */
    var messageEtat = $('etat');
    function mettre(e, cle) {
      doc.body.className = doc.body.className.replace(/\betat-\S+/g, '').trim() + ' etat-' + e; orbe.etat(e);
      var o = $('orbe'); var ecoute = e === 'ecoute'; o.setAttribute('aria-pressed', ecoute ? 'true' : 'false'); o.setAttribute('aria-label', ecoute ? t('orbeStop') : t('orbe'));
      if (cle) messageEtat.textContent = t(cle);
    }
    function repos() { mettre('repos', etat.premiereQuestion ? 'trouve' : 'repos'); }

    /* --- langue --- */
    function appliquer() {
      var h = doc.documentElement; h.lang = etat.langue; h.dir = etat.langue === 'ar' ? 'rtl' : 'ltr';
      [].forEach.call(doc.querySelectorAll('[data-t]'), function (n) { n.textContent = t(n.getAttribute('data-t')); });
      [].forEach.call(doc.querySelectorAll('[data-tp]'), function (n) { n.setAttribute('placeholder', t(n.getAttribute('data-tp'))); });
      [].forEach.call(doc.querySelectorAll('[data-ta]'), function (n) { n.setAttribute('aria-label', t(n.getAttribute('data-ta'))); });
      [].forEach.call(doc.querySelectorAll('.langue'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-l') === etat.langue ? 'true' : 'false'); });
      $('note').textContent = t('note') + (SR ? ' ' + t('noteVocale') : '');
      majVoixBouton(); majSuggestions(); majSavoirs(); majVersion();
      if (!etat.occupe && !etat.ecoute) { var cur = /\betat-(\S+)/.exec(doc.body.className); mettre(cur ? cur[1] : 'repos', etat.premiereQuestion ? 'trouve' : 'repos'); }
    }
    function choisirLangue(l) { if (!T[l]) return; etat.langue = l; arreterVoix(); appliquer(); }

    /* --- suggestions et savoirs --- */
    function majSuggestions() {
      var box = $('suggestions'); box.textContent = ''; box.setAttribute('aria-label', t('suggestions')); if (etat.premiereQuestion) { box.hidden = true; return; } box.hidden = false;
      ['s1', 's2', 's3'].forEach(function (k) { var b = el('button', 'puce', t(k), { type: 'button' }); b.addEventListener('click', function () { envoyer(b.textContent, false); }); box.appendChild(b); });
    }
    var verMem = '';
    function majVersion() { $('version').textContent = verMem ? t('version', { v: verMem }) : ''; }
    function majSavoirs() {
      var box = $('savoirs'); box.textContent = ''; var ids = Object.keys(APPLIS), allumes = ids.filter(function (id) { return etat.apps[id] > 0; });
      if (!ids.some(function (id) { return id in etat.apps; })) { box.hidden = true; return; } box.hidden = false;
      box.appendChild(el('span', 'savoirs-titre', t('savoirs')));
      ids.forEach(function (id) {
        if (!(id in etat.apps)) return; var vif = etat.apps[id] > 0;
        if (vif && allumes.length > 1) { var b = el('button', 'savoir vif' + (etat.app === id ? ' actif' : ''), APPLIS[id], { type: 'button', dir: 'ltr', 'aria-pressed': etat.app === id ? 'true' : 'false', title: t('choisir', { app: APPLIS[id] }) }); b.addEventListener('click', function () { if (etat.app === id) return; etat.app = id; etat.historique = []; messageEtat.textContent = t('cible', { app: APPLIS[id] }); majSavoirs(); }); box.appendChild(b); }
        else if (vif) box.appendChild(el('span', 'savoir vif', APPLIS[id], { dir: 'ltr' }));
        else box.appendChild(el('span', 'savoir bientot', APPLIS[id], { dir: 'ltr', title: t('savoirsBientot') }));
      });
    }

    /* --- fil de la conversation --- */
    var fil = $('fil');
    function ajouter(n) { fil.appendChild(n); while (fil.children.length > 14) fil.removeChild(fil.firstChild); fil.scrollTop = fil.scrollHeight; doc.body.classList.add('avec-fil'); return n; }
    function messageVous(q) { return ajouter(el('div', 'msg vous', q, { 'aria-label': t('vous') })); }
    function carte(r) {
      var c = el('article', 'carte'); c.appendChild(el('h3', '', r.titre)); c.appendChild(el('p', '', r.extrait));
      var l = lien('lien', t('lire'), r.url_source); if (l) c.appendChild(l);
      if (Array.isArray(r.actions) && r.actions.length) {
        var box = el('div', 'actions'), cles = { essai: 'essai', ouvrir: 'ouvrir', formulaire: 'formulaire' };
        r.actions.forEach(function (a) { if (!a || !cles[a.type]) return; var x = lien('action' + (a.type === 'essai' ? ' primaire' : ''), t(cles[a.type]), a.url); if (x) box.appendChild(x); });
        if (box.childNodes.length) c.appendChild(box);
      }
      return c;
    }
    function contacts(ct) {
      var box = el('div', 'actions'); if (!ct) return box;
      var m = lien('action primaire', t('ecrire', { email: String(ct.email || '') }), ct.mailto, true); if (m) box.appendChild(m);
      var f = lien('action', t('formulaire'), ct.formulaire); if (f) box.appendChild(f); return box;
    }
    function afficher(r) {
      var m = el('div', 'msg naim', null, { 'aria-label': t('reponseDe') });
      if (r.statut === 'reponse') { if (r.reponse) m.appendChild(el('p', 'bulle', r.reponse)); (r.reponses || []).forEach(function (x) { m.appendChild(carte(x)); }); }
      else { m.appendChild(el('p', 'bulle', r.message || '')); var c = contacts(r.contact); if (c.childNodes.length) m.appendChild(c); }
      ajouter(m); fil.scrollTop = Math.max(0, m.offsetTop - 4); return m;
    }
    function messageSimple(texte) { return ajouter(el('div', 'msg naim', null)).appendChild(el('p', 'bulle', texte)); }

    /* --- voix de Naïm (lecture) --- */
    function majVoixBouton() { var b = $('voix'); if (!synth) { b.hidden = true; return; } b.hidden = false; b.setAttribute('aria-pressed', etat.voixCoupee ? 'true' : 'false'); var l = t(etat.voixCoupee ? 'voixActiver' : 'voixCouper'); b.setAttribute('aria-label', l); b.setAttribute('title', l); }
    function arreterVoix() { if (synth && synth.speaking) synth.cancel(); etat.parle = false; }
    function lire(r) {
      if (!synth || etat.voixCoupee || !etat.parVoix) return;
      var texte = r.statut === 'reponse' ? (r.reponse || (r.reponses && r.reponses[0] ? r.reponses[0].titre + '. ' + r.reponses[0].extrait : '')) : (r.message || '');
      texte = String(texte).slice(0, 420); if (!texte) return; arreterVoix();
      var u = new win.SpeechSynthesisUtterance(texte); u.lang = { fr: 'fr-FR', en: 'en-US', ar: 'ar-SA' }[etat.langue]; u.rate = 1.02;
      u.onstart = function () { etat.parle = true; mettre('parle', 'parle'); }; u.onend = u.onerror = function () { etat.parle = false; if (!etat.occupe && !etat.ecoute) repos(); };
      synth.speak(u);
    }

    /* --- question --- */
    function envoyer(q, voix) {
      q = String(q || '').replace(/\s+/g, ' ').trim(); if (!q || etat.occupe) return;
      if (q.length > QUESTION_MAX) { messageSimple(t('erreurLongue')); return; }
      arreterVoix(); if (etat.ecoute) { try { etat.ecoute.abort(); } catch (e) { /* déjà arrêtée */ } etat.ecoute = null; }
      etat.parVoix = !!voix; etat.occupe = true; $('envoyer').disabled = true; $('champ').value = ''; etat.premiereQuestion = true; $('suggestions').hidden = true;
      messageVous(q); mettre('reflechit', 'cherche');
      var corps = JSON.stringify({ app: etat.app, lang: etat.langue, question: q, historique: etat.historique.slice(-4) });
      etat.historique.push(q); if (etat.historique.length > 4) etat.historique.shift();
      var ctrl = typeof win.AbortController === 'function' ? new win.AbortController() : null, minuteur = win.setTimeout(function () { if (ctrl) ctrl.abort(); }, 15000), debut = Date.now();
      win.fetch('/api/ask', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: corps, signal: ctrl ? ctrl.signal : undefined, credentials: 'omit', referrerPolicy: 'no-referrer' })
        .then(function (rep) { return rep.json().then(function (j) { return { http: rep.status, j: j }; }, function () { return { http: rep.status, j: null }; }); })
        .then(function (o) {
          var attente = Math.max(0, 450 - (Date.now() - debut)); // laisse la sphère « réfléchir » un instant : la réponse ne claque pas
          return new Promise(function (ok) { win.setTimeout(function () { ok(o); }, mouvement ? attente : 0); });
        })
        .then(function (o) {
          if (o.j && o.j.ok) { afficher(o.j); repos(); lire(o.j); }
          else { var msg = o.http === 429 ? t('erreurLimite') : (o.j && typeof o.j.message === 'string' ? o.j.message : t('erreurReseau')); messageSimple(msg); mettre('repos', 'erreurReseau'); messageEtat.textContent = msg; }
        })
        .catch(function () { messageSimple(t('erreurReseau')); mettre('repos', 'erreurReseau'); })
        .then(function () { win.clearTimeout(minuteur); etat.occupe = false; $('envoyer').disabled = false; majSuggestions(); });
    }

    /* --- voix de l'utilisateur (dictée) --- */
    function basculerEcoute() {
      if (!SR) { messageEtat.textContent = t('vocalAbsent'); $('champ').focus(); return; }
      if (etat.ecoute) { try { etat.ecoute.stop(); } catch (e) { /* déjà arrêtée */ } return; }
      if (etat.occupe) return; arreterVoix();
      var r = new SR(), final = '', interim = ''; etat.ecoute = r; r.lang = { fr: 'fr-FR', en: 'en-US', ar: 'ar-DZ' }[etat.langue]; r.interimResults = true; r.continuous = false; r.maxAlternatives = 1;
      r.onstart = function () { mettre('ecoute', 'ecoute'); };
      r.onresult = function (ev) { final = ''; interim = ''; for (var i = 0; i < ev.results.length; i++) { var s = ev.results[i][0].transcript; if (ev.results[i].isFinal) final += s; else interim += s; } $('champ').value = (final + interim).slice(0, QUESTION_MAX); };
      r.onerror = function (ev) { var e = ev && ev.error; if (e === 'not-allowed' || e === 'service-not-allowed') messageEtat.textContent = t('vocalRefus'); else if (e === 'no-speech' || e === 'audio-capture') messageEtat.textContent = t('vocalRien'); };
      r.onend = function () { var texte = (final || $('champ').value || '').trim(); etat.ecoute = null; if (texte && !etat.occupe) envoyer(texte, true); else if (!etat.occupe) { var m = messageEtat.textContent; repos(); if (m === t('vocalRefus') || m === t('vocalRien')) messageEtat.textContent = m; } };
      try { r.start(); } catch (e) { etat.ecoute = null; messageEtat.textContent = t('vocalAbsent'); }
    }

    /* --- branchements --- */
    $('orbe').addEventListener('click', basculerEcoute);
    $('formulaire').addEventListener('submit', function (ev) { ev.preventDefault(); envoyer($('champ').value, false); $('champ').focus(); });
    $('voix').addEventListener('click', function () { etat.voixCoupee = !etat.voixCoupee; if (etat.voixCoupee) arreterVoix(); majVoixBouton(); });
    [].forEach.call(doc.querySelectorAll('.langue'), function (b) { b.addEventListener('click', function () { choisirLangue(b.getAttribute('data-l')); }); });
    doc.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { arreterVoix(); if (etat.ecoute) { try { etat.ecoute.abort(); } catch (e) { /* rien */ } etat.ecoute = null; repos(); } } });
    win.addEventListener('pointermove', function (ev) { orbe.pointeur(ev.clientX / Math.max(1, win.innerWidth), ev.clientY / Math.max(1, win.innerHeight)); }, { passive: true });
    function tailles() { orbe.taille(); fond.taille(); }
    win.addEventListener('resize', tailles);
    doc.addEventListener('visibilitychange', function () { if (doc.hidden) { orbe.arreter(); fond.arreter(); } else { orbe.demarrer(); fond.demarrer(); } });
    win.NaimAccueil = { orbe: orbe, etat: etat, envoyer: envoyer, langue: choisirLangue };

    // langue du navigateur (français par défaut), sans cookie ni stockage
    var nav = String((win.navigator && (win.navigator.language || '')) || 'fr').toLowerCase().slice(0, 2); var param = /[?&]lang=(fr|en|ar)\b/.exec(win.location.search);
    etat.langue = param ? param[1] : (T[nav] ? nav : 'fr');
    appliquer(); doc.body.classList.add('pret'); tailles(); orbe.demarrer(); fond.demarrer(); mettre('repos', 'repos');
    // ce que Naïm sait déjà : lu dans l'état du moteur
    win.fetch('/api/sante', { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (j) {
      if (j && j.applications) { Object.keys(j.applications).forEach(function (id) { etat.apps[id] = (j.applications[id] || {}).passages | 0; }); majSavoirs(); }
    }).catch(function () { /* l'état est facultatif */ });
    win.fetch('/version.json', { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (j) { if (j && typeof j.version === 'string' && /^[0-9.]+$/.test(j.version)) { verMem = j.version; majVersion(); } }).catch(function () { /* facultatif */ });
  }

  if (win && win.document) {
    if (win.document.readyState === 'loading') win.document.addEventListener('DOMContentLoaded', demarrerPage); else demarrerPage();
  }
  return { _textes: T, _applis: APPLIS, QUESTION_MAX: QUESTION_MAX };
});
