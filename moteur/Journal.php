<?php
/** Journal ANONYME : application, langue, statut, temps. Le texte d'une question n'est gardé (masqué, tronqué) que pour « sans réponse » et sans e-mail ni numéro. */
class Journal
{
    private $st; private $jours;
    public function __construct(Stockage $st, int $jours = 90) { $this->st = $st; $this->jours = $jours; }

    public static function masquer(string $q): ?string
    {
        if (Garde::personnelle($q)) { return null; }
        $q = trim(preg_replace('/\s+/u', ' ', $q));
        return mb_substr($q, 0, 120, 'UTF-8');
    }

    public function noter(string $app, string $lang, string $statut, int $ms, int $nb = 0, ?string $question = null): void
    {
        $l = ['t' => gmdate('Y-m-d\TH:i:s'), 'app' => $app, 'lang' => $lang, 's' => $statut, 'ms' => $ms, 'n' => $nb];
        if ($statut === 'sans_reponse' && $question !== null) { $m = self::masquer($question); if ($m !== null) { $l['q'] = $m; } }
        $f = $this->st->dossier('journal') . '/' . gmdate('Y-m-d') . '.jsonl';
        @file_put_contents($f, json_encode($l, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        if (random_int(1, 100) === 1) { $this->purger(); }
    }

    public function purger(): void
    {
        foreach (@glob($this->st->dossier('journal') . '/*.jsonl') ?: [] as $f) {
            if (preg_match('/(\d{4}-\d{2}-\d{2})\.jsonl$/', $f, $m) && $m[1] < gmdate('Y-m-d', time() - $this->jours * 86400)) { @unlink($f); }
        }
    }

    /** Chiffres anonymes par application ; les questions sans réponse (masquées) seulement si $avecQuestions. */
    public function stats(int $jours = 30, bool $avecQuestions = false): array
    {
        $apps = []; $qs = [];
        for ($i = 0; $i < $jours; $i++) {
            $f = $this->st->dossier('journal') . '/' . gmdate('Y-m-d', time() - $i * 86400) . '.jsonl';
            if (!is_file($f)) { continue; }
            foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
                $l = json_decode($ligne, true);
                if (!is_array($l)) { continue; }
                $a = $l['app'];
                if (!isset($apps[$a])) { $apps[$a] = ['total' => 0, 'repondu' => 0, 'sans_reponse' => 0, 'refus' => 0, 'discussion' => 0, 'ms_total' => 0, 'langues' => []]; }
                $apps[$a]['total']++;
                $apps[$a]['ms_total'] += (int)$l['ms'];
                $apps[$a]['langues'][$l['lang']] = ($apps[$a]['langues'][$l['lang']] ?? 0) + 1;
                if ($l['s'] === 'reponse') { $apps[$a]['repondu']++; }
                elseif ($l['s'] === 'sans_reponse') { $apps[$a]['sans_reponse']++; if ($avecQuestions && isset($l['q'])) { $k = $a . '|' . Normalisation::normaliser($l['q']); $qs[$k] = ['app' => $a, 'question' => $l['q'], 'n' => ($qs[$k]['n'] ?? 0) + 1]; } }
                elseif ($l['s'] === 'discussion') { $apps[$a]['discussion']++; }
                elseif (strpos($l['s'], 'refus') === 0) { $apps[$a]['refus']++; }
            }
        }
        foreach ($apps as $a => &$v) {
            $utiles = $v['repondu'] + $v['sans_reponse'];
            $v['taux_reponse'] = $utiles ? round($v['repondu'] / $utiles, 3) : null;
            $v['ms_moyen'] = $v['total'] ? (int)round($v['ms_total'] / $v['total']) : 0;
            unset($v['ms_total']);
        }
        unset($v);
        $out = ['jours' => $jours, 'applications' => $apps];
        if ($avecQuestions) { usort($qs, function ($a, $b) { return $b['n'] <=> $a['n']; }); $out['sans_reponse'] = array_slice(array_values($qs), 0, 100); }
        return $out;
    }
}
