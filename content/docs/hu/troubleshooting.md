---
title: Hibaelhárítás
description: Nem tud bejelentkezni, nem érkezik meg egy üzenet, elutasított küldés, elveszett kód, megtelt postafiók és egyebek.
---
# Hibaelhárítás

Keresse meg a problémáját az oldal tetején lévő mezővel, vagy böngésszen ebben a listában.

## Nem tudok bejelentkezni

Ellenőrizze a teljes címet (`you@{domain}`), majd a jelszót a szem ikonnal. Öt próbálkozás után várjon 15 percet. Ha bekapcsolta a **Levelezőalkalmazások védelme** beállítást, a jelszava csak ezen a webhelyen működik, programban nem.

## Elfelejtettem a jelszavamat

Sehol sincs eltárolva: senki sem tudja visszanyerni. Ha van hozzáférési kulcsa, jelentkezzen be azzal. Ha nincs, egy rendszergazda beállíthat újat, miután meggyőződött róla, hogy Ön az; ezután az üzenetei a [helyreállítási kulcsát](encryption) fogják kérni.

## Elveszítettem a telefonomat (ellenőrző kód)

A kódképernyőn válassza a **Helyreállítási kód használata** lehetőséget, vagy egy másik módszert, ha beállított ilyet. Ha egyik sincs, forduljon egy rendszergazdához.

## Az alkalmazás kódját nem fogadja el

A telefonján pontos időnek kell lennie: kapcsolja be az automatikus időbeállítást. Egy kód csak egyszer használható: várja meg a következőt.

## Nem kapom meg a kódot e-mailben vagy SMS-ben

Várjon egy percet, nézze meg a másik cím levélszemét mappáját, majd kattintson az **Újabb kód küldése** gombra. Óránként nyolc kód után a küldés letiltódik.

## Egy várt üzenet nem érkezik meg

Nézze meg a Levélszemét és a Kuka mappát, valamint a szűrőit és a letiltott feladókat. Keressen rá a `from:sender` kifejezéssel az összes mappában. Ellenőrizze, hogy a postafiókja nincs-e tele. Kérdezze meg a feladót, kapott-e hibaüzenetet.

## Az üzenetem hibaüzenettel visszajön

A visszapattanó üzenet szövege megadja az okot. „User unknown”: a cím nem létezik. „Mailbox full”: a címzett postafiókja megtelt. „Message too large”: a mellékletek túl nagyok. „Blocked” vagy „spam”: a címzett kiszolgálója elutasítja; írjon egy rendszergazdának.

## Az üzeneteim mások levélszemét mappájába kerülnek

Kerülje a csupa nagybetűs tárgyakat és az olyan üzeneteket, amelyekben csak egy kép vagy egy hivatkozás van. Ha mindenkit érint, a rendszergazdának ellenőriznie kell a [DNS-rekordokat](dns).

## A küldés le van tiltva: túl sok üzenet

Minden [csomagnak](plans) van óránkénti korlátja. Várjon egy kicsit.

## Egy mellékletet nem fogad el

Üzenetenként 25 MB a korlát. Ennél nagyobb fájlt tegyen fel egy fájlmegosztó szolgáltatásra, és küldje el a hivatkozást.

## Megtelt a postafiókom

Ürítse ki a Kukát és a Levélszemét mappát, majd használja a **Takarítás › 5 MB-nál nagyobb** lehetőséget.

## Véletlenül töröltem egy üzenetet

Rögtön utána **Visszavonás**, vagy Kuka › Visszaállítás. A Kukából törölt üzenet elvész.

## Nem jelennek meg a képek

Ez szándékos: kattintson a **Képek megjelenítése** gombra az üzenetben. A Beállítások › Olvasás menüben beállíthatja, hogy mindig megjelenjenek.

## Nem működnek az értesítések

Engedélyezze őket ehhez a webhelyhez a böngészőben, kapcsolja be őket a Beállítások › Olvasás menüben, és tartson nyitva egy lapot.

## A levelezőprogramom nem fogadja el a jelszót

Hozzon létre egy [alkalmazásjelszót](apps). Ellenőrizze: IMAP `{host}`, 993-as port, TLS; SMTP 587-es port, STARTTLS; a felhasználónév a teljes cím.

## Egy csatlakoztatott postafiók már nem nyílik meg

Megváltozott a jelszava, vagy a szolgáltatója mostantól alkalmazásjelszót követel meg. Beállítások › Postafiókok › Szerkesztés.

## „A kiszolgáló nem létezik” postafiók csatlakoztatásakor

Ellenőrizze a szolgáltatójánál az IMAP-kiszolgáló pontos nevét. Magánhálózaton lévő kiszolgáló nem csatlakoztatható.

## Egy átvitel nem halad

Lásd: [Másik postafiók fogadása](transfer). Egyes szolgáltatók korlátozzák a napi mennyiséget: az átvitel magától folytatódik.

## Olyan bejelentkezést látok, amelyet nem ismerek fel

Beállítások › Biztonság: **Kijelentkezés mindenhol máshol**, módosítsa a jelszavát, vonja vissza az ismeretlen alkalmazásjelszavakat és tokeneket, és kapcsolja be a kétlépéses azonosítást.

## Olyan üzenetet kaptam, amely látszólag tőlem jön

Bárki beírhatja az Ön címét egy üzenetbe. Ha megjelenik a piros sáv, az üzenet hamis. Azért ellenőrizze a bejelentkezett böngészőit.

## Egy üzenet megfenyeget, vagy pénzt kér

Ne válaszoljon, ne fizessen, ne nyisson meg semmit. **Jelentés levélszemétként**. Franciaországban: signal-spam.fr, cybermalveillance.gouv.fr, szöveges üzenetekhez pedig a 33700.

## Az API 401-es választ ad

A token hiányzik, hibás, lejárt vagy visszavonták. Lásd az [API-hibákat](errors).

## Az API 429-es választ ad

Várjon annyi másodpercet, amennyit a `Retry-After` megad.

## Nem csatlakozik az MI-asszisztensem

Egy online asszisztenshez a címnek elérhetőnek kell lennie az internetről. Ellenőrizze, hogy `/mcp` végződésű-e, és hogy az API be van-e kapcsolva. Lásd: [MI-asszisztensek](mcp).

## A webhely lassú, vagy rosszul jelenik meg

Töltse újra a `Ctrl+Shift+R` billentyűkkel. Kapcsolja ki az oldalakat módosító bővítményeket. A webhelyhez friss böngésző kell.

## Törölni szeretném a fiókomat

Lásd: [Az Ön adatai](data).
