<?php
/** Cache des questions fréquentes (réponses de la base, jamais de données personnelles). */
class Cache
{
    private $st; private $ttl; private $max;
    public function __construct(Stockage $st, int $ttl, int $max) { $this->st = $st; $this->ttl = $ttl; $this->max = $max; }

    public function cle(string $app, string $lang, string $questionNormalisee, string $signature): string
    {
        return sha1($app . '|' . $lang . '|' . $questionNormalisee . '|' . $signature);
    }

    public function lire(string $cle): ?array
    {
        $f = $this->st->dossier('cache') . '/' . $cle . '.json';
        if (!is_file($f)) { return null; }
        $j = json_decode((string)@file_get_contents($f), true);
        if (!is_array($j) || ($j['t'] ?? 0) < time() - $this->ttl) { @unlink($f); return null; }
        return $j['r'] ?? null;
    }

    public function ecrire(string $cle, array $reponse): void
    {
        $d = $this->st->dossier('cache');
        @file_put_contents($d . '/' . $cle . '.json', json_encode(['t' => time(), 'r' => $reponse], JSON_UNESCAPED_UNICODE), LOCK_EX);
        if (random_int(1, 40) === 1) { $this->purger(); }
    }

    public function purger(): void
    {
        $fs = @glob($this->st->dossier('cache') . '/*.json') ?: [];
        usort($fs, function ($a, $b) { return filemtime($a) <=> filemtime($b); });
        $trop = count($fs) - $this->max;
        for ($i = 0; $i < $trop; $i++) { @unlink($fs[$i]); }
        foreach ($fs as $f) { if (is_file($f) && filemtime($f) < time() - $this->ttl) { @unlink($f); } }
    }
}
