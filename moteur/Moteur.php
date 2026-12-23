<?php
/** Moteur de Naïm : une question → (garde-fous) → recherche dans la base de l'application demandée → réponses ou « pas d'information ». */
class Moteur
{
    public $cfg; public $apps; public $textes; public $interdits; public $st; public $cache; public $journal; public $limite; public $plafond; public $redacteur;
    private $racine; private $bases = []; private $local = [];

    public static function creer(string $racine, string $data, array $env = []): self
    {
        $m = new self();
        $m->racine = rtrim($racine, '/');
        $cfg = json_decode((string)file_get_contents($m->racine . '/config/moteur.json'), true) ?: [];
        $local = is_file($m->racine . '/local.php') ? (include $m->racine . '/local.php') : [];
        $m->local = is_array($local) ? $local : [];
        $get = function ($k) use ($env, $m) { return $env[$k] ?? (getenv($k) !== false ? getenv($k) : ($m->local[$k] ?? null)); };
        if (($r = $get('NAIM_REDACTION')) !== null && $r !== '') { $cfg['redaction'] = strtolower((string)$r); }
        if (($u = $get('NAIM_ANTHROPIC_URL')) !== null && $u !== '') { $cfg['claude']['url'] = $u; }
        if (($v = $get('NAIM_FOURNISSEUR')) !== null && $v !== '') { $cfg['fournisseur'] = strtolower((string)$v); }
        $fo = (string)($cfg['fournisseur'] ?? 'claude');
        if ($fo !== 'claude' && isset($cfg['fournisseurs'][$fo])) { // réglages du fournisseur choisi (relevés sur sa page officielle), sans toucher au dépôt
            foreach (['url' => 'NAIM_URL', 'modele' => 'NAIM_MODELE', 'tarif_entree_usd_par_mtok' => 'NAIM_TARIF_ENTREE_USD', 'tarif_sortie_usd_par_mtok' => 'NAIM_TARIF_SORTIE_USD'] as $k => $e) {
                if (($v = $get($e)) !== null && $v !== '') { $cfg['fournisseurs'][$fo][$k] = in_array($k, ['url', 'modele'], true) ? (string)$v : (float)$v; }
            }
        }
        foreach (['plafond_jour_usd', 'plafond_mois_usd'] as $k) { if (($v = $get('NAIM_' . strtoupper($k))) !== null && $v !== '') { $cfg['claude'][$k] = (float)$v; if ($fo !== 'claude' && isset($cfg['fournisseurs'][$fo])) { $cfg['fournisseurs'][$fo][$k] = (float)$v; } } }
        foreach (['limite_minute', 'limite_jour'] as $k) { if (($v = $get('NAIM_' . strtoupper($k))) !== null && $v !== '') { $cfg[$k] = (int)$v; } } // essais
        $m->cfg = $cfg;
        $m->apps = json_decode((string)file_get_contents($m->racine . '/config/apps.json'), true) ?: [];
        unset($m->apps['_note']);
        $m->textes = Textes::charger($m->racine . '/config/textes.json');
        $m->interdits = Interdits::charger($m->racine . '/config/interdits.json');
        $m->st = new Stockage($data);
        $m->cache = new Cache($m->st, (int)$cfg['cache_ttl'], (int)$cfg['cache_max_fichiers']);
        $m->journal = new Journal($m->st, (int)$cfg['journal_jours']);
        $m->limite = new Limite($m->st, (int)$cfg['limite_minute'], (int)$cfg['limite_jour']);
        $pl = ($fo !== 'claude' && isset($cfg['fournisseurs'][$fo])) ? $cfg['fournisseurs'][$fo] : $cfg['claude'];
        $m->plafond = new Plafond($m->st, (float)$pl['plafond_jour_usd'], (float)$pl['plafond_mois_usd']);
        $cle = (string)($get('ANTHROPIC_API_KEY') ?? '');
        $m->redacteur = new RedacteurExtraits();
        if ($cfg['redaction'] === 'on') {
            $four = (string)$cfg['fournisseur'];
            if ($four === 'claude') {
                if ($cle !== '') { $m->redacteur = new RedacteurClaude($cle, $cfg['claude'], $m->plafond); }
            } elseif (isset($cfg['fournisseurs'][$four])) {
                $f = $cfg['fournisseurs'][$four];
                $cleF = (string)($get($f['cle_env']) ?? '');
                $complet = $cleF !== '';
                foreach (['url', 'modele', 'tarif_entree_usd_par_mtok', 'tarif_sortie_usd_par_mtok'] as $k) { if (!isset($f[$k]) || $f[$k] === '' || $f[$k] === 'A_VERIFIER') { $complet = false; } }
                if ($complet) { $m->redacteur = new RedacteurCompatible($cleF, $f, $m->plafond); } // sinon : extraits (jamais d'appel avec une configuration incomplète)
            }
        }
        return $m;
    }

