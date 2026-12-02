---
title: Cifrado
description: Quién puede leer tus mensajes, cómo recuperarlos y sus límites.
---
# Cifrado

## Cómo funciona

Cada cuenta tiene un par de claves. Cuando llega un mensaje, se cifra con la clave pública; solo la clave privada lo abre, y esa clave está bloqueada por tu contraseña. Tus [llaves de acceso](security), contraseñas de aplicación y tokens tienen cada uno su propio cerrojo.

Los administradores no tienen ninguna de estas claves. No pueden leer ni recuperar tus mensajes, aunque se lo pidan. Los índices del servidor no guardan ningún asunto, remitente ni texto: la búsqueda se hace mientras tienes la sesión iniciada.

## Clave de recuperación

Créala en Ajustes › Seguridad y apúntala lejos de tu ordenador. Si se restablece tu contraseña, solo esta clave, tu contraseña anterior o una llave de acceso abren tus mensajes. Crear una nueva anula la anterior.

## Contraseña olvidada

Un administrador puede darte una contraseña nueva, pero tus mensajes siguen bloqueados. Al iniciar sesión, tienes tres opciones:

1. la clave de recuperación;
2. la contraseña anterior;
3. empezar de nuevo con claves nuevas: recibes y envías como antes, pero nadie podrá volver a leer los mensajes antiguos.

## Lo que no cubre

- El servidor ve un mensaje en claro mientras lo recibe, filtra el spam y lo envía. No es un cifrado de extremo a extremo.
- El remitente, el destinatario y la hora pasan por registros técnicos.
- Los contactos, las etiquetas, los filtros y los ajustes no se cifran de esta forma.
- Un mensaje programado lo sella el servidor, que tiene que enviarlo sin ti.
- Un buzón recibido de forma continua deja una contraseña sellada en el servidor, hasta que lo detengas.
- Alguien que cambiara el software del servidor podría hacerse con las contraseñas de los próximos inicios de sesión.
