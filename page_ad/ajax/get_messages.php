<?php
session_start();

if (!isset($_SESSION['login_ad'])) {
    echo '<div class="alert alert-danger">Bạn cần đăng nhập để xem tin nhắn.</div>';
    exit();
}

// Kết nối đến database
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8");

$admin_id = $_SESSION['login_ad'];

// Lấy ID người dùng cụ thể (nếu có)
$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '-1';

// Truy vấn lịch sử tin nhắn
if ($user_id == '-1') {
    // Tất cả tin nhắn mà admin có thể xem
    $sql = "SELECT m.*, 
            sender.ten as sender_name, 
            receiver.ten as receiver_name
            FROM messages m
            LEFT JOIN nguoidung sender ON m.outgoing_msg_id = sender.maNguoiDung
            LEFT JOIN nguoidung receiver ON m.incoming_msg_id = receiver.maNguoiDung
            WHERE m.incoming_msg_id = '$admin_id' 
               OR m.outgoing_msg_id = '$admin_id'
               OR m.incoming_msg_id = '-1'
            ORDER BY m.created_at ASC";
} else {
    // Tin nhắn riêng giữa admin và người dùng cụ thể
    $sql = "SELECT m.*, 
            sender.ten as sender_name, 
            receiver.ten as receiver_name
            FROM messages m
            LEFT JOIN nguoidung sender ON m.outgoing_msg_id = sender.maNguoiDung
            LEFT JOIN nguoidung receiver ON m.incoming_msg_id = receiver.maNguoiDung
            WHERE (m.outgoing_msg_id = '$admin_id' AND m.incoming_msg_id = '$user_id') 
               OR (m.outgoing_msg_id = '$user_id' AND m.incoming_msg_id = '$admin_id')
            ORDER BY m.created_at ASC";
    
    // Đánh dấu tin nhắn đã đọc
    $update_sql = "UPDATE messages 
                  SET status = 'read' 
                  WHERE incoming_msg_id = '$admin_id' 
                    AND outgoing_msg_id = '$user_id' 
                    AND status = 'unread'";
    mysqli_query($conn, $update_sql);
}

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<div class="alert alert-danger">Có lỗi xảy ra khi tải tin nhắn: ' . mysqli_error($conn) . '</div>';
    exit();
}

// Hiển thị tin nhắn
if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $message = htmlspecialchars($row['msg']);
        $time = date('H:i', strtotime($row['created_at']));
        $date = date('d/m/Y', strtotime($row['created_at']));
        $isToday = date('Y-m-d') === date('Y-m-d', strtotime($row['created_at']));
        $timeDisplay = $isToday ? $time : "$date $time";
        
        if ($row['outgoing_msg_id'] == $admin_id) {
            // Tin nhắn gửi đi
            echo '<div class="message sent">
                    <div class="message-content">
                        ' . $message . '
                    </div>
                    <div class="message-meta text-muted">
                        ' . $timeDisplay . '
                    </div>
                </div>';
        } else {
            // Tin nhắn nhận được
            $senderName = $row['sender_name'] ?? 'Người dùng';
            if ($row['outgoing_msg_id'] == '-1') {
                $senderName = 'Hỗ trợ viên';
            }
            
            echo '<div class="message received">
                    <div class="message-content">
                        <div class="message-sender">' . $senderName . '</div>
                        ' . $message . '
                    </div>
                    <div class="message-meta text-muted">
                        ' . $timeDisplay . '
                    </div>
                </div>';
        }
    }
} else {
    echo '<div class="text-center text-secondary p-3">
            <p><i class="fas fa-comments fa-4x"></i></p>
            <p>Chưa có tin nhắn nào.</p>
          </div>';
}

// Đóng kết nối database
mysqli_close($conn);
?> 