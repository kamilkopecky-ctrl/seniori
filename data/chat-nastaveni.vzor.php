<?php
// NASTAVENÍ CHATBOTA
// 1. Tento soubor zkopírujte na serveru jako data/chat-nastaveni.php
// 2. Mezi uvozovky vložte svůj klíč od OpenAI (začíná „sk-“).
// Klíč nikomu neposílejte a nedávejte ho do žádného jiného souboru webu.
// (Místo toho lze klíč nastavit i v proměnné prostředí serveru OPENAI_API_KEY.)
return [
    'klic' => '',
    'model' => 'gpt-4o-mini',          // levný a rychlý model; lze změnit např. na 'gpt-4o'
    'dotazu_za_hodinu' => 30,          // kolik otázek smí jeden návštěvník položit za hodinu
    'dotazu_za_den_celkem' => 2000,    // pojistka proti nečekaně vysokému účtu
];
