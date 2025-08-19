# Hướng dẫn triển khai và sử dụng hệ thống chat realtime

## Giới thiệu
Hệ thống chat realtime cho phép người dùng và quản trị viên giao tiếp trực tiếp và ngay lập tức mà không cần làm mới trang, sử dụng công nghệ WebSocket. Khi người dùng gửi tin nhắn, tin nhắn này sẽ xuất hiện ngay lập tức ở phía người nhận nếu họ đang online.

## Cài đặt và thiết lập

### Bước 1: Cài đặt thư viện cần thiết
Đảm bảo rằng bạn đã cài đặt Composer và chạy lệnh sau để cài đặt thư viện WebSocket:

```bash
cd /duong/dan/toi/sport-web
composer install
```

### Bước 2: Cập nhật cơ sở dữ liệu
Chạy file SQL để cập nhật cấu trúc cơ sở dữ liệu cần thiết:

```bash
mysql -u username -p sport < websocket/chat_database_update.sql
```

Hoặc sao chép nội dung của tệp `websocket/chat_database_update.sql` và thực thi nó trong phpMyAdmin.

### Bước 3: Khởi động WebSocket Server
WebSocket Server cần phải được chạy riêng biệt. Đây là phần quan trọng nhất để hệ thống chat hoạt động.

**Trên Windows:**
```
cd /path/to/sport-web/websocket
start_server.bat
```

**Trên Linux/Mac:**
```
cd /path/to/sport-web/websocket
chmod +x start_server.sh
./start_server.sh
```

**Lưu ý quan trọng:** WebSocket Server phải luôn chạy để hệ thống chat hoạt động. Nếu bạn đóng cửa sổ terminal, WebSocket Server sẽ dừng lại và hệ thống chat sẽ không hoạt động.

## Sử dụng hệ thống chat

### Dành cho người dùng
1. Đăng nhập vào tài khoản của bạn
2. Truy cập trang chat (thường là ở mục "Liên hệ" hoặc "Hỗ trợ")
3. Bạn sẽ thấy danh sách các người dùng hỗ trợ bên trái
4. Chọn một người dùng để chat hoặc chọn "Hỗ trợ viên" để gửi tin nhắn chung
5. Nhập tin nhắn của bạn và nhấn Enter hoặc nút gửi
6. Tin nhắn sẽ được gửi ngay lập tức đến người nhận nếu họ đang online

### Dành cho quản trị viên
1. Đăng nhập vào trang quản trị
2. Truy cập mục "Quản lý Chat"
3. Bạn sẽ thấy danh sách người dùng đã gửi tin nhắn bên trái
4. Các người dùng có tin nhắn chưa đọc sẽ hiển thị số tin nhắn bên cạnh tên
5. Chọn một người dùng để xem và trả lời tin nhắn của họ
6. Nhập tin nhắn của bạn và nhấn Enter hoặc nút gửi
7. Tin nhắn sẽ được gửi ngay lập tức đến người nhận nếu họ đang online

## Các tính năng chính

1. **Chat realtime:** Tin nhắn được gửi và nhận ngay lập tức
2. **Hiển thị trạng thái online/offline:** Biết được người dùng đang online hay không 
3. **Thông báo tin nhắn chưa đọc:** Hiển thị số tin nhắn chưa đọc từ mỗi người dùng
4. **Âm thanh thông báo:** Phát âm thanh khi có tin nhắn mới
5. **Chat riêng tư:** Có thể chat trực tiếp với từng người dùng cụ thể
6. **Lưu trữ lịch sử chat:** Tất cả tin nhắn được lưu trữ và hiển thị khi bạn mở lại cuộc trò chuyện

## Xử lý sự cố

1. **Tin nhắn không được gửi đi:**
   - Kiểm tra WebSocket Server đã được khởi động chưa
   - Kiểm tra xem bạn có kết nối internet không
   - Làm mới trang và thử lại

2. **Trạng thái "Đang kết nối...":**
   - WebSocket Server có thể chưa được khởi động
   - Có thể có vấn đề với kết nối mạng
   - Kiểm tra console của trình duyệt để xem lỗi cụ thể

3. **Không thấy tin nhắn mới:**
   - Nhấn nút "Làm mới" để tải lại tin nhắn
   - Đảm bảo bạn đang ở đúng cuộc trò chuyện

4. **Lỗi "Không thể kết nối đến cơ sở dữ liệu":**
   - Kiểm tra kết nối cơ sở dữ liệu
   - Đảm bảo rằng bạn đã cập nhật cơ sở dữ liệu ở Bước 2

## Liên hệ hỗ trợ

Nếu bạn gặp bất kỳ vấn đề nào khi triển khai hoặc sử dụng hệ thống chat, vui lòng liên hệ:
- Email: [your-email@example.com]
- Điện thoại: [your-phone-number] 