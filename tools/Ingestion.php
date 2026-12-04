<?php
/** Ingestion d'un naim-kb.json : validation du contrat, filtrage des contenus internes AVANT écriture, mise à jour de la base (un passage supprimé de la source disparaît). */
require_once __DIR__ . '/../moteur/Normalisation.php';
require_once __DIR__ . '/../moteur/Interdits.php';

class Ingestion
{
    const MAX_PASSAGES = 600;
    const MAX_OCTETS = 400000;
    const AUDIENCES = ['utilisateur', 'responsable'];

    /** Adresse absolue d'un lien source (null si non autorisée : seul <appli>.jawladev.com, ou jawladev.com pour la vitrine). */
    public static function adresse(string $url, string $app): ?string
    {
        $url = trim($url);
        $hote = $app === 'vitrine' ? 'jawladev.com' : $app . '.jawladev.com';
        $racine = 'https://' . $hote . '/';
        if ($url === '' || strlen($url) > 300 || preg_match('/[\s<>"\'\\\\\x00-\x1f]/', $url)) { return null; }
        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) || strpos($url, '//') === 0) {
            $p = parse_url($url);
            if (!$p || strtolower($p['scheme'] ?? '') !== 'https' || strtolower($p['host'] ?? '') !== $hote || isset($p['user']) || isset($p['port'])) { return null; }
            return $url;
        }
        return $racine . ltrim($url, '/');
    }

    /** @return array [passages valides, rejets [[id, langue, raison]]] */
    public static function valider(array $doc, string $app, Interdits $interdits): array
    {
        $rejets = [];
        if (($doc['schema'] ?? null) !== 1) { throw new RuntimeException('schema attendu : 1'); }
        if (($doc['appli'] ?? '') !== $app) { throw new RuntimeException('appli : "' . ($doc['appli'] ?? '') . '" au lieu de "' . $app . '"'); }
        if (!is_string($doc['version'] ?? null) || $doc['version'] === '') { throw new RuntimeException('version manquante'); }
        if (!is_array($doc['passages'] ?? null)) { throw new RuntimeException('passages manquants'); }
        if (count($doc['passages']) > self::MAX_PASSAGES) { throw new RuntimeException('plus de ' . self::MAX_PASSAGES . ' passages'); }
        $vus = []; $ok = [];
        foreach ($doc['passages'] as $p) {
            $id = is_array($p) && is_string($p['id'] ?? null) ? $p['id'] : '?';
            $lg = is_array($p) && is_string($p['langue'] ?? null) ? $p['langue'] : '?';
            $rej = function ($raison) use (&$rejets, $id, $lg) { $rejets[] = ['id' => $id, 'langue' => $lg, 'raison' => $raison]; };
            if (!is_array($p)) { $rej('passage illisible'); continue; }
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{1,79}$/', $id)) { $rej('id invalide'); continue; }
            if (!in_array($lg, ['fr', 'en', 'ar'], true)) { $rej('langue invalide'); continue; }
            if (isset($vus[$id . '|' . $lg])) { $rej('doublon'); continue; }
            $vus[$id . '|' . $lg] = true;
            $titre = trim(preg_replace('/\s+/u', ' ', (string)($p['titre'] ?? '')));
            $texte = trim(preg_replace('/\s+/u', ' ', (string)($p['texte'] ?? '')));
            $lt = mb_strlen($titre, 'UTF-8'); $lx = mb_strlen($texte, 'UTF-8');
            if ($lt < 3 || $lt > 120) { $rej('titre : 3 à 120 caractères'); continue; }
            if ($lx < 40 || $lx > 1200) { $rej('texte : 40 à 1200 caractères'); continue; }
            if (preg_match('/<\/?[a-z!][^>]*>/i', $titre . $texte)) { $rej('HTML interdit'); continue; }
            if (!in_array((string)($p['audience'] ?? ''), self::AUDIENCES, true)) { $rej('audience absente ou interdite'); continue; }
            $url = self::adresse((string)($p['url'] ?? ''), $app);
            if ($url === null) { $rej('url non autorisée'); continue; }
            $motif = $interdits->verifierPassage(['titre' => $titre, 'texte' => $texte, 'url' => $url, 'audience' => $p['audience'], 'chapitre' => $p['chapitre'] ?? '']);
            if ($motif !== null) { $rej('contenu interne : ' . explode(' → ', $motif)[count(explode(' → ', $motif)) - 1]); continue; }
            $q = ['id' => $id, 'appli' => $app, 'langue' => $lg, 'titre' => $titre, 'texte' => $texte, 'url_source' => $url, 'version' => (string)$doc['version']];
            if ($app === 'vitrine' && isset($p['cible']) && preg_match('/^[a-z0-9-]{2,20}$/', (string)$p['cible'])) { $q['cible'] = $p['cible']; }
            $ok[] = $q;
        }
        return [$ok, $rejets];
    }

    /** Écrit la base si elle change. @return string 'inchange' | 'mis_a_jour' | 'refuse' */
    public static function ecrire(string $dossierBases, string $app, array $doc, Interdits $interdits, ?array &$rapport = null, bool $forcer = false): string
    {
        list($passages, $rejets) = self::valider($doc, $app, $interdits);
        usort($passages, function ($a, $b) { return [$a['langue'], $a['id']] <=> [$b['langue'], $b['id']]; });
        $dir = rtrim($dossierBases, '/') . '/' . $app;
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        $ancien = json_decode((string)@file_get_contents($dir . '/passages.json'), true);
        $rapport = ['appli' => $app, 'version' => $doc['version'], 'valides' => count($passages), 'rejets' => $rejets, 'supprimes' => 0, 'ajoutes' => 0];
        if (!$passages && is_array($ancien) && $ancien && !$forcer) { return 'refuse'; } // un fichier vide ne vide jamais une base existante
        $ids = function ($l) { $o = []; foreach ((array)$l as $p) { $o[$p['langue'] . '|' . $p['id']] = true; } return $o; };
        $a = $ids($ancien); $n = $ids($passages);
        $rapport['supprimes'] = count(array_diff_key($a, $n)); $rapport['ajoutes'] = count(array_diff_key($n, $a));
        $json = json_encode($passages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
        $hash = sha1($json);
        $src = json_decode((string)@file_get_contents($dir . '/source.json'), true);
        if (is_array($src) && ($src['hash'] ?? '') === $hash && ($src['version'] ?? '') === $doc['version']) { return 'inchange'; }
        file_put_contents($dir . '/passages.json', $json);
        $par = []; foreach ($passages as $p) { $par[$p['langue']] = ($par[$p['langue']] ?? 0) + 1; }
        $rej = []; foreach ($rejets as $r) { $rej[] = $r; }
        file_put_contents($dir . '/source.json', json_encode(['appli' => $app, 'version' => $doc['version'], 'ingere_le' => gmdate('Y-m-d'), 'nb' => count($passages), 'par_langue' => $par, 'hash' => $hash, 'rejets' => $rej], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
        if ($app === 'vitrine' && isset($doc['applis']) && is_array($doc['applis'])) { file_put_contents($dir . '/applis.json', json_encode($doc['applis'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n"); }
        if (!is_file($dir . '/synonymes.json')) { file_put_contents($dir . '/synonymes.json', "{ \"fr\": [], \"en\": [], \"ar\": [] }\n"); }
        return 'mis_a_jour';
    }
}
