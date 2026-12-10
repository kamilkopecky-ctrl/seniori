# E-Bezpečí pro seniory · historie verzí

Web: https://www.e-bezpeci.cz/seniori
Připravil: Institut výzkumu a vzdělávání v oblasti digitálních technologií a kyberbezpečnosti, PdF UP Olomouc (projekt E-Bezpečí)

Verze se číslují takto: **hlavní.vedlejší.oprava**
- hlavní číslo se zvýší při velké přestavbě webu,
- vedlejší číslo se zvýší při novém obsahu nebo funkci,
- číslo opravy se zvýší při drobných opravách textů a obrázků.

## 1.38.3 · 10. 12. 2026
- Tempo rozesílání: mezi e-maily 1 s, po každých 10 e-mailech pauza 60 s.

## 1.38.2 · 10. 12. 2026
- Rozesílání s pauzami proti spamu: e-maily odcházejí po jednom s rozestupem ~4 s (náhodně ±30 %) a po každých 10 následuje minutová pauza s odpočtem. Nastavení v config.php: `rozesilka_rozestup`, `rozesilka_pauza_po`, `rozesilka_pauza`. U tlačítka Rozeslat je vidět, jak dlouho to potrvá.
- Oprava: přehled odesílání se zastavil, jakmile některý e-mail skončil chybou.

## 1.38.1 · 10. 12. 2026
- Rozesílka: panel „Doplnit příjemce“ přímo v editaci – tlačítko „Přidat všechny ostatní organizace (N)“ nebo přidání kontaktů z jiného seznamu. Pak stačí „Doposlat“; komu už e-mail odešel, ten se přeskočí.

## 1.38.0 · 10. 12. 2026
- **Mapa ČR v administraci:** u E-mailových kontaktů i u Sociálních sítí barevná mapa krajů s počtem kontaktů; šedé kraje = zatím žádný kontakt; klik na kraj ukáže jeho kontakty.
- Databáze kontaktů: dalších 60 adres – 52 z Adresáře seniorských organizací města Brna 2026 (kluby seniorů, Senior Pointy, univerzity třetího věku, poradny, prevence policie) a 8 členských organizací Rady seniorů ČR. Doplní se samy a rozdělí do seznamů „Brno – organizace pro seniory“, „Místní kluby seniorů“, „Senior Pointy“, „Univerzity třetího věku a vzdělávání seniorů“ a „Členské organizace Rady seniorů ČR“.

## 1.37.5 · 10. 12. 2026
- Databáze kontaktů: 16 nových adres – městské sociální odbory a koordinátoři (Olomouc, Karviná, Brno, Brno-střed, Žatec) a místní kluby seniorů (Třinec, Brno-Komín, Bosonohy, Bystrc, Domažlice, Kamenice, Praha 10, 12 a 6-Řepy). Doplní se samy při otevření administrace a vzniknou k nim seznamy „Města – sociální odbory a koordinátoři“ a „Místní kluby seniorů“.

## 1.37.4 · 10. 12. 2026
- Rozesílání hromadných e-mailů s živým přehledem: velké počítadlo „X z Y“ a procenta, animovaný pruh, letící obálka, seznam příjemců s postupně naskakujícími fajfkami (nebo důvodem chyby), odhad zbývajícího času a na konci „Hotovo!“ s konfetami. E-maily se posílají po dvou, aby počítadlo běželo plynule.

## 1.37.3 · 10. 12. 2026
- Pomocník pro psaní: rychlé úpravy jako samostatné světlé štítky s mezerami, hlavní tlačítko přes celou šířku.

## 1.37.2 · 10. 12. 2026
- Hromadné e-maily, zkušební e-maily a odpovědi z administrace odcházejí jako obyčejný text (bez HTML) a bez hlavičky X-Mailer – vypadají jako osobní e-mail, aby méně padaly do složky „Hromadné“/„Promo akce“.

## 1.37.1 · 10. 12. 2026
- Pomocník pro psaní e-mailů: při práci ukazuje točící se kolečko, skákající tečky a co právě dělá; hotový návrh se do předmětu a textu vypisuje postupně po slovech (tlačítko „Zobrazit hned celé“).
- V e-mailech (hromadné e-maily, patička, potvrzení odběru, návrhy pomocníka) vystupuje jen „E-Bezpečí“ – bez zmínky o fakultě a univerzitě. Uložené koncepty se opravily samy.

## 1.37.0 · 10. 12. 2026
- Administrace v novém barevném vzhledu (každá záložka má svou barvu, štítky stavů).
- **Pošta:** čtení schránky přes IMAP přímo v administraci – složky, zprávy, přílohy, odpověď (kopie se uloží do odeslané pošty).
- **Seznamy příjemců:** vlastní seznamy organizací (podle kraje, hledání nebo ručním výběrem).
- **Hromadné e-maily jako rozesílky:** koncept → zkouška → rozeslání; po doplnění seznamu tlačítko „Doposlat“ jen novým adresám.
- **Pomocník pro psaní e-mailů** (AI) přímo u rozesílky: napíše návrh podle zadání, zkrátí, upraví tón, opraví pravopis.
- Kontakty rozdělené na **E-mailové kontakty** a **Sociální sítě**.
- **Sociální sítě:** evidence příspěvků ve skupinách (kdy, kam, o čem), přehled posledního příspěvku u každé skupiny a hotový prompt pro Claude v Chromu.
- Odhlášené kontakty mají zřetelnou značku a žádná rozesílka jim nic nepošle.

