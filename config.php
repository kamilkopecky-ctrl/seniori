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

    // Model OpenAI. 'gpt-4o-mini' je levný a rychlý, 'gpt-4o' je chytřejší a dražší.
    'openai_model' => 'gpt-4o-mini',

    // Nejdelší odpověď (v tokenech; 600 ≈ 300–400 slov).
    'max_delka_odpovedi' => 600,

    // Jak „tvořivě“ chatbot odpovídá: 0 = věcně a stále stejně, 1 = volněji. Doporučeno 0.3.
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
