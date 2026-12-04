<?php
/** Dossier d'exécution (_data : cache, limites, journal, dépenses) : hors du contenu public, fermé par .htaccess. */
class Stockage
{
    public $racine;
    public function __construct(string $racine) { $this->racine = rtrim($racine, '/'); }

    public function dossier(string $sous): string
    {
        $d = $this->racine . '/' . $sous;
        if (!is_dir($d)) { @mkdir($d, 0750, true); }
        if (!is_file($this->racine . '/.htaccess')) { @file_put_contents($this->racine . "/.htaccess", "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n"); }
        return $d;
    }

    /** Sel secret de l'installation (créé une fois, jamais publié). */
    public function sel(): string
    {
        $f = $this->dossier('') . '/sel.txt';
        $s = @file_get_contents($f);
        if (!is_string($s) || strlen($s) < 32) { $s = bin2hex(random_bytes(32)); @file_put_contents($f, $s, LOCK_EX); @chmod($f, 0640); }
        return trim($s);
    }

    /** Lit, modifie et réécrit un fichier JSON sous verrou. */
    public function modifier(string $sousFichier, callable $fn)
    {
        $f = $this->racine . '/' . $sousFichier;
        $this->dossier(dirname($sousFichier) === '.' ? '' : dirname($sousFichier));
        $h = @fopen($f, 'c+');
        if (!$h) { return $fn([]); }
        flock($h, LOCK_EX);
        $raw = stream_get_contents($h);
        $data = $raw ? json_decode($raw, true) : [];
        $out = $fn(is_array($data) ? $data : []);
        $data2 = $out['data'] ?? $data;
        ftruncate($h, 0); rewind($h);
        fwrite($h, json_encode($data2, JSON_UNESCAPED_UNICODE));
        fflush($h); flock($h, LOCK_UN); fclose($h);
        return $out['ret'] ?? null;
    }
}