## 1.36.4 · 10. 12. 2026
- Administrace: při prvním otevření záložky Kontakty nebo Hromadný e-mail se výchozí kontakty (24 seniorských organizací a 65 skupin na Facebooku) načtou samy.

## 1.36.3 · 10. 12. 2026
- Kvíz „Pravda, nebo hoax?“: děda Láďa je připnutý vlevo dole s vlastní hláškou (i namluvenou).
- Reproduktor u dědy funguje jako přepínač: když děda mluví, klik ho zastaví, další klik ho pustí znovu (ikona se mění na „stop“).
- Texty se nikde nezkracují třemi tečkami (popisky dlaždic na úvodu, novinky na úvodu).

## 1.36.2 · 10. 12. 2026
- Děda Láďa je i na úvodní stránce připnutý vlevo dole, stejně jako na ostatních stránkách.

## 1.36.1 · 10. 12. 2026
- Dlaždice témat na úvodní stránce (Podvody i Dezinformace a hoaxy) jsou zhruba o pětinu větší: větší obrázek, nadpis i popis.

## 1.36.0 · 9. 12. 2026
- Administrace: nová záložka **Kontakty** – databáze seniorských organizací (Rada seniorů ČR a 14 krajských rad, Senioři ČR, ŽIVOT 90, Elpida, Senior Point…, s veřejně uvedenými e-maily) a 65 facebookových skupin pro seniory; přidávání, úpravy, filtr podle kraje, import a export CSV.
- Administrace: nová záložka **Hromadný e-mail** – zkušební e-mail, výběr krajů, odesílání po dávkách s ukazatelem průběhu, historie rozesílek. Každý e-mail má patičku s odkazem na odhlášení (kontakty.php).

## 1.35.3 · 8. 12. 2026
- Ikona webu (v záložce prohlížeče, na ploše telefonu a v aplikaci) je hlava dědy Ládi na modrém podkladu.

## 1.35.2 · 8. 12. 2026
- Část „Kritické čtení informací“ se jmenuje konkrétněji **Dezinformace a hoaxy** (menu, úvodní stránka, štítky stránek).

## 1.35.1 · 8. 12. 2026
- Nové hlavní menu: místo dvou řad odkazů jsou v záhlaví dvě rozbalovací tlačítka „Podvody“ a „Kritické čtení informací“. Aktuální stránka je zvýrazněná, menu se zavře klepnutím mimo nebo klávesou Esc. Na menších obrazovkách zůstává menu pod tlačítkem se třemi čárkami.

## 1.35.0 · 8. 12. 2026
- **Nová část Kritické čtení informací** (druhá řada menu): Jak ověřit zprávu (pět otázek, proč lidé šíří dezinformace, lež může ublížit), Hoaxy, Konspirační teorie (chemtrails, 5G, očkování, zázračné léky, Měsíc, placatá Země, Nový světový řád, reptiliáni, QAnon, EU a jídlo, hotovost), Hoaxy o válce na Ukrajině, Rozbory příspěvků ze sociálních sítí, Lži v politice, Historie dezinformací (časová osa od Konstantinovy donace po Irák, včetně Napoleona a vraždy Anežky Hrůzové) a Kvíz Pravda, nebo hoax? (16 zpráv z testu E-Bezpečí).
- Karty konspirací a hoaxů: oddělené „Co se tvrdí“ a „Jak je to ve skutečnosti“, ke každé kartě zdroje, nové fotky; v historii dobové obrázky s uvedením autora a licence.
- Telefonát: tři nové simulace podvodných hovorů (falešná bankéřka, falešný policista, falešný investiční poradce) s animovanou křivkou hlasu, přepisem a poznámkami, čeho si všimnout.
- Děda Láďa je připevněný vlevo dole na všech stránkách kromě úvodu, na stránkách kritického čtení mluví vlastní hlášky a občas mrkne.
- Chat s dědou: tlačítko „Napsat nám“ pro dotaz nebo připomínku redakci; formulář pro vzkazy i na stránce Zdroje (vzkaz.php, administrace „Vzkazy z webu“, e-mail přes SMTP jako na E-Bezpečí – v config.php vyplnit vzkazy_prijemce).
- Nová stránka Zdroje a použité materiály (odkaz v patičce).
- Lišta s novinkami dole (na počítači): zprávy policie, tipy a články E-Bezpečí.
- Úvod: dlaždice po třech, všechny stránky kritického čtení, výraznější nadpisy; upřesněné omyly (displej telefonu, pan prezident).
- Opravené fotky se špatně otočeným displejem.

## 1.34.2 · 8. 12. 2026
- Druhy podvodů, „Falešné investice“: nový obrázek (obrazky/trik-investice2.jpg) – seniorka gestem odmítá nabídku na notebooku, obrazovka je otočená správně.

## 1.34.1 · 7. 12. 2026
- Hlavička stránky: delší název pro vyhledávače, sdílecí obrázek 1200×630 (obrazky/og-obrazek.jpg), Open Graph a Twitter karty, ikony (favicon, Apple, Android), manifest, barva lišty prohlížeče a strukturovaná data pro Google.

