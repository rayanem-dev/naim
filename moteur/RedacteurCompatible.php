<?php
/**
 * Phase 2 (DÉSACTIVÉE par NAIM_REDACTION=off) avec un fournisseur « compatible OpenAI » (Z.ai, DeepSeek, Qwen, Kimi…) : même chaîne que
 * RedacteurClaude (mêmes consignes, mêmes contrôles de la réponse, mêmes plafonds, même repli sur les extraits), seul le format de l'appel change.
 * Aucune clé dans le dépôt : variable d'environnement ou _naim/local.php.
 */
class RedacteurCompatible extends RedacteurClaude
{
    private $cleC; private $cfgC;
    public function __construct(string $cle, array $cfg, Plafond $plafond) { parent::__construct($cle, $cfg, $plafond); $this->cleC = $cle; $this->cfgC = $cfg; $this->nomMode = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)($cfg['nom'] ?? 'compatible'))) ?: 'compatible'; }

    public function corps(string $question, string $lang, array $passages): array
    {
        $c = [
            'model' => $this->cfgC['modele'],
            'max_tokens' => (int)($this->cfgC['max_tokens'] ?? 450),
            'temperature' => (float)($this->cfgC['temperature'] ?? 0.2),
            'messages' => [['role' => 'system', 'content' => $this->consignes($lang)], ['role' => 'user', 'content' => $this->message($question, $passages)]],
        ];
        foreach (($this->cfgC['extra'] ?? []) as $k => $v) { $c[$k] = $v; } // réglages propres au fournisseur (ex. désactiver la « réflexion »)
        return $c;
    }

    protected function entetes(): array { return ['content-type: application/json', 'authorization: Bearer ' . $this->cleC]; }

    protected function extraire(array $j): array
    {
        $ch = $j['choices'][0] ?? []; $u = $j['usage'] ?? [];
        $fin = (string)($ch['finish_reason'] ?? '?');
        return [
            'arret_ok' => $fin === 'stop', 'arret' => $fin, 'texte' => (string)($ch['message']['content'] ?? ''),
            'usage' => ['entree' => (int)($u['prompt_tokens'] ?? 0), 'sortie' => (int)($u['completion_tokens'] ?? 0)],
        ];
    }
}
