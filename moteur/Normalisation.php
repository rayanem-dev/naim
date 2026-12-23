<?php
/** Normalisation et découpage en mots : accents français, arabe sans voyelles brèves, anglais. PHP 7.4+, sans extension intl. */
class Normalisation
{
    private static $carte = null;
    private static $stop = null;

    private static function carte(): array
    {
        if (self::$carte === null) {
            $m = [
                'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c',
                'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
                'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
                'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', '’' => "'", 'ʼ' => "'", '‘' => "'", '`' => "'",
                'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي',
            ];
            $ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            foreach ($ar as $i => $c) { $m[$c] = (string)$i; }
            foreach ($fa as $i => $c) { $m[$c] = (string)$i; }
            self::$carte = $m;
        }
        return self::$carte;
    }

    /** Minuscules, sans accents, sans voyelles brèves arabes ni tatwil, alef / ya / ta marbouta unifiés, chiffres arabes → latins. */
    public static function normaliser(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        // clavier AZERTY : l'apostrophe sans Maj est la touche 4 (« c4est », « l4application », « qu4est-ce ») ; ’ ou ' → espace
        $s = preg_replace('/(?<![\p{L}\p{N}])(c|d|j|l|m|n|s|t|qu)4(?=\p{L})/u', '$1 ', $s) ?? $s;
        $s = strtr($s, self::carte());
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}\x{06D6}-\x{06ED}\x{200B}-\x{200F}\x{202A}-\x{202E}]/u', '', $s);
        return $s === null ? '' : $s;
    }

    /** Écriture dominante : 'ar' si au moins la moitié des lettres sont arabes, sinon 'la'. */
    public static function ecriture(string $s): string
    {
        $ar = preg_match_all('/\p{Arabic}/u', $s);
        $la = preg_match_all('/[a-zA-Z\x{00C0}-\x{024F}]/u', $s);
        return ($ar > 0 && $ar >= $la) ? 'ar' : 'la';
    }

    private static function mots(string $lang): array
    {
        if (self::$stop === null) {
            $l = [
                'fr' => 'le la les un une des de du d l et ou en au aux a ce ces cet cette mon ma mes ton ta son sa ses notre votre vos nos leur leurs je tu il elle on nous vous ils elles me te se y est sont suis es etre ete ai as avons avez ont avoir pas ne que qui quoi dont pour par sur sous dans avec sans plus tres comment pourquoi quand quel quelle quels quelles faire peut peux puis fait faut si c ca cela ceci n s j m t qu aussi alors donc mais car ni quelque quelques chose choses besoin voudrais souhaite souhaiterais cherche cherchons veux aimerais savoir connaitre existe propose proposez proposer auriez avoir ai nous gere gerer bonjour salut merci svp stp difference differences entre',
                'en' => 'the a an of to in on for and or is are was were be been can could i you he she it we they my your his her its our their this that these those with from at by as if not no do does did how what when where which who why please there here have has had will would should may might am me us them some something anything need want looking hello hi thanks thank know exist offer use run using difference differences between',
                'ar' => 'في من على الي عن مع هل ما ماذا كيف لماذا متي اين هذا هذه ذلك تلك التي الذي الذين و او ان لا لم لن هو هي انا انت نحن هم يمكن يمكنني يجب كان كانت ايضا اي كل بعد قبل عند لدي لدينا معكم معهم معي لكم عليكم بكم منكم لكم اريد ارغب ابحث شيء شيئا مرحبا شكرا هناك تقدم تقدمون تقدمونها تقدمونه تعرض تعرضون تقترح تقترحون يناسب تناسب يناسبني مناسب',
            ];
            self::$stop = [];
            foreach ($l as $k => $v) {
                self::$stop[$k] = [];
                foreach (explode(' ', $v) as $w) { self::$stop[$k][self::normaliser($w)] = true; }
            }
        }
        return self::$stop[$lang] ?? [];
    }

    /** Mots courants d'une langue (pour deviner la langue d'une question en alphabet latin). */
    public static function estMotCourant(string $mot, string $lang): bool
    {
        return isset(self::mots($lang)[$mot]);
    }

    private static function racine(string $m, string $lang): string
    {
        $n = mb_strlen($m, 'UTF-8');
        if (preg_match('/^\d+$/', $m)) { return $m; }
        if ($lang === 'fr') {
            foreach (['ements', 'ement', 'ations', 'ation', 'ees', 'ee', 'es', 'er', 'ez', 'e', 's', 'x'] as $suf) {
                $ls = strlen($suf);
                if ($n - $ls >= 4 && substr($m, -$ls) === $suf) { return substr($m, 0, -$ls); }
            }
        } elseif ($lang === 'en') {
            foreach (['ations', 'ation', 'ings', 'ing', 'ed', 'es', 's', 'e'] as $suf) {
                $ls = strlen($suf);
                if ($n - $ls >= 3 && substr($m, -$ls) === $suf) { return substr($m, 0, -$ls); }
            }
        } elseif ($lang === 'ar') {
            $retire = false;
            foreach (['وال', 'بال', 'كال', 'فال', 'لل', 'ال'] as $pre) {
                $lp = mb_strlen($pre, 'UTF-8');
                if ($n - $lp >= 3 && mb_substr($m, 0, $lp, 'UTF-8') === $pre) { $m = mb_substr($m, $lp, null, 'UTF-8'); $n = mb_strlen($m, 'UTF-8'); $retire = true; break; }
            }
            if (!$retire) {
                foreach (['و', 'ب', 'ل', 'ف', 'ك'] as $pre) {
                    if ($n - 1 >= 4 && mb_substr($m, 0, 1, 'UTF-8') === $pre) { $m = mb_substr($m, 1, null, 'UTF-8'); $n--; break; }
                }
            }
            foreach (['كم', 'نا', 'ها', 'هم', 'ك'] as $suf) { // pronom possessif : حضانتك → حضان
                $ls = mb_strlen($suf, 'UTF-8');
                if ($n - $ls >= 3 && mb_substr($m, -$ls, null, 'UTF-8') === $suf) {
                    $m = mb_substr($m, 0, $n - $ls, 'UTF-8'); $n -= $ls;
                    if ($n >= 4 && mb_substr($m, -1, null, 'UTF-8') === 'ت') { $m = mb_substr($m, 0, $n - 1, 'UTF-8'); }
                    return $m;
                }
            }
            foreach (['ات', 'ون', 'ين', 'ان', 'ه'] as $suf) {
                $ls = mb_strlen($suf, 'UTF-8');
                if ($n - $ls >= 3 && mb_substr($m, -$ls, null, 'UTF-8') === $suf) { return mb_substr($m, 0, $n - $ls, 'UTF-8'); }
            }
        }
        return $m;
    }

    /** Mots utiles (sans mots vides) ramenés à leur racine. */
    public static function jetons(string $s, string $lang, bool $garderVides = false): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', self::normaliser($s), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) { return []; }
        $stop = self::mots($lang);
        $out = [];
        foreach ($parts as $p) {
            if (mb_strlen($p, 'UTF-8') < 2 && !ctype_digit($p)) { continue; }
            if (!$garderVides && isset($stop[$p])) { continue; }
            $out[] = self::racine($p, $lang);
        }
        return $out;
    }

    /** Langue réelle de la question : écriture arabe → ar ; sinon français / anglais d'après les mots courants, à défaut la langue demandée. */
    public static function langueDe(string $q, string $demandee): string
    {
        if (self::ecriture($q) === 'ar') { return 'ar'; }
        $parts = preg_split('/[^\p{L}\p{N}]+/u', self::normaliser($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $fr = 0; $en = 0;
        foreach ($parts as $p) {
            if (self::estMotCourant($p, 'fr')) { $fr++; }
            if (self::estMotCourant($p, 'en')) { $en++; }
        }
        if ($en >= 2 && $en > $fr) { return 'en'; }
        if ($fr >= 2 && $fr > $en) { return 'fr'; }
        return $demandee === 'ar' ? 'fr' : $demandee;
    }
}
