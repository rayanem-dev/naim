<?php
/**
 * Phase 2 prévue dès la phase 1 : un Redacteur transforme les passages retrouvés en réponse.
 * Il n'est appelé QU'APRÈS une recherche qui a trouvé des passages, et ne répond jamais sans eux.
 * @return array ['reponse' => ?string (null = afficher les extraits tels quels), 'cout_usd' => float, 'mode' => string]
 */
interface Redacteur
{
    public function rediger(string $question, string $lang, array $passages): array;
}

/** Phase 1 (active) : aucune phrase générée, les extraits publiés sont affichés tels quels. Coût nul. */
class RedacteurExtraits implements Redacteur
{
    public function rediger(string $question, string $lang, array $passages): array
    {
        return ['reponse' => null, 'cout_usd' => 0.0, 'mode' => 'extraits'];
    }
}
