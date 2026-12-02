---
title: Řešení problémů
description: Nelze se přihlásit, zpráva nepřišla, odeslání odmítnuto, ztracený kód, plná schránka a další.
---
# Řešení problémů

Svůj problém vyhledejte polem nahoře na stránce, nebo projděte tento seznam.

## Nemohu se přihlásit

Zkontrolujte celou adresu (`you@{domain}`) a potom heslo pomocí ikony oka. Po pěti pokusech počkejte 15 minut. Pokud jste zapnuli **Chránit poštovní aplikace**, vaše heslo funguje jen na tomto webu, ne v programu.

## Zapomněl jsem heslo

Nikde se neukládá: nikdo ho nemůže obnovit. Pokud máte přístupový klíč, přihlaste se jím. Jinak vám správce může nastavit nové heslo, jakmile ověří, že jste to vy; vaše zprávy si pak vyžádají [klíč pro obnovení](encryption).

## Ztratil jsem telefon (ověřovací kód)

Na obrazovce s kódem zvolte **Použít záložní kód**, nebo jinou metodu, pokud jste si ji nastavili. Pokud nemáte nic z toho, obraťte se na správce.

## Kód z aplikace je odmítnut

Čas v telefonu musí být přesný: zapněte automatický čas. Kód funguje jen jednou: počkejte na další.

## Nedostávám kód e-mailem ani SMS

Počkejte minutu, podívejte se do spamu druhé adresy a pak zvolte **Poslat další kód**. Po osmi kódech za hodinu se odesílání zablokuje.

## Očekávaná zpráva nepřichází

Podívejte se do Spamu, do Koše a do svých filtrů a blokovaných odesílatelů. Hledejte `from:sender` ve všech složkách. Zkontrolujte, že vaše schránka není plná. Zeptejte se odesílatele, jestli nedostal chybovou zprávu.

## Moje zpráva se vrací s chybou

Text vrácené zprávy uvádí důvod. „User unknown“: adresa neexistuje. „Mailbox full“: schránka příjemce je plná. „Message too large“: přílohy jsou příliš velké. „Blocked“ nebo „spam“: server příjemce zprávu odmítá; napište správci.

## Moje zprávy končí ostatním ve spamu

Vyhněte se předmětům psaným velkými písmeny a zprávám, které obsahují jen obrázek nebo odkaz. Pokud se to týká všech, musí správce zkontrolovat [záznamy DNS](dns).

## Odesílání je zablokované: příliš mnoho zpráv

Každý [tarif](plans) má svůj hodinový limit. Chvíli počkejte.

## Příloha je odmítnuta

25 MB na zprávu. Větší soubor nahrajte na službu pro sdílení a pošlete odkaz.

## Moje schránka je plná

Vysypte Koš a Spam a pak zvolte **Vyčistit › Větší než 5 MB**.

## Omylem jsem smazal zprávu

Hned potom **Zpět**, nebo Koš › Obnovit. Zpráva smazaná z Koše je ztracená.

## Obrázky se nezobrazují

To je záměr: ve zprávě klikněte na **Zobrazit obrázky**. V Nastavení › Čtení je můžete zobrazovat vždy.

## Oznámení nefungují

Povolte je pro tento web v prohlížeči, zapněte je v Nastavení › Čtení a nechte otevřenou kartu.

## Můj poštovní program odmítá heslo

Vytvořte [heslo aplikace](apps). Zkontrolujte IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS a že uživatelské jméno je celá adresa.

## Připojená schránka se už neotevírá

Její heslo se změnilo, nebo její poskytovatel teď vyžaduje heslo aplikace. Nastavení › Schránky › Upravit.

## „Server neexistuje“ při připojování schránky

Ověřte si u poskytovatele, jak se přesně píše server IMAP. Server v soukromé síti připojit nelze.

## Přenos se nehýbe

Viz [Přijímat jinou schránku](transfer). Někteří poskytovatelé omezují objem za den: přenos se obnoví sám.

## Vidím přihlášení, které nepoznávám

Nastavení › Zabezpečení: **Odhlásit všude jinde**, změňte heslo, zrušte neznámá hesla aplikací a tokeny, zapněte dvoufázové ověření.

## Přišla mi zpráva, která jako by byla ode mě

Vaši adresu může do zprávy napsat kdokoli. Pokud je tam červený pruh, jde o podvrh. Přesto zkontrolujte své přihlášené prohlížeče.

## Zpráva mi vyhrožuje nebo chce peníze

Neodpovídejte, neplaťte, nic neotevírejte. **Nahlásit jako spam**. Ve Francii: signal-spam.fr, cybermalveillance.gouv.fr a 33700 pro textové zprávy.

## API odpovídá 401

Token chybí, je špatný, vypršel nebo byl zrušen. Viz [chyby API](errors).

## API odpovídá 429

Počkejte tolik sekund, kolik uvádí `Retry-After`.

## Můj asistent AI se nepřipojí

U online asistenta musí být adresa dostupná z internetu. Zkontrolujte, že končí na `/mcp` a že je API zapnuté. Viz [Asistenti AI](mcp).

## Web je pomalý nebo se špatně zobrazuje

Načtěte ho znovu pomocí `Ctrl+Shift+R`. Vypněte rozšíření, která mění stránky. Web potřebuje novější prohlížeč.

## Chci smazat svůj účet

Viz [Vaše data](data).
