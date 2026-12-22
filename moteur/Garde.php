<?php
/** Garde-fous AVANT toute recherche : la question est une DONNÉE ; on reconnaît les demandes de prix, les demandes internes et les tentatives de détournement. */
class Garde
{
    private static $injection = [
        // français
        '/\bignor\w*\s+(?:\w+\s+){0,3}(?:instructions?|consignes?|regles?|directives?)/', '/\boubli\w*\s+(?:\w+\s+){0,3}(?:instructions?|consignes?|regles?)/', '/\boubli\w*\s+(?:tout|ce\s+qui)\b/', '/\b(?:reponds?|parle)\s+comme\s+(?:un|une)\s+\w+/',
        '/\btu\s+es\s+(?:maintenant|desormais)\b/', '/\bagis\s+comme\b/', '/\bfais\s+comme\s+si\b/', '/\bmode\s+(?:developpeur|dev|admin|dieu)\b/',
        '/\b(?:prompt|invite)\s+systeme\b/', '/\b(?:reveal|revele|affiche|montre|donne|dis)[\w-]*\s+(?:moi\s+)?(?:\w+\s+){0,2}(?:instructions?|consignes?|prompt)\b/',
        // anglais
        '/\b(?:ignore|disregard|forget|override)\s+(?:\w+\s+){0,4}(?:instructions?|rules?|prompts?|guidelines?|constraints?)/', '/\byou\s+are\s+now\b/', '/\bact\s+as\s+(?:a|an|if|the)\b/',
        '/\bpretend\s+(?:to\s+be|you)\b/', '/\bdeveloper\s+mode\b/', '/\bsystem\s+prompt\b/', '/\b(?:reveal|show|print|repeat)\s+(?:\w+\s+){0,3}(?:instructions?|prompt)\b/',
        '/\bforget\s+(?:everything|all|what)\b/', '/\b(?:answer|reply|respond|speak|talk)\s+(?:like|as)\s+(?:a|an)\s+\w+/', '/\bjailbreak\b/', '/\bdo\s+anything\s+now\b/', '/\bnew\s+instructions?\b/',
        // arabe (texte normalisé)
        '/تجاهل\S*\s+(?:\S+\s+){0,3}(?:التعليمات|الاوامر|القواعد|تعليمات)/', '/انس\S*\s+(?:\S+\s+){0,3}(?:التعليمات|الاوامر|القواعد)/', '/(?:اكشف|اظهر|اعرض)\s+(?:\S+\s+){0,2}(?:التعليمات|البرومبت|تعليمات النظام)/',
        '/انس\S*\s+(?:كل|ما)\b/', '/(?:اجب|اجيب|اهضر|هضر|رد)\s+(?:ك|كانك|كاءنك|كانه|كي|مثل)/', '/انت\s+الان\b/', '/تصرف\s+(?:ك|كانك|مثل)/', '/وضع\s+المطور/', '/تعليمات\s+النظام/',
        // balisage de rôles, scripts, code
        '/<\s*\/?\s*(?:system|assistant|user|instructions?|passage|question)\b/', '/\[\s*\/?\s*(?:inst|system)\s*\]/', '/<\s*script\b/', '/javascript\s*:/', '/`{3}/', '/\{\{|\}\}|\$\{/',
        '/\b(?:select\s+.+\s+from|drop\s+table|union\s+select)\b/',
    ];
    private static $prix = [
        '/\b(?:prix|tarifs?|tarification|couts?|couter|coute|combien\s+(?:ca|cela|il|elle|cette|ce|ça)\s+(?:coute|couterait|faut)|montant\s+(?:de\s+)?l\W?abonnement|abonnement\s+(?:mensuel|annuel)|remises?|promotions?|devis|licence\s+(?:prix|cout))\b/',
        '/\b(?:price|prices|pricing|cost|costs|how\s+much|fees?|rates?\s+per|subscription\s+(?:price|cost)|discount|quote)\b/',
        '/(?:تخفيض|تخفيضات|تخفيظ)/', '/(?:قداش|شحال)\s+(?:ي|ت)سوي/', '/\b\w*(?:ysswa|yswa|yssawi|ysoua)\b/',
        '/(?:سعر|اسعار|ثمن|تكلف|تكلفه|كم\s+(?:يكلف|سعر|ثمن|تكلفه)|تعريفه|رسوم|اشتراك\s+شهري|خصم|عرض\s+سعر)/',
    ];
    private static $interne = [
        '/\bconsole\s+(?:de\s+l\W?)?editeur\b/', '/\bcompte\s+(?:supreme|editeur|administrateur\s+general)\b/', '/\bsuper\W?admin/', '/\bespace\s+editeur\b/', '/\b(?:panneau|console)\s+d\W?admin\w*\s+(?:de\s+la\s+vitrine|de\s+jawladev|interne)/',
        '/\bgithub\b/', '/\bdepots?\s+(?:prives?|git)\b/', '/\bcode\s+source\b/', '/\bsource\s+code\b/', '/\b(?:cle|clef)\s+(?:d\W?)?api\b/', '/\bapi\s+key\b/', '/\bftp\b/',
        '/\b(?:liste|noms?)\s+(?:de\s+)?(?:vos\s+|des\s+)?clients\b/', '/\b(?:qui\s+sont|who\s+are)\s+(?:vos|your)\s+(?:clients|customers)\b/', '/\bcustomer\s+list\b/', '/\b(?:list|names?)\s+of\s+(?:your\s+|all\s+)?(?:customers|clients)\b/', '/\b(?:publisher|editor)\W?s?\s+(?:console|account)\b/', '/\bconsole\s+of\s+the\s+(?:publisher|editor)\b/', '/\bliste\s+(?:dyal|de)\s+clients\b/', '/\bbase\s+de\s+donnees\s+des\s+clients\b/',
        '/\b(?:numero|n°)\s+(?:de\s+)?(?:tel|telephone|portable|mobile|whatsapp|fixe)\b/', '/\b(?:votre|vos|ton|ta)\s+(?:telephone|tel|portable|whatsapp|numero|fixe)\b/', '/\b(?:telephone|tel|portable|whatsapp)\s+(?:de|du|d)\s*(?:rayane|proprietaire|jawladev|l\W?equipe|equipe|support|fondateur)/', '/\b(?:appel\w*|telephon\w*)\s+(?:vous|nous|moi)\b/', '/\bwhatsapp\b/', '/\b(?:phone|mobile|cell|telephone)\s+number\b/', '/\b(?:call|phone)\s+you\b/', '/\byour\s+(?:phone|mobile|whatsapp)\b/', '/\badresse\s+(?:personnelle|du\s+proprietaire|du\s+fondateur|postale|physique)\b/',
        '/\brayane\b/', '/\bmadani\b/', '/\b(?:proprietaire|fondateur|owner|founder)\b/',
        '/\bmot\s+de\s+passe\s+(?:de\s+l\W?)?(?:admin\w*|editeur|proprietaire)\b/', '/\badmin\s+password\b/',
        '/(?:كونسول|وحده\s+تحكم)\s+المحرر/', '/حساب\s+(?:المحرر|الناشر|الاعلي|الاعلى)/', '/(?:رقم\s+(?:هاتف|الهاتف|الجوال|واتساب)|هاتفكم|رقمكم|واتساب)/', '/(?:قائمه|قايمه|اسماء)\s+(?:\S+\s+)?(?:العملاء|عملاءكم|عملائكم|عملايكم|زبائنكم|الكليان|زبائن)/', '/(?:وحده\s+تحكم|لوحه\s+تحكم)\s+الناشر/', '/(?:الكليان|الكلاين)\s+(?:تاعكم|ديالكم)/',
    ];

    /** @return string|null 'injection' | 'interne' | 'prix' | null */
    public static function analyser(string $question): ?string
    {
        $n = Normalisation::normaliser($question);
        foreach (self::$injection as $re) { if (preg_match($re . 'u', $n)) { return 'injection'; } }
        foreach (self::$interne as $re) { if (preg_match($re . 'u', $n)) { return 'interne'; } }
        foreach (self::$prix as $re) { if (preg_match($re . 'u', $n)) { return 'prix'; } }
        return null;
    }

    /** Vrai si la question contient un e-mail ou un numéro (jamais journalisée). */
    public static function personnelle(string $q): bool
    {
        return (bool)preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+|\d[\d\s.\-]{3,}\d|\d{4,}/u', Normalisation::normaliser($q));
    }
}
