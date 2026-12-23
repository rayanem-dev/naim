<?php
/** Recherche BM25 avec synonymes et mesure de couverture (part des mots de la question retrouvés, pondérés par leur rareté). */
class Bm25
{
    const K1 = 1.2;
    const B = 0.75;

    public static function idf(int $n, int $df): float { return log(1 + ($n - $df + 0.5) / ($df + 0.5)); }

    /** @return array liste triée [ ['i'=>index, 'score'=>float, 'couverture'=>float, 'passage'=>array] ] */
    public static function chercher(Base $base, string $lang, array $termes): array
    {
        $ix = $base->index($lang);
        if (!$ix['n'] || !$termes) { return []; }
        $n = $ix['n'];
        $idfMax = self::idf($n, 0);
        $termes = array_values(array_unique($termes));
        // chaque terme de la question : lui-même (poids 1) + ses synonymes (poids 0,6)
        $req = [];
        $poidsTotal = 0.0;
        foreach ($termes as $t) {
            $alts = [$t => 1.0];
            foreach ($base->synonymes($lang, $t) as $s) { $alts[$s] = 0.6; }
            // faute de frappe : mot latin de 6 lettres ou plus absent de la base, à une lettre près d'un mot connu (même initiale)
            if (!isset($ix['df'][$t]) && strlen($t) >= 6 && preg_match('/^[a-z]+$/', $t)) {
                foreach ($ix['df'] as $mot => $_) {
                    $mot = (string)$mot;
                    if ($mot[0] === $t[0] && abs(strlen($mot) - strlen($t)) <= 1 && preg_match('/^[a-z]+$/', $mot) && levenshtein($mot, $t) === 1) { $alts[$mot] = 0.8; }
                }
            }
            $idf = max(self::idf($n, $ix['df'][$t] ?? 0), 0.05);
            $req[] = ['alts' => $alts, 'idf' => $idf];
            $poidsTotal += $idf;
        }
        $res = [];
        foreach ($ix['docs'] as $i => $d) {
            $score = 0.0; $couvert = 0.0;
            foreach ($req as $r) {
                $meilleur = 0.0;
                foreach ($r['alts'] as $mot => $w) {
                    $f = $d['tf'][$mot] ?? 0;
                    if (!$f) { continue; }
                    $idf = self::idf($n, $ix['df'][$mot] ?? 1);
                    $s = $w * $idf * ($f * (self::K1 + 1)) / ($f + self::K1 * (1 - self::B + self::B * $d['len'] / max($ix['avg'], 1)));
                    if ($s > $meilleur) { $meilleur = $s; }
                }
                if ($meilleur > 0) { $score += $meilleur; $couvert += $r['idf']; }
            }
            if ($score > 0) {
                $res[] = ['i' => $i, 'score' => $score, 'couverture' => $poidsTotal > 0 ? min(1.0, $couvert / $poidsTotal) : 0.0, 'passage' => $ix['passages'][$i]];
            }
        }
        usort($res, function ($a, $b) { return $b['score'] <=> $a['score']; });
        return $res;
    }

    /** Extrait : la fenêtre de phrases (texte publié, tel quel) qui contient le plus de mots de la question. */
    public static function extrait(string $texte, array $termes, string $lang, int $max = 300): array
    {
        $texte = trim(preg_replace('/\s+/u', ' ', $texte));
        if (mb_strlen($texte, 'UTF-8') <= $max + 40) { return [$texte, true]; }
        $phr = preg_split('/(?<=[.!?؟…])\s+/u', $texte, -1, PREG_SPLIT_NO_EMPTY) ?: [$texte];
        $set = array_flip($termes);
        $best = 0; $bs = -1;
        foreach ($phr as $i => $p) {
            $sc = 0;
            foreach (array_unique(Normalisation::jetons($p, $lang)) as $t) { if (isset($set[$t])) { $sc++; } }
            if ($sc > $bs) { $bs = $sc; $best = $i; }
        }
        $out = $phr[$best];
        for ($j = $best + 1; $j < count($phr) && mb_strlen($out . ' ' . $phr[$j], 'UTF-8') <= $max; $j++) { $out .= ' ' . $phr[$j]; }
        if (mb_strlen($out, 'UTF-8') > $max + 40) { $out = rtrim(mb_substr($out, 0, $max, 'UTF-8')) . '…'; }
        return [$out, $out === $texte];
    }
}