## 1.34.0 · 7. 12. 2026
- Telefonát: děda Láďa je připevněný vlevo dole jako v Ukázkách. Po skončení nahrávky změní bublinu na „Nenechte se nachytat! Nejdřív prostě zavěste a pak zavolejte zpátky.“ a řekne to. Při novém přehrání se vrátí původní bublina.
- Mapa podvodů: doplněn případ z každého kraje (Praha, Jihočeský, Plzeňský, Ústecký, Liberecký, Pardubický, Jihomoravský, Moravskoslezský).

## 1.33.3 · 7. 12. 2026
- Děda u počítače (kvíz) a děda s pytlem peněz jsou oříznutí bez prázdných okrajů a děda u počítače je výrazně větší.

## 1.33.2 · 7. 12. 2026
- Dezinformace: nová fotka seniora s tabletem – displej je správně otočený k němu.

## 1.33.1 · 7. 12. 2026
- Ukázka falešného videa v kapitole Umělá inteligence má místo kreslené siluety realistický záběr „moderátora“ ve studiu (vytvořený umělou inteligencí).

## 1.33.0 · 7. 12. 2026
- **Statistiky v administraci** (první záložka): návštěvy, zobrazení, dotazy v chatu, prověřené e-shopy, nové odběry za dnes / 7 dní / 30 dní / 12 měsíců / celkem; grafy návštěv po hodinách, dnech a měsících, profil návštěv podle hodin dne, zařízení (mobil / počítač / tablet), nejnavštěvovanější kapitoly a co lidé na webu dělali (kvíz, telefonát, lupa, nápověda, chat, hledání).
- Sbírají se jen anonymní počty po hodinách do tabulky {prefix}statistiky (stat.php, pocitadlo.php). Žádné cookies třetích stran ani osobní údaje.

## 1.32.0 · 7. 12. 2026
- Velikost písma, hlas dědy a tmavý režim jsou schované pod **ozubeným kolečkem „Nastavení“** vpravo nahoře.

## 1.31.1 · 7. 12. 2026
- Odběr novinek zatím bez potvrzovacího e-mailu (volba odber_potvrzovat v config.php, výchozí vypnuto); po přihlášení se ukáže „Děkujeme, adresu jsme si zapsali.“

