<?php
/** Filtre des contenus internes (config/interdits.json), partagé par l'ingestion, le chargement des bases et les tests. */
class Interdits
{
    private $cfg;
    public function __construct(array $cfg) { $this->cfg = $cfg; }

    public static function charger(string $chemin): self
    {
        $j = json_decode((string)@file_get_contents($chemin), true);
        return new self(is_array($j) ? $j : []);
    }

    /** Motif de rejet d'un texte (ou null s'il est publiable). */
    public function verifierTexte(string $texte): ?string
    {
        $n = Normalisation::normaliser($texte);
        foreach (($this->cfg['phrases'] ?? []) as $p) {
            if ($p !== '' && strpos($n, Normalisation::normaliser($p)) !== false) { return 'phrase : ' . $p; }
        }
        foreach (($this->cfg['regex'] ?? []) as $r) {
            $re = '~' . str_replace('~', '\~', $r) . '~iu';
            if (@preg_match($re, $texte) === 1 || @preg_match($re, $n) === 1) { return 'motif : ' . $r; }
        }
        if (preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $texte, $m)) {
            $ok = $this->cfg['emails_autorises'] ?? ['jawladev.com'];
            foreach ($m[0] as $mail) {
                $d = strtolower(substr(strrchr($mail, '@'), 1));
                if (!in_array($d, $ok, true)) { return 'e-mail : ' . $mail; }
            }
        }
        return null;
    }

    /** Motif de rejet d'un passage (titre, texte, chapitre / audience, adresse). */
    public function verifierPassage(array $p): ?string
    {
        $aud = Normalisation::normaliser((string)($p['audience'] ?? $p['chapitre'] ?? ''));
        foreach (($this->cfg['chapitres'] ?? []) as $c) {
            if ($aud !== '' && strpos($aud, Normalisation::normaliser($c)) !== false) { return 'chapitre : ' . $c; }
        }
        foreach (['titre', 'texte', 'url_source', 'url'] as $k) {
            if (isset($p[$k]) && is_string($p[$k])) {
                $r = $this->verifierTexte($p[$k]);
                if ($r !== null) { return $k . ' → ' . $r; }
            }
        }
        return null;
    }
}
