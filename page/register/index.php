<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];

    // Kiểm tra email
    if (!preg_match("/^[^\s@]+@[^\s@]+\.[^\s@]+$/", $email)) {
        echo "<script>alert('Email không hợp lệ.');setTimeout(function () { window.history.back(); }, 1000);</script>";
        exit;
    }

    // Kiểm tra mật khẩu: ít nhất 8 ký tự, chứa chữ hoa, chữ thường, số, ký tự đặc biệt
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/", $password)) {
        echo "<script>alert('Mật khẩu phải dài ít nhất 8 ký tự, chứa chữ hoa, chữ thường, số và ký tự đặc biệt. Vui lòng nhập đúng cú pháp!');setTimeout(function () { window.history.back(); }, 1000);</script>";
        exit;
    }

    // Kiểm tra mật khẩu khớp
    if ($password !== $confirmPassword) {
        echo "<script>alert('Mật khẩu không khớp. Vui lòng nhập đúng cú pháp!');setTimeout(function () { window.history.back(); }, 1000);</script>";
        exit;
    }

    // Kiểm tra email đã tồn tại
    $stmt = $conn->prepare("SELECT * FROM taikhoan WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo "<script>alert('Email đã được sử dụng.');setTimeout(function () { window.history.back(); }, 1000);</script>";
        exit;
    }
    $stmt->close();

    // Kiểm tra số điện thoại đã tồn tại
    $stmt = $conn->prepare("SELECT * FROM nguoidung WHERE sdt = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo "<script>alert('Số điện thoại đã được sử dụng.');setTimeout(function () { window.history.back(); }, 1000);</script>";
        exit;
    }
    $stmt->close();

    // Tạo mã xác thực ngẫu nhiên 6 số
    $verificationCode = rand(100000, 999999);
    $maRole = 3;
    $md5_new_password = md5($password);
    // Lưu thông tin tài khoản vào bảng taikhoan
    $stmt = $conn->prepare("INSERT INTO taikhoan (email, password, maRole, verification_code) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $email, $md5_new_password, $maRole, $verificationCode);
    if ($stmt->execute()) {
        $maTK = $conn->insert_id; // Lấy ID của tài khoản vừa tạo

        // Lưu thông tin người dùng vào bảng nguoidung
        $stmt = $conn->prepare("INSERT INTO nguoidung (maTK, ten, sdt) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $maTK, $name, $phone);
        $stmt->execute();
        $stmt->close();

        // Lưu thông tin khách hàng vào bảng khachhang
        $stmt = $conn->prepare("INSERT INTO khachhang (maNguoiDung) VALUES (?)");
        $stmt->bind_param("i", $maTK);
        $stmt->execute();
        $stmt->close();

        // Gửi email xác nhận
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'phamquan100503@gmail.com'; // Thay bằng email của bạn
            $mail->Password = 'iuea etde iodm jtfi'; // Thay bằng App Password của bạn
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('phamquan100503@gmail.com', 'SportWeb');
            $mail->addAddress($email, $name);
            $mail->isHTML(true);
            $mail->Subject = 'Xác nhận đăng ký - SportWeb';
            $mail->Body = "
                <h1>Cảm ơn bạn đã đăng ký!</h1>
                <p>Email: <strong>$email</strong></p>
                <p>Mã xác thực của bạn là: <strong>$verificationCode</strong></p>
                <p>Vui lòng nhập mã này để kích hoạt tài khoản.</p>
            ";

            $mail->send();

            // Lưu mã xác thực vào session
            $_SESSION['verification_email'] = $email;
            $_SESSION['verification_code'] = $verificationCode;

            // Chuyển hướng đến trang xác thực
            echo "<script>
                alert('Đăng ký thành công! Vui lòng nhập mã xác thực để kích hoạt tài khoản.');
                setTimeout(function() { window.location.href = 'index.php?verify'; }, 1000);
            </script>";
            exit;
        } catch (Exception $e) {
            echo "<script>alert('Không thể gửi email: {$mail->ErrorInfo}');setTimeout(function () { window.history.back(); }, 1000);</script>";
        }
    } else {
        echo "<script>alert('Có lỗi xảy ra khi đăng ký: " . mysqli_error($conn) . "');setTimeout(function () { window.history.back(); }, 1000);</script>";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký SportWeb</title>
    <script src="https://kit.fontawesome.com/25a68e7dac.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="layout/css/register.css">
</head>

<body>
    <div id="wrapper">
        <form id="form-login" action="" method="post" onsubmit="return validateForm()">
            <h1 class="form-heading">Đăng Ký</h1>
            <div class="form-group">
                <i class="fa-regular fa-envelope"></i>
                <input type="email" class="form-input" placeholder="Email" name="email" required>
            </div>
            <div class="form-group">
                <i class="fa-solid fa-key"></i>
                <input type="password" class="form-input" placeholder="Mật khẩu" name="password" required>
            </div>
            <div class="form-group">
                <i class="fa-solid fa-key"></i>
                <input type="password" class="form-input" placeholder="Nhập lại mật khẩu" name="confirmPassword"
                    required>
            </div>
            <div class="form-group">
                <i class="fa-regular fa-user"></i>
                <input type="text" class="form-input" placeholder="Tên của bạn" name="name" required>
            </div>
            <div class="form-group">
                <i class="fa-solid fa-phone"></i>
                <input type="tel" class="form-input" placeholder="Số điện thoại" name="phone" required>
            </div>
            <input type="checkbox" id="agreePolicy" style="width: auto; margin-right: 10px;" required>
            <label for="agreePolicy">Tôi đồng ý với <a href="index.php?rule" target="_blank">chính sách và điều
                    khoản</a>.</label><br>
            <a href="index.php?login" id="link-register">Đã có tài khoản!</a>
            <input type="submit" value="Đăng ký" class="form-submit">
        </form>
    </div>
    <script src="layout/js/jquery-3.7.1.min.js"></script>
    <script src="layout/js/eye.js"></script>
    <script>
        function validateForm() {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirmPassword"]').value;
            const email = document.querySelector('input[name="email"]').value;
            const phone = document.querySelector('input[name="phone"]').value;
            const agreePolicy = document.getElementById('agreePolicy').checked;

            // Kiểm tra email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                alert('Email không hợp lệ.');
                return false;
            }

            // Kiểm tra mật khẩu: ít nhất 8 ký tự, chứa chữ hoa, chữ thường, số, ký tự đặc biệt
            const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
            if (!passwordRegex.test(password)) {
                alert('Mật khẩu phải dài ít nhất 8 ký tự, chứa chữ hoa, chữ thường, số và ký tự đặc biệt. Vui lòng nhập đúng cú pháp!');
                return false;
            }

            // Kiểm tra mật khẩu khớp
            if (password !== confirmPassword) {
                alert('Mật khẩu không khớp. Vui lòng nhập đúng cú pháp!');
                return false;
            }

            // Kiểm tra số điện thoại (10-11 số)
            const phoneRegex = /^[0-9]{10,11}$/;
            if (!phoneRegex.test(phone)) {
                alert('Số điện thoại không hợp lệ.');
                return false;
            }

            // Kiểm tra checkbox điều khoản
            if (!agreePolicy) {
                alert('Vui lòng đồng ý với chính sách và điều khoản.');
                return false;
            }

            return true;
        }
    </script>
</body>

</html>