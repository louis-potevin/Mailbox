---
title: Segurança
description: Verificação em dois passos, palavras-passe de aplicação, navegadores com sessão iniciada e os seus dados.
---
# Segurança

Está tudo em Definições › Segurança.

## Chaves de acesso

Uma chave de acesso inicia a sua sessão com o dedo, o rosto ou o código do seu dispositivo, sem palavra-passe. Só funciona neste site: um site falso não obtém nada dela. Depois não é pedido nenhum código, porque o dispositivo já confirmou que é você.

Crie uma em Definições › Segurança › Chaves de acesso. Também desbloqueia as suas [mensagens cifradas](encryption), o que exige um navegador e um dispositivo recentes (extensão WebAuthn “PRF”). Se o dispositivo não o permitir, a criação é recusada e nada muda.

Guarde a sua palavra-passe e a sua chave de recuperação: ajudam se perder o dispositivo.

## Verificação em dois passos

Depois da palavra-passe, um código prova que é você. Há três métodos, que podem ser combinados:

| Método | Segurança |
| --- | --- |
| Aplicação de autenticação | O melhor: funciona sem internet, nada a intercetar |
| Código por email, para outro endereço | Tão seguro como essa outra caixa de correio |
| Código por SMS (se o serviço o oferecer) | Melhor do que nada: as SMS podem ser desviadas |

Guarde os dez **códigos de recuperação** num local seguro: cada um abre a sua conta uma vez se perder o telemóvel. Um navegador de confiança pode dispensar o código durante 30 dias.

## Programas de correio

Um programa de correio não consegue pedir um código. Enquanto não carregar em **Proteger as aplicações de correio**, ele pode continuar a ligar-se só com a sua palavra-passe. Depois disso, cada programa precisa de uma [palavra-passe de aplicação](apps), e a sua própria palavra-passe só funciona neste site.

## Navegadores com sessão iniciada

A lista mostra cada navegador com o respetivo endereço e a última utilização. Pode terminar a sessão em qualquer um deles. Uma mensagem avisa-o dos inícios de sessão a partir de um dispositivo novo, e de cada alteração à sua segurança.

## Os seus dados

Definições › Os seus dados exporta todas as mensagens e contactos, e elimina a sua conta. Uma conta eliminada é apagada ao fim de {days} dias; iniciar sessão antes disso mantém-na. Ninguém pode voltar a registar o endereço.

Só é guardada uma impressão digital da sua palavra-passe, pelo servidor de correio que a verifica. Uma sessão aberta mantém-na cifrada com uma chave que só o seu navegador tem.