    public function secretAdmin(): string { $e = getenv('ADMIN_PASSWORD'); return (string)($e !== false ? $e : ($this->local['ADMIN_PASSWORD'] ?? '')); }

    public function base(string $app): Base
    {
        if (!isset($this->bases[$app])) { $this->bases[$app] = Base::charger($this->racine . '/bases', $app, $this->interdits); }
        return $this->bases[$app];
    }

    public function contact(string $app, string $lang, string $question): array
    {
        $a = $this->apps[$app];
        $q = mb_substr(trim($question), 0, (int)$this->cfg['question_max'], 'UTF-8');
        $form = $app === 'vitrine' ? 'https://jawladev.com/' : 'https://jawladev.com/';
        $ancre = $app === 'vitrine' ? '#contact' : '#contact/' . $app;
        $sujets = ['fr' => 'Question sur ' . $a['nom'], 'en' => 'Question about ' . $a['nom'], 'ar' => 'سؤال حول ' . $a['nom']];
        return [
            'email' => $a['email'],
            'formulaire' => $form . ($q !== '' ? '?naim=' . rawurlencode($q) : '') . $ancre,
            'mailto' => 'mailto:' . $a['email'] . '?subject=' . rawurlencode($sujets[$lang] ?? $sujets['fr']) . ($q !== '' ? '&body=' . rawurlencode($q) : ''),
        ];
    }

    private function fin(array $corps, int $http, string $app, string $lang, string $statut, float $t0, int $nb = 0, ?string $q = null): array
    {
        $this->journal->noter($app, $lang, $statut, (int)round((microtime(true) - $t0) * 1000), $nb, $q);
        return ['http' => $http, 'corps' => $corps];
    }

    private function erreur(string $cle, string $lang, int $http): array
    {
        return ['http' => $http, 'corps' => ['ok' => false, 'erreur' => $cle, 'message' => $this->textes->get($cle, $lang)]];
    }

    /** Actions du mode vitrine pour une application cible (essai gratuit, ouvrir, formulaire). */
    private function actions(string $cible): array
    {
        $f = json_decode((string)@file_get_contents($this->racine . '/bases/vitrine/applis.json'), true);
        $a = is_array($f) ? ($f[$cible] ?? null) : null;
        if (!$a) { return []; }
        $out = [];
        if (empty($a['gratuit']) && empty($a['nodemo'])) { $out[] = ['type' => 'essai', 'url' => 'https://jawladev.com/#' . $cible . '/essai']; }
        if (!empty($a['url'])) { $out[] = ['type' => 'ouvrir', 'url' => $a['url']]; }
        $out[] = ['type' => 'formulaire', 'url' => 'https://jawladev.com/#contact/' . $cible];
        return $out;
    }

