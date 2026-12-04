<?php
/** Plafonds de dépense (phase 2) : jour et mois, en dollars. Au-delà : coupure propre, retour automatique à la phase 1. */
class Plafond
{
    private $st; private $jour; private $mois;
    public function __construct(Stockage $st, float $jourUsd, float $moisUsd) { $this->st = $st; $this->jour = $jourUsd; $this->mois = $moisUsd; }

    private function etat(array $d, ?int $now = null): array
    {
        $j = gmdate('Y-m-d', $now ?? time()); $m = gmdate('Y-m', $now ?? time());
        if (($d['jour'] ?? '') !== $j) { $d['jour'] = $j; $d['jour_usd'] = 0.0; }
        if (($d['mois'] ?? '') !== $m) { $d['mois'] = $m; $d['mois_usd'] = 0.0; }
        return $d;
    }

    public function depenses(): array
    {
        $f = $this->st->dossier('') . '/depenses.json';
        $d = $this->etat(json_decode((string)@file_get_contents($f), true) ?: []);
        return ['jour' => round((float)($d['jour_usd'] ?? 0), 6), 'mois' => round((float)($d['mois_usd'] ?? 0), 6), 'plafond_jour' => $this->jour, 'plafond_mois' => $this->mois];
    }

    /** Vrai si l'appel estimé ($pireCas) tient sous les deux plafonds. */
    public function autorise(float $pireCas): bool
    {
        $d = $this->depenses();
        return $d['jour'] + $pireCas <= $this->jour && $d['mois'] + $pireCas <= $this->mois;
    }

    public function ajouter(float $usd): void
    {
        $this->st->modifier('depenses.json', function ($d) use ($usd) {
            $d = $this->etat($d);
            $d['jour_usd'] = (float)($d['jour_usd'] ?? 0) + $usd;
            $d['mois_usd'] = (float)($d['mois_usd'] ?? 0) + $usd;
            return ['data' => $d];
        });
    }
}
