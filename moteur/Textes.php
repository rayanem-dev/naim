<?php
/** Textes du moteur en FR / EN / AR (config/textes.json). */
class Textes
{
    private $t;
    public function __construct(array $t) { $this->t = $t; }
    public static function charger(string $f): self { $j = json_decode((string)@file_get_contents($f), true); return new self(is_array($j) ? $j : []); }
    public function get(string $cle, string $lang, array $vars = []): string
    {
        $s = $this->t[$cle][$lang] ?? $this->t[$cle]['fr'] ?? $cle;
        foreach ($vars as $k => $v) { $s = str_replace('{' . $k . '}', $v, $s); }
        return $s;
    }
    public function cles(): array { return $this->t; }
}
