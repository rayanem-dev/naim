<?php
/** Faux serveur « compatible OpenAI » (essais du banc seulement) : php -S 127.0.0.1:PORT tests/faux-compatible.php. */
$corps = json_decode(file_get_contents('php://input'), true);
header('Content-Type: application/json');
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer cle-de-test') { http_response_code(401); echo '{"error":"cle"}'; exit; }
$user = $corps['messages'][1]['content'] ?? '';
preg_match('~<texte>(.*?)</texte>~s', $user, $m);
$base = trim(html_entity_decode(strtok($m[1] ?? 'texte', '.'), ENT_NOQUOTES, 'UTF-8')) . '.';
if (strpos($user, 'SANS_INFO') !== false) { $base = '__AUCUNE_REPONSE__'; }
echo json_encode(['choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => $base]]], 'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 80]]);
