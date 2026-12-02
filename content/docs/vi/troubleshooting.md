---
title: Khắc phục sự cố
description: Không đăng nhập được, không nhận được thư, gửi bị từ chối, mất mã, hộp thư đầy, và các vấn đề khác.
---
# Khắc phục sự cố

Tìm vấn đề của bạn bằng ô ở đầu trang, hoặc xem qua danh sách này.

## Tôi không đăng nhập được

Kiểm tra địa chỉ đầy đủ (`you@{domain}`), rồi kiểm tra mật khẩu bằng biểu tượng con mắt. Sau năm lần thử, hãy đợi 15 phút. Nếu bạn đã bật **Bảo vệ các ứng dụng thư**, mật khẩu của bạn chỉ dùng được trên trang web này, không dùng được trong chương trình thư.

## Tôi quên mật khẩu

Mật khẩu không được lưu ở đâu cả: không ai có thể khôi phục nó. Nếu bạn có khóa truy cập, hãy đăng nhập bằng khóa đó. Nếu không, quản trị viên có thể đặt mật khẩu mới, sau khi xác nhận đúng là bạn; khi đó thư của bạn sẽ yêu cầu [khóa khôi phục](encryption).

## Tôi mất điện thoại (mã xác minh)

Trên màn hình nhập mã, chọn **Dùng mã khôi phục**, hoặc một phương thức khác nếu bạn đã thiết lập. Nếu không có cách nào, hãy liên hệ quản trị viên.

## Mã từ ứng dụng bị từ chối

Giờ trên điện thoại của bạn phải chính xác: hãy bật chế độ giờ tự động. Mỗi mã chỉ dùng được một lần: hãy đợi mã tiếp theo.

## Tôi không nhận được mã qua email hoặc SMS

Đợi một phút, xem trong thư rác của địa chỉ kia, rồi bấm **Gửi mã khác**. Quá tám mã mỗi giờ, việc gửi mã sẽ bị chặn.

## Thư đang chờ không đến

Xem trong Thư rác, Thùng rác, các bộ lọc và người gửi bị chặn. Tìm `from:sender` trong mọi thư mục. Kiểm tra xem hộp thư của bạn có bị đầy không. Hỏi người gửi xem họ có nhận được thư báo lỗi không.

## Thư của tôi bị trả lại kèm thông báo lỗi

Nội dung thư báo trả lại cho biết lý do. "User unknown": địa chỉ không tồn tại. "Mailbox full": hộp thư của người nhận đã đầy. "Message too large": tệp đính kèm quá nặng. "Blocked" hoặc "spam": máy chủ của người nhận từ chối; hãy liên hệ quản trị viên.

## Thư của tôi rơi vào thư rác của người khác

Tránh tiêu đề viết hoa toàn bộ và thư chỉ có một ảnh hoặc một liên kết. Nếu mọi người đều bị ảnh hưởng, quản trị viên cần kiểm tra [bản ghi DNS](dns).

## Việc gửi bị chặn: quá nhiều thư

Mỗi [gói](plans) có giới hạn theo giờ. Hãy đợi một lát.

## Tệp đính kèm bị từ chối

25 MB mỗi thư. Với tệp lớn hơn, hãy tải tệp lên một dịch vụ chia sẻ và gửi liên kết.

## Hộp thư của tôi đầy

Dọn sạch Thùng rác và Thư rác, rồi dùng **Dọn dẹp › Lớn hơn 5 MB**.

## Tôi lỡ xóa một thư

Bấm **Hoàn tác** ngay sau đó, hoặc Thùng rác › Khôi phục. Thư đã xóa khỏi Thùng rác thì mất hẳn.

## Ảnh không hiện

Đây là chủ ý: bấm **Hiện ảnh** trong thư. Vào Cài đặt › Đọc để luôn hiển thị ảnh.

## Thông báo không hoạt động

Cho phép thông báo của trang web này trong trình duyệt, bật thông báo trong Cài đặt › Đọc, và giữ một thẻ luôn mở.

## Chương trình thư của tôi từ chối mật khẩu

Tạo một [mật khẩu ứng dụng](apps). Kiểm tra IMAP `{host}` cổng 993 TLS, SMTP cổng 587 STARTTLS, và tên người dùng là địa chỉ đầy đủ.

## Một hộp thư đã kết nối không mở được nữa

Mật khẩu của nó đã thay đổi, hoặc nhà cung cấp giờ yêu cầu mật khẩu ứng dụng. Cài đặt › Hộp thư › Sửa.

## "Máy chủ không tồn tại" khi kết nối hộp thư

Kiểm tra lại cách viết tên máy chủ IMAP với nhà cung cấp của bạn. Không thể kết nối máy chủ nằm trong mạng riêng.

## Việc chuyển thư không tiến triển nữa

Xem [Nhận hộp thư khác](transfer). Một số nhà cung cấp giới hạn lượng thư mỗi ngày: việc chuyển sẽ tự tiếp tục.

## Tôi thấy một lần đăng nhập lạ

Cài đặt › Bảo mật: **Đăng xuất khỏi mọi nơi khác**, đổi mật khẩu, thu hồi các mật khẩu ứng dụng và token lạ, bật xác minh 2 bước.

## Tôi nhận được một thư có vẻ như do chính tôi gửi

Ai cũng có thể ghi địa chỉ của bạn vào một thư. Nếu có dải cảnh báo đỏ, đó là thư giả mạo. Dù vậy, hãy kiểm tra các trình duyệt đang đăng nhập.

## Một thư đe dọa tôi hoặc đòi tiền

Đừng trả lời, đừng trả tiền, đừng mở gì cả. Bấm **Báo cáo là thư rác**. Tại Pháp: signal-spam.fr, cybermalveillance.gouv.fr và 33700 cho tin nhắn SMS.

## API trả về 401

Token bị thiếu, sai, hết hạn hoặc đã bị thu hồi. Xem [lỗi API](errors).

## API trả về 429

Đợi số giây ghi trong `Retry-After`.

## Trợ lý AI của tôi không kết nối được

Với trợ lý trực tuyến, địa chỉ phải truy cập được từ internet. Kiểm tra rằng địa chỉ kết thúc bằng `/mcp`, và API đã được bật. Xem [Trợ lý AI](mcp).

## Trang web chậm hoặc hiển thị lỗi

Tải lại bằng `Ctrl+Shift+R`. Tắt các tiện ích mở rộng làm thay đổi trang. Trang web cần một trình duyệt đời mới.

## Tôi muốn xóa tài khoản

Xem [Dữ liệu của bạn](data).
