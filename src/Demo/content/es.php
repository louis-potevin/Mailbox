<?php

declare(strict_types=1);

/* Contenido de demostración en español. Mismas claves que SeedData. */

return [
    'folders' => [
        'projects' => 'Proyectos',
        'projects_sub' => 'Proyectos/Mailbox',
        'invoices' => 'Facturas',
        'trips' => 'Viajes',
    ],

    'labels' => [
        'family' => 'Familia',
        'work' => 'Trabajo',
        'topay' => 'Por pagar',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'El Correo de la Mañana',
            'subject' => 'Su resumen de prensa del lunes',
            'text' => "Hola:\n\nHoy en la agenda: el invierno llega antes de lo previsto, abre un nuevo museo en Bordeaux y nuestros consejos para prepararse para las fiestas.\n\n¡Buena lectura!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Su billete electrónico Paris → Angoulême',
            'text' => "Hola:\n\nAquí tiene su billete electrónico para el trayecto Paris Montparnasse → Angoulême.\nSalida el viernes 6 de diciembre a las 17:52, coche 12, asiento 64.\n\nMuestre este billete a bordo, en su teléfono o impreso.\n\n¡Buen viaje!",
            'attach' => ['billete-electronico.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Su factura de noviembre',
            'text' => "Hola:\n\nSu factura de noviembre por un importe de 9,99 € ya está disponible.\nSe cargará en su cuenta el 5 de diciembre.\n\nEl equipo de Clear Mobile",
            'attach' => ['factura-noviembre.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Nuevo inicio de sesión en Linux',
            'text' => "Hemos detectado un nuevo inicio de sesión en su cuenta desde Firefox en Linux, en Francia.\n\nSi ha sido usted, puede ignorar este mensaje. Si no, cambie su contraseña de inmediato.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Resumen semanal: 3 páginas actualizadas',
            'text' => "Esto es lo que ha pasado en su espacio esta semana:\n\n- Hugo editó el plan de producto\n- La hoja de ruta T1 tiene 4 comentarios nuevos\n- Se crearon las notas de la reunión (lunes)",
        ],
        'librairie' => [
            'from' => 'La Librería Central',
            'subject' => 'Su pedido n.º 48213 está listo',
            'text' => "Hola:\n\nSu pedido ya ha llegado a la tienda:\n- «El arte de la sencillez», Dominique Loreau\n- «Clean Code», Robert C. Martin\n\nPuede recogerlo de martes a sábado, de 10:00 a 19:00.",
        ],
        'meteo' => [
            'from' => 'Tiempo Angoulême',
            'subject' => 'Aviso amarillo: viento fuerte',
            'text' => "Aviso amarillo por viento fuerte en Charente a partir de esta noche a las 20:00.\nSe esperan rachas de hasta 80 km/h. Tenga cuidado en la carretera.",
        ],
        'banque' => [
            'from' => 'Mi Banco',
            'subject' => 'Su extracto de cuenta está disponible',
            'text' => "Hola:\n\nSu extracto de cuenta del mes de noviembre ya está disponible en su área de cliente y adjunto a este mensaje.",
            'attach' => ['extracto-noviembre.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'El modo oscuro bien hecho: 7 lecciones',
            'text' => 'Esta semana: cómo diseñar un modo oscuro que no sea una simple inversión de colores, por qué importan las relaciones de contraste y un juego de iconos gratuito.',
        ],
        'photos' => [
            'from' => 'Mis Fotos',
            'subject' => 'Sus recuerdos de hace un año',
            'text' => 'Hace un año estaba en la montaña. Reviva ese momento con sus fotos del 30 de noviembre pasado.',
            'attach' => ['recuerdo.png'],
        ],
        'airline' => [
            'from' => 'Aerolínea',
            'subject' => 'Confirmación de reserva – Lisbon',
            'text' => "Su vuelo a Lisbon está confirmado.\nIda: 14 de febrero, 7:35. Vuelta: 18 de febrero, 19:10.\nLocalizador de reserva: QX7P2L.",
            'attach' => ['reserva-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Súper Ofertas',
            'subject' => '¡¡¡Ha GANADO un teléfono!!! Haga clic rápido',
            'text' => '¡Enhorabuena! Ha sido seleccionado. Haga clic en este enlace en un plazo de 24 h para reclamar su regalo: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Servicio de Seguridad',
            'subject' => 'Su cuenta va a ser suspendida',
            'text' => 'Hemos detectado actividad inusual. Confirme sus datos en un plazo de 48 h para evitar la suspensión de su cuenta.',
        ],
        'oldforum' => [
            'from' => 'Viejo Foro',
            'subject' => '¡Te echamos de menos!',
            'text' => 'Hace tiempo que no visitas el foro. Aquí tienes los temas más populares de la semana.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Informe trimestral – versión final',
            'text' => "Hola Bob:\n\nAquí tienes la versión final del informe trimestral, con las cifras de las que hablamos el lunes. Los principales cambios están en el apartado de ingresos y en las previsiones para el próximo año.\n\n¿Puedes echarle un último vistazo antes del viernes? Si te parece bien, lo envío al consejo.\n\n¡Gracias!\nAlice",
            'attach' => ['informe-T4.pdf', 'cifras.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Informe trimestral – versión final',
            'text' => "Gracias Alice, está muy claro.\n\nSolo una observación: en la página 4, el total del tercer trimestre no coincide con la tabla del anexo. ¿Puedes revisarlo?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Informe trimestral – versión final',
            'text' => "Bien visto, era un error de redondeo en el anexo. Ya está corregido, lo envío al consejo esta noche.\n\nAlice",
        ],
        'dinner' => [
            'subject' => '¿Cena el sábado?',
            'text' => "¡Hola!\n\nEstábamos pensando en ir al pequeño italiano cerca de la estación el sábado por la noche, hacia las 20:00. ¿Estáis libres?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notas de la revisión de diseño',
            'text' => "Hola Camille:\n\nEn general, la disposición en tres paneles funciona bien. Algunas observaciones:\n- la densidad compacta queda un poco apretada en móvil;\n- las etiquetas se verían más claras con color en la lista;\n- el botón «Nuevo mensaje» debería permanecer visible al desplazarse.\n\n¿Lo hablamos mañana?\nBob",
        ],
        'hike' => [
            'subject' => 'Fotos de la excursión',
            'text' => '¡Aquí tienes las fotos de la excursión, la de la cima es mi favorita!',
            'attach' => ['cima.png'],
        ],
        'welcome' => [
            'subject' => 'Bienvenido a Mailbox',
            'text' => "Hola a todos:\n\nSu nuevo buzón ya está listo. Pueden elegir su tema en Ajustes › Apariencia, y el servidor mantiene sus mensajes con total privacidad.\n\nSi tienen algún problema, basta con responder a este mensaje.\n\nEl administrador",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Aviso de desalojo',
            'text' => "Estimados señores:\n\nPor la presente les comunico mi intención de dejar la vivienda…",
        ],
        'gifts' => [
            'subject' => 'Ideas para regalos',
            'text' => 'Para el cumpleaños de Léa, podríamos…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'El Correo de la Mañana',
            'image_alt' => 'En portada',
            'weather_label' => 'El tiempo',
            'weather_text' => 'Angoulême: 6 °C, chubascos',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Mercado de Navidad desde el sábado',
            'footer' => 'Recibe este mensaje porque está suscrito.',
            'unsubscribe' => 'Darse de baja',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'El modo oscuro bien hecho',
            'cta' => 'Leer el artículo',
        ],
    ],
    'compose' => [
        'subject' => 'Sábado',
        'text' => 'Hola Camille, el sábado a las 20:00 me viene perfecto. ¿Reservo para cuatro?',
    ],
];
