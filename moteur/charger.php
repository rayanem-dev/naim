<?php
foreach (['Normalisation', 'Interdits', 'Base', 'Bm25', 'Garde', 'Textes', 'Stockage', 'Limite', 'Cache', 'Journal', 'Cors', 'Redacteur', 'Plafond', 'RedacteurClaude', 'Moteur'] as $c) {
    require_once __DIR__ . '/' . $c . '.php';
}