## 1.31.0 · 7. 12. 2026
- **Prověření e-shopu** na úvodní stránce: po zadání adresy web zjistí, zda je obchod na seznamu rizikových e-shopů České obchodní inspekce (otevřená data ČOI, stahují se automaticky jednou denně – eshopy.php). Když na seznamu není, upozorní, že to ještě neznamená bezpečí, a poradí, co si ověřit.
- **Administrace je ve složce /admin/** s novým vzhledem a vycentrovaným přihlášením. Při nedostupné databázi ukáže hlášku serveru.
- odber.php?stav=1 hlásí důvod, proč databáze nejde (kontrola nastavení).

## 1.30.0 · 7. 12. 2026
- **Děda v Ukázkách je připevněný vlevo dole** a je vidět při posouvání. Při přepnutí na jinou ukázku k ní řekne a napíše vlastní hlášku; po zapnutí nápovědy a klepnutí na číslo vysvětluje varovné znaky ve stejné bublině. Bublinu lze schovat křížkem a klepnutím na dědu znovu otevřít.
- Nová hláška k falešnému zpravodajskému webu.

## 1.29.0 · 7. 12. 2026
- **Odběr novinek e-mailem**: formulář v kapitole Novinky (s potvrzením e-mailem, ochranou proti robotům a odhlášením jedním odkazem). Adresy se ukládají do databáze.
- **Ukládání rozhovorů s chatbotem** do databáze (volitelné, výchozí vypnuto): bez IP adresy, čísla karet, rodná čísla, telefony, e-maily a kódy se před uložením mažou, staré rozhovory se samy mažou. Chat to při zapnutí oznámí.
- **Jednoduchá administrace** admin.php (heslo z config.php): rozhovory s hledáním, odběratelé, export CSV.
- Databáze a prefix tabulek se nastavují v config.php (viz NASTAVENI.md).
- Ukázky „Podvodný e-mail o zásilce“ (v telefonu) a „Falešný zpravodajský web“ (v tabletu) jsou v ruce jako ostatní, s čísly, lupou a tlačítkem nápovědy.
- V záhlaví u loga zůstal jen název „E-Bezpečí pro seniory“ (věta „Pomáháme…“ je v liště nad ním).
- Telefonát a ukázka „Ahoj mami“ se navzájem odkazují (stejný trik po telefonu a ve zprávě).

## 1.28.3 · 7. 12. 2026
- Děda se slovníčkem („Nerozumíte nějakému slovu?“) se omylem zobrazoval v Potřebuji pomoc. Teď je ve Slovníčku nad vyhledávacím políčkem.

## 1.28.2 · 7. 12. 2026
- Při prvním vstupu do kapitoly děda Láďa říká přesně to, co má v bublině (dřív u některých kapitol jinou hlášku). Hlášky o AI, případech a dezinformacích se přesunuly mezi občasné.
- Mapa podvodů: pulzující kruh je přesně kolem svého bodu (dřív „odlétal“ ke středu mapy).
- Pan Prokoukl v kartě u novinek je posazený výš.

## 1.28.1 · 7. 12. 2026
- Po zapnutí nápovědy je nad varovnými znaky jasně napsáno **„Tohle je podvod.“** První znak u SMS o balíku říká jednoznačně: za balík nikdy neplaťte přes odkaz z SMS.

## 1.28.0 · 7. 12. 2026
- **Přepsané varovné znaky u ukázek** (SMS, e-mail, bazar, zázračná rada, Ahoj mami, investice, falešné video): každý znak říká konkrétně, co ve zprávě je a proč jde o podvod. Opraveno zavádějící „přepravní firmy posílají SMS ze zkráceného čísla“ – odesílatel se dá zfalšovat, rozhoduje, co zpráva chce.

## 1.27.4 · 7. 12. 2026
- Lupa už nezmizí, když se myší najede na označené místo nebo varovné číslo ve zprávě.

## 1.27.3 · 7. 12. 2026
- Kvíz: „Výborně, na tohle jste nenaletěli!“ místo slova „prokoukli“ (nepoužívat kvůli záměně s Panem Prokouklem). Hláška o třech krocích říká „v esemesce“.

## 1.27.2 · 7. 12. 2026
- Tlačítko nápovědy u ukázek nejdřív nabízí **„Zobrazit nápovědu“** (dřív omylem „Skryjte nápovědu“), po zapnutí „Skrýt nápovědu“. Je výrazné – oranžové se žárovkou a jemně pulzuje, dokud se nápověda nezapne.

## 1.27.1 · 7. 12. 2026
- Obrázek ukazujícího dědy přejmenován (ukazuje-vpravo.png), aby prohlížeče nenačítaly starou verzi otočenou doleva.

## 1.27.0 · 7. 12. 2026
- **Reproduktor u dědy přečte přesně text jeho bubliny** (všechny kapitoly, nápověda v ukázkách, kvíz – začátek, reakce na odpovědi i výsledek). Hlasy vygenerované v ElevenLabs v4, hlas Jon Peters, tón „cheerful, relaxed“ (u pomoci a chyb v kvízu „calm, warm“).
- Děda, který ukazuje prstem, je otočený doprava k bublině.
- Nové hlášky při prvním vstupu do kapitol Potřebuji pomoc, Novinky, Mapa podvodů, Slovníček, Případy, Dezinformace a Kvíz; u ukázek „Ahoj mami“, falešného videa a zásilky. Čtyři nové občasné hlášky (policie a bezpečný účet, kód z SMS, slečna a letenka, na internetu se nespěchá). Kvíz má třetí reakci na chybu.
- Nová verze „Prevítů je plný internet. Ale my se nedáme, že jo?“

## 1.26.1 · 7. 12. 2026
- Děda Láďa už není na obrazovce dvakrát: občasná bublina vlevo dole se neukáže, když je děda vidět v obsahu stránky, a zmizí, jakmile se k němu člověk doposouvá.

## 1.26.0 · 7. 12. 2026
- U dědy Ládi se objevuje **blikající reproduktor**: po klepnutí děda řekne hlášku, která k danému místu patří (úvod, tři kroky, druhy podvodů, ukázky a jejich nápověda, telefonát, AI, případy, dezinformace, kvíz, slovníček, občasné bubliny). Po přehrání přestane blikat.
- Nová občasná hláška „Nevíte si rady? Zeptejte se vnoučat. Nebo radši mě.“ s tlačítkem do chatu.

## 1.25.6 · 7. 12. 2026
- Nová hláška „Co je až moc výhodné, to bývá podvod. Jasný?“ – zazní u ukázky s investiční reklamou a je i mezi občasnými.

## 1.25.5 · 7. 12. 2026
- Nová občasná hláška „PIN je jako klíče od bytu. Ty taky nikomu nedáváte.“

## 1.25.4 · 7. 12. 2026
- Při prvním vstupu do kapitoly Ukázky děda Láďa řekne „Tyhle zprávy vypadají skoro jako pravé. Zkuste nejdřív sami najít, co na nich nesedí, a pak si zapněte nápovědu.“

## 1.25.3 · 7. 12. 2026
- Nová občasná hláška „Zeptejte se mě v četu, rád poradím. Teda… pokud budu vědět odpověď, že jo.“ – v bublině je tlačítko „Zeptat se dědy Ládi“, které otevře chat (když je chat v config.php vypnutý, hláška se nepoužije).

## 1.25.2 · 7. 12. 2026
- Nová hláška „Neklikejte na odkazy v esemeskách. Kdo ví, jaký bordel byste si natáhli do mobilu.“ – zazní u ukázky SMS a je i mezi občasnými. „Prevítů je plný internet“ se přesunulo k ukázce se zázračnou radou.

## 1.25.1 · 7. 12. 2026
- Po dohrání podvodného telefonátu děda Láďa řekne „Nenechte se nachytat!“ a hned „Nejdřív prostě zavěste a pak zavolejte zpátky.“ Tato hláška je i mezi občasnými.

## 1.25.0 · 7. 12. 2026
- Tři nové občasné hlášky dědy Ládi: „Heslo nikomu neříkejte, ani vnukovi. Jasný?“, „Když na vás na internetu moc spěchají, je to podezřelé.“ a „Banka vám nikdy nevolá kvůli převodu peněz. To je přece jasný.“ Hlášky se během návštěvy neopakují, dokud nezazní všechny.

## 1.24.0 · 7. 12. 2026
- Hlášky dědy Ládi podle místa: v Ukázkách při první nápovědě u bazaru „Kupující z bazaru chce kurýra? Tak na to nás nenachytají“, u e-mailu „Falešný e-mail z banky, to já poznám“, u SMS „Prevítů je plný internet“, u ostatních „Tak tohle je typický podvod“ (každá jednou za návštěvu). Při prvním vstupu do kapitoly Umělá inteligence „No jasně, umělá inteligence. Ale my jsme inteligentnější.“

## 1.23.0 · 7. 12. 2026
- Děda Láďa **občas sám promluví**: při přechodu do kapitoly se vlevo dole objeví bublina s hláškou (a zazní, je-li hlas zapnutý). Jen po první interakci s webem, nejvýš 4× za návštěvu a nejdřív po 1,5 minutě od předchozí; ne na úvodu, v kvízu ani při otevřeném chatu.

## 1.22.0 · 7. 12. 2026
- **Lupa** na snímcích ukázek: po najetí myší nebo prstem na displej telefonu či tabletu se ukáže zvětšený text. Po klepnutí na varovné číslo se lupa sama ukáže pod zvýrazněným řádkem. Pod snímkem je nápověda „Písmo je malé? …“.

## 1.21.0 · 7. 12. 2026
- Nové hlášky dědy Ládi: tlačítko „Poslechněte si mě“ na úvodu přehraje „Ahoj, já jsem děda Láďa…“ a pak „Se mnou se nudit nebudete“; po dohrání podvodného telefonátu děda řekne „Nenechte se nachytat!“.

## 1.20.0 · 7. 12. 2026
- E-mail od „banky“ je na **tabletu v rukou** (fotka z ChatGPT, displej nahrazen snímkem).
- Zvýraznění řádku po klepnutí na číslo je přesně ve výšce čísla (u telefonu i tabletu).

## 1.19.0 · 7. 12. 2026
- Ukázky SMS, bazaru, „Ahoj mami“, zázračné rady a investic jsou na **telefonu v ruce staršího člověka** (fotka z ChatGPT, displej doplněn o snímek ukázky). Varovná čísla a zvýraznění řádků fungují dál. E-mail zůstává v tabletu.

## 1.18.0 · 7. 12. 2026
- **Děda Láďa mluví** (nahrané hlášky, hrají jen po kliknutí): při prvním otevření chatu „Nazdárek, s čím bych vám mohl pomoct?“, při první zapnuté nápovědě v ukázkách „Prevítů je plný internet“, po povedeném kvízu „Nás nenachytáte“ a na úvodu tlačítko „Poslechněte si mě“ („Se mnou se nudit nebudete“). Děda se při mluvení pohupuje.
- V horní liště je tlačítko pro vypnutí a zapnutí hlasu dědy (prohlížeč si volbu pamatuje).

## 1.17.0 · 7. 12. 2026
- Ukázky zpráv vypadají jako skutečný telefon (výřez s kamerou, kovový rámeček, boční tlačítka, spodní lišta) a e-mail jako tablet (tenký rámeček s kamerou) místo obyčejného rámečku.

## 1.16.2 · 7. 12. 2026
- Ukázky: děda Láďa po zapnutí nápovědy říká „Červená čísla vedle zprávy ukazují místa, která by vás měla zarazit“ (dřív mluvil o podtržení, které u snímků není).
- Děda Láďa s pytlem peněz má místo dolarů zlaté mince.

## 1.16.1 · 7. 12. 2026
- Chatbot vpravo dole se jmenuje **Děda Láďa (AI)** – na tlačítku, v záhlaví okna i v upozornění podle AI Act.

## 1.16.0 · 7. 12. 2026
- **Ukázky zpráv jako realistické snímky obrazovky** (vygenerované v ChatGPT, smyšlené firmy a osoby): SMS o balíku, e-mail od „banky“, chat z bazaru a příspěvek se zázračnou radou. Snímky jsou v rámečku telefonu nebo okna prohlížeče.
- Po zapnutí nápovědy se vedle snímku objeví čísla varovných znaků u příslušných řádků. Klepnutím na číslo (nebo na bod v seznamu) se řádek ve snímku zvýrazní a děda Láďa znak vysvětlí.
- **Dvě nové ukázky:** zpráva „Ahoj mami“ z nového čísla a reklama na rychlý výdělek se „známou tváří“, obě s varovnými znaky, úkolem a radou. Na úvodu je nově „8 ukázek“.
- Patička má vyšší kontrast, chat má upozornění podle AI Act, děda Láďa s pytlem peněz v kapitole Případy.

## 1.15.1 · 7. 12. 2026
- Průvodce se jmenuje **děda Láďa** (dříve Prokop, což se pletlo s Panem Prokouklem). Je zároveň chatbotem: tlačítko „Zeptejte se dědy Ládi“, v okně „Děda Láďa – Poradce E-Bezpečí · odpovídá umělá inteligence“. Pokyny pro chatbota (data/chat-pokyny.txt): mluví jako vlídný dědeček a na přímou otázku vždy přizná, že je umělá inteligence.
- Děda Láďa s pytlem peněz v kapitole Případy.
- Chat: upozornění podle čl. 50 AI Act, že jde o AI chatbota, ne živého člověka; tlačítko „Zeptejte se AI dědy Ládi“.
- Telefonát: nová nahrávka s přemluvenými replikami volajícího, přesné časy replik; v textu rozhovoru „Já jsem nachlazenej.“ podle nahrávky.

## 1.15.0 · 7. 12. 2026
- **Děda Prokop v kvízu:** na začátku vysvětlí, co dělat; po každé odpovědi reaguje (při správné mává a chválí, při chybné se lekne a povzbudí); na konci podle výsledku pochválí nebo doporučí zopakovat.
- **Děda Prokop u ukázek:** po zapnutí nápovědy ukazuje na varovné znaky. Klepnutím na podtržené místo ve zprávě nebo na číslo v seznamu vám děda daný znak vysvětlí a v seznamu se zvýrazní.
- Oprava: ukázky zpráv se už neotevírají s rovnou zobrazenými varovnými znaky; čtenář si je nejdřív může zkusit najít sám a nápovědu zapne tlačítkem.
- Hlášky dědy jsou v texty.txt v části HLÁŠKY (skript.deda-…).

## 1.14.0 · 7. 12. 2026
- **Poslechová ukázka telefonátu** v kapitole Telefonát: nahrávka z ElevenLabs (vyzvánění, 7 replik, obsazovací tón), hlas volajícího upravený jako ze sluchátka. Přehrávač ukazuje křivku hlasu: červeně mluví volající, zeleně paní Marie, průběh se vybarvuje. Během přehrávání se zvýrazní věta, která právě zní; klepnutím na větu nebo na křivku se nahrávka přesune na dané místo.
- Rozhovor má nově 7 vět (přibyla odpověď paní Marie a poslední věta podvodníka), aby odpovídal nahrávce.
- Soubory: zvuk/telefonat.mp3 a zvuk/telefonat.json (časy replik a křivka). Sestavuje je skript nastroje/telefonat_build.py.

## 1.13.0 · 7. 12. 2026
- **Průvodce děda Prokop:** kreslený dědeček (z Google Disku, složka „avatar dědeček“) provází webem. Na úvodu mává a vítá, u tří kroků varuje, v každé kapitole má bublinu s radou v pózu, která k ní sedí (ukazuje, lekne se, telefonuje, čte knihu, sedí u počítače…). Texty bublin jsou v texty.txt v části „PRŮVODCE DĚDA PROKOP“.
- Děda je také tváří chatbota (tlačítko „Zeptejte se poradce“ i hlavička okna).
- Web je na GitHubu (kamilkopecky-ctrl/seniori) a po každé změně se automaticky nahraje přes FTP na server.

## 1.12.0 · 7. 12. 2026
- **Mapa podvodů** (kapitola Novinky, odkaz i z úvodu): mapa krajů ČR s body, kde policie řešila podvody. Po klepnutí na bod se vedle mapy ukáže, kdy a co se stalo, rada policie a odkaz na původní zprávu. Kraje s případy jsou zvýrazněné. Body se berou z pole "mista" v novinky.json; týdenní plánovaná úloha je doplňuje sama. Hranice krajů: ČÚZK (INSPIRE), zjednodušeno.
- **Slovníček pojmů** (nová kapitola, odkaz v horním pruhu a v patičce): 28 výrazů od „Ahoj mami“ přes CEO scam, deepfake, phishing a romance scam po vishing, s vyhledáváním.
- Horní pruh: „Projekt E-Bezpečí – Pomáháme lidem s problémy na internetu“, odkaz na online poradnu napisnam.cz a na slovníček.
- Názvy triků v kapitole Druhy podvodů jsou větším písmem.
- V kapitole Telefonát je připravený přehrávač nahrávky; ukáže se, jakmile na serveru bude soubor zvuk/telefonat.mp3.
- Návody: PROMPTY-UKAZKY-ZPRAV.md (realistické podvodné zprávy pro ChatGPT), ELEVENLABS-TELEFONAT.md (nahrávka telefonátu).

## 1.11.1 · 7. 12. 2026
- Kapitola o pomoci říká konkrétně, o co jde: nadpis „Poslali jste podvodníkovi peníze nebo údaje? Jednejte co nejdřív a požádejte o pomoc“, štítek „Když podvodník uspěl“. Úvodní text pod nadpisem už stejnou větu neopakuje.
- Konec kvízu: „Co dělat, když už jste podvodníkovi poslali peníze nebo údaje?“ (dříve „…když už se to stalo?“).

## 1.11.0 · 7. 12. 2026
- Pozadí úvodu se střídá jako prezentace: šest fotek se každých 7 sekund jemně prolne a pomalu přiblíží. Další fotky se načítají až po načtení stránky; při zapnutém omezení animací v systému zůstane jen první fotka.
- Oficiální Pan Prokoukl: odznak na kartě na úvodní stránce, celá postava na kartě v kapitole Novinky (obrazky/pan-prokoukl-odznak.png, obrazky/pan-prokoukl.png).
- Logo Policie ČR u nadpisů novinek a u zdroje každé zprávy (obrazky/logo-policie.png).

## 1.10.0 · 7. 12. 2026
Víc kontrastu, víc barev a realistické fotky.
- Kromě modré a oranžové má web nově další barvy: zelenou, fialovou, zlatou, tyrkysovou, růžovou a červenou. Každá kapitola má svou barvu (dlaždice na úvodu, podtržení v menu, štítek a pruh v záhlaví kapitoly).
- Vyšší kontrast: tmavší pozadí za nadpisem a dlaždicemi na úvodu, bílé texty, výraznější tlačítka hledání, tmavší šedý text v těle stránek.
- Barevné jsou i tři kroky (Zastavte se, Zavěste, Ověřte si to), čísla pod úvodem a karty novinek.
- Kvíz má vlastní růžovou barvu (dřív se modrou pletl s Druhy podvodů).
- Realistické fotky nahradily skoro všechny kreslené obrázky (z Google Disku, složka web-senioři). Kreslený zůstal jen eshop-padelek.jpg (fotka měla navíc cizí ruku).

## 1.9.2 · 7. 12. 2026
- Chatbot používá ve výchozím nastavení model **GPT-6.1 Terra** (místo gpt-4o-mini): je výrazně chytřejší a pořád levný. V config.php přibyla volba `premysleni` (jak dlouho model přemýšlí, výchozí 'low'); `max_delka_odpovedi` je nově 2000 tokenů včetně přemýšlení.
- chat.php sám pozná, jaké parametry daný model chce (starší gpt-4o vs. novější modely), a když nějakou volbu model nepodporuje, zkusí dotaz znovu bez ní. Chyby od OpenAI zapisuje do chybového logu serveru.

## 1.9.1 · 7. 12. 2026
- Veškeré nastavení serveru je v jednom souboru **config.php**: chatbot (zapnutí, klíč OpenAI, model, délka odpovědí, limity dotazů, soubor s pokyny) i počítadlo návštěv (zapnutí, interval). Popis je v NASTAVENI.md.
- Když je chatbot v config.php vypnutý, tlačítko poradce se na webu neukáže.
- Nový soubor .htaccess v kořeni: config.php, pomocné soubory a texty (.md, .txt) nejsou z webu přístupné.
- Zrušen soubor data/chat-nastaveni.vzor.php (nahrazen config.php).

## 1.9.0 · 7. 12. 2026
Chatbot a novinky od policie.
- **Poradce E-Bezpečí:** chatbot s umělou inteligencí (OpenAI) v pravém dolním rohu každé stránky. Odpovídá klidně a srozumitelně jen na témata podvodů a bezpečnosti, nabízí tři úvodní otázky a upozorňuje, ať lidé nepíší PIN, hesla ani čísla karet. Klíč OpenAI je jen na serveru (chat.php + data/chat-nastaveni.php), počet dotazů je omezený. Návod: NASTAVENI.md.
- **Novinky od policie:** nová kapitola (v menu „Novinky“) a pás se třemi nejnovějšími případy na úvodní stránce. Případy jsou převyprávěné pro seniory, každý má radu policie a odkaz na původní zprávu. Data jsou v souboru novinky.json, který se jednou týdně nahrazuje novým.
- **Pan Prokoukl radí:** karta s ikonou a odkazem na www.panprokoukl.cz na úvodu i v novinkách.
- Vyhledávání prohledává i novinky.
- **První realistické fotky** (z Google Disku, složka web-senioři): nové pozadí úvodu hero-pozadi.jpg a fotky vitejte, falesny-policista, babicka-falesna-banka, vnuk-v-nouzi, dezinformace, falesny-bankar-telefonat, falesne-video-krypto. Ostatní obrázky jsou zatím kreslené.
- Menu se na obrazovkách od 1200 px vejde do jednoho řádku i s novou položkou.

## 1.8.0 · 7. 12. 2026
Modernizace vzhledu.
- Základní písmo má běžnou webovou velikost 16 px. Tlačítky A / A / A ho lze zvětšit na 18 a 20 px.
- Nové záhlaví: tmavý horní pruh s radou „Zavěste a zavolejte 158“, velikostí písma a přepínačem režimu; pod ním lepící hlavní menu se všemi kapitolami, tlačítkem „Potřebuji pomoc“ a lupou pro hledání. Aktuální kapitola je v menu zvýrazněná.
- Když se menu nevejde (mobil, tablet nebo zvětšené písmo), složí se pod tlačítko se třemi čárkami.
- Úvod přes celou šířku: velká ztmavená fotka v pozadí, přes ni nadpis, vyhledávání, často hledané výrazy a dlaždice všech témat.
- Vyhledávání v celém webu: hledá bez ohledu na diakritiku a tvary slov, ukáže kapitolu a úryvek a po kliknutí přeskočí přímo na dané místo.
- Pod úvodem nový pás s úvodním slovem a čísly (15 triků, 6 ukázek, 9 otázek).
- Záhlaví kapitol mají fotku přes celou šířku s nadpisem přes ni.
- Nová patička ve třech sloupcích: o projektu, kapitoly, rychlá pomoc s čísly.
- Přidán prompt pro sadu realistických fotek (PROMPT-REALISTICKE-FOTKY.md).

## 1.7.0 · 4. 12. 2026

**Nové znění textů**
- Texty jsou přepsané klidnějším a lidštějším tónem, méně úsečně a bez poučování podle redakčního zadání: nový podtitul, úvodní slovo, nadpisy kapitol, úvody kapitol, rady u triků, vysvětlení u ukázek, poznámky k telefonátu, texty o umělé inteligenci, ponaučení u případů, otázky k dezinformacím, úvod kvízu a postup po podvodu.
- Rady u triků začínají „Na co si dát pozor“, doporučení u ukázek „Co můžete udělat“.
- Tlačítko „Vraťte se na úvod“ je nově „Zpět na úvod“, tlačítka na úvodu jsou „Vybrat téma“ a „Potřebuji pomoc“.
- „Tajné slovo“ se nově jmenuje „ověřovací slovo“.

**Vzhled**
- Dlaždice témat mají název, krátký popis a údaj o obsahu. Štítky na obrázcích dlaždic jsou odstraněné, protože opakovaly název.
- Ke třem krokům na úvodu přibyla úvodní věta.
- Velké ilustrace (úvod, záhlaví kapitol, obrázky s textem) jsou zhruba o třetinu menší, poměr stran zůstal stejný.

## 1.6.0 · 4. 12. 2026

**Korektura**
- Nový soubor `korektura.txt` obsahuje jen čistý text webu: nadpisy, podnadpisy, texty a ukázky podvodů (označené znakem >), bez technických značek.
- Příkaz `python3 zdroj/korektura.py prevezmi SOUBOR` převezme opravy z opraveného souboru zpátky do `texty.txt`. Stejné texty (například tlačítko „Vraťte se na úvod“) se v souboru objeví jen jednou a oprava se propíše na všechna místa.

## 1.5.0 · 4. 12. 2026

**Texty pro korekturu**
- Zdrojem textů je čitelný soubor `texty.txt` místo `texty.json`.
- U každého textu je napsané, co je zač: nadpis kapitoly, nadpis, podnadpis, text, tlačítko, rada, příklad podvodu, popis obrázku a podobně.
- Texty jsou seskupené po kapitolách a kartách (Trik 1, Ukázka 2, Otázka kvízu 3…).
- Tučné písmo, odkazy a varovné znaky se píšou jednoduchými značkami, bez HTML.
- Vzhled ani obsah webu se nezměnily.

## 1.4.0 · 4. 12. 2026

**Texty v samostatném souboru**
- Všechny texty webu jsou v souboru `texty.json`: nadpisy, odstavce, tlačítka, popisky obrázků, otázky kvízu i hlášky, které vypisuje skript.
- Rozložení stránky je v šabloně `zdroj/sablona.html`. Hotový `index.html` z nich sestaví příkaz `python3 zdroj/sestavit.py`.
- Vzhled ani obsah se nezměnily.

## 1.3.1 · 16. 10. 2026

**Vzhled**
- Přepínač světlého a tmavého režimu je jen kulatá ikona (měsíc nebo slunce). Popis se ukáže po najetí myší a čtečky obrazovky ho přečtou.

## 1.3.0 · 16. 10. 2026

**Nový obsah**
- Web odkazuje na online poradnu E-Bezpečí www.napisnam.cz: v pruhu s čísly na úvodu, v odpovědi na otázku o nahlášení podvodu, v postupu „Když už se to stalo“, mezi kontakty a mezi důležitými zdroji.

## 1.2.0 · 16. 10. 2026

**Vzhled**
- Písma jsou sjednocená s webem E-Bezpečí pro rodiče: nadpisy používají Space Grotesk, text Inter.

## 1.1.0 · 16. 10. 2026

**Nový obsah v úvodu**
- Blok „Podvodníci spoléhají na pět omylů“ vyvrací nejčastější mylné představy.
- Blok „Pomozte svým blízkým“ radí dětem a vnoučatům, jak seniorům pomoci.
- Blok „Na tohle se lidé ptají nejčastěji“ obsahuje pět otázek s rozbalovacími odpověďmi.
- Pruh „Potřebujete pomoc hned teď?“ ukazuje nejdůležitější telefonní čísla.

**Vzhled**
- Písmo je jemnější: text používá písmo Figtree a nadpisy mají lehčí řez.

**Opravy**
- Skryté prvky se už nezobrazují předčasně. Počítadlo návštěv se ukáže až po načtení počtu a u videí jsou nejdřív vidět jen tři.

## 1.0.0 · 15. 10. 2026

První úplná verze webu.

**Struktura**
- Po načtení se objeví název, podtitul „Pomáháme seniorům chovat se v online světě bezpečně.“ a úvodní slovo.
- Úvod obsahuje tři kroky a osm dlaždic s tématy. Každé téma se otevírá samostatně.
- Témata: druhy podvodů (15 triků), ukázky (6), telefonát, umělá inteligence, skutečné případy (6), dezinformace, kvíz (9 otázek), pomoc.

**Obsah**
- Každý z 15 triků má vlastní ilustraci.
- Ukázky obsahují dvě skutečné podvodné zprávy (falešná Zásilkovna, falešný zpravodajský web).
- Téma umělé inteligence obsahuje devět skutečných podvodných videí z ai.e-bezpeci.cz.
- Skutečné případy převzaté z kampaně Pan Prokoukl.

**Vzhled a funkce**
- Světlé pozadí, modré dlaždice s oranžovými prvky, každé téma má vlastní barvu.
- Obsah je vystředěný, jen bezpatková písma, texty jsou celé věty.
- Přepínač světlého a tmavého režimu, tři velikosti písma.
- Jemné částice v pozadí, prvky se po najetí myší lehce zvětší.
- Počítadlo návštěv v patičce (vyžaduje PHP na serveru).
- Web je responzivní a funguje i na mobilu.

**Soubory**
- `index.html`, `css/styl.css`, `js/skript.js`, `obrazky/`, `pocitadlo.php`, `data/`
