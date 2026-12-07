# Nahrávka „telefonátu od vnuka“ v ElevenLabs

Cíl: poslechová ukázka do kapitoly **Telefonát**. Na webu je pro ni už připravený přehrávač. Ukáže se sám, jakmile na serveru bude soubor `zvuk/telefonat.mp3`.

## Jak postupovat
1. V ElevenLabs otevřete **Text to Speech**, model **Eleven v3** (nejlépe zvládá emoce a značky v hranatých závorkách). Pokud v3 nemáte, použijte **Eleven Multilingual v2** a značky v hranatých závorkách vynechejte.
2. Vyberte **dva hlasy z knihovny ElevenLabs (Voice Library)**. Nepoužívejte klon hlasu žádného skutečného člověka.
   - **Volající („vnuk“):** mladý muž kolem 25 let, česky, trochu zastřený a naléhavý hlas.
   - **Paní Marie:** žena kolem 75 let, česky, klidná, mírně nejistá.
3. Každou repliku vygenerujte **zvlášť** a stáhněte jako MP3 pod uvedeným názvem. Na pořadí a názvech záleží (`volajici` = hlas z telefonu, `marie` = hlas v místnosti).
4. Doporučené nastavení: Stability kolem 40 %, Similarity 75 %, Style 30–40 %. Pokud některá replika zní neuvěřitelně, vygenerujte ji znovu (stojí to málo kreditů).
5. Všech 7 souborů nahrajte na Google Disk do složky **web-senioři/telefonat** a napište mi.

**Telefonní zvuk dodělám já:** hlas volajícího zúžím jako ve sluchátku a přidám šum linky. Na začátek dám vyzvánění, na konec obsazovací tón po zavěšení. Paní Marie zůstane jako hlas v místnosti, aby bylo jasné, kdo je kdo.

## Repliky

**01-volajici.mp3**
```
[cheerfully] Ahoj babi, to jsem já. [short pause] Hádej kdo.
```

**02-marie.mp3**
```
[uncertain] Péťo? [pause] Ty máš nějaký divný hlas.
```

**03-volajici.mp3**
```
[coughs] Jsem nachlazený. [nervously, speaking faster] Babi, stala se mi hrozná věc. Naboural jsem auto a potřebuju osmdesát tisíc, jinak mě zavřou.
```

**04-marie.mp3**
```
[worried] Proboha, Péťo… a co se ti stalo? Jsi v pořádku?
```

**05-volajici.mp3**
```
[urgently, lowering voice] Jsem v pohodě, ale nemám čas. Prosím, neříkej to mamce. Pošlu pro peníze kamaráda, ještě dnes.
```

**06-marie.mp3**
```
[calm, firm] Péťo, teď zavěsím a zavolám ti zpátky na tvoje číslo.
```

**07-volajici.mp3**
```
[panicking] Ne, babi, počkej, to nejde, já…
```

Repliky 04 a 07 jsou nové, aby rozhovor zněl přirozeně. Na webu je text rozhovoru doplním, aby odpovídal nahrávce. Po replice 07 paní Marie zavěsí a ozve se obsazovací tón.

## Poznámky
- Čísla pište slovy („osmdesát tisíc“), ElevenLabs je pak vysloví správně.
- Pokud v3 čte anglické značky nahlas, smažte je a emoci zkuste naznačit interpunkcí („…“, „!“).
- Pod přehrávačem na webu stojí: „Nahrávka je smyšlená a oba hlasy vytvořila umělá inteligence.“ Zároveň tak ukazujeme, jak snadno se dá hlas napodobit.
