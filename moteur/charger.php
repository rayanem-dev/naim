<?php
foreach (['Normalisation', 'Interdits', 'Base', 'Bm25', 'Garde', 'Social', 'Textes', 'Stockage', 'Limite', 'Cache', 'Journal', 'Cors', 'Redacteur', 'Plafond', 'RedacteurClaude', 'RedacteurCompatible', 'Moteur'] as $c) {
    require_once __DIR__ . '/' . $c . '.php';
}
