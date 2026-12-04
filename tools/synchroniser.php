<?php
/**
 * Relecture quotidienne : pour chaque application, lit <adresse>/version.json ; si la version a changé, relit naim-kb.json et réingère.
 * Usage : php tools/synchroniser.php [--depuis <dossier>] [--appli <id>] [--forcer]
 *   --depuis : lit les fichiers dans <dossier>/<appli>/{version.json,naim-kb.json} (vitrine : data.js) au lieu du réseau (essais).
 * Sortie : une ligne par application ; code 0 même si une application n'a pas (encore) publié son fichier (sa base reste inchangée).
 */
require_once __DIR__ . '/Ingestion.php';
$racine = dirname(__DIR__);
$opt = getopt('', ['depuis:', 'appli:', 'forcer']);
$depuis = $opt['depuis'] ?? null; $seul = $opt['appli'] ?? null; $forcer = isset($opt['forcer']);
$apps = json_decode(file_get_contents($racine . '/config/apps.json'), true); unset($apps['_note']);
$interdits = Interdits::charger($racine . '/config/interdits.json');

function lire(string $cible, ?string $depuis, string $app, string $fichier, int $max = 1500000): ?string
{
    if ($depuis !== null) { $f = $depuis . '/' . $app . '/' . $fichier; return is_file($f) ? file_get_contents($f) : null; }
    $ch = curl_init($cible);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'naim-sync', CURLOPT_HTTPHEADER => ['Cache-Control: no-cache']]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ($r !== false && $code === 200 && strlen($r) <= $max) ? $r : null;
}

$codeSortie = 0;
foreach ($apps as $id => $a) {
    if ($seul !== null && $seul !== $id) { continue; }
    $racineUrl = $id === 'vitrine' ? 'https://jawladev.com/' : $a['url'];
    $v = json_decode((string)lire($racineUrl . 'version.json', $depuis, $id, 'version.json', 5000), true);
    $version = is_array($v) && is_string($v['version'] ?? null) ? $v['version'] : null;
    if ($version === null) { echo "$id : version.json illisible, base inchangée\n"; continue; }
    $src = json_decode((string)@file_get_contents("$racine/bases/$id/source.json"), true);
    if (!$forcer && is_array($src) && ($src['version'] ?? '') === $version) { echo "$id : à jour ($version)\n"; continue; }
    if ($id === 'vitrine') {
        $tmp = tempnam(sys_get_temp_dir(), 'naimdata'); $js = lire('https://jawladev.com/assets/data.js', $depuis, $id, 'data.js', 3000000);
        if ($js === null) { echo "$id : data.js illisible, base inchangée\n"; continue; }
        file_put_contents($tmp, $js);
        $sortie = []; exec('node ' . escapeshellarg(__DIR__ . '/vitrine.js') . ' ' . escapeshellarg($tmp) . ' 2>&1', $sortie, $rc);
        $kb = $rc === 0 ? null : false;
        if ($rc === 0) { $tmp2 = $tmp . '.json'; exec('node ' . escapeshellarg(__DIR__ . '/vitrine.js') . ' ' . escapeshellarg($tmp) . ' ' . escapeshellarg($tmp2) . ' 2>&1', $s2, $rc2); $kb = $rc2 === 0 ? file_get_contents($tmp2) : false; @unlink($tmp2); }
        @unlink($tmp);
        if ($kb === false) { echo "$id : génération impossible\n"; $codeSortie = 1; continue; }
    } else {
        $kb = lire($racineUrl . 'naim-kb.json', $depuis, $id, 'naim-kb.json', Ingestion::MAX_OCTETS);
        if ($kb === null) { echo "$id : naim-kb.json pas encore publié (ou trop gros), base inchangée\n"; continue; }
    }
    $doc = json_decode($kb, true);
    if (!is_array($doc)) { echo "$id : naim-kb.json illisible\n"; $codeSortie = 1; continue; }
    if ($id !== 'vitrine' && ($doc['version'] ?? '') !== $version) { echo "$id : version du fichier (" . ($doc['version'] ?? '?') . ") différente de version.json ($version) : attendre la publication complète\n"; continue; }
    try {
        $r = Ingestion::ecrire("$racine/bases", $id, $doc, $interdits, $rap, $forcer);
        echo "$id : $r (version $version, " . ($rap['valides'] ?? 0) . ' passages, +' . ($rap['ajoutes'] ?? 0) . ' −' . ($rap['supprimes'] ?? 0) . ', ' . count($rap['rejets'] ?? []) . " rejetés)\n";
        foreach (($rap['rejets'] ?? []) as $x) { echo "  rejeté : {$x['id']} ({$x['langue']}) : {$x['raison']}\n"; }
        if ($r === 'refuse') { $codeSortie = 1; }
    } catch (Throwable $e) { echo "$id : fichier non conforme au contrat : " . $e->getMessage() . "\n"; $codeSortie = 1; }
}
exit($codeSortie);
