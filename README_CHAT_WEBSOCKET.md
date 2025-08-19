# Hướng dẫn triển khai Chat WebSocket cho Sport Web

## Giới thiệu
Chức năng chat realtime sử dụng WebSocket cho phép người dùng nhắn tin và nhận phản hồi ngay lập tức từ nhân viên hỗ trợ, thay vì phải làm mới trang hoặc sử dụng polling (truy vấn liên tục).

## Cài đặt

### Yêu cầu
- PHP 7.4 hoặc cao hơn
- Composer
- Thư viện `cboden/ratchet`

### Các bước cài đặt

1. **Cài đặt các gói phụ thuộc**
```
composer install
```

2. **Cấu hình cổng WebSocket**
Mặc định, WebSocket server chạy trên cổng 8080. Bạn có thể thay đổi cổng này trong file `websocket/server.php` nếu cần thiết.

3. **Khởi động WebSocket Server**

   **Windows:**
   ```
   cd websocket
   start_server.bat
   ```

   **Linux/Mac:**
   ```
   cd websocket
   chmod +x start_server.sh
   ./start_server.sh
   ```

   Hoặc chạy trực tiếp:
   ```
   php websocket/server.php
   ```

## Sử dụng

1. Khởi động WebSocket server như đã hướng dẫn ở trên.
2. Truy cập trang web và đăng nhập.
3. Vào trang chat, bạn sẽ thấy trạng thái kết nối WebSocket ở góc phải của hộp chat.
4. Khi trạng thái hiển thị "Đã kết nối", bạn có thể gửi và nhận tin nhắn realtime.

## Cấu trúc mã nguồn

- `websocket/server.php`: Mã nguồn của WebSocket server
- `page/chat/index.php`: Giao diện người dùng chat với kết nối WebSocket
- `page/chat/get-chat.php`: API để lấy lịch sử chat khi lần đầu kết nối
- `websocket/start_server.bat` và `websocket/start_server.sh`: Script để khởi động server

## Xử lý sự cố

1. **Không thể kết nối đến WebSocket server**
   - Kiểm tra xem server đã được khởi động chưa
   - Xác nhận cổng 8080 không bị chặn bởi tường lửa
   - Kiểm tra địa chỉ WebSocket trong file `page/chat/index.php` có đúng không

2. **Lỗi "WebSocket connection failed"**
   - Đảm bảo server đang chạy
   - Thử làm mới trang
   - Kiểm tra console của trình duyệt để xem thông báo lỗi chi tiết

3. **Tin nhắn không được gửi**
   - Kiểm tra xem kết nối WebSocket có ổn định không
   - Xác nhận người dùng đã đăng nhập
   - Kiểm tra lỗi trong console của trình duyệt
   - Kiểm tra output từ WebSocket server

## Mở rộng

Để mở rộng chức năng chat, bạn có thể:

1. Thêm chức năng hiển thị người dùng đang trực tuyến
2. Thêm thông báo khi có tin nhắn mới 
3. Thêm hỗ trợ gửi file hoặc hình ảnh
4. Thêm chức năng đánh dấu đã đọc
5. Triển khai giao diện admin để nhân viên hỗ trợ quản lý tin nhắn 