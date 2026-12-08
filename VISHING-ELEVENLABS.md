# Simulace vishingu (podvodné telefonáty) – dialogy a návod pro ElevenLabs

Tři smyšlené telefonáty pro web E-Bezpečí pro seniory. V každém paní Marie podvod nakonec pozná a zavěsí. Na webu je použijeme jako poslechové ukázky stejně jako Telefonát od „vnuka“ (přehrávač s křivkou hlasu a přepisem).

## Jak postupovat v ElevenLabs

1. **Text to Speech**, model **Eleven v3** nebo novější (my jsme použili v4). Značky v hranatých závorkách řídí emoci a nečtou se nahlas. Ve starším modelu Multilingual v2 je vynechejte.
2. **Hlasy jen z knihovny ElevenLabs.** Nikdy nepoužívejte klon hlasu skutečného člověka – ani politika, ani známé osobnosti, ani nikoho z rodiny.
3. **Paní Marie:** žena kolem 75 let, česky, klidná, ke konci rozhodná. Použitý hlas: Babička Marie (knihovna ElevenLabs).
4. Každou repliku generujte **zvlášť** a uložte pod uvedeným názvem (číslo = pořadí).
5. Nastavení: Stability 50 %, Similarity 80 %. Když replika zní nepřirozeně, vygenerujte ji znovu.

**Zvuk telefonu dodělávám automaticky:** hlas volajícího zúžím jako ve sluchátku (300–3400 Hz) a lehce zkomprimuji, paní Marie zůstává jako hlas v místnosti. Na začátek přidám vyzvánění (425 Hz), na konec obsazovací tón. Výsledek je MP3 (mono, 96 kb/s) a k němu soubor s časy replik pro přepis na webu.

## Falešná bankéřka („bezpečný účet“)

**Volající – „Veronika Malá z bezpečnostního oddělení banky“:** žena kolem 35 let, profesionální, rychlá, uhlazená. Použitý hlas: Michaela (knihovna ElevenLabs).

**01-volajici.mp3**
```
[professional, slightly hurried] Dobrý den, tady Veronika Malá z bezpečnostního oddělení vaší banky. Mluvím s paní Marií Novákovou?
```

**02-marie.mp3**
```
[surprised] Ano, to jsem já. Co se děje?
```

**03-volajici.mp3**
```
[concerned] Zaznamenali jsme podezřelou platbu z vašeho účtu. Někdo se právě snaží poslat osmdesát tisíc korun do zahraničí. Zadávala jste tu platbu vy?
```

**04-marie.mp3**
```
[alarmed] Cože? Ne, já nic neposílala!
```

**05-volajici.mp3**
```
[reassuring, urgent] Hlavně klid, proto vám voláme. Vaše peníze jsou ale v ohrožení. Musíme je hned přesunout na bezpečný účet, než se k nim podvodníci dostanou.
```

**06-marie.mp3**
```
[unsure] Na bezpečný účet? A jak to mám udělat?
```

**07-volajici.mp3**
```
[calm, professional] Pošlu vám teď esemesku s kódem. Ten mi prosím přečtěte, abych mohla ověřit, že jste to opravdu vy.
```

**08-marie.mp3**
```
[hesitant] Kód z esemesky? Ale tam se přece píše, že ho nemám nikomu říkat.
```

**09-volajici.mp3**
```
[slightly impatient] To platí pro cizí lidi, paní Nováková. Já jsem z vaší banky. Každá minuta je drahá, peníze vám mezitím mizí.
```

**10-marie.mp3**
```
[thoughtful, then firm] Víte co? Já to položím a zavolám do banky sama. Na číslo, které mám na kartě.
```

**11-volajici.mp3**
```
[pressuring, fast] To nedělejte! Linky jsou přetížené, a než se dovoláte, bude pozdě!
```

**12-marie.mp3**
```
[firm, calm] Na shledanou.
```

## Falešný policista („předejte nám úspory“)

