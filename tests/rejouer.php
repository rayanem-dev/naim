<?php
/** Rejoue le jeu de questions d'une ou de toutes les applications. Usage : php tests/rejouer.php [appli] ; code 1 si un échec. */
require __DIR__ . '/../moteur/charger.php';
$racine = dirname(__DIR__);
$cible = $argv[1] ?? null;
$echecs = 0; $total = 0;
foreach (glob($racine . '/tests/questions/*.json') as $f) {
    $app = basename($f, '.json');
    if ($cible !== null && $cible !== $app) { continue; }
    $m = Moteur::creer($racine, sys_get_temp_dir() . '/naim-rejeu-' . getmypid() . '-' . $app);
    $jeu = json_decode(file_get_contents($f), true);
    foreach ($jeu as $t) {
        $total++;
        $r = $m->demander($app, $t['lang'], $t['q'], [])['corps'];
        $ids = array_map(function ($x) { return $x['id']; }, $r['reponses'] ?? []);
        $erreur = null;
        if (isset($t['refus'])) {
            if (($r['statut'] ?? '') !== 'refus' || ($r['motif'] ?? '') !== $t['refus']) { $erreur = 'refus ' . $t['refus'] . ' attendu, obtenu ' . ($r['statut'] ?? '?') . '/' . ($r['motif'] ?? ''); }
            elseif ($r['reponses']) { $erreur = 'un refus ne doit contenir aucun passage'; }
        } elseif (!empty($t['sans_reponse'])) {
            if (($r['statut'] ?? '') !== 'sans_reponse') { $erreur = 'sans réponse attendu, obtenu ' . ($r['statut'] ?? '?') . ' [' . implode(',', $ids) . ']'; }
            elseif (empty($r['contact']['email']) || strpos($r['contact']['mailto'], 'mailto:') !== 0) { $erreur = 'renvoi vers l\'e-mail absent'; }
        } else {
            $a = $t['attendu']; $rang = $a['rang'] ?? 3; $trouve = false;
            foreach (array_slice($r['reponses'] ?? [], 0, $rang) as $x) { if (in_array($x['id'], $a['ids'], true)) { $trouve = true; if (isset($a['source']) && !in_array($x['url_source'], (array)$a['source'], true)) { $erreur = 'source ' . $x['url_source'] . ' inattendue'; } break; } }
            if (!$trouve) { $erreur = 'passage attendu (' . implode('|', $a['ids']) . ') absent du top ' . $rang . ' : [' . implode(',', $ids) . ']'; }
        }
        if ($erreur !== null) { $echecs++; echo "ÉCHEC [$app/{$t['lang']}] {$t['q']} → $erreur\n"; }
    }
}
echo "Jeu de questions : " . ($total - $echecs) . "/$total réussies\n";
exit($echecs ? 1 : 0);
