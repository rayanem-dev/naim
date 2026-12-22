<?php
/**
 * BANC D'ESSAI SEULEMENT (non branché sur la production) : même chaîne que RedacteurClaude (mêmes consignes, mêmes contrôles de la réponse,
 * mêmes plafonds) mais vers un fournisseur « compatible OpenAI » (DeepSeek, Qwen, Kimi, Z.ai…). Aucune clé dans le dépôt : variable d'environnement.
 */
class RedacteurCompatible extends RedacteurClaude
{
    private $cleC; private $cfgC;
    public function __construct(string $cle, array $cfg, Plafond $plafond) { parent::__construct($cle, $cfg, $plafond); $this->cleC = $cle; $this->cfgC = $cfg; }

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
