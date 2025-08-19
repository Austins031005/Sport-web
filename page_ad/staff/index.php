```php
<?php
session_start();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

if (!$conn) {
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
    exit();
}

$maNguoiDung = $_SESSION['login_ad'];

// Truy vấn quyền từ taikhoan.maRole
$queryRole = "
    SELECT r.quyen, r.roleName
    FROM nguoidung nd 
    JOIN taikhoan tk ON nd.maTK = tk.maTK 
    JOIN role r ON tk.maRole = r.maRole 
    WHERE nd.maNguoiDung = ?";
$stmt = mysqli_prepare($conn, $queryRole);
mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
mysqli_stmt_execute($stmt);
$resultRole = mysqli_stmt_get_result($stmt);
if (!$resultRole || mysqli_num_rows($resultRole) == 0) {
    die("Không tìm thấy thông tin vai trò của người dùng!");
}
$roleData = mysqli_fetch_assoc($resultRole);
$permissions = array_map('trim', explode(',', $roleData['quyen']));

// Debug: Kiểm tra quyền
error_log("Quyền của maNguoiDung $maNguoiDung: " . implode(', ', $permissions));

// Hàm kiểm tra quyền
function hasPermission($permission, $permissions)
{
    return in_array($permission, $permissions);
}

// Quyền cho trang "Quản Lý Nhân Viên"
$canView = hasPermission('Xem nhân viên', $permissions);
$canAdd = hasPermission('Thêm nhân viên', $permissions);
$canEdit = hasPermission('Chỉnh sửa nhân viên', $permissions);
$canDelete = hasPermission('Xóa nhân viên', $permissions);

if (!$canView) {
    die("<script>alert('Bạn không có quyền truy cập vào Quản Lý Nhân Viên!');window.location.href='index_ad.php';</script>");
}

// Truy vấn danh sách nhân viên
$query = "
    SELECT 
        nv.maNV, 
        nd.ten, 
        nd.sdt, 
        tk.email, 
        tk.password, 
        nv.ngayVaoLam,
        r.roleName
    FROM 
        nhanvien nv
    JOIN 
        nguoidung nd ON nv.maNguoiDung = nd.maNguoiDung
    JOIN 
        taikhoan tk ON nd.maTK = tk.maTK
    LEFT JOIN 
        role r ON tk.maRole = r.maRole
    WHERE 
        r.roleName != 'Khách hàng' OR tk.maRole IS NULL
";
$result = mysqli_query($conn, $query);
if (!$result) {
    error_log("Truy vấn nhân viên thất bại: " . mysqli_error($conn));
    die("Lỗi truy vấn nhân viên: " . mysqli_error($conn));
}

// Xử lý thêm nhân viên mới
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add'])) {
    if (!$canAdd) {
        echo "<script>alert('Bạn không có quyền thêm nhân viên!');</script>";
    } else {
        $ten = mysqli_real_escape_string($conn, $_POST['ten']);
        $sdt = mysqli_real_escape_string($conn, $_POST['sdt']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = mysqli_real_escape_string($conn, $_POST['password']);
        $ngayVaoLam = mysqli_real_escape_string($conn, $_POST['ngayVaoLam']);

        // Kiểm tra email trùng lặp
        $checkEmail = "SELECT COUNT(*) as count FROM taikhoan WHERE email = ?";
        $stmt_check = mysqli_prepare($conn, $checkEmail);
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        $email_count = mysqli_fetch_assoc($result_check)['count'];

        if ($email_count > 0) {
            echo "<script>alert('Email này đã tồn tại trong hệ thống!');</script>";
        }
        // Kiểm tra số điện thoại
        elseif (!preg_match('/^[0-9]{10,11}$/', $sdt)) {
            echo "<script>alert('Số điện thoại phải chứa 10-11 chữ số!');</script>";
        }
        // Kiểm tra định dạng email
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "<script>alert('Email không đúng định dạng!');</script>";
        }
        elseif (empty($ten) || empty($sdt) || empty($email) || empty($password) || empty($ngayVaoLam)) {
            echo "<script>alert('Vui lòng điền đầy đủ thông tin!');</script>";
        } else {
            $hashed_password = md5($password); // Mã hóa mật khẩu bằng MD5
            $query_tk = "INSERT INTO taikhoan (email, password) VALUES (?, ?)";
            $stmt_tk = mysqli_prepare($conn, $query_tk);
            mysqli_stmt_bind_param($stmt_tk, "ss", $email, $hashed_password);
            if (mysqli_stmt_execute($stmt_tk)) {
                $maTK = mysqli_insert_id($conn);
                $query_nd = "INSERT INTO nguoidung (ten, sdt, maTK) VALUES (?, ?, ?)";
                $stmt_nd = mysqli_prepare($conn, $query_nd);
                mysqli_stmt_bind_param($stmt_nd, "ssi", $ten, $sdt, $maTK);
                if (mysqli_stmt_execute($stmt_nd)) {
                    $maNguoiDung = mysqli_insert_id($conn);
                    $query_nv = "INSERT INTO nhanvien (ngayVaoLam, maNguoiDung) VALUES (?, ?)";
                    $stmt_nv = mysqli_prepare($conn, $query_nv);
                    mysqli_stmt_bind_param($stmt_nv, "si", $ngayVaoLam, $maNguoiDung);
                    if (mysqli_stmt_execute($stmt_nv)) {
                        echo "<script>alert('Thêm nhân viên thành công!'); window.location.href='index_ad.php?staff';</script>";
                    } else {
                        error_log("Thêm vào bảng nhanvien thất bại: " . mysqli_error($conn));
                        echo "<script>alert('Lỗi khi thêm vào bảng nhanvien: " . mysqli_error($conn) . "');</script>";
                    }
                } else {
                    error_log("Thêm vào bảng nguoidung thất bại: " . mysqli_error($conn));
                    echo "<script>alert('Lỗi khi thêm vào bảng nguoidung: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                error_log("Thêm vào bảng taikhoan thất bại: " . mysqli_error($conn));
                echo "<script>alert('Lỗi khi thêm vào bảng taikhoan: " . mysqli_error($conn) . "');</script>";
            }
        }
    }
}

// Xử lý cập nhật nhân viên
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    if (!$canEdit) {
        echo "<script>alert('Bạn không có quyền sửa nhân viên!');</script>";
    } else {
        $maNV = intval($_POST['maNV']);
        $ten = mysqli_real_escape_string($conn, $_POST['ten']);
        $sdt = mysqli_real_escape_string($conn, $_POST['sdt']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = mysqli_real_escape_string($conn, $_POST['password']);
        $ngayVaoLam = mysqli_real_escape_string($conn, $_POST['ngayVaoLam']);

        // Kiểm tra email trùng lặp (ngoại trừ nhân viên hiện tại)
        $checkEmail = "
            SELECT COUNT(*) as count 
            FROM taikhoan tk
            JOIN nguoidung nd ON tk.maTK = nd.maTK
            JOIN nhanvien nv ON nd.maNguoiDung = nv.maNguoiDung
            WHERE tk.email = ? AND nv.maNV != ?";
        $stmt_check = mysqli_prepare($conn, $checkEmail);
        mysqli_stmt_bind_param($stmt_check, "si", $email, $maNV);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        $email_count = mysqli_fetch_assoc($result_check)['count'];

        if ($email_count > 0) {
            echo "<script>alert('Email này đã tồn tại trong hệ thống!');</script>";
        }
        // Kiểm tra số điện thoại
        elseif (!preg_match('/^[0-9]{10,11}$/', $sdt)) {
            echo "<script>alert('Số điện thoại phải chứa 10-11 chữ số!');</script>";
        }
        // Kiểm tra định dạng email
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "<script>alert('Email không đúng định dạng!');</script>";
        }
        elseif (empty($ten) || empty($sdt) || empty($email) || empty($ngayVaoLam)) {
            echo "<script>alert('Vui lòng điền đầy đủ thông tin (trừ mật khẩu có thể để trống)!');</script>";
        } else {
            if (!empty($password)) {
                // Cập nhật với mật khẩu
                $hashed_password = md5($password);
                $query = "
                    UPDATE nhanvien nv
                    JOIN nguoidung nd ON nv.maNguoiDung = nd.maNguoiDung
                    JOIN taikhoan tk ON nd.maTK = tk.maTK
                    SET 
                        nd.ten = ?, 
                        nd.sdt = ?, 
                        tk.email = ?, 
                        tk.password = ?,
                        nv.ngayVaoLam = ?
                    WHERE nv.maNV = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "sssssi", $ten, $sdt, $email, $hashed_password, $ngayVaoLam, $maNV);
            } else {
                // Cập nhật không thay đổi mật khẩu
                $query = "
                    UPDATE nhanvien nv
                    JOIN nguoidung nd ON nv.maNguoiDung = nd.maNguoiDung
                    JOIN taikhoan tk ON nd.maTK = tk.maTK
                    SET 
                        nd.ten = ?, 
                        nd.sdt = ?, 
                        tk.email = ?,
                        nv.ngayVaoLam = ?
                    WHERE nv.maNV = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ssssi", $ten, $sdt, $email, $ngayVaoLam, $maNV);
            }
            
            if (mysqli_stmt_execute($stmt)) {
                echo "<script>alert('Cập nhật nhân viên thành công!'); window.location.href='index_ad.php?staff';</script>";
            } else {
                error_log("Cập nhật nhân viên thất bại: " . mysqli_error($conn));
                echo "<script>alert('Lỗi cập nhật nhân viên: " . mysqli_error($conn) . "');</script>";
            }
        }
    }
}

// Xử lý xóa nhân viên
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete'])) {
    if (!$canDelete) {
        echo "<script>alert('Bạn không có quyền xóa nhân viên!');</script>";
    } else {
        $maNV = intval($_POST['maNV']);
        
        // Lấy maNguoiDung và maTK
        $query = "
            SELECT nv.maNguoiDung, nd.maTK 
            FROM nhanvien nv
            JOIN nguoidung nd ON nv.maNguoiDung = nd.maNguoiDung
            WHERE nv.maNV = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $maNV);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            $maNguoiDung = $row['maNguoiDung'];
            $maTK = $row['maTK'];
            
            // Bắt đầu giao dịch
            mysqli_begin_transaction($conn);
            
            try {
                // Xóa từ nhanvien
                $query = "DELETE FROM nhanvien WHERE maNV = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $maNV);
                mysqli_stmt_execute($stmt);
                
                // Xóa từ nguoidung
                $query = "DELETE FROM nguoidung WHERE maNguoiDung = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
                mysqli_stmt_execute($stmt);
                
                // Xóa từ taikhoan
                $query = "DELETE FROM taikhoan WHERE maTK = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "i", $maTK);
                mysqli_stmt_execute($stmt);
                
                // Nếu tất cả thành công, xác nhận giao dịch
                mysqli_commit($conn);
                echo "<script>alert('Xóa nhân viên thành công!'); window.location.href='index_ad.php?staff';</script>";
            } catch (Exception $e) {
                // Nếu có lỗi, hủy giao dịch
                mysqli_rollback($conn);
                error_log("Xóa nhân viên thất bại: " . $e->getMessage());
                echo "<script>alert('Lỗi khi xóa nhân viên: " . $e->getMessage() . "');</script>";
            }
        } else {
            echo "<script>alert('Không tìm thấy thông tin nhân viên!');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Nhân Viên</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .modal-lg {
            max-width: 90%;
        }

        .btn-icon {
            font-size: 1rem;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
        }
    </style>
</head>

<body>
<!-- Nội dung chính -->
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-primary shadow-primary border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">QUẢN LÝ NHÂN VIÊN</h6>
                    </div>
                </div>
                <div class="card-body px-0">
                    <div class="table-responsive p-3" align="right">
                        <?php if ($canAdd): ?>
                            <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="fa fa-plus"></i> Thêm mới
                            </button>
                        <?php endif; ?>
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr class="text-center">
                                    <th>ID</th>
                                    <th>Họ Tên</th>
                                    <th>SĐT</th>
                                    <th>Email</th>
                                    <th>Vai Trò</th>
                                    <th>Ngày Vào Làm</th>
                                    <th>Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr class="text-center">
                                        <td><?= htmlspecialchars($row['maNV']) ?></td>
                                        <td><?= htmlspecialchars($row['ten']) ?></td>
                                        <td><?= htmlspecialchars($row['sdt']) ?></td>
                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                        <td><?= htmlspecialchars($row['roleName'] ?: 'Chưa có vai trò') ?></td>
                                        <td><?= htmlspecialchars($row['ngayVaoLam']) ?></td>
                                        <td>
                                            <?php if ($canEdit): ?>
                                                <button class="btn btn-warning edit-btn btn-icon" 
                                                    data-id="<?= $row['maNV'] ?>"
                                                    data-ten="<?= htmlspecialchars($row['ten']) ?>"
                                                    data-sdt="<?= htmlspecialchars($row['sdt']) ?>"
                                                    data-email="<?= htmlspecialchars($row['email']) ?>"
                                                    data-ngayvaolam="<?= htmlspecialchars($row['ngayVaoLam']) ?>">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="maNV" value="<?= $row['maNV'] ?>">
                                                    <button type="submit" name="delete" class="btn btn-danger btn-icon"
                                                        onclick="return confirm('Bạn có chắc chắn muốn xóa nhân viên này?');">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (!$canEdit && !$canDelete): ?>
                                                <span class="text-muted">Không có quyền thao tác</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal thêm nhân viên -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel">Thêm Nhân Viên</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" onsubmit="return validateForm(this);">
                <div class="modal-body">
                    <input type="text" name="ten" class="form-control mb-2" placeholder="Họ Tên" required>
                    <input type="tel" name="sdt" class="form-control mb-2" placeholder="SĐT" pattern="[0-9]{10,11}" title="Số điện thoại phải chứa 10-11 chữ số" required>
                    <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                    <input type="password" name="password" class="form-control mb-2" placeholder="Mật Khẩu" required>
                    <input type="date" name="ngayVaoLam" class="form-control mb-2" placeholder="Ngày Vào Làm" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add" class="btn btn-primary">Thêm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal sửa nhân viên -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Sửa Thông Tin Nhân Viên</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" onsubmit="return validateForm(this);">
                    <input type="hidden" id="maNV" name="maNV">
                    <div class="mb-3">
                        <label class="form-label">Họ Tên</label>
                        <input type="text" class="form-control" id="ten" name="ten" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SĐT</label>
                        <input type="tel" class="form-control" id="sdt" name="sdt" pattern="[0-9]{10,11}" title="Số điện thoại phải chứa 10-11 chữ số" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật Khẩu (để trống nếu không muốn thay đổi)</label>
                        <input type="password" class="form-control" id="password" name="password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ngày Vào Làm</label>
                        <input type="date" class="form-control" id="ngayVaoLam" name="ngayVaoLam" required>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="update" class="btn btn-primary">Lưu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    $(document).ready(function () {
        $(".edit-btn").click(function () {
            var data = $(this).data();
            $("#maNV").val(data.id);
            $("#ten").val(data.ten);
            $("#sdt").val(data.sdt);
            $("#email").val(data.email);
            $("#password").val(''); // Xóa trường mật khẩu
            $("#ngayVaoLam").val(data.ngayvaolam);
            $("#editModal").modal("show");
        });

        // Kiểm tra đầu vào cho số điện thoại
        $('input[name="sdt"]').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    // Hàm kiểm tra biểu mẫu
    function validateForm(form) {
        var sdt = form.querySelector('input[name="sdt"]').value;
        var email = form.querySelector('input[name="email"]').value;
        
        // Kiểm tra số điện thoại
        if (!/^[0-9]{10,11}$/.test(sdt)) {
            alert('Số điện thoại phải chứa 10-11 chữ số!');
            return false;
        }
        
        // Kiểm tra email
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert('Email không đúng định dạng!');
            return false;
        }
        
        return true;
    }
</script>
</body>

</html>
<?php mysqli_close($conn); ?>
```