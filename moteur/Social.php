<?php
/**
 * Échanges simples (salutations, remerciements, « qui es-tu ? », « que sais-tu faire ? »…) : réponses écrites d'avance
 * (config/textes.json), sans recherche, sans IA, sans coût. La phrase doit être UNIQUEMENT une formule de politesse :
 * « salut, comment changer un mot de passe ? » n'en est pas une et part à la recherche.
 */
class Social
{
    private const POLI = ['svp', 'stp', 'please', 'plz', 'naim', 'نعيم', 'tous', 'toi', 'vous', 'bien', 'alors', 'donc'];
    private const SALUT = '(salut|bonjour|bonsoir|coucou|hello|hi|hey|hola|yo|slt|bjr|salam|salem|salamu|assalam|assalamu|as salam|salam alaykoum|salam aleykoum|salam alaikum|assalamu alaykum|السلام عليكم|السلام عليكم ورحمه الله وبركاته|سلام|مرحبا|مرحبا بك|اهلا|اهلا وسهلا|هلا|صباح الخير|مساء الخير|صباح النور|good morning|good evening|good afternoon)';
    private const REGLES = [
        'aurevoir' => '/^(au revoir|a bientot|a plus|a plus tard|bye|bye bye|goodbye|good bye|see you|bonne journee|bonne soiree|bonne continuation|بالسلامه|مع السلامه|الى اللقاء|الى لقاء)$/u',
        'merci' => '/^((ok|super|parfait|d accord|daccord|tres bien|genial|top|cool) )?(merci|merci beaucoup|merci bien|un grand merci|mille mercis|thanks|thank you|thanks a lot|thx|ty|شكرا|شكرا جزيلا|بارك الله فيك|جزاك الله خيرا|الله يبارك|يعطيك الصحه|barakallah ou fik|barak allah ou fik)( beaucoup)?$/u',
        'identite' => '/^(qui es tu|tu es qui|t es qui|qui etes vous|vous etes qui|qui est naim|c est quoi naim|qu est ce que naim|qui es tu naim|tu es quoi|vous etes quoi|es tu un robot|est ce que tu es un robot|etes vous un robot|tu es un robot|tu es une ia|es tu une ia|who are you|what are you|who is naim|what is naim|are you a bot|are you a robot|are you ai|من انت|من انتم|من هو نعيم|ما هو نعيم|شكون نتا|شكون نت|هل انت روبوت|هل انت بشر)$/u',
        'aide' => '/^(aide|aidez moi|aide moi|besoin d aide|j ai besoin d aide|help|help me|i need help|que sais tu faire|que peux tu faire|que pouvez vous faire|que savez vous faire|tu sais faire quoi|tu peux faire quoi|vous pouvez faire quoi|a quoi tu sers|a quoi servez vous|comment ca marche|comment tu fonctionnes|comment fonctionnes tu|what can you do|what do you do|how can you help|how can you help me|how does this work|مساعده|ساعدني|ماذا تستطيع|ماذا تفعل|ماذا يمكنك|كيف تعمل|شنو تقدر تدير|كيف يمكنك مساعدتي)$/u',
        'cava' => '/^(ca va|cava|ca va bien|comment ca va|comment allez vous|comment vas tu|comment tu vas|tu vas bien|vous allez bien|how are you|how are you doing|how r u|كيف حالك|كيف الحال|كيف حالكم|شلونك|واش راك|لاباس|لاباس عليك|labas|la bas)$/u',
        'ok' => '/^(ok|okay|d accord|daccord|oui|non|bien|super|parfait|compris|cool|ah ok|ok merci bien|yes|no|alright|got it|نعم|لا|حسنا|تمام|طيب|واخا|اوكي)$/u',
    ];

    /** Clé de la réponse (salut, merci, aurevoir, identite, aide, cava, ok) ou null si ce n'est pas un échange simple. */
    public static function detecter(string $question): ?string
    {
        $s = Normalisation::normaliser($question);
        $s = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s) ?? '');
        if ($s === '' || mb_strlen($s, 'UTF-8') > 60) { return null; }
        $mots = array_values(array_filter(explode(' ', $s), function ($m) { return !in_array($m, self::POLI, true); }));
        $t = implode(' ', $mots);
        if ($t === '') { return 'salut'; }
        if (preg_match('/^' . self::SALUT . '$/u', $t)) { return 'salut'; }
        foreach (self::REGLES as $cle => $re) { if (preg_match($re, $t)) { return $cle; } }
        // « salut, ça va ? » : une salutation suivie d'une autre formule simple
        if (preg_match('/^' . self::SALUT . ' (.+)$/u', $t, $m) && $m[2] !== '') {
            foreach (['cava', 'aide', 'identite'] as $cle) { if (preg_match(self::REGLES[$cle], $m[2])) { return $cle; } }
        }
        return null;
    }
}
