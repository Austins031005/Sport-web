<?php
session_start();
// Hiển thị lỗi cho mục đích debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['login_ad'])) {
    echo '<div class="text-center mt-4">
            <p class="text-danger">Bạn không có quyền truy cập trang này</p>
          </div>';
    exit();
}

// Kiểm tra userId
if (!isset($_GET['userId']) || empty($_GET['userId'])) {
    echo '<div class="text-center mt-4">
            <p class="text-danger">Không có ID người dùng</p>
          </div>';
    exit();
}

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

if (!$conn) {
    echo '<div class="text-center mt-4">
            <p class="text-danger">Lỗi kết nối đến cơ sở dữ liệu</p>
          </div>';
    exit();
}

// Lấy ID người dùng từ query string
$userId = mysqli_real_escape_string($conn, $_GET['userId']);
$adminId = $_SESSION['login_ad']; // ID của admin

// Kiểm tra xem người dùng có tồn tại không
$check_user = mysqli_query($conn, "SELECT * FROM nguoidung WHERE maNguoiDung = '$userId'");
if (mysqli_num_rows($check_user) == 0) {
    echo '<div class="text-center mt-4">
            <p class="text-danger">Không tìm thấy thông tin người dùng</p>
          </div>';
    exit();
}

// Lấy tin nhắn giữa admin và người dùng
$sql = "SELECT m.*, n.ten FROM messages m
        LEFT JOIN nguoidung n ON n.maNguoiDung = m.outgoing_msg_id
        WHERE (m.outgoing_msg_id = '$userId' AND m.incoming_msg_id = '$adminId')
           OR (m.outgoing_msg_id = '$adminId' AND m.incoming_msg_id = '$userId')
        ORDER BY m.msg_id";

$query = mysqli_query($conn, $sql);
$output = "";

if ($query) {
    if (mysqli_num_rows($query) > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            if ($row['outgoing_msg_id'] == $adminId) {
                // Tin nhắn gửi đi từ admin
                $output .= '<div class="chat outgoing">
                                <div class="details">
                                    <p>'.htmlspecialchars($row['msg']).'</p>
                                    <small class="text-muted">'.date('H:i', strtotime($row['created_at'])).'</small>
                                </div>
                            </div>';
            } else {
                // Tin nhắn nhận được từ người dùng
                $output .= '<div class="chat incoming">
                                <div class="details">
                                    <p>'.htmlspecialchars($row['msg']).'</p>
                                    <small class="text-muted">'.date('H:i', strtotime($row['created_at'])).'</small>
                                </div>
                            </div>';
            }
        }
    } else {
        $output .= '<div class="text-center mt-4">
                        <p>Chưa có tin nhắn nào với người dùng này</p>
                    </div>';
    }
} else {
    $output .= '<div class="text-center mt-4">
                    <p class="text-danger">Lỗi khi tải tin nhắn: '.mysqli_error($conn).'</p>
                </div>';
}

echo $output;
mysqli_close($conn);
?> 