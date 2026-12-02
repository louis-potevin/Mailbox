---
title: Šifrování
description: Kdo může číst vaše zprávy, jak je obnovit a jaká jsou omezení.
---
# Šifrování

## Jak to funguje

Každý účet má pár klíčů. Když zpráva přijde, zašifruje se veřejným klíčem; otevře ji jen soukromý klíč, a ten je zamčený vaším heslem. Vaše [přístupové klíče](security), hesla aplikací a tokeny mají každý svůj vlastní zámek.

Správci nemají žádný z těchto klíčů. Vaše zprávy nemohou číst ani získat, ani kdyby o to byli požádáni. Indexy na serveru neuchovávají předmět, odesílatele ani text: hledání probíhá, když jste přihlášeni.

## Klíč pro obnovení

Vytvořte ho v Nastavení › Zabezpečení a zapište si ho mimo počítač. Pokud vám obnoví heslo, otevře vaše zprávy jen tento klíč, vaše dřívější heslo nebo přístupový klíč. Vytvořením nového klíče se ten dřívější zruší.

## Zapomenuté heslo

Správce vám může dát nové heslo, ale vaše zprávy zůstanou zamčené. Při přihlášení máte tři možnosti:

1. klíč pro obnovení;
2. dřívější heslo;
3. začít znovu s novými klíči: přijímáte a odesíláte jako dřív, ale staré zprávy už nikdo nepřečte.

## Co šifrování nepokrývá

- Server vidí zprávu nezašifrovanou, když ji přijímá, filtruje spam a odesílá ji. Nejde o koncové šifrování (end-to-end).
- Odesílatel, příjemce a čas procházejí technickými záznamy.
- Kontakty, štítky, filtry a nastavení se tímto způsobem nešifrují.
- Naplánovanou zprávu zapečetí server, protože ji musí odeslat bez vás.
- Schránka přijímaná průběžně nechává na serveru zapečetěné heslo, dokud příjem nezastavíte.
- Kdo by změnil software serveru, mohl by získat hesla z budoucích přihlášení.
