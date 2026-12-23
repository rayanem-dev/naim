<?php
/** Base de connaissances d'UNE application : passages, synonymes, index BM25 par langue. Contenu public seulement. */
class Base
{
    public $app;
    public $version = '';
    private $passages = [];   // par langue : liste de passages
    private $index = [];      // par langue : index construit à la demande
    private $syn = [];        // par langue : mot-racine => racines synonymes

    public function __construct(string $app) { $this->app = $app; }

    public static function charger(string $racine, string $app, Interdits $interdits): self
    {
        $b = new self($app);
        $dir = $racine . '/' . $app;
        $j = json_decode((string)@file_get_contents($dir . '/passages.json'), true);
        // base « maison » : passages rédigés ou validés par le propriétaire (jamais écrasés par la relecture quotidienne, filtrés comme les autres)
        $maison = json_decode((string)@file_get_contents($dir . '/maison.json'), true);
        $liste = array_merge(is_array($j) ? $j : [], is_array($maison) ? $maison : []);
        if ($liste) {
            foreach ($liste as $p) {
                if (!is_array($p) || !isset($p['id'], $p['langue'], $p['titre'], $p['texte'], $p['url_source'])) { continue; }
                if ($interdits->verifierPassage($p) !== null) { continue; } // seconde barrière, même si l'ingestion a été contournée
                $b->passages[$p['langue']][] = $p;
            }
        }
        $s = json_decode((string)@file_get_contents($dir . '/source.json'), true);
        $b->version = is_array($s) ? (string)($s['version'] ?? '') : '';
        $syn = json_decode((string)@file_get_contents($dir . '/synonymes.json'), true);
        if (is_array($syn)) {
            foreach ($syn as $lang => $groupes) {
                if (!is_array($groupes)) { continue; }
                foreach ($groupes as $g) {
                    $rac = [];
                    foreach ((array)$g as $mot) { foreach (Normalisation::jetons((string)$mot, $lang) as $t) { $rac[$t] = true; } }
                    $rac = array_keys($rac);
                    foreach ($rac as $r) { foreach ($rac as $o) { if ($o !== $r) { $b->syn[$lang][$r][$o] = true; } } }
                }
            }
        }
        return $b;
    }

    public function vide(): bool { return !$this->passages; }
    public function nombre(): int { $n = 0; foreach ($this->passages as $l) { $n += count($l); } return $n; }
    public function synonymes(string $lang, string $racine): array { return isset($this->syn[$lang][$racine]) ? array_keys($this->syn[$lang][$racine]) : []; }

    /** Index d'une langue : documents (tf, longueur), fréquence documentaire, longueur moyenne. */
    public function index(string $lang): array
    {
        if (isset($this->index[$lang])) { return $this->index[$lang]; }
        $docs = []; $df = []; $tot = 0;
        foreach ($this->passages[$lang] ?? [] as $i => $p) {
            $t = array_merge(Normalisation::jetons($p['titre'], $lang), Normalisation::jetons($p['titre'], $lang), Normalisation::jetons($p['texte'], $lang));
            $tf = array_count_values($t);
            foreach ($tf as $mot => $_) { $df[$mot] = ($df[$mot] ?? 0) + 1; }
            $docs[$i] = ['tf' => $tf, 'len' => count($t)];
            $tot += count($t);
        }
        $n = count($docs);
        return $this->index[$lang] = ['docs' => $docs, 'df' => $df, 'n' => $n, 'avg' => $n ? $tot / $n : 1.0, 'passages' => $this->passages[$lang] ?? []];
    }
}
