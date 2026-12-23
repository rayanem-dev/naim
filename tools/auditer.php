<?php
/**
 * Audit de couverture : pour chaque application, pose à Naïm le titre de chacune de ses rubriques (3 langues) et vérifie que la rubrique
 * ressort dans les 3 premiers résultats. Sert à repérer ce que Naïm « sait » mal d'une application (titres ambigus, synonymes manquants).
 *   php tools/auditer.php [appli …] [--json=chemin]   Aucun appel réseau, aucune IA.
 */
$racine = dirname(__DIR__);
require $racine . '/moteur/charger.php';
$args = array_slice($argv, 1); $json = null; $apps = []; $catalogue = null; $seuil = 0;
foreach ($args as $a) { if (strpos($a, '--json=') === 0) { $json = substr($a, 7); } elseif (strpos($a, '--catalogue=') === 0) { $catalogue = substr($a, 12); } elseif (strpos($a, '--seuil=') === 0) { $seuil = (int)substr($a, 8); } else { $apps[] = $a; } }
$data = sys_get_temp_dir() . '/naim-audit-' . getmypid(); mkdir($data, 0700, true);
$m = Moteur::creer($racine, $data, ['NAIM_LIMITE_MINUTE' => '1000000', 'NAIM_LIMITE_JOUR' => '1000000', 'NAIM_REDACTION' => 'off']);
if (!$apps) { foreach (glob($racine . '/bases/*', GLOB_ONLYDIR) as $d) { $apps[] = basename($d); } sort($apps); }
$sect = function (string $id): string { return preg_replace('/-(?:\d+|etapes-\d+|astuces-\d+|but|astuces|etapes)$/', '', $id); };
$rapport = [];
foreach ($apps as $app) {
    $b = $m->base($app); if ($b->vide()) { continue; }
    $r = ['total' => 0, 'ok' => 0, 'rate' => []];
    foreach (['fr', 'en', 'ar'] as $lang) {
        $vus = [];
        foreach ($b->index($lang)['passages'] as $p) {
            $titre = trim(preg_replace('/\s*(?:—|:|-)\s*(?:À savoir|Pas à pas.*|Les étapes|à savoir|les étapes|Astuces?|Tips?|Steps?.*|Good to know|خطوات.*|ملاحظات.*)$/u', '', $p['titre']));
            $s = $sect($p['id']);
            if (isset($vus[$s]) || mb_strlen($titre, 'UTF-8') < 4) { continue; }
            $vus[$s] = true;
            $rep = $m->demander($app, $lang, $titre, [])['corps'];
            $ids = array_map(function ($x) use ($sect) { return $sect($x['id']); }, array_slice($rep['reponses'] ?? [], 0, 3));
            $r['total']++;
            if (in_array($s, $ids, true)) { $r['ok']++; } else { $r['rate'][] = ['langue' => $lang, 'rubrique' => $s, 'question' => $titre, 'obtenu' => $ids]; }
        }
    }
    $rapport[$app] = $r;
    printf("%-8s %3d rubriques testées, %3d retrouvées (%d %%)\n", $app, $r['total'], $r['ok'], $r['total'] ? round(100 * $r['ok'] / $r['total']) : 0);
    foreach (array_slice($r['rate'], 0, 8) as $x) { echo "    [{$x['langue']}] {$x['question']}  → " . implode(',', $x['obtenu']) . "\n"; }
}
if ($catalogue) { // catalogue lisible de ce que chaque application sait faire (titres des rubriques publiées, français)
    $md = "# Catalogue : ce que Naïm sait des applications\n\nGénéré par `php tools/auditer.php --catalogue=docs/CATALOGUE-APPLICATIONS.md` à partir des bases ingérées (contenu public seulement). Ne pas modifier à la main.\n";
    foreach ($apps as $app) {
        $b = $m->base($app); if ($b->vide()) { continue; }
        $src = json_decode((string)@file_get_contents($racine . "/bases/$app/source.json"), true) ?: [];
        $md .= "\n## " . ($m->apps[$app]['nom'] ?? $app) . "\nVersion lue : " . ($src['version'] ?? '?') . " · " . $b->nombre() . " passages (" . count($b->index('fr')['passages']) . " par langue) · couverture de l'audit : " . ($rapport[$app]['total'] ? round(100 * $rapport[$app]['ok'] / $rapport[$app]['total']) : 0) . " %\n\n";
        $vus = [];
        foreach ($b->index('fr')['passages'] as $p) {
            $t = trim(preg_replace('/\s*(?:—|:|-)\s*(?:À savoir|Pas à pas.*|Les étapes|à savoir|les étapes|Astuces?)$/u', '', $p['titre']));
            if (isset($vus[$t])) { continue; } $vus[$t] = true;
            $md .= "- " . $t . "\n";
        }
    }
    file_put_contents($catalogue, $md);
}
$bas = 0; foreach ($rapport as $a => $r) { if ($a !== 'vitrine' && $r['total'] && 100 * $r['ok'] / $r['total'] < $seuil) { $bas++; fwrite(STDERR, "couverture insuffisante : $a\n"); } }
if ($json) { file_put_contents($json, json_encode($rapport, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n"); }
exec('rm -rf ' . escapeshellarg($data));
exit($bas ? 1 : 0);