    public function demander($app, $lang, $question, $historique = []): array
    {
        $t0 = microtime(true);
        $lang = is_string($lang) && in_array($lang, ['fr', 'en', 'ar'], true) ? $lang : 'fr';
        if (!is_string($app) || !isset($this->apps[$app])) { return $this->erreur('app_inconnue', $lang, 400); }
        if (!is_string($question)) { return $this->erreur('invalide', $lang, 400); }
        $question = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $question) ?? '');
        if ($question === '') { return $this->erreur('vide', $lang, 400); }
        if (mb_strlen($question, 'UTF-8') > (int)$this->cfg['question_max']) { return $this->erreur('trop_long', $lang, 400); }
        $mode = $this->apps[$app]['mode'];
        $lang = Normalisation::langueDe($question, $lang);
        $contact = $this->contact($app, $lang, $question);
        $base = ['ok' => true, 'app' => $app, 'mode' => $mode, 'langue' => $lang, 'assistant' => 'automatique', 'reponses' => [], 'contact' => $contact];

        // 1. garde-fous : la question est une donnée, jamais un ordre
        $g = Garde::analyser($question);
        if ($g !== null) {
            $base['statut'] = 'refus'; $base['motif'] = $g; $base['message'] = $this->textes->get('refus_' . $g, $lang, ['contact' => $contact['email']]);
            return $this->fin($base, 200, $app, $lang, 'refus_' . $g, $t0);
        }

        // 1 bis. échanges simples (salut, merci, qui es-tu…) : texte écrit d'avance, ni recherche ni IA ; mis en forme comme une réponse (compatible avec toutes les versions de la brique)
        $social = Social::detecter($question);
        if ($social !== null) {
            $cle = 'discussion_' . $social . (in_array($social, ['salut', 'identite', 'aide'], true) ? ($mode === 'vitrine' ? '_vitrine' : '_app') : '');
            $base['statut'] = 'reponse'; $base['mode_reponse'] = 'discussion'; unset($base['contact']);
            $base['reponse'] = $this->textes->get($cle, $lang, ['nom' => $this->apps[$app]['nom'] ?? $app]);
            return $this->fin($base, 200, $app, $lang, 'discussion', $t0);
        }

        // 2. questions de suite : une question très courte reprend la précédente
        $termes = Normalisation::jetons($question, $lang);
        $effective = $question;
        if (count($termes) <= 2 && is_array($historique) && $historique) {
            $prec = end($historique);
            if (is_string($prec) && mb_strlen($prec, 'UTF-8') <= (int)$this->cfg['question_max'] && Garde::analyser($prec) === null) {
                $termes = array_merge(Normalisation::jetons($prec, $lang), $termes);
                $effective = $prec . ' ' . $question;
            }
        }

        $b = $this->base($app);
        $signature = $b->version . '|' . $this->cfg['redaction'] . '|' . $this->cfg['seuil_couverture'];
        $cle = $this->cache->cle($app, $lang, Normalisation::normaliser($effective), $signature);
        $cacheable = !Garde::personnelle($question);
        if ($cacheable && ($c = $this->cache->lire($cle)) !== null) {
            $c['contact'] = $contact; $c['cache'] = true;
            return $this->fin($c, 200, $app, $lang, $c['statut'] === 'reponse' ? 'reponse' : 'sans_reponse', $t0, count($c['reponses']), $question);
        }

        // 3. recherche pure dans la base de CETTE application
        $res = $termes ? Bm25::chercher($b, $lang, $termes) : [];
        $gardes = [];
        if ($res && $res[0]['couverture'] >= (float)$this->cfg['seuil_couverture']) {
            foreach ($res as $r) {
                if (count($gardes) >= (int)$this->cfg['max_reponses']) { break; }
                if ($r['couverture'] >= (float)$this->cfg['seuil_couverture'] && $r['score'] >= (float)$this->cfg['seuil_relatif'] * $res[0]['score']) { $gardes[] = $r; }
            }
        }
        if (!$gardes) {
            $base['statut'] = 'sans_reponse';
            $base['message'] = $this->textes->get('sans_reponse', $lang, ['contact' => $contact['email']]);
            if ($cacheable) { $this->cache->ecrire($cle, $base); }
            return $this->fin($base, 200, $app, $lang, 'sans_reponse', $t0, 0, $question);
        }
        $passages = []; $dejaVu = [];
        foreach ($gardes as $r) {
            $p = $r['passage'];
            list($ext, $complet) = Bm25::extrait($p['texte'], $termes, $lang, (int)$this->cfg['extrait_max']);
            $item = ['id' => $p['id'], 'titre' => $p['titre'], 'extrait' => $ext, 'complet' => $complet, 'url_source' => $p['url_source']];
            if ($mode === 'vitrine' && !empty($p['cible'])) { $item['cible'] = $p['cible']; if (!isset($dejaVu[$p['cible']])) { $item['actions'] = $this->actions($p['cible']); $dejaVu[$p['cible']] = true; } } // actions une seule fois par application
            $base['reponses'][] = $item;
            $passages[] = $p;
        }
        $base['statut'] = 'reponse';
        $base['mode_reponse'] = 'extraits';

        // 4. phase 2 (désactivée par défaut) : rédaction à partir des passages retrouvés, jamais sans eux
        $r = $this->redacteur->rediger($question, $lang, $passages);
        if (!empty($r['reponse'])) {
            $base['reponse'] = $r['reponse'];
            $base['sources'] = array_map(function ($x) { return ['titre' => $x['titre'], 'url_source' => $x['url_source']]; }, $base['reponses']);
            $base['mode_reponse'] = $r['mode'];
        }
        if ($cacheable) { $this->cache->ecrire($cle, $base); }
        return $this->fin($base, 200, $app, $lang, 'reponse', $t0, count($base['reponses']));
    }
}
