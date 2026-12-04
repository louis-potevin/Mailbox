<?php

declare(strict_types=1);

/* 日本語のデモ用コンテンツ。キーは SeedData と同じ。 */

return [
    'folders' => [
        'projects' => 'プロジェクト',
        'projects_sub' => 'プロジェクト/Mailbox',
        'invoices' => '請求書',
        'trips' => '旅行',
    ],

    'labels' => [
        'family' => '家族',
        'work' => '仕事',
        'topay' => '支払い',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'モーニング・クーリエ',
            'subject' => '月曜の報道まとめ',
            'text' => "こんにちは。\n\n本日の話題：冬の訪れが例年より早いこと、Bordeaux に新しい美術館がオープンすること、そして休暇シーズンに向けた準備のコツをお届けします。\n\nどうぞお楽しみください。",
        ],
        'rail' => [
            'from' => 'レール・エクスプレス',
            'subject' => 'eチケット Paris → Angoulême',
            'text' => "こんにちは。\n\nParis Montparnasse → Angoulême の区間のeチケットをお送りします。\n出発は12月6日（金）17時52分、12号車、64番席です。\n\nこのチケットは、スマートフォンまたは印刷したものを車内でご提示ください。\n\nよいご旅行を。",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'クリア・モバイル',
            'subject' => '11月分のご請求',
            'text' => "こんにちは。\n\n11月分のご請求額 1,290円 のご案内が届いています。\n12月5日にお客様の口座から引き落とされます。\n\nクリア・モバイル チーム",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Linux での新しいサインイン',
            'text' => "フランスからの Linux 上の Firefox によるアカウントへの新しいサインインを検出しました。\n\nお心当たりがある場合は、このメッセージを無視していただいて構いません。心当たりがない場合は、すぐにパスワードを変更してください。",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => '今週のまとめ：3ページを更新',
            'text' => "今週のワークスペースの動きをお知らせします：\n\n- 製品プランが Hugo によって編集されました\n- ロードマップ Q1 に新しいコメントが4件あります\n- 会議メモ（月曜）が作成されました",
        ],
        'librairie' => [
            'from' => 'セントラル書店',
            'subject' => 'ご注文 No. 48213 のご用意ができました',
            'text' => "こんにちは。\n\nご注文の品が店舗に入荷しました：\n- 『シンプルに生きる』ドミニック・ローホー\n- 『Clean Code』Robert C. Martin\n\n火曜日から土曜日の午前10時から午後7時までにお受け取りいただけます。",
        ],
        'meteo' => [
            'from' => 'Angoulême 気象情報',
            'subject' => '黄色警報：強風',
            'text' => "本日夜8時から Charente で強風の黄色警報が発令されます。\n最大瞬間風速 80 km/h が予想されます。道路でのご通行にはご注意ください。",
        ],
        'banque' => [
            'from' => 'マイバンク',
            'subject' => '口座明細をご確認いただけます',
            'text' => "こんにちは。\n\n11月分の口座明細がオンラインサービス上でご確認いただけるほか、添付にてお送りしています。",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => '正しいダークモード：7つの教訓',
            'text' => '今週は、単なる色の反転ではないダークモードの設計方法、コントラスト比が重要な理由、そして無料のアイコンセットをご紹介します。',
        ],
        'photos' => [
            'from' => 'マイフォト',
            'subject' => '1年前の思い出',
            'text' => '1年前、あなたは山にいました。昨年11月30日の写真で、あのひとときを振り返りましょう。',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => 'エアライン',
            'subject' => '予約確認 – Lisbon',
            'text' => "Lisbon 行きのフライトが確定しました。\n往路：2月14日 7時35分。復路：2月18日 19時10分。\n予約番号：QX7P2L。",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'スーパーオファー',
            'subject' => 'スマホが当たりました！！！今すぐクリック',
            'text' => 'おめでとうございます！あなたが選ばれました。24時間以内にこのリンクをクリックして景品を受け取ってください：http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'セキュリティサービス',
            'subject' => 'お客様のアカウントは停止されます',
            'text' => '不審なアクティビティを検出しました。アカウントの停止を避けるため、48時間以内にお客様の情報をご確認ください。',
        ],
        'oldforum' => [
            'from' => 'オールド・フォーラム',
            'subject' => 'お会いできず寂しいです！',
            'text' => 'フォーラムにお越しいただいてからしばらく経ちました。今週最も人気のあったトピックをご紹介します。',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => '四半期レポート – 最終版',
            'text' => "Bob、お疲れさまです。\n\n月曜に話した数字を反映した四半期レポートの最終版です。主な変更点は売上のセクションと来年度の見通しです。\n\n金曜までに最後にもう一度目を通してもらえますか？問題なければ、取締役会に送ります。\n\nよろしくお願いします。\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: 四半期レポート – 最終版',
            'text' => "Alice、ありがとう。とても分かりやすいよ。\n\n一点だけ：4ページの第3四半期の合計が、付録の表と一致していないみたい。確認してもらえる？\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: 四半期レポート – 最終版',
            'text' => "よく気づいてくれたね。付録の丸め誤差だった。修正したので、今夜取締役会に送るよ。\n\nAlice",
        ],
        'dinner' => [
            'subject' => '土曜に夕食どう？',
            'text' => "こんにちは！\n\n土曜の夜8時ごろ、駅の近くの小さなイタリアンに行こうかと思ってるんだけど、空いてる？\n\nCamille",
        ],
        'review' => [
            'subject' => 'デザインレビューのメモ',
            'text' => "Camille、お疲れさま。\n\n全体として3ペインのレイアウトはうまく機能しているよ。いくつかメモ：\n- コンパクトな密度はモバイルだと少し窮屈；\n- ラベルはリスト内で色付けするともっと分かりやすくなる；\n- 「新規メッセージ」ボタンはスクロール中も表示されたままにすべき。\n\n明日話そうか？\nBob",
        ],
        'hike' => [
            'subject' => 'ハイキングの写真',
            'text' => 'ハイキングの写真です。頂上のがお気に入り！',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Mailbox へようこそ',
            'text' => "みなさん、こんにちは。\n\n新しいメールボックスの準備ができました。設定 › 外観 でテーマを選べます。また、サーバーはあなたのメッセージを完全に非公開に保ちます。\n\n何かお困りのことがあれば、このメッセージに返信してください。\n\n管理者",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => '退去のお知らせ',
            'text' => "拝啓\n\nこのたび、当該物件を退去する意向をお知らせいたします…",
        ],
        'gifts' => [
            'subject' => 'プレゼントのアイデア',
            'text' => 'Léa の誕生日には、…するのもいいかも',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'モーニング・クーリエ',
            'image_alt' => 'トップ記事',
            'weather_label' => '天気',
            'weather_text' => 'Angoulême：6°C、にわか雨',
            'agenda_label' => 'イベント',
            'agenda_text' => '土曜日からクリスマスマーケット',
            'footer' => 'このメッセージは、ご購読いただいているため配信されています。',
            'unsubscribe' => '配信停止',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => '正しいダークモード',
            'cta' => '記事を読む',
        ],
    ],
    'compose' => [
        'subject' => '土曜日',
        'text' => 'Camille、土曜の20時で大丈夫です。4人で予約しておこうか？',
    ],
];
