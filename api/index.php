<?php
/** Point d'entrée de Naïm : POST /api/ask · GET /api/stats · GET /api/sante. PHP 7.4+, sans framework. */
$racine = is_dir(__DIR__ . '/../_naim') ? __DIR__ . '/../_naim' : (getenv('NAIM_RACINE') ?: __DIR__ . '/..');
$data = getenv('NAIM_DATA') ?: (is_dir(__DIR__ . '/../_naim') ? __DIR__ . '/../_data' : __DIR__ . '/../_data');
require $racine . '/moteur/charger.php';

function repondre(int $http, array $corps, array $entetes = []): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    foreach ($entetes as $k => $v) { header($k . ': ' . $v); }
    echo json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$route = isset($_GET['r']) ? (string)$_GET['r'] : trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
$route = preg_replace('~^.*api/~', '', $route);
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$origine = $_SERVER['HTTP_ORIGIN'] ?? null;
list($ok, $cors) = Cors::en_tetes($origine);
if (!$ok && $origine !== null && getenv('NAIM_ORIGINES_TEST') && in_array($origine, explode(',', getenv('NAIM_ORIGINES_TEST')), true)) { // essais locaux seulement (variable absente en production)
    $ok = true; $cors = ['Access-Control-Allow-Origin' => $origine, 'Vary' => 'Origin', 'Access-Control-Allow-Methods' => 'POST, GET, OPTIONS', 'Access-Control-Allow-Headers' => 'Content-Type'];
}
if (!$ok) { repondre(403, ['ok' => false, 'erreur' => 'origine'], []); }
if ($methode === 'OPTIONS') { repondre(204, [], $cors); }

try {
    $m = Moteur::creer($racine, $data);
    $lang = 'fr';

    if ($route === 'sante' && $methode === 'GET') {
        $apps = [];
        foreach ($m->apps as $id => $a) { $b = $m->base($id); $apps[$id] = ['passages' => $b->nombre(), 'version' => $b->version]; }
        repondre(200, ['ok' => true, 'version' => trim((string)@file_get_contents($racine . '/version.txt')), 'redaction' => $m->cfg['redaction'], 'applications' => $apps], $cors);
    }

    if ($route === 'stats' && $methode === 'GET') {
        $secret = $m->secretAdmin();
        $jeton = $secret !== '' ? hash_hmac('sha256', 'naim-stats', hash('sha256', 'jd-doc-link|' . $secret)) : null;
        $avec = $jeton !== null && isset($_GET['t']) && hash_equals($jeton, (string)$_GET['t']);
        $s = $m->journal->stats(max(1, min(90, (int)($_GET['jours'] ?? 30))), $avec);
        if ($avec) { $s['depenses_usd'] = $m->plafond->depenses(); }
        repondre(200, ['ok' => true] + $s, $cors);
    }

    if ($route === 'ask' && $methode === 'POST') {
        $raw = file_get_contents('php://input', false, null, 0, 8193);
        if ($raw === false || strlen($raw) > 8192) { repondre(413, ['ok' => false, 'erreur' => 'trop_long', 'message' => $m->textes->get('trop_long', $lang)], $cors); }
        $in = json_decode($raw, true);
        if (!is_array($in)) { repondre(400, ['ok' => false, 'erreur' => 'invalide', 'message' => $m->textes->get('invalide', $lang)], $cors); }
        $lang = isset($in['lang']) && in_array($in['lang'], ['fr', 'en', 'ar'], true) ? $in['lang'] : 'fr';
        $v = $m->limite->visiteur((string)($_SERVER['REMOTE_ADDR'] ?? ''), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (!$m->limite->accepter($v)) {
            $m->journal->noter((string)($in['app'] ?? '?'), $lang, 'limite', 0);
            repondre(429, ['ok' => false, 'erreur' => 'limite', 'message' => $m->textes->get('limite', $lang)], $cors + ['Retry-After' => '60']);
        }
        $hist = isset($in['historique']) && is_array($in['historique']) ? array_slice(array_values(array_filter($in['historique'], 'is_string')), -(int)$m->cfg['historique_max']) : [];
        $r = $m->demander($in['app'] ?? null, $lang, $in['question'] ?? null, $hist);
        repondre($r['http'], $r['corps'], $cors);
    }

    repondre(404, ['ok' => false, 'erreur' => 'introuvable'], $cors);
} catch (Throwable $e) {
    error_log('naim: ' . $e->getMessage());
    repondre(500, ['ok' => false, 'erreur' => 'erreur', 'message' => 'Erreur.'], $cors ?? []);
}
