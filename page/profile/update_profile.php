<?php
session_start();
ob_start();
set_time_limit(60);

// Kết nối CSDL
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    error_log("Connection failed: " . mysqli_connect_error());
    die(json_encode(['success' => false, 'error' => 'Lỗi kết nối CSDL!']));
}

// Lấy thông tin người dùng
$user = $_SESSION['login'] ?? null;
if (!$user)
    die(json_encode(['success' => false, 'error' => 'Người dùng không đăng nhập!']));

$stmt = $conn->prepare("SELECT * FROM taikhoan tk INNER JOIN nguoidung nd ON tk.maTK = nd.maTK WHERE maNguoiDung = ?");
$stmt->bind_param("i", $user);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $ten = $row['ten'];
    $sdt = $row['sdt'];
    $email = $row['email'];
    $password = $row['password'];
} else {
    die(json_encode(['success' => false, 'error' => 'Người dùng không tìm thấy!']));
}
$stmt->close();

// Xử lý cập nhật thông tin
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    ob_clean();

    $new_name = $_POST['name'] ?? '';
    $new_phone = $_POST['phone'] ?? '';

    // Kiểm tra định dạng số điện thoại
    if (!preg_match("/^(?:\+84|0)(3[2-9]|5[6|8|9]|7[0|6-9]|8[1-9]|9[0-4|6-9])[0-9]{7}$/", $new_phone)) {
        echo json_encode(['success' => false, 'error' => 'Số điện thoại không đúng định dạng Việt Nam!']);
        ob_end_flush();
        exit();
    }

    // Kiểm tra trùng số điện thoại
    $check_stmt = $conn->prepare("SELECT maNguoiDung FROM nguoidung WHERE sdt = ? AND maNguoiDung != ?");
    if (!$check_stmt) {
        error_log("Prepare failed: " . $conn->error);
        echo json_encode(['success' => false, 'error' => 'Lỗi server khi kiểm tra số điện thoại!']);
        ob_end_flush();
        exit();
    }
    $check_stmt->bind_param("si", $new_phone, $user);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_result->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Số điện thoại đã tồn tại!']);
        $check_stmt->close();
        ob_end_flush();
        exit();
    }
    $check_stmt->close();

    // Cập nhật thông tin
    $stmt2 = $conn->prepare("UPDATE nguoidung SET ten = ?, sdt = ? WHERE maNguoiDung = ?");
    if (!$stmt2) {
        error_log("Prepare failed: " . $conn->error);
        echo json_encode(['success' => false, 'error' => 'Lỗi server khi cập nhật thông tin!']);
        ob_end_flush();
        exit();
    }
    $stmt2->bind_param("ssi", $new_name, $new_phone, $user);
    $success = $stmt2->execute();
    if (!$success) {
        error_log("Update failed: " . $conn->error);
        echo json_encode(['success' => false, 'error' => 'Không thể cập nhật thông tin!']);
    } else {
        echo json_encode(['success' => true]);
    }
    $stmt2->close();

    ob_end_flush();
    exit();
}

// Xử lý đổi mật khẩu
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    header('Content-Type: application/json');
    ob_clean();

    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (md5($old_password) !== $password) {
        echo json_encode(['success' => false, 'error' => 'Mật khẩu cũ không chính xác!']);
    } elseif (!preg_match("/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@#$%^&+=!]).{8,}$/", $new_password)) {
        echo json_encode(['success' => false, 'error' => 'Mật khẩu mới phải có ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt!']);
    } elseif ($new_password !== $confirm_password) {
        echo json_encode(['success' => false, 'error' => 'Mật khẩu xác nhận không khớp!']);
    } else {
        $stmt = $conn->prepare("UPDATE taikhoan SET password = ? WHERE maTK = (SELECT maTK FROM nguoidung WHERE maNguoiDung = ?)");
        if (!$stmt) {
            error_log("Prepare failed: " . $conn->error);
            echo json_encode(['success' => false, 'error' => 'Lỗi server khi đổi mật khẩu!']);
            ob_end_flush();
            exit();
        }
        $md5_new_password = md5($new_password); // Mã hóa mật khẩu mới
        $stmt->bind_param("si", $md5_new_password, $user);
        $success = $stmt->execute();
        if (!$success) {
            error_log("Update failed: " . $conn->error);
            echo json_encode(['success' => false, 'error' => 'Không thể đổi mật khẩu!']);
        } else {
            echo json_encode(['success' => true]);
        }
        $stmt->close();
    }
    ob_end_flush();
    exit();
}

mysqli_close($conn);
?>