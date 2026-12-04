<?php
/** Limite par visiteur SANS cookie ni IP stockée : identifiant = HMAC(IP + navigateur) avec un sel qui change chaque jour. */
class Limite
{
    private $st; private $min; private $jour;
    public function __construct(Stockage $st, int $parMinute, int $parJour) { $this->st = $st; $this->min = $parMinute; $this->jour = $parJour; }

    public function visiteur(string $ip, string $ua, ?string $date = null): string
    {
        $date = $date ?: gmdate('Y-m-d');
        return substr(hash_hmac('sha256', $ip . '|' . substr($ua, 0, 80), $this->st->sel() . $date), 0, 20);
    }

    /** Compte la demande ; renvoie false si la limite est atteinte. */
    public function accepter(string $visiteur, ?int $maintenant = null): bool
    {
        $now = $maintenant ?? time();
        $jour = gmdate('Y-m-d', $now);
        $this->nettoyer($jour);
        $res = $this->st->modifier('limites/' . $jour . '/' . $visiteur . '.json', function ($d) use ($now) {
            $t = array_values(array_filter($d['t'] ?? [], function ($x) use ($now) { return $x > $now - 86400; }));
            $derniereMinute = count(array_filter($t, function ($x) use ($now) { return $x > $now - 60; }));
            if ($derniereMinute >= $this->min || count($t) >= $this->jour) { return ['data' => ['t' => $t], 'ret' => false]; }
            $t[] = $now;
            return ['data' => ['t' => $t], 'ret' => true];
        });
        return $res !== false;
    }

    /** Supprime les dossiers des jours passés (aucune trace ne dépasse la journée). */
    private function nettoyer(string $jour): void
    {
        $d = $this->st->dossier('limites');
        foreach (@scandir($d) ?: [] as $x) {
            if ($x === '.' || $x === '..' || $x === $jour) { continue; }
            $p = $d . '/' . $x;
            if (is_dir($p) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) && $x < $jour) {
                foreach (@glob($p . '/*') ?: [] as $f) { @unlink($f); }
                @rmdir($p);
            }
        }
    }
}
