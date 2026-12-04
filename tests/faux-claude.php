<?php
/** Faux serveur de l'API Claude (essais seulement) : php -S 127.0.0.1:PORT tests/faux-claude.php. Comportement lu dans FAUX_MODE (fichier), requêtes consignées dans FAUX_JOURNAL. */
$mode = trim((string)@file_get_contents(getenv('FAUX_MODE') ?: '/dev/null')) ?: 'ok';
$corps = file_get_contents('php://input');
$entetes = []; foreach (['HTTP_X_API_KEY', 'HTTP_ANTHROPIC_VERSION', 'CONTENT_TYPE'] as $k) { $entetes[$k] = $_SERVER[$k] ?? null; }
file_put_contents(getenv('FAUX_JOURNAL') ?: '/dev/null', json_encode(['uri' => $_SERVER['REQUEST_URI'], 'entetes' => $entetes, 'corps' => json_decode($corps, true)], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
header('Content-Type: application/json');
$req = json_decode($corps, true);
$user = $req['messages'][0]['content'] ?? '';
preg_match('~<texte>(.*?)</texte>~s', $user, $m);
$base = trim(html_entity_decode(strtok($m[1] ?? 'texte', '.'), ENT_NOQUOTES, 'UTF-8')) . '.';
$usage = ['input_tokens' => 1000, 'output_tokens' => 100];
if ($mode === 'http500') { http_response_code(500); echo '{"type":"error"}'; exit; }
if ($mode === 'refusal') { echo json_encode(['stop_reason' => 'refusal', 'content' => [], 'usage' => $usage]); exit; }
if ($mode === 'max_tokens') { echo json_encode(['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => $base]], 'usage' => $usage]); exit; }
if ($mode === 'aucune') { echo json_encode(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '__AUCUNE_REPONSE__']], 'usage' => $usage]); exit; }
if ($mode === 'invente') { echo json_encode(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Le prix est de mille euros par mois avec livraison gratuite garantie demain matin.']], 'usage' => $usage]); exit; }
if ($mode === 'url') { echo json_encode(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => $base . ' Voir https://exemple.org/x']], 'usage' => $usage]); exit; }
echo json_encode(['stop_reason' => 'end_turn', 'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => $base]], 'usage' => $usage]);
