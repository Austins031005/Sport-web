<?php
// Bắt đầu output buffering để tránh lỗi header
ob_start();

// Hiển thị lỗi cho mục đích debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Bắt đầu phiên làm việc
session_start();

// Mặc định response là lỗi
$response = array('status' => 'error', 'message' => 'Không xác định');

try {
    // Kết nối đến CSDL
    $conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
    
    // Kiểm tra kết nối
    if (!$conn) {
        throw new Exception("Lỗi kết nối CSDL: " . mysqli_connect_error());
    }
    
    // Kiểm tra session
    if (!isset($_SESSION['login'])) {
        throw new Exception("Bạn chưa đăng nhập");
    }
    
    // Lấy ID người dùng hiện tại
    $outgoing_id = $_SESSION['login'];
    
    // Kiểm tra ID người dùng có hợp lệ
    $check_user = mysqli_query($conn, "SELECT * FROM nguoidung WHERE maNguoiDung = '$outgoing_id'");
    if (mysqli_num_rows($check_user) == 0) {
        throw new Exception("Không tìm thấy thông tin người dùng");
    }
    
    // Lấy nội dung tin nhắn
    if (!isset($_POST['message']) || empty($_POST['message'])) {
        throw new Exception("Tin nhắn không được để trống");
    }
    
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Đánh dấu tin nhắn đặc biệt cho admin
    $admin_message = 1;
    
    // Thêm tin nhắn vào CSDL
    $sql = "INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg, admin_message) 
            VALUES ('-1', '$outgoing_id', '$message', '$admin_message')";
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        throw new Exception("Lỗi khi lưu tin nhắn: " . mysqli_error($conn));
    }
    
    // Cập nhật response thành công
    $response = array('status' => 'success', 'message' => 'Tin nhắn đã được gửi');
    
} catch (Exception $e) {
    // Ghi lại lỗi
    error_log("Error in insert-chat.php: " . $e->getMessage());
    $response = array('status' => 'error', 'message' => $e->getMessage());
} finally {
    // Đảm bảo đóng kết nối trong mọi trường hợp
    if (isset($conn) && $conn) {
        mysqli_close($conn);
    }
    
    // Xóa bất kỳ đầu ra nào đã được tạo
    ob_end_clean();
    
    // Đặt header JSON
    header('Content-Type: application/json');
    
    // Trả về JSON
    echo json_encode($response);
    exit;
}
