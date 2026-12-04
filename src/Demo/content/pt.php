<?php

declare(strict_types=1);

/* Conteúdo de demonstração em português (europeu). Mesmas chaves que SeedData. */

return [
    'folders' => [
        'projects' => 'Projetos',
        'projects_sub' => 'Projetos/Mailbox',
        'invoices' => 'Faturas',
        'trips' => 'Viagens',
    ],

    'labels' => [
        'family' => 'Família',
        'work' => 'Trabalho',
        'topay' => 'A pagar',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'O Correio da Manhã',
            'subject' => 'A sua revista de imprensa de segunda-feira',
            'text' => "Olá,\n\nHoje na agenda: o inverno chega mais cedo do que o previsto, abre um novo museu em Bordeaux e os nossos conselhos para se preparar para as festas.\n\nBoa leitura!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'O seu bilhete eletrónico Paris → Angoulême',
            'text' => "Olá,\n\nAqui está o seu bilhete eletrónico para o trajeto Paris Montparnasse → Angoulême.\nPartida na sexta-feira, 6 de dezembro, às 17h52, carruagem 12, lugar 64.\n\nApresente este bilhete a bordo, no seu telemóvel ou impresso.\n\nBoa viagem!",
            'attach' => ['bilhete-eletronico.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'A sua fatura de novembro',
            'text' => "Olá,\n\nA sua fatura de novembro no valor de 9,99 € está disponível.\nSerá debitada na sua conta a 5 de dezembro.\n\nA equipa Clear Mobile",
            'attach' => ['fatura-novembro.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Novo início de sessão no Linux',
            'text' => "Detetámos um novo início de sessão na sua conta a partir do Firefox no Linux, em França.\n\nSe foi você, pode ignorar esta mensagem. Caso contrário, altere a sua palavra-passe imediatamente.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Resumo da semana: 3 páginas atualizadas',
            'text' => "Eis o que aconteceu no seu espaço esta semana:\n\n- O plano de produto foi editado pelo Hugo\n- O roteiro do 1.º trimestre tem 4 novos comentários\n- Foram criadas as notas da reunião (segunda-feira)",
        ],
        'librairie' => [
            'from' => 'A Livraria Central',
            'subject' => 'A sua encomenda n.º 48213 está pronta',
            'text' => "Olá,\n\nA sua encomenda chegou à loja:\n- «A Arte da Simplicidade», Dominique Loreau\n- «Clean Code», Robert C. Martin\n\nPode levantá-la de terça-feira a sábado, das 10h às 19h.",
        ],
        'meteo' => [
            'from' => 'Meteorologia Angoulême',
            'subject' => 'Aviso amarelo: vento forte',
            'text' => "Aviso amarelo de vento forte em Charente a partir desta noite, às 20h.\nPrevêem-se rajadas até 80 km/h. Tenha cuidado na estrada.",
        ],
        'banque' => [
            'from' => 'O Meu Banco',
            'subject' => 'O seu extrato de conta está disponível',
            'text' => "Olá,\n\nO seu extrato de conta do mês de novembro está disponível na sua área de cliente e em anexo.",
            'attach' => ['extrato-novembro.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'O modo escuro bem feito: 7 lições',
            'text' => 'Esta semana: como conceber um modo escuro que não seja apenas uma inversão de cores, porque é que os rácios de contraste importam e um conjunto de ícones gratuito.',
        ],
        'photos' => [
            'from' => 'As Minhas Fotos',
            'subject' => 'As suas memórias de há um ano',
            'text' => 'Há um ano, estava na montanha. Reviva esse momento com as suas fotos de 30 de novembro passado.',
            'attach' => ['memoria.png'],
        ],
        'airline' => [
            'from' => 'Companhia Aérea',
            'subject' => 'Confirmação de reserva – Lisboa',
            'text' => "O seu voo para Lisboa está confirmado.\nIda: 14 de fevereiro, 7h35. Volta: 18 de fevereiro, 19h10.\nReferência da reserva: QX7P2L.",
            'attach' => ['reserva-lisboa.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Ofertas',
            'subject' => 'GANHOU um telemóvel!!! Clique depressa',
            'text' => 'Parabéns! Foi selecionado. Clique neste link no prazo de 24h para reclamar a sua prenda: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Serviço de Segurança',
            'subject' => 'A sua conta vai ser suspensa',
            'text' => 'Detetámos uma atividade invulgar. Confirme os seus dados no prazo de 48h para evitar a suspensão da sua conta.',
        ],
        'oldforum' => [
            'from' => 'Fórum Antigo',
            'subject' => 'Temos saudades suas!',
            'text' => 'Já há algum tempo que não visita o fórum. Aqui estão os temas mais populares da semana.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Relatório trimestral – versão final',
            'text' => "Olá Bob,\n\nAqui está a versão final do relatório trimestral, com os números de que falámos na segunda-feira. As principais alterações estão na secção das receitas e nas previsões para o próximo ano.\n\nPodes dar uma última vista de olhos antes de sexta-feira? Se estiver bem para ti, envio-o ao conselho.\n\nObrigada!\nAlice",
            'attach' => ['relatorio-T4.pdf', 'numeros.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Relatório trimestral – versão final',
            'text' => "Obrigado Alice, está muito claro.\n\nSó uma observação: na página 4, o total do terceiro trimestre não corresponde à tabela do anexo. Podes verificar?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Relatório trimestral – versão final',
            'text' => "Bem visto, era um erro de arredondamento no anexo. Já está corrigido, envio-o ao conselho esta noite.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Jantar no sábado?',
            'text' => "Olá!\n\nEstávamos a pensar em ir ao pequeno restaurante italiano perto da estação no sábado à noite, por volta das 20h. Estão livres?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notas da revisão de design',
            'text' => "Olá Camille,\n\nNo geral, a disposição em três painéis funciona bem. Algumas observações:\n- a densidade compacta fica um pouco apertada no telemóvel;\n- as etiquetas ficariam mais claras com cor na lista;\n- o botão «Nova mensagem» deveria permanecer visível ao deslocar.\n\nFalamos amanhã?\nBob",
        ],
        'hike' => [
            'subject' => 'Fotos da caminhada',
            'text' => 'Aqui estão as fotos da caminhada, a do cume é a minha preferida!',
            'attach' => ['cume.png'],
        ],
        'welcome' => [
            'subject' => 'Bem-vindo ao Mailbox',
            'text' => "Olá a todos,\n\nA vossa nova caixa de correio está pronta. Podem escolher o vosso tema em Definições › Aparência, e o servidor mantém as vossas mensagens totalmente privadas.\n\nSe tiverem algum problema, basta responder a esta mensagem.\n\nO administrador",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Aviso de saída',
            'text' => "Exmos. Senhores,\n\nVenho por este meio informar da minha intenção de deixar o alojamento…",
        ],
        'gifts' => [
            'subject' => 'Ideias de prendas',
            'text' => 'Para o aniversário da Léa, podíamos…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'O Correio da Manhã',
            'image_alt' => 'Em destaque',
            'weather_label' => 'Meteorologia',
            'weather_text' => 'Angoulême: 6 °C, aguaceiros',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Mercado de Natal a partir de sábado',
            'footer' => 'Recebe esta mensagem porque está subscrito.',
            'unsubscribe' => 'Cancelar subscrição',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'O modo escuro bem feito',
            'cta' => 'Ler o artigo',
        ],
    ],
    'compose' => [
        'subject' => 'Sábado',
        'text' => 'Olá Camille, sábado às 20h é perfeito. Reservo para quatro?',
    ],
];
