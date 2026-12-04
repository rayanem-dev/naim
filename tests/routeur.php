<?php
/** Routeur du serveur d'essai (php -S) : reproduit les réécritures de public/.htaccess et sert la brique et les pages d'essai. */
$u = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$racine = dirname(__DIR__);
if (preg_match('~^/api/(ask|stats|sante)/?$~', $u)) { require $_SERVER['DOCUMENT_ROOT'] . '/api/index.php'; return true; }
if (preg_match('~^/test/([a-z0-9._-]+)$~', $u, $m) && is_file($racine . '/tests/pages/' . $m[1])) { header('Content-Type: ' . (substr($m[1], -3) === '.js' ? 'text/javascript' : 'text/html; charset=utf-8')); readfile($racine . '/tests/pages/' . $m[1]); return true; }
if ($u === '/naim.js') { header('Content-Type: text/javascript; charset=utf-8'); readfile($racine . '/brique/naim.js'); return true; }
return false;
