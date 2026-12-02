---
title: Cifragem
description: Quem pode ler as suas mensagens, como as recuperar, e os limites.
---
# Cifragem

## Como funciona

Cada conta tem um par de chaves. Quando chega uma mensagem, ela é cifrada com a chave pública; só a chave privada a abre, e esta está trancada pela sua palavra-passe. As suas [chaves de acesso](security), palavras-passe de aplicação e tokens têm cada um o seu próprio cadeado.

Os administradores não têm nenhuma destas chaves. Não podem ler nem recuperar as suas mensagens, mesmo que lhes seja pedido. Os índices do servidor não guardam assunto, remetente nem texto: a pesquisa faz-se enquanto tem sessão iniciada.

## Chave de recuperação

Crie-a em Definições › Segurança, e anote-a longe do computador. Se a sua palavra-passe for reposta, só esta chave, a sua palavra-passe anterior ou uma chave de acesso abrem as suas mensagens. Criar uma nova anula a anterior.

## Palavra-passe esquecida

Um administrador pode dar-lhe uma nova palavra-passe, mas as suas mensagens continuam trancadas. Ao iniciar sessão, tem três opções:

1. a chave de recuperação;
2. a palavra-passe anterior;
3. recomeçar com chaves novas: recebe e envia como antes, mas as mensagens antigas deixam de poder ser lidas por quem quer que seja.

## O que não está abrangido

- O servidor vê uma mensagem em claro enquanto a recebe, filtra o spam e a envia. Não se trata de cifragem ponto a ponto.
- O remetente, o destinatário e a hora passam por registos técnicos.
- Os contactos, as etiquetas, os filtros e as definições não são cifrados desta forma.
- Uma mensagem agendada é selada pelo servidor, que tem de a enviar sem si.
- Uma caixa de correio recebida de forma contínua deixa uma palavra-passe selada no servidor, até a parar.
- Alguém que altere o software do servidor poderia obter as palavras-passe dos inícios de sessão futuros.
