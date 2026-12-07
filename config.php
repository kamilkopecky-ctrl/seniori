<?php
/* =====================================================================
   NASTAVENÍ WEBU E-BEZPEČÍ PRO SENIORY
   =====================================================================
   Tady se nastavuje vše, co běží na serveru: chatbot a počítadlo návštěv.
   Měňte jen hodnoty za šipkou =>. Texty patří do 'uvozovek',
   čísla a true/false se píšou bez uvozovek. Každý řádek končí čárkou.

   Soubor je z webu nepřístupný (zakazuje to .htaccess) a PHP z něj nic
   nevypíše. Klíč tak nikdo zvenku neuvidí.
   Při aktualizaci webu tento soubor NEPŘEPISUJTE – nové balíčky ho
   neobsahují, takže vaše nastavení zůstane.
   ===================================================================== */

return [

    /* ---------- PORADCE E-BEZPEČÍ (chatbot) ---------- */

    // Zapnout chatbota? true = ano, false = tlačítko poradce se na webu vůbec neukáže.
    'chat_zapnuto' => true,

    // Klíč od OpenAI (začíná „sk-“). Vložte ho mezi uvozovky.
    // Klíč nikomu neposílejte a nevkládejte ho nikam jinam.
    'openai_klic' => '',

    // Model OpenAI (stav 12/2026):
    //   'gpt-6.1-terra' – doporučený: chytrý, rychlý, cena cca 1 $ / 5 $ za milion tokenů (vstup / výstup)
    //   'gpt-6.1-sol'   – ještě chytřejší, zhruba dvakrát dražší
    //   'gpt-6-luna'    – nejlevnější a nejrychlejší, méně důkladný
    // Jedna otázka s odpovědí stojí u Terry zhruba 0,1 Kč.
    'openai_model' => 'gpt-6.1-terra',

    // Jak dlouho model před odpovědí přemýšlí: 'none', 'low', 'medium', 'high'.
    // Víc přemýšlení = pečlivější, ale pomalejší a dražší odpověď. Pro poradnu stačí 'low'.
    'premysleni' => 'low',

    // Nejvyšší počet tokenů na odpověď včetně přemýšlení (2000 ≈ odpověď 300–400 slov + rezerva).
    'max_delka_odpovedi' => 2000,

    // Jen pro starší modely (gpt-4o, gpt-4o-mini): 0 = věcně, 1 = volněji. Novější modely ji nepoužívají.
    'teplota' => 0.3,

    // Nejdelší otázka, kterou návštěvník může napsat (počet znaků).
    'max_delka_otazky' => 1500,

    // Kolik předchozích zpráv si chatbot pamatuje v jednom rozhovoru.
    'pamet_zprav' => 12,

    // Ochrana proti zneužití: kolik otázek smí jeden návštěvník položit za hodinu…
    'dotazu_za_hodinu' => 30,

    // …a kolik otázek smí položit celý web za den (pojistka proti vysokému účtu).
    'dotazu_za_den_celkem' => 2000,

    // Soubor s pokyny pro chatbota (jak má mluvit, o čem smí mluvit). Je to obyčejný text.
    'pokyny_soubor' => 'data/chat-pokyny.txt',


    /* ---------- POČÍTADLO NÁVŠTĚV (v patičce) ---------- */

    // Zobrazovat a počítat návštěvy? true = ano, false = ne.
    'pocitadlo_zapnuto' => true,

    // Za kolik minut se tentýž prohlížeč započítá znovu.
    'pocitadlo_minut' => 30,

];
