---
title: Resolver un problema
description: No puedo iniciar sesión, mensaje no recibido, envío rechazado, código perdido, buzón lleno y más.
---
# Resolver un problema

Busca tu problema con el campo de la parte superior de la página, o recorre esta lista.

## No puedo iniciar sesión

Comprueba la dirección completa (`you@{domain}`) y luego la contraseña con el icono del ojo. Después de cinco intentos, espera 15 minutos. Si activaste **Proteger las aplicaciones de correo**, tu contraseña solo funciona en este sitio, no en un programa.

## He olvidado mi contraseña

No se guarda en ningún sitio: nadie puede recuperarla. Si tienes una llave de acceso, inicia sesión con ella. Si no, un administrador puede ponerte una nueva, después de comprobar que eres tú; tus mensajes te pedirán entonces tu [clave de recuperación](encryption).

## He perdido el teléfono (código de verificación)

En la pantalla del código, **Usar un código de recuperación**, u otro método si configuraste alguno. Si no tienes ninguno, contacta con un administrador.

## El código de la aplicación se rechaza

La hora de tu teléfono tiene que ser exacta: activa la hora automática. Un código solo sirve una vez: espera al siguiente.

## No recibo el código por correo ni por SMS

Espera un minuto, mira en el correo no deseado de la otra dirección y luego **Enviar otro código**. Por encima de ocho códigos por hora, el envío se bloquea.

## No llega un mensaje que espero

Mira en Correo no deseado, en la Papelera, y en tus filtros y remitentes bloqueados. Busca `from:sender` en todas las carpetas. Comprueba que tu buzón no esté lleno. Pregunta al remitente si recibió un mensaje de error.

## Mi mensaje vuelve con un error

El texto de la devolución da el motivo. "User unknown": la dirección no existe. "Mailbox full": el buzón del destinatario está lleno. "Message too large": adjuntos demasiado pesados. "Blocked" o "spam": el servidor del destinatario lo rechaza; escribe a un administrador.

## Mis mensajes acaban en el spam de los demás

Evita los asuntos en mayúsculas y los mensajes con solo una imagen o un enlace. Si le pasa a todo el mundo, el administrador debe revisar los [registros DNS](dns).

## El envío está bloqueado: demasiados mensajes

Cada [plan](plans) tiene su límite por hora. Espera un poco.

## Se rechaza un archivo adjunto

25 MB por mensaje. Para más, sube el archivo a un servicio para compartir y envía el enlace.

## Mi buzón está lleno

Vacía la Papelera y Correo no deseado, y luego **Limpiar › Más de 5 MB**.

## He eliminado un mensaje por error

**Deshacer** justo después, o Papelera › Restaurar. Un mensaje eliminado de la Papelera se pierde.

## Las imágenes no se muestran

Es a propósito: **Mostrar imágenes** en el mensaje. Ajustes › Lectura para mostrarlas siempre.

## Las notificaciones no funcionan

Permítelas para este sitio en el navegador, actívalas en Ajustes › Lectura y deja una pestaña abierta.

## Mi programa de correo rechaza la contraseña

Crea una [contraseña de aplicación](apps). Comprueba IMAP `{host}` puerto 993 TLS, SMTP puerto 587 STARTTLS, y que el usuario sea la dirección completa.

## Un buzón conectado ya no se abre

Su contraseña ha cambiado, o su proveedor ahora exige una contraseña de aplicación. Ajustes › Buzones › Editar.

## "El servidor no existe" al conectar un buzón

Comprueba con tu proveedor cómo se escribe el servidor IMAP. No se puede conectar un servidor de una red privada.

## Una transferencia ya no avanza

Consulta [Recibir otro buzón](transfer). Algunos proveedores limitan el volumen diario: se reanuda sola.

## Veo un inicio de sesión que no reconozco

Ajustes › Seguridad: **Cerrar sesión en todos los demás**, cambia tu contraseña, revoca las contraseñas de aplicación y los tokens que no conozcas, activa la verificación en dos pasos.

## He recibido un mensaje que parece venir de mí

Cualquiera puede escribir tu dirección en un mensaje. Si aparece la franja roja, es falso. Revisa de todos modos tus navegadores con sesión iniciada.

## Un mensaje me amenaza o me pide dinero

No respondas, no pagues, no abras nada. **Marcar como spam**. En Francia: signal-spam.fr, cybermalveillance.gouv.fr y el 33700 para los SMS.

## La API responde 401

Falta el token, es incorrecto, ha caducado o se ha revocado. Consulta los [errores de la API](errors).

## La API responde 429

Espera el número de segundos que indica `Retry-After`.

## Mi asistente de IA no se conecta

Para un asistente en línea, la dirección tiene que ser accesible desde internet. Comprueba que termina en `/mcp` y que la API está activada. Consulta [Asistentes de IA](mcp).

## El sitio va lento o se ve mal

Recarga con `Ctrl+Shift+R`. Desactiva las extensiones que modifican las páginas. El sitio necesita un navegador reciente.

## Quiero eliminar mi cuenta

Consulta [Tus datos](data).