**Volající – „nadporučík Svoboda“:** muž kolem 45 let, vážný, autoritativní. Použitý hlas: Stepan Bezec (knihovna ElevenLabs).

**01-volajici.mp3**
```
[serious, authoritative] Dobrý den, tady nadporučík Svoboda, Policie České republiky, oddělení hospodářské kriminality. Mluvím s paní Marií Novákovou?
```

**02-marie.mp3**
```
[worried] Ano... Stalo se něco?
```

**03-volajici.mp3**
```
[serious] Vyšetřujeme podvod ve vaší bance. Máme podezření, že s podvodníky spolupracuje jeden z bankovních úředníků. Vaše úspory jsou v ohrožení.
```

**04-marie.mp3**
```
[frightened] Proboha. A co mám dělat?
```

**05-volajici.mp3**
```
[calm, authoritative] Potřebujeme vaši pomoc. Zítra ráno vyberete všechny peníze z účtu a předáte je našemu kolegovi. Uložíme je do úschovy, dokud případ nevyřešíme.
```

**06-marie.mp3**
```
[unsure] A můžu to říct aspoň synovi?
```

**07-volajici.mp3**
```
[stern] Ne. Je to tajné vyšetřování. Když o tom někomu řeknete, můžete ho zmařit a sama se dostanete do problémů.
```

**08-marie.mp3**
```
[quietly] Dobře... A co mám říct v bance, když se budou ptát?
```

**09-volajici.mp3**
```
[matter-of-fact] Řekněte, že peníze potřebujete na rekonstrukci koupelny. Nic víc.
```

**10-marie.mp3**
```
[thoughtful, then firm] Počkejte. Skutečná policie by po mně peníze nikdy nechtěla. Zavolám si na sto padesát osm.
```

**11-volajici.mp3**
```
[angry] Jestli teď zavěsíte, budete obviněna z maření vyšetřování!
```

**12-marie.mp3**
```
[firm] Na shledanou.
```

## Falešný investiční poradce („vzdálený přístup do počítače“)

**Volající – „investiční poradce“:** muž kolem 40 let, přátelský a energický, ke konci dotěrný. Použitý hlas: Josef (knihovna ElevenLabs).

**01-volajici.mp3**
```
[friendly, energetic] Dobrý den, paní Nováková! Volám z investiční platformy. Mám pro vás skvělou zprávu: na vašem účtu u nás je dvě stě čtyřicet tisíc korun zisku!
```

**02-marie.mp3**
```
[surprised] Já? Já si žádnou investici nepamatuju.
```

**03-volajici.mp3**
```
[cheerful] To nevadí, to se stává. Abyste peníze dostala, stačí si do počítače nainstalovat jednu aplikaci. Já vám pomůžu, uvidím vaši obrazovku a všechno nastavím za vás.
```

**04-marie.mp3**
```
[hesitant] Vy uvidíte do mého počítače?
```

**05-volajici.mp3**
```
[reassuring] Jen na chvilku. Pak se přihlásíte do internetového bankovnictví a já vám peníze pošlu. Je to úplně bezpečné.
```

**06-marie.mp3**
```
[suspicious] A proč bych kvůli tomu, že mi posíláte peníze, měla otevírat bankovnictví?
```

**07-volajici.mp3**
```
[quick, pushy] Kvůli ověření, banka to tak vyžaduje. Ale musíme to stihnout dnes, jinak zisk propadne.
```

**08-marie.mp3**
```
[firm] Tak to ne. Do počítače nikoho cizího nepustím. Na shledanou.
```

## Poznámky

- Čísla pište slovy („osmdesát tisíc“), aby je hlas vyslovil správně.
- Pod přehrávačem na webu bude: „Nahrávka je smyšlená a všechny hlasy vytvořila umělá inteligence.“
- Každý rozhovor končí tím, že paní Marie zavěsí a zavolá si sama na ověřené číslo (banka, 158). To je hlavní poselství.
