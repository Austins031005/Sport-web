<?php
session_start();
ob_start();
set_time_limit(60);

// Xử lý tham số profile
$profile = isset($_GET['profile']) ? $_GET['profile'] : 1;

// Kết nối CSDL
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    error_log("Connection failed: " . mysqli_connect_error());
    die("Connection failed: " . mysqli_connect_error());
}

// Lấy thông tin người dùng
$user = $_SESSION['login'] ?? null;
if (!$user)
    die("Error: User not logged in.");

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
    die("Error: User not found.");
}
$stmt->close();
?>

<?php include("../layout/header.php"); ?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tài khoản</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body>
    <style>
        .account-sidebar {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.1);
        }

        .nav-pills .nav-item {
            margin-bottom: 20px;
        }

        .nav-pills .nav-link {
            width: 270px;
            border-radius: 8px;
            font-size: 18px;
            padding: 16px 24px;
            color: #6c757d;
            background: #e9ecef;
            transition: all 0.3s ease;
            font-weight: 300;
            text-align: left;
        }

        .nav-pills .nav-link:hover {
            background-color: #007bff;
            color: white;
        }

        .nav-pills .nav-link.active {
            background-color: #007bff;
            color: white;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.3);
        }

        .nav-pills {
            padding-bottom: 20px;
            margin-top: 100px;
            margin-left: 70px;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.1);
            background: #ffffff;
            padding: 30px;
            margin-top: 20px;
        }

        .form-control {
            border-radius: 10px;
            height: 45px;
            font-size: 16px;
            color: #000;
            padding-left: 15px;
        }

        .btn-custom {
            width: 100%;
            border-radius: 10px;
            padding: 14px;
            font-size: 18px;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            background-color: #0056b3;
        }

        .tab-content {
            animation: fadeIn 0.4s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .account-info {
            font-size: 18px;
            color: #444;
            line-height: 1.8;
            padding: 20px 0;
        }

        .account-info span {
            color: #007bff;
        }

        h3 {
            font-weight: 300;
            color: #333;
        }

        .error-message {
            color: red;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }

        .success-message {
            color: green;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            showTab('current-info');
            const phoneInput = document.querySelector('input[name="phone"]');
            if (phoneInput) {
                phoneInput.addEventListener('input', function () {
                    const phone = this.value;
                    const phoneError = document.getElementById('phone-error');
                    if (!/^(?:\+84|0)(3[2-9]|5[6|8|9]|7[0|6-9]|8[1-9]|9[0-4|6-9])[0-9]{7}$/.test(phone)) {
                        phoneError.style.display = 'block';
                        phoneError.textContent = 'Số điện thoại không đúng định dạng Việt Nam!';
                    } else {
                        phoneError.style.display = 'none';
                    }
                });
            }
        });

        function showTab(tab) {
            const tabElement = document.getElementById(tab);
            if (!tabElement) return;
            document.querySelectorAll('.tab-content').forEach(item => item.style.display = 'none');
            tabElement.style.display = 'block';
            document.querySelectorAll('.nav-link').forEach(item => item.classList.remove('active'));
            const navLink = document.querySelector(`button[data-tab="${tab}"]`);
            if (navLink) navLink.classList.add('active');
        }

        function handleProfileUpdate(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            formData.append('action', 'update_profile');

            document.querySelectorAll('.error-message').forEach(el => {
                el.style.display = 'none';
                el.textContent = '';
            });
            const successMessage = document.getElementById('success-message-profile');
            if (successMessage) {
                successMessage.style.display = 'none';
                successMessage.textContent = '';
            }

            fetch('page/profile/update_profile.php', { // Thay đổi URL thành endpoint riêng
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! Status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(text => {
                    console.log('Raw response:', text);
                    const data = JSON.parse(text);
                    if (data.success) {
                        document.querySelector('#current-info p:nth-child(2) span').textContent = formData.get('name');
                        document.querySelector('#current-info p:nth-child(3) span').textContent = formData.get('phone');
                        if (successMessage) {
                            successMessage.style.display = 'block';
                            alert('Cập nhật thông tin thành công!');
                        }
                        setTimeout(() => showTab('current-info'), 1000);
                    } else {
                        const errorElement = document.getElementById('phone-error');
                        if (errorElement) {
                            errorElement.style.display = 'block';
                            errorElement.textContent = data.error || 'Lỗi không xác định!';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    const errorElement = document.getElementById('phone-error');
                    if (errorElement) {
                        errorElement.style.display = 'block';
                        errorElement.textContent = 'Lỗi: ' + error.message;
                    }
                });
        }

        function handlePasswordChange(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            formData.append('action', 'change_password');

            document.querySelectorAll('.error-message').forEach(el => {
                el.style.display = 'none';
                el.textContent = '';
            });

            fetch('page/profile/update_profile.php', { // Thay đổi URL thành endpoint riêng
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! Status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(text => {
                    console.log('Raw response:', text);
                    const data = JSON.parse(text);
                    if (data.success) {
                        form.reset();
                        showTab('current-info');
                    } else {
                        const errorField = data.error.includes('Mật khẩu cũ') ? 'old-password-error' :
                            data.error.includes('Mật khẩu mới') ? 'new-password-error' :
                                data.error.includes('khớp') ? 'confirm-password-error' : 'general-error-password';
                        const errorElement = document.getElementById(errorField);
                        if (errorElement) {
                            errorElement.style.display = 'block';
                            errorElement.textContent = data.error;
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    const errorElement = document.getElementById('general-error-password');
                    if (errorElement) {
                        errorElement.style.display = 'block';
                        errorElement.textContent = 'Lỗi: ' + error.message;
                    }
                });
        }
    </script>

    <div class="container-fluid bg-breadcrumb">
        <div class="container text-center py-5" style="max-width: 900px;">
            <h4 class="text-white display-4 mb-4 wow fadeInDown" data-wow-delay="0.1s">Quản lý tài khoản</h4>
        </div>
    </div>

    <div class="container account-container">
        <div class="row">
            <div class="col-md-4 account-sidebar">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <button class="nav-link active" data-tab="current-info" onclick="showTab('current-info')">📋
                            Thông tin tài khoản</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-tab="update-info" onclick="showTab('update-info')">✏️ Cập nhật
                            thông tin</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-tab="change-password" onclick="showTab('change-password')">🔒 Đổi
                            mật khẩu</button>
                    </li>
                </ul>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div id="current-info" class="tab-content" style="margin-left: 270px;">
                        <h3 class="mb-3">📋 Thông tin tài khoản</h3>
                        <div class="account-info">
                            <p><strong>Email: </strong> <span><?= htmlspecialchars($email) ?></span></p>
                            <p><strong>Tên của bạn:</strong> <span><?= htmlspecialchars($ten) ?></span></p>
                            <p><strong>Số điện thoại:</strong> <span><?= htmlspecialchars($sdt) ?></span></p>
                            <p><strong>Trạng thái tài khoản:</strong> <span style="color: green;">Hoạt động</span></p>
                        </div>
                    </div>

                    <div id="update-info" class="tab-content" style="display: none;">
                        <h3 class="mb-3">✏️ Cập nhật thông tin</h3>
                        <form method="POST" onsubmit="handleProfileUpdate(event)">
                            <div class="mb-4">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($email) ?>"
                                    name="email" disabled>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Tên của bạn</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($ten) ?>"
                                    name="name" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Số điện thoại</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($sdt) ?>"
                                    name="phone" required>
                                <span id="phone-error" class="error-message"></span>
                            </div>
                            <div class="mb-4">
                                <span id="general-error-profile" class="error-message"></span>
                                <span id="success-message-profile" class="success-message"></span>
                            </div>
                            <button type="submit" class="btn btn-primary btn-custom" name="btn-save-profile">💾 Lưu thay
                                đổi</button>
                        </form>
                    </div>

                    <div id="change-password" class="tab-content" style="display: none;">
                        <h3 class="mb-3">🔒 Đổi mật khẩu</h3>
                        <form method="POST" onsubmit="handlePasswordChange(event)">
                            <div class="mb-4">
                                <label class="form-label">Mật khẩu cũ</label>
                                <input type="password" class="form-control" name="old_password" required>
                                <span id="old-password-error" class="error-message"></span>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Mật khẩu mới</label>
                                <input type="password" class="form-control" name="new_password" required>
                                <span id="new-password-error" class="error-message"></span>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Xác nhận mật khẩu mới</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                                <span id="confirm-password-error" class="error-message"></span>
                            </div>
                            <div class="mb-4">
                                <span id="general-error-password" class="error-message"></span>
                            </div>
                            <button type="submit" class="btn btn-primary btn-custom" name="btn-change-password">🔒 Đổi
                                mật khẩu</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div style="margin-bottom: 150px;"></div>
    <?php include("../layout/footer.php");
    mysqli_close($conn); ?>
</body>

</html>