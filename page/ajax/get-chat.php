<?php
session_start();
// Hiển thị lỗi cho mục đích debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

error_log("Get chat starting...");

if (!isset($_SESSION['login'])) {
    error_log("Session not set in get-chat.php");
    echo '<div class="text-center mt-4">
            <p class="text-danger">Vui lòng đăng nhập để sử dụng chức năng chat</p>
          </div>';
    exit();
}

if (!$conn) {
    error_log("DB connection failed in get-chat.php");
    echo '<div class="text-center mt-4">
            <p class="text-danger">Lỗi kết nối đến cơ sở dữ liệu</p>
          </div>';
    exit();
}

mysqli_set_charset($conn, "utf8");

$current_user_id = $_SESSION['login'];

// Lấy ID người nhận (nếu có)
$recipient_id = isset($_POST['user_id']) ? $_POST['user_id'] : '-1';

// Truy vấn lịch sử tin nhắn
if ($recipient_id == '-1') {
    // Tin nhắn với hệ thống hỗ trợ chung
    $sql = "SELECT m.*, 
            CASE 
                WHEN m.outgoing_msg_id = '-1' THEN 'Hỗ trợ viên'
                ELSE u1.ten 
            END as sender_name,
            CASE
                WHEN m.admin_message = 1 THEN 1
                WHEN t.maRole IN (SELECT r.maRole FROM role r WHERE r.roleName != 'Khách Hàng') THEN 1
                ELSE 0
            END as is_staff
            FROM messages m
            LEFT JOIN nguoidung u1 ON m.outgoing_msg_id = u1.maNguoiDung
            LEFT JOIN taikhoan t ON u1.maTK = t.maTK
            WHERE (m.outgoing_msg_id = '$current_user_id' AND m.incoming_msg_id = '-1') 
               OR (m.incoming_msg_id = '$current_user_id' AND m.outgoing_msg_id IN (
                   SELECT n.maNguoiDung FROM nguoidung n 
                   JOIN taikhoan tk ON n.maTK = tk.maTK 
                   JOIN role r ON tk.maRole = r.maRole 
                   WHERE r.roleName != 'Khách Hàng'
               ))
            ORDER BY m.created_at ASC";
} else {
    // Tin nhắn riêng tư giữa hai người dùng
    $sql = "SELECT m.*, u1.ten as sender_name, u2.ten as receiver_name 
            FROM messages m
            LEFT JOIN nguoidung u1 ON m.outgoing_msg_id = u1.maNguoiDung
            LEFT JOIN nguoidung u2 ON m.incoming_msg_id = u2.maNguoiDung
            WHERE (m.outgoing_msg_id = '$current_user_id' AND m.incoming_msg_id = '$recipient_id') 
               OR (m.outgoing_msg_id = '$recipient_id' AND m.incoming_msg_id = '$current_user_id')
            ORDER BY m.created_at ASC";
    
    // Đánh dấu tin nhắn đã đọc
    $update_sql = "UPDATE messages 
                  SET status = 'read' 
                  WHERE incoming_msg_id = '$current_user_id' 
                    AND outgoing_msg_id = '$recipient_id' 
                    AND status = 'unread'";
    mysqli_query($conn, $update_sql);
}

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("SQL Error: " . mysqli_error($conn));
    echo '<div class="text-center mt-4">
            <p class="text-danger">Có lỗi xảy ra khi tải tin nhắn: ' . mysqli_error($conn) . '</p>
        </div>';
    exit();
}

// Hiển thị tin nhắn
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $message = htmlspecialchars($row['msg']);
        $time = date('H:i', strtotime($row['created_at']));
        
        if ($row['outgoing_msg_id'] == $current_user_id) {
            // Tin nhắn gửi đi
            echo '<div class="chat outgoing">
                    <div class="details">
                        <p>' . $message . '</p>
                        <small class="text-muted">' . $time . '</small>
                    </div>
                </div>';
        } else {
            // Tin nhắn nhận được
            $sender_name = $row['sender_name'] ?? 'Người dùng';
            
            // Kiểm tra nếu tin nhắn từ nhân viên hoặc admin_message = 1, hiển thị là "Ace Plus"
            if ((isset($row['is_staff']) && $row['is_staff'] == 1) || 
                (isset($row['admin_message']) && $row['admin_message'] == 1)) {
                $sender_name = 'Ace Plus';
            } else if ($row['outgoing_msg_id'] == '-1') {
                $sender_name = 'Hỗ trợ viên';
            }
            
            echo '<div class="chat incoming">
                    <div class="details">
                        <div class="sender">' . $sender_name . '</div>
                        <p>' . $message . '</p>
                        <small class="text-muted">' . $time . '</small>
                    </div>
                </div>';
        }
    }
} else {
    echo '<div class="text-center text-secondary p-3">
            <p><i class="fa fa-comments fa-4x"></i></p>
            <p>Chưa có tin nhắn nào. Hãy bắt đầu cuộc trò chuyện!</p>
          </div>';
}

// Đóng kết nối database
mysqli_close($conn);
?> 