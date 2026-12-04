<?php
/** Essai en ligne de commande : php tools/demander.php <appli> <langue> "<question>" (données d'exécution dans un dossier temporaire). */
require __DIR__ . '/../moteur/charger.php';
$m = Moteur::creer(dirname(__DIR__), sys_get_temp_dir() . '/naim-dev-' . getmypid());
$r = $m->demander($argv[1] ?? 'vitrine', $argv[2] ?? 'fr', $argv[3] ?? '', []);
echo json_encode($r['corps'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
