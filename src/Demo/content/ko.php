<?php

declare(strict_types=1);

/* 한국어 데모 콘텐츠. 키는 SeedData와 동일. */

return [
    'folders' => [
        'projects' => '프로젝트',
        'projects_sub' => '프로젝트/Mailbox',
        'invoices' => '청구서',
        'trips' => '여행',
    ],

    'labels' => [
        'family' => '가족',
        'work' => '업무',
        'topay' => '결제 예정',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => '모닝 쿠리에',
            'subject' => '월요일 보도 요약',
            'text' => "안녕하세요,\n\n오늘의 주요 소식: 예상보다 일찍 찾아온 겨울, Bordeaux에 새로 문을 연 박물관, 그리고 연말을 준비하는 꿀팁을 전해드립니다.\n\n즐겁게 읽어 보세요!",
        ],
        'rail' => [
            'from' => '레일 익스프레스',
            'subject' => 'e-티켓 Paris → Angoulême',
            'text' => "안녕하세요,\n\nParis Montparnasse → Angoulême 구간의 e-티켓을 보내드립니다.\n출발: 12월 6일 금요일 오후 5시 52분, 12호차, 64번 좌석.\n\n이 티켓은 휴대폰이나 인쇄본으로 탑승 시 제시해 주세요.\n\n즐거운 여행 되세요!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => '클리어 모바일',
            'subject' => '11월 청구서',
            'text' => "안녕하세요,\n\n11월 청구 금액 12,900원에 대한 청구서를 확인하실 수 있습니다.\n12월 5일에 고객님의 계좌에서 출금될 예정입니다.\n\n클리어 모바일 팀",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Linux에서 새 로그인',
            'text' => "프랑스에서 Linux의 Firefox를 통해 고객님의 계정에 새로운 로그인이 감지되었습니다.\n\n본인이 맞다면 이 메시지를 무시하셔도 됩니다. 본인이 아니라면 즉시 비밀번호를 변경하세요.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => '주간 요약: 3개 페이지 업데이트',
            'text' => "이번 주 워크스페이스에서 있었던 일을 알려드립니다:\n\n- 제품 계획이 Hugo에 의해 수정되었습니다\n- 로드맵 Q1에 새 댓글 4개가 있습니다\n- 회의 메모(월요일)가 생성되었습니다",
        ],
        'librairie' => [
            'from' => '센트럴 서점',
            'subject' => '주문 번호 48213이 준비되었습니다',
            'text' => "안녕하세요,\n\n주문하신 상품이 매장에 입고되었습니다:\n- 《심플하게 산다》, 도미니크 로로\n- 《Clean Code》, Robert C. Martin\n\n화요일부터 토요일까지, 오전 10시부터 오후 7시까지 수령하실 수 있습니다.",
        ],
        'meteo' => [
            'from' => 'Angoulême 날씨',
            'subject' => '황색 경보: 강풍',
            'text' => "오늘 저녁 8시부터 Charente에 강풍 황색 경보가 발효됩니다.\n최대 순간풍속 80km/h가 예상됩니다. 도로에서 주의하세요.",
        ],
        'banque' => [
            'from' => '마이 뱅크',
            'subject' => '계좌 명세서를 확인하실 수 있습니다',
            'text' => "안녕하세요,\n\n11월 계좌 명세서를 온라인 공간에서 확인하실 수 있으며, 첨부로도 보내드립니다.",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => '제대로 만든 다크 모드: 7가지 교훈',
            'text' => '이번 주: 단순한 색 반전이 아닌 다크 모드를 설계하는 방법, 명암비가 중요한 이유, 그리고 무료 아이콘 세트를 소개합니다.',
        ],
        'photos' => [
            'from' => '내 사진',
            'subject' => '1년 전의 추억',
            'text' => '1년 전, 당신은 산에 있었습니다. 지난 11월 30일의 사진으로 그 순간을 다시 느껴 보세요.',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => '에어라인',
            'subject' => '예약 확인 – Lisbon',
            'text' => "Lisbon행 항공편이 확정되었습니다.\n출발: 2월 14일 오전 7시 35분. 귀국: 2월 18일 오후 7시 10분.\n예약 번호: QX7P2L.",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => '슈퍼 오퍼',
            'subject' => '휴대폰에 당첨되셨습니다!!! 지금 클릭',
            'text' => '축하합니다! 당신이 선정되었습니다. 24시간 이내에 이 링크를 클릭하여 선물을 받으세요: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => '보안 서비스',
            'subject' => '귀하의 계정이 정지될 예정입니다',
            'text' => '비정상적인 활동이 감지되었습니다. 계정 정지를 방지하려면 48시간 이내에 정보를 확인하세요.',
        ],
        'oldforum' => [
            'from' => '올드 포럼',
            'subject' => '당신이 그립습니다!',
            'text' => '포럼에 방문하신 지 오래되었네요. 이번 주 가장 인기 있는 주제들을 소개합니다.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => '분기 보고서 – 최종본',
            'text' => "Bob 안녕하세요,\n\n월요일에 이야기했던 수치를 반영한 분기 보고서 최종본입니다. 주요 변경 사항은 매출 부분과 내년 전망에 있습니다.\n\n금요일 전에 마지막으로 한 번 봐 주실 수 있나요? 괜찮으시면 이사회에 보내겠습니다.\n\n감사합니다!\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: 분기 보고서 – 최종본',
            'text' => "Alice, 고마워요. 아주 명확하네요.\n\n한 가지만: 4페이지의 3분기 합계가 부록의 표와 맞지 않아요. 확인해 주시겠어요?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: 분기 보고서 – 최종본',
            'text' => "잘 찾으셨네요. 부록의 반올림 오류였어요. 수정했으니 오늘 저녁 이사회에 보낼게요.\n\nAlice",
        ],
        'dinner' => [
            'subject' => '토요일에 저녁 어때?',
            'text' => "안녕!\n\n토요일 저녁 8시쯤 역 근처 작은 이탈리안 식당에 갈까 하는데, 시간 괜찮아?\n\nCamille",
        ],
        'review' => [
            'subject' => '디자인 리뷰 메모',
            'text' => "Camille 안녕,\n\n전반적으로 3분할 레이아웃이 잘 작동해. 몇 가지 메모:\n- 컴팩트 밀도가 모바일에서는 조금 빡빡해;\n- 라벨은 목록에서 색을 입히면 더 명확해질 거야;\n- 「새 메시지」 버튼은 스크롤할 때도 계속 보여야 해.\n\n내일 이야기할까?\nBob",
        ],
        'hike' => [
            'subject' => '등산 사진',
            'text' => '등산 사진들이야. 정상에서 찍은 게 내 최애!',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Mailbox에 오신 것을 환영합니다',
            'text' => "여러분 안녕하세요,\n\n새 메일함이 준비되었습니다. 설정 › 화면 표시에서 테마를 선택할 수 있으며, 서버는 여러분의 메시지를 완전히 비공개로 보관합니다.\n\n문제가 있으면 이 메시지에 답장만 해 주세요.\n\n관리자",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => '퇴거 통지',
            'text' => "담당자님께,\n\n본 서신을 통해 해당 주택에서 퇴거할 의사를 알려드립니다…",
        ],
        'gifts' => [
            'subject' => '선물 아이디어',
            'text' => 'Léa의 생일에는, …하면 좋을 것 같아',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => '모닝 쿠리에',
            'image_alt' => '주요 기사',
            'weather_label' => '날씨',
            'weather_text' => 'Angoulême: 6°C, 소나기',
            'agenda_label' => '행사',
            'agenda_text' => '토요일부터 크리스마스 마켓',
            'footer' => '구독 중이시므로 이 메시지를 받으셨습니다.',
            'unsubscribe' => '구독 취소',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => '제대로 만든 다크 모드',
            'cta' => '기사 읽기',
        ],
    ],
    'compose' => [
        'subject' => '토요일',
        'text' => 'Camille, 토요일 저녁 8시 좋아요. 네 명으로 예약할까요?',
    ],
];
