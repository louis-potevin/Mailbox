<?php

declare(strict_types=1);

/* 简体中文演示内容。键名与 SeedData 相同。 */

return [
    'folders' => [
        'projects' => '项目',
        'projects_sub' => '项目/Mailbox',
        'invoices' => '发票',
        'trips' => '出行',
    ],

    'labels' => [
        'family' => '家庭',
        'work' => '工作',
        'topay' => '待付款',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => '晨报快讯',
            'subject' => '您的周一新闻速览',
            'text' => "您好，\n\n今日要闻：冬天比预期来得更早、Bordeaux 新开了一家博物馆，以及我们为您准备的假日攻略。\n\n祝阅读愉快！",
        ],
        'rail' => [
            'from' => '铁路快运',
            'subject' => '您的电子车票 Paris → Angoulême',
            'text' => "您好，\n\n这是您 Paris Montparnasse → Angoulême 行程的电子车票。\n出发时间：12月6日（周五）下午5点52分，12号车厢，64号座位。\n\n上车时请出示本车票，手机或打印件均可。\n\n祝您旅途愉快！",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => '清晰移动',
            'subject' => '您的11月账单',
            'text' => "您好，\n\n您11月份金额为 ¥78.00 的账单已生成。\n将于12月5日从您的账户扣款。\n\n清晰移动团队",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Linux 上的新登录',
            'text' => "我们检测到有人在法国通过 Linux 上的 Firefox 登录了您的账户。\n\n如果是您本人操作，可以忽略此消息。如果不是，请立即更改您的密码。",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => '本周摘要：更新了 3 个页面',
            'text' => "以下是本周您的工作区发生的变化：\n\n- 产品计划由 Hugo 编辑\n- 路线图 Q1 新增 4 条评论\n- 会议记录（周一）已创建",
        ],
        'librairie' => [
            'from' => '中央书店',
            'subject' => '您的订单 48213 号已备妥',
            'text' => "您好，\n\n您的订单商品已到店：\n- 《简单生活的艺术》，多米尼克·洛罗\n- 《Clean Code》，Robert C. Martin\n\n您可于周二至周六上午10点至晚上7点前来取货。",
        ],
        'meteo' => [
            'from' => 'Angoulême 天气',
            'subject' => '黄色预警：大风',
            'text' => "今晚8点起，Charente 发布大风黄色预警。\n阵风预计可达 80 公里/小时。路上请注意安全。",
        ],
        'banque' => [
            'from' => '我的银行',
            'subject' => '您的账户对账单已可查看',
            'text' => "您好，\n\n您11月份的账户对账单已可在您的网上空间查看，并作为附件一并发送。",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => '做对深色模式：7 点心得',
            'text' => '本周：如何设计一个不只是颜色反转的深色模式、为什么对比度很重要，以及一套免费图标。',
        ],
        'photos' => [
            'from' => '我的照片',
            'subject' => '一年前的回忆',
            'text' => '一年前，您身处群山之中。用您去年11月30日的照片重温那一刻吧。',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => '航空公司',
            'subject' => '预订确认 – Lisbon',
            'text' => "您飞往 Lisbon 的航班已确认。\n去程：2月14日 上午7点35分。回程：2月18日 晚上7点10分。\n预订参考号：QX7P2L。",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => '超级优惠',
            'subject' => '您中了一部手机！！！赶快点击',
            'text' => '恭喜！您已被选中。请在24小时内点击此链接领取您的礼品：http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => '安全服务',
            'subject' => '您的账户即将被冻结',
            'text' => '我们检测到异常活动。请在48小时内确认您的信息，以免账户被冻结。',
        ],
        'oldforum' => [
            'from' => '旧论坛',
            'subject' => '我们想念您！',
            'text' => '您有好一阵子没来论坛了。这是本周最热门的话题。',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => '季度报告 – 最终版',
            'text' => "你好 Bob，\n\n这是季度报告的最终版，包含了我们周一讨论过的数据。主要改动在营收部分和明年的预测。\n\n你能在周五前最后看一遍吗？如果你觉得没问题，我就发给董事会。\n\n谢谢！\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: 季度报告 – 最终版',
            'text' => "谢谢 Alice，很清楚。\n\n只有一点：第4页第三季度的合计数与附录的表格对不上。你能核对一下吗？\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: 季度报告 – 最终版',
            'text' => "眼真尖，是附录里的四舍五入误差。已经改好了，我今晚发给董事会。\n\nAlice",
        ],
        'dinner' => [
            'subject' => '周六一起吃晚饭？',
            'text' => "嗨！\n\n我们想周六晚上8点左右去车站附近那家小意大利餐厅，你有空吗？\n\nCamille",
        ],
        'review' => [
            'subject' => '设计评审笔记',
            'text' => "你好 Camille，\n\n总体来说三栏布局效果不错。几点笔记：\n- 紧凑密度在手机上有点挤；\n- 标签在列表中上色会更清晰；\n- “写新邮件”按钮在滚动时应保持可见。\n\n我们明天聊聊？\nBob",
        ],
        'hike' => [
            'subject' => '徒步的照片',
            'text' => '这是徒步的照片，山顶那张是我最喜欢的！',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => '欢迎使用 Mailbox',
            'text' => "大家好，\n\n您的新邮箱已就绪。您可以在 设置 › 外观 中选择主题，服务器会将您的邮件完全保密。\n\n如遇任何问题，直接回复本邮件即可。\n\n管理员",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => '退租通知',
            'text' => "尊敬的先生/女士：\n\n本人谨此告知，我有意退租该住所……",
        ],
        'gifts' => [
            'subject' => '礼物点子',
            'text' => 'Léa 过生日，我们可以……',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => '晨报快讯',
            'image_alt' => '头条',
            'weather_label' => '天气',
            'weather_text' => 'Angoulême：6°C，阵雨',
            'agenda_label' => '活动',
            'agenda_text' => '圣诞集市从周六开始',
            'footer' => '您收到此消息是因为您已订阅。',
            'unsubscribe' => '取消订阅',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => '做对深色模式',
            'cta' => '阅读文章',
        ],
    ],
    'compose' => [
        'subject' => '周六',
        'text' => 'Camille，周六晚上八点很合适。要我订四个人的位子吗？',
    ],
];
