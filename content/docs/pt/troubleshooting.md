---
title: Resolver um problema
description: Não consegue iniciar sessão, mensagem não recebida, envio recusado, código perdido, caixa de correio cheia, e muito mais.
---
# Resolver um problema

Procure o seu problema com o campo no topo da página, ou percorra esta lista.

## Não consigo iniciar sessão

Verifique o endereço completo (`you@{domain}`) e depois a palavra-passe com o ícone do olho. Depois de cinco tentativas, aguarde 15 minutos. Se ativou **Proteger as aplicações de correio**, a sua palavra-passe só funciona neste site, não num programa.

## Esqueci-me da palavra-passe

Não está guardada em lado nenhum: ninguém a pode recuperar. Se tiver uma chave de acesso, inicie sessão com ela. Caso contrário, um administrador pode definir uma nova, depois de confirmar que é você; as suas mensagens vão então pedir a sua [chave de recuperação](encryption).

## Perdi o telemóvel (código de verificação)

No ecrã do código, **Usar um código de recuperação**, ou outro método se tiver configurado algum. Sem nenhum destes, contacte um administrador.

## O código da aplicação é recusado

A hora do seu telemóvel tem de estar certa: ative a hora automática. Um código só funciona uma vez: aguarde o seguinte.

## Não recebo o código por email ou SMS

Aguarde um minuto, veja no spam do outro endereço, e depois **Enviar outro código**. Acima de oito códigos por hora, o envio fica bloqueado.

## Uma mensagem esperada não chega

Veja no Spam, no Caixote do lixo, e nos seus filtros e remetentes bloqueados. Pesquise `from:sender` em todas as pastas. Verifique se a sua caixa de correio não está cheia. Pergunte ao remetente se recebeu uma mensagem de erro.

## A minha mensagem volta com um erro

O texto da devolução indica o motivo. "User unknown": o endereço não existe. "Mailbox full": a caixa de correio do destinatário está cheia. "Message too large": anexos demasiado pesados. "Blocked" ou "spam": o servidor do destinatário recusa; escreva a um administrador.

## As minhas mensagens vão parar ao spam dos outros

Evite assuntos em maiúsculas e mensagens só com uma imagem ou uma ligação. Se todos forem afetados, o administrador tem de verificar os [registos DNS](dns).

## O envio está bloqueado: demasiadas mensagens

Cada [plano](plans) tem o seu limite por hora. Aguarde um pouco.

## Um anexo é recusado

25 MB por mensagem. Para mais, coloque o ficheiro num serviço de partilha e envie a ligação.

## A minha caixa de correio está cheia

Esvazie o Caixote do lixo e o Spam, e depois **Limpar › Maiores que 5 MB**.

## Eliminei uma mensagem por engano

**Anular** logo a seguir, ou Caixote do lixo › Restaurar. Uma mensagem eliminada do Caixote do lixo perde-se.

## As imagens não aparecem

É intencional: **Mostrar imagens** na mensagem. Definições › Leitura para as mostrar sempre.

## As notificações não funcionam

Permita-as para este site no navegador, ative-as em Definições › Leitura, e mantenha um separador aberto.

## O meu programa de correio recusa a palavra-passe

Crie uma [palavra-passe de aplicação](apps). Verifique IMAP `{host}` porta 993 TLS, SMTP porta 587 STARTTLS, e que o utilizador é o endereço completo.

## Uma caixa de correio ligada já não abre

A palavra-passe dela mudou, ou o fornecedor passou a exigir uma palavra-passe de aplicação. Definições › Caixas de correio › Editar.

## "O servidor não existe" ao ligar uma caixa de correio

Confirme a ortografia do servidor IMAP junto do seu fornecedor. Não é possível ligar um servidor numa rede privada.

## Uma transferência já não avança

Consulte [Receber outra caixa de correio](transfer). Alguns fornecedores limitam o volume por dia: retoma sozinha.

## Vejo um início de sessão que não reconheço

Definições › Segurança: **Terminar sessão em todos os outros**, altere a sua palavra-passe, revogue as palavras-passe de aplicação e os tokens desconhecidos, ative a verificação em dois passos.

## Recebi uma mensagem que parece vir de mim

Qualquer pessoa pode escrever o seu endereço numa mensagem. Se a faixa vermelha estiver lá, é falsa. Verifique na mesma os seus navegadores com sessão iniciada.

## Uma mensagem ameaça-me ou pede dinheiro

Não responda, não pague, não abra nada. **Denunciar como spam**. Em França: signal-spam.fr, cybermalveillance.gouv.fr e 33700 para SMS.

## A API responde 401

O token está em falta, errado, expirado ou revogado. Consulte os [erros da API](errors).

## A API responde 429

Aguarde o número de segundos indicado em `Retry-After`.

## O meu assistente de IA não se liga

O endereço tem de estar acessível a partir da internet para um assistente online. Verifique se termina em `/mcp`, e se a API está ativada. Consulte [Assistentes de IA](mcp).

## O site está lento ou mal apresentado

Recarregue com `Ctrl+Shift+R`. Desative as extensões que alteram as páginas. O site precisa de um navegador recente.

## Quero eliminar a minha conta

Consulte [Os seus dados](data).
