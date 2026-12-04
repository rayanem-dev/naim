<?php
/** Démarre le serveur d'essai sur _site (assemblé avant). Utilisé par api.test.php ; renvoie [processus, port]. */
function demarrer_serveur(string $site, array $env = [], int $port = 0)
{
    $port = $port ?: 8300 + (getmypid() % 500);
    $proc = proc_open(['php', '-S', "127.0.0.1:$port", '-t', $site, __DIR__ . '/routeur.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $p, null, $env + ['PATH' => getenv('PATH')]);
    for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', $port)) { break; } usleep(100000); }
    return [$proc, $port];
}
