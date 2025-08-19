<?php
session_start();

if (!isset($_SESSION['login_ad'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

// Kết nối đến database
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Không thể kết nối đến cơ sở dữ liệu']);
    exit();
}
mysqli_set_charset($conn, "utf8");

$admin_id = $_SESSION['login_ad'];

// Lấy ID người dùng cần đánh dấu tin nhắn đã đọc
if (!isset($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin người dùng']);
    exit();
}

$user_id = mysqli_real_escape_string($conn, $_POST['user_id']);

// Cập nhật trạng thái tin nhắn
$sql = "UPDATE messages 
        SET status = 'read' 
        WHERE incoming_msg_id = '$admin_id' 
          AND outgoing_msg_id = '$user_id' 
          AND status = 'unread'";

if (mysqli_query($conn, $sql)) {
    $affected_rows = mysqli_affected_rows($conn);
    echo json_encode(['success' => true, 'message' => "Đã đánh dấu $affected_rows tin nhắn là đã đọc"]);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?> 