---
title: Mã hóa
description: Ai có thể đọc thư của bạn, cách khôi phục chúng, và các giới hạn.
---
# Mã hóa

## Cách hoạt động

Mỗi tài khoản có một cặp khóa. Khi thư đến, thư được mã hóa bằng khóa công khai; chỉ khóa riêng tư mới mở được, và khóa riêng tư được khóa bằng mật khẩu của bạn. [Khóa truy cập](security), mật khẩu ứng dụng và token của bạn đều có ổ khóa riêng.

Quản trị viên không có khóa nào trong số này. Họ không thể đọc cũng như lấy thư của bạn, kể cả khi được yêu cầu. Chỉ mục trên máy chủ không lưu tiêu đề, người gửi hay nội dung: việc tìm kiếm diễn ra trong lúc bạn đăng nhập.

## Khóa khôi phục

Tạo khóa trong Cài đặt › Bảo mật, và ghi lại ở một nơi tách biệt khỏi máy tính. Nếu mật khẩu của bạn bị đặt lại, chỉ khóa này, mật khẩu cũ hoặc một khóa truy cập mới mở được thư của bạn. Tạo khóa mới sẽ hủy khóa cũ.

## Quên mật khẩu

Quản trị viên có thể cấp cho bạn mật khẩu mới, nhưng thư của bạn vẫn bị khóa. Khi đăng nhập, bạn có ba lựa chọn:

1. khóa khôi phục;
2. mật khẩu cũ;
3. bắt đầu lại với khóa mới: bạn vẫn nhận và gửi thư như trước, nhưng không ai còn đọc được các thư cũ nữa.

## Những gì không được bảo vệ

- Máy chủ thấy nội dung thư ở dạng rõ khi nhận thư, lọc thư rác và gửi thư. Đây không phải mã hóa đầu cuối.
- Người gửi, người nhận và thời gian đi qua các nhật ký kỹ thuật.
- Danh bạ, nhãn, bộ lọc và cài đặt không được mã hóa theo cách này.
- Thư hẹn giờ gửi được máy chủ niêm phong, vì máy chủ phải gửi thư khi không có bạn.
- Một hộp thư được nhận liên tục để lại một mật khẩu đã niêm phong trên máy chủ, cho đến khi bạn dừng lại.
- Ai đó sửa đổi phần mềm của máy chủ có thể lấy được mật khẩu của những lần đăng nhập sau này.
