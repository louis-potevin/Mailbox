<?php

declare(strict_types=1);

/* Nội dung minh họa tiếng Việt. Khóa giống như trong SeedData. */

return [
    'folders' => [
        'projects' => 'Dự án',
        'projects_sub' => 'Dự án/Mailbox',
        'invoices' => 'Hóa đơn',
        'trips' => 'Chuyến đi',
    ],

    'labels' => [
        'family' => 'Gia đình',
        'work' => 'Công việc',
        'topay' => 'Cần thanh toán',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Tin Sáng',
            'subject' => 'Điểm báo thứ Hai của bạn',
            'text' => "Xin chào,\n\nTin nổi bật hôm nay: mùa đông đến sớm hơn dự kiến, một bảo tàng mới khai trương ở Bordeaux, và những mẹo giúp bạn chuẩn bị cho kỳ nghỉ lễ.\n\nChúc bạn đọc vui vẻ!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Vé điện tử của bạn Paris → Angoulême',
            'text' => "Xin chào,\n\nĐây là vé điện tử cho hành trình Paris Montparnasse → Angoulême của bạn.\nKhởi hành thứ Sáu ngày 6 tháng 12 lúc 17:52, toa 12, ghế 64.\n\nVui lòng xuất trình vé này khi lên tàu, trên điện thoại hoặc bản in.\n\nChúc bạn một chuyến đi tốt đẹp!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Hóa đơn tháng 11 của bạn',
            'text' => "Xin chào,\n\nHóa đơn tháng 11 của bạn với số tiền 249.000 ₫ đã sẵn sàng.\nSố tiền sẽ được trừ vào tài khoản của bạn vào ngày 5 tháng 12.\n\nĐội ngũ Clear Mobile",
            'attach' => ['invoice-november.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Đăng nhập mới trên Linux',
            'text' => "Chúng tôi nhận thấy có một lần đăng nhập mới vào tài khoản của bạn từ Firefox trên Linux, tại Pháp.\n\nNếu đó là bạn, bạn có thể bỏ qua thông báo này. Nếu không, hãy đổi mật khẩu ngay lập tức.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Tóm tắt tuần: 3 trang được cập nhật',
            'text' => "Đây là những gì đã diễn ra trong không gian làm việc của bạn tuần này:\n\n- Kế hoạch sản phẩm đã được Hugo chỉnh sửa\n- Lộ trình Q1 có 4 bình luận mới\n- Ghi chú cuộc họp (thứ Hai) đã được tạo",
        ],
        'librairie' => [
            'from' => 'Nhà sách Trung tâm',
            'subject' => 'Đơn hàng số 48213 của bạn đã sẵn sàng',
            'text' => "Xin chào,\n\nĐơn hàng của bạn đã về đến cửa hàng:\n- “Nghệ thuật sống đơn giản”, Dominique Loreau\n- “Clean Code”, Robert C. Martin\n\nBạn có thể đến nhận từ thứ Ba đến thứ Bảy, từ 10 giờ sáng đến 7 giờ tối.",
        ],
        'meteo' => [
            'from' => 'Thời tiết Angoulême',
            'subject' => 'Cảnh báo vàng: gió mạnh',
            'text' => "Cảnh báo vàng về gió mạnh tại Charente từ 20 giờ tối nay.\nDự kiến có gió giật lên tới 80 km/h. Hãy cẩn thận khi tham gia giao thông.",
        ],
        'banque' => [
            'from' => 'Ngân hàng của tôi',
            'subject' => 'Sao kê tài khoản của bạn đã sẵn sàng',
            'text' => "Xin chào,\n\nSao kê tài khoản tháng 11 của bạn đã có trong không gian trực tuyến và được đính kèm.",
            'attach' => ['statement-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Chế độ tối làm đúng cách: 7 bài học',
            'text' => 'Tuần này: cách thiết kế một chế độ tối không chỉ là đảo ngược màu sắc, vì sao tỷ lệ tương phản quan trọng, và một bộ biểu tượng miễn phí.',
        ],
        'photos' => [
            'from' => 'Ảnh của tôi',
            'subject' => 'Kỷ niệm của bạn một năm trước',
            'text' => 'Một năm trước, bạn đang ở trên núi. Hãy sống lại khoảnh khắc đó với những bức ảnh ngày 30 tháng 11 năm ngoái của bạn.',
            'attach' => ['memory.png'],
        ],
        'airline' => [
            'from' => 'Hãng hàng không',
            'subject' => 'Xác nhận đặt chỗ – Lisbon',
            'text' => "Chuyến bay của bạn đến Lisbon đã được xác nhận.\nChiều đi: 14 tháng 2, 7:35 sáng. Chiều về: 18 tháng 2, 7:10 tối.\nMã đặt chỗ: QX7P2L.",
            'attach' => ['booking-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Siêu Ưu Đãi',
            'subject' => 'Bạn đã TRÚNG một chiếc điện thoại!!! Nhấn ngay',
            'text' => 'Xin chúc mừng! Bạn đã được chọn. Hãy nhấn vào liên kết này trong vòng 24 giờ để nhận quà của bạn: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Dịch vụ An ninh',
            'subject' => 'Tài khoản của bạn sắp bị tạm ngưng',
            'text' => 'Chúng tôi phát hiện hoạt động bất thường. Hãy xác nhận thông tin của bạn trong vòng 48 giờ để tránh việc tài khoản bị tạm ngưng.',
        ],
        'oldforum' => [
            'from' => 'Diễn đàn Cũ',
            'subject' => 'Chúng tôi nhớ bạn!',
            'text' => 'Đã lâu rồi bạn không ghé thăm diễn đàn. Đây là những chủ đề được quan tâm nhất trong tuần.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Báo cáo quý – bản cuối',
            'text' => "Chào Bob,\n\nĐây là bản cuối của báo cáo quý, với những con số mà chúng ta đã trao đổi hôm thứ Hai. Các thay đổi chính nằm ở phần doanh thu và dự báo cho năm tới.\n\nCậu xem lại lần cuối trước thứ Sáu nhé? Nếu ổn, tớ sẽ gửi cho hội đồng quản trị.\n\nCảm ơn cậu!\nAlice",
            'attach' => ['report-q4.pdf', 'figures.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Báo cáo quý – bản cuối',
            'text' => "Cảm ơn Alice, rất rõ ràng.\n\nChỉ một lưu ý: ở trang 4, tổng của quý ba không khớp với bảng trong phụ lục. Cậu kiểm tra lại giúp nhé?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Báo cáo quý – bản cuối',
            'text' => "Cậu tinh thật, đó là lỗi làm tròn trong phụ lục. Đã sửa rồi, tối nay tớ sẽ gửi cho hội đồng quản trị.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Ăn tối thứ Bảy nhé?',
            'text' => "Chào cậu!\n\nTụi mình định đến quán Ý nhỏ gần ga vào tối thứ Bảy, khoảng 8 giờ. Cậu có rảnh không?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Ghi chú đánh giá thiết kế',
            'text' => "Chào Camille,\n\nNhìn chung bố cục ba khung hoạt động tốt. Một vài ghi chú:\n- mật độ gọn hơi chật trên di động;\n- các nhãn sẽ rõ ràng hơn nếu được tô màu trong danh sách;\n- nút “Tin nhắn mới” nên luôn hiển thị khi cuộn.\n\nMai mình trao đổi nhé?\nBob",
        ],
        'hike' => [
            'subject' => 'Ảnh chuyến đi bộ đường dài',
            'text' => 'Đây là những bức ảnh của chuyến đi bộ đường dài, tấm chụp ở đỉnh núi là tấm tớ thích nhất!',
            'attach' => ['summit.png'],
        ],
        'welcome' => [
            'subject' => 'Chào mừng đến với Mailbox',
            'text' => "Chào mọi người,\n\nHộp thư mới của bạn đã sẵn sàng. Bạn có thể chọn giao diện trong Cài đặt › Giao diện, và máy chủ giữ cho tin nhắn của bạn hoàn toàn riêng tư.\n\nNếu gặp bất kỳ trục trặc nào, chỉ cần trả lời tin nhắn này.\n\nQuản trị viên",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Thông báo chấm dứt hợp đồng thuê',
            'text' => "Kính gửi Quý ông/Quý bà,\n\nTôi viết thư này để thông báo về ý định chấm dứt hợp đồng thuê căn hộ…",
        ],
        'gifts' => [
            'subject' => 'Ý tưởng quà tặng',
            'text' => 'Nhân sinh nhật của Léa, chúng ta có thể…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Tin Sáng',
            'image_alt' => 'Tin hàng đầu',
            'weather_label' => 'Thời tiết',
            'weather_text' => 'Angoulême: 6°C, mưa rào',
            'agenda_label' => 'Sự kiện',
            'agenda_text' => 'Chợ Giáng sinh từ thứ Bảy',
            'footer' => 'Bạn nhận được tin nhắn này vì bạn đã đăng ký.',
            'unsubscribe' => 'Hủy đăng ký',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Chế độ tối làm đúng cách',
            'cta' => 'Đọc bài viết',
        ],
    ],
    'compose' => [
        'subject' => 'Thứ Bảy',
        'text' => 'Chào Camille, 8 giờ tối thứ Bảy là hoàn hảo. Mình đặt bàn cho bốn người nhé?',
    ],
];
