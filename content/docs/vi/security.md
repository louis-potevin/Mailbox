---
title: Bảo mật
description: Xác minh 2 bước, mật khẩu ứng dụng, trình duyệt đang đăng nhập và dữ liệu của bạn.
---
# Bảo mật

Mọi thứ đều nằm trong Cài đặt › Bảo mật.

## Khóa truy cập

Khóa truy cập cho phép bạn đăng nhập bằng vân tay, khuôn mặt hoặc mã của thiết bị, không cần mật khẩu. Nó chỉ hoạt động trên trang web này: một trang giả mạo không lấy được gì từ nó. Sau đó không cần nhập mã nào nữa, vì thiết bị đã xác nhận đó là bạn.

Tạo khóa truy cập trong Cài đặt › Bảo mật › Khóa truy cập. Khóa này cũng mở được [thư đã mã hóa](encryption) của bạn, việc này cần trình duyệt và thiết bị đời mới (tiện ích mở rộng WebAuthn “PRF”). Nếu thiết bị không hỗ trợ, việc tạo sẽ bị từ chối và không có gì thay đổi.

Hãy giữ mật khẩu và khóa khôi phục: chúng sẽ giúp bạn nếu mất thiết bị.

## Xác minh 2 bước

Sau mật khẩu, một mã sẽ chứng minh đó là bạn. Có ba phương thức, có thể kết hợp với nhau:

| Phương thức | Mức độ an toàn |
| --- | --- |
| Ứng dụng xác thực | Tốt nhất: hoạt động không cần mạng, không có gì để bị đánh chặn |
| Mã qua email, gửi đến một địa chỉ khác | An toàn ngang với hộp thư kia |
| Mã qua SMS (nếu dịch vụ có cung cấp) | Còn hơn không: tin nhắn SMS có thể bị chiếm đoạt |

Hãy cất mười **mã khôi phục** ở nơi an toàn: mỗi mã mở tài khoản của bạn một lần nếu bạn mất điện thoại. Một trình duyệt bạn tin cậy có thể bỏ qua bước nhập mã trong 30 ngày.

## Chương trình thư

Chương trình thư không thể hỏi mã. Chừng nào bạn chưa bấm **Bảo vệ các ứng dụng thư**, nó vẫn có thể kết nối chỉ bằng mật khẩu của bạn. Sau đó, mỗi chương trình cần một [mật khẩu ứng dụng](apps), và mật khẩu của chính bạn chỉ dùng được trên trang web này.

## Trình duyệt đang đăng nhập

Danh sách hiển thị từng trình duyệt cùng địa chỉ và lần dùng gần nhất. Bạn có thể đăng xuất bất kỳ trình duyệt nào. Một thư sẽ báo cho bạn khi có đăng nhập từ thiết bị mới, và mỗi khi bảo mật của bạn có thay đổi.

## Dữ liệu của bạn

Cài đặt › Dữ liệu của bạn cho phép xuất mọi thư và liên hệ, và xóa tài khoản của bạn. Tài khoản đã xóa sẽ bị xóa hẳn sau {days} ngày; đăng nhập trước thời hạn đó sẽ giữ lại tài khoản. Không ai có thể đăng ký lại địa chỉ đó.

Chỉ một dấu vân tay số của mật khẩu được lưu giữ, bởi máy chủ thư dùng để kiểm tra nó. Một phiên đang mở giữ mật khẩu ở dạng mã hóa bằng một khóa mà chỉ trình duyệt của bạn có.
