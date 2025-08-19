<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

if (!isset($_SESSION['login_ad'])) {
    header("Location: ../../index_ad.php?login");
    exit();
}

if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Lấy ID admin hiện tại
$query = "SELECT nguoidung.maNguoiDung FROM nguoidung 
          JOIN nhanvien ON nguoidung.maNguoiDung = nhanvien.maNguoiDung 
          JOIN taikhoan ON nguoidung.maTK = taikhoan.maTK 
          WHERE taikhoan.maTK = '{$_SESSION['login_ad']}'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $outgoing_id = $row['maNguoiDung'];
    $incoming_id = mysqli_real_escape_string($conn, $_POST['incoming_id']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    if (!empty($message)) {
        // Thêm trường admin_message=1 để đánh dấu đây là tin nhắn từ nhân viên hỗ trợ
        $sql = "INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg, admin_message) 
                VALUES ('$incoming_id', '$outgoing_id', '$message', 1)";
        
        mysqli_query($conn, $sql);
    }
}

mysqli_close($conn);
?> 