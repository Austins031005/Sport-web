<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

// Kiểm tra kết nối
if (!$conn) {
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
    exit();
}

// Hàm kiểm tra quyền
function hasPermission($perm, $permissions)
{
    return in_array(trim($perm), array_map('trim', $permissions));
}

// Lấy quyền của người dùng hiện tại
$maNguoiDung = $_SESSION['login_ad'];
$queryRole = "
    SELECT r.quyen
    FROM nguoidung nd
    JOIN taikhoan tk ON nd.maTK = tk.maTK
    JOIN role r ON tk.maRole = r.maRole
    WHERE nd.maNguoiDung = ?";
$stmt = mysqli_prepare($conn, $queryRole);
mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
mysqli_stmt_execute($stmt);
$resultRole = mysqli_stmt_get_result($stmt);
$roleData = mysqli_fetch_assoc($resultRole);
$permissions = $roleData ? explode(",", $roleData['quyen']) : [];

// Kiểm tra quyền "Xem vai trò"
if (!hasPermission('Xem vai trò', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào trang quản lý vai trò!'); window.location.href='index_ad.php';</script>");
}

// Danh sách quyền theo danh mục
$permissionCategories = [
    'Vai trò' => ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa', 'Gán', 'Thu hồi'],
    'Hóa đơn' => ['Xem'],
    'Chính sách' => ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa'],
    'Khuyến mãi' => ['Xem', 'Thêm', 'Chỉnh sửa'],
    'Báo cáo đơn đặt' => ['Xem'],
    'Báo cáo doanh thu' => ['Xem'],
    'Báo cáo cuối ngày' => ['Xem'],
    'Nhân viên' => ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa'],
    'Chat' => ['Xem'],
    'Khách hàng' => ['Xem'],
    'Lịch đặt sân' => ['Xem'],
    'Báo cáo tổng quan' => ['Xem'],
    'Sân' => ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa'],
];

// Truy vấn danh sách vai trò
$query = "SELECT maRole, roleName, quyen FROM role WHERE roleName != 'Khách hàng'";
$result = mysqli_query($conn, $query);

// Truy vấn danh sách người dùng không phải Khách Hàng hoặc maRole IS NULL (cho gán vai trò)
$usersQuery = "
    SELECT DISTINCT nd.maNguoiDung, nd.ten 
    FROM nguoidung nd
    JOIN taikhoan tk ON nd.maTK = tk.maTK
    LEFT JOIN role r ON tk.maRole = r.maRole
    WHERE r.roleName != 'Khách hàng' OR tk.maRole IS NULL";
$usersResult = mysqli_query($conn, $usersQuery);

// Truy vấn danh sách người dùng có vai trò không phải Khách Hàng (cho thu hồi vai trò)
$revokeUsersQuery = "
    SELECT DISTINCT nd.maNguoiDung, nd.ten 
    FROM nguoidung nd
    JOIN taikhoan tk ON nd.maTK = tk.maTK
    JOIN role r ON tk.maRole = r.maRole
    WHERE r.roleName != 'Khách hàng' AND tk.maRole IS NOT NULL";
$revokeUsersResult = mysqli_query($conn, $revokeUsersQuery);

// Truy vấn danh sách người dùng được gán cho từng vai trò
$roleUsers = [];
if (mysqli_num_rows($result) > 0) {
    mysqli_data_seek($result, 0);
    while ($row = mysqli_fetch_assoc($result)) {
        $maRole = $row['maRole'];
        $userQuery = "
            SELECT nd.maNguoiDung, nd.ten 
            FROM nguoidung nd
            JOIN taikhoan tk ON nd.maTK = tk.maTK
            WHERE tk.maRole = ?";
        $stmt = mysqli_prepare($conn, $userQuery);
        mysqli_stmt_bind_param($stmt, "i", $maRole);
        mysqli_stmt_execute($stmt);
        $userResult = mysqli_stmt_get_result($stmt);
        $users = [];
        while ($user = mysqli_fetch_assoc($userResult)) {
            $users[] = htmlspecialchars($user['ten']);
        }
        $roleUsers[$maRole] = $users;
    }
    mysqli_data_seek($result, 0);
}

// Xử lý thêm vai trò
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add'])) {
    if (!hasPermission('Thêm vai trò', $permissions)) {
        echo "<script>alert('Bạn không có quyền thêm vai trò!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $roleName = mysqli_real_escape_string($conn, $_POST['roleName']);
    $permissions = isset($_POST['permissions']) ? implode(',', $_POST['permissions']) : '';
    if (empty($roleName)) {
        echo "<script>alert('Tên vai trò không được để trống!');</script>";
    } else {
        $query = "INSERT INTO role (roleName, quyen) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $roleName, $permissions);
        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('Thêm vai trò thành công!'); window.location.href='index_ad.php?role';</script>";
        } else {
            echo "<script>alert('Lỗi thêm vai trò: " . mysqli_error($conn) . "');</script>";
        }
    }
}

// Xử lý cập nhật vai trò
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    if (!hasPermission('Chỉnh sửa vai trò', $permissions)) {
        echo "<script>alert('Bạn không có quyền chỉnh sửa vai trò!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $maRole = intval($_POST['maRole']);
    $roleName = mysqli_real_escape_string($conn, $_POST['roleName']);
    $permissions = isset($_POST['permissions']) ? implode(',', $_POST['permissions']) : '';
    if (empty($roleName)) {
        echo "<script>alert('Tên vai trò không được để trống!');</script>";
    } else {
        $query = "UPDATE role SET roleName = ?, quyen = ? WHERE maRole = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssi", $roleName, $permissions, $maRole);
        if (mysqli_stmt_execute($stmt)) {
            if (isset($_SESSION['maRole']) && $_SESSION['maRole'] == $maRole) {
                $_SESSION['quyen'] = $permissions;
            }
            echo "<script>alert('Cập nhật vai trò thành công!'); window.location.href='index_ad.php?role';</script>";
        } else {
            echo "<script>alert('Lỗi cập nhật vai trò: " . mysqli_error($conn) . "');</script>";
        }
    }
}

// Xử lý xóa vai trò
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete'])) {
    if (!hasPermission('Xóa vai trò', $permissions)) {
        echo "<script>alert('Bạn không có quyền xóa vai trò!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $maRole = intval($_POST['maRole']);
    $query = "DELETE FROM role WHERE maRole = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $maRole);
    if (mysqli_stmt_execute($stmt)) {
        $updateQuery = "UPDATE taikhoan SET maRole = NULL WHERE maRole = ?";
        $updateStmt = mysqli_prepare($conn, $updateQuery);
        mysqli_stmt_bind_param($updateStmt, "i", $maRole);
        mysqli_stmt_execute($updateStmt);
        echo "<script>alert('Xóa vai trò thành công!'); window.location.href='index_ad.php?role';</script>";
    } else {
        echo "<script>alert('Lỗi xóa vai trò: " . mysqli_error($conn) . "');</script>";
    }
}

// Xử lý gán vai trò cho người dùng
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign'])) {
    // Kiểm tra quyền "Gán vai trò"
    if (!hasPermission('Gán vai trò', $permissions)) {
        echo "<script>alert('Bạn không có quyền gán vai trò!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $maRole = intval($_POST['maRole']);
    $maNguoiDung = intval($_POST['maNguoiDung']);
    $checkQuery = "
        SELECT tk.maRole, r.roleName 
        FROM taikhoan tk
        JOIN nguoidung nd ON tk.maTK = nd.maTK
        LEFT JOIN role r ON tk.maRole = r.maRole
        WHERE nd.maNguoiDung = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
    mysqli_stmt_execute($stmt);
    $checkResult = mysqli_stmt_get_result($stmt);
    if ($checkRow = mysqli_fetch_assoc($checkResult)) {
        if ($checkRow['maRole'] != NULL && $checkRow['maRole'] == $maRole) {
            echo "<script>alert('Người dùng đã được gán vai trò: " . htmlspecialchars($checkRow['roleName']) . "!'); window.location.href='index_ad.php?role';</script>";
            exit();
        } elseif ($checkRow['maRole'] != NULL) {
            echo "<script>alert('Người dùng đã có vai trò: " . htmlspecialchars($checkRow['roleName']) . ". Vui lòng thu hồi vai trò trước khi gán mới!'); window.location.href='index_ad.php?role';</script>";
            exit();
        }
    }
    $query = "UPDATE taikhoan SET maRole = ? WHERE maTK = (SELECT maTK FROM nguoidung WHERE maNguoiDung = ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $maRole, $maNguoiDung);
    if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Gán vai trò thành công!'); window.location.href='index_ad.php?role';</script>";
    } else {
        echo "<script>alert('Lỗi gán vai trò: Không tìm thấy tài khoản hoặc vai trò không hợp lệ!');</script>";
    }
}

// Xử lý thu hồi vai trò của người dùng
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['revoke'])) {
    // Kiểm tra quyền "Thu hồi vai trò"
    if (!hasPermission('Thu hồi vai trò', $permissions)) {
        echo "<script>alert('Bạn không có quyền thu hồi vai trò!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $maNguoiDung = intval($_POST['maNguoiDung']);
    $maRole = intval($_POST['maRole']);
    $checkQuery = "
        SELECT tk.maRole, r.roleName 
        FROM taikhoan tk
        JOIN nguoidung nd ON tk.maTK = nd.maTK
        LEFT JOIN role r ON tk.maRole = r.maRole
        WHERE nd.maNguoiDung = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
    mysqli_stmt_execute($stmt);
    $checkResult = mysqli_stmt_get_result($stmt);
    if ($checkRow = mysqli_fetch_assoc($checkResult)) {
        if ($checkRow['maRole'] == NULL) {
            echo "<script>alert('Người dùng chưa có vai trò để thu hồi!'); window.location.href='index_ad.php?role';</script>";
            exit();
        } elseif ($checkRow['maRole'] != $maRole) {
            echo "<script>alert('Người dùng không có vai trò này để thu hồi!'); window.location.href='index_ad.php?role';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Không tìm thấy người dùng!'); window.location.href='index_ad.php?role';</script>";
        exit();
    }
    $query = "UPDATE taikhoan SET maRole = NULL WHERE maTK = (SELECT maTK FROM nguoidung WHERE maNguoiDung = ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
    if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($conn) > 0) {
        echo "<script>alert('Thu hồi vai trò thành công!'); window.location.href='index_ad.php?role';</script>";
    } else {
        echo "<script>alert('Lỗi thu hồi vai trò: Không tìm thấy tài khoản!');</script>";
    }
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
    .permissions-table td:not(:first-child) {
        text-align: right;
        vertical-align: middle;
    }

    .permissions-table .form-check {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin: 0;
    }
</style>
<!-- Nội dung chính -->
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-primary shadow-primary border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">QUẢN LÝ VAI TRÒ</h6>
                    </div>
                </div>
                <div class="card-body px-0">
                    <div class="table-responsive p-3" align="right">
                        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="fa fa-plus"></i> Thêm mới
                        </button>
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr class="text-center">
                                    <th>ID</th>
                                    <th>Tên Vai Trò</th>
                                    <th>Người Dùng</th>
                                    <th>Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $maRole = $row['maRole'];
                                        $users = isset($roleUsers[$maRole]) ? $roleUsers[$maRole] : [];
                                        echo "<tr class='text-center'>
                                                    <td>" . htmlspecialchars($row['maRole']) . "</td>
                                                    <td>" . htmlspecialchars($row['roleName']) . "</td>
                                                    <td>
                                                        <div class='user-list'>";
                                        if (!empty($users)) {
                                            foreach ($users as $user) {
                                                echo "<div>" . $user . "</div>";
                                            }
                                        } else {
                                            echo "<div class='no-users'>Chưa có người dùng</div>";
                                        }
                                        echo "      </div>
                                                    </td>
                                                    <td>
                                                        <button class='btn btn-warning btn-icon edit-btn me-2' 
                                                                data-id='" . $row['maRole'] . "' 
                                                                data-rolename='" . htmlspecialchars($row['roleName']) . "' 
                                                                data-permissions='" . htmlspecialchars($row['quyen']) . "'>
                                                            <i class='fa fa-edit'></i>
                                                        </button>
                                                        <button class='btn btn-info btn-icon assign-btn me-2' 
                                                                data-id='" . $row['maRole'] . "'>
                                                            <i class='fa fa-user-plus'></i>
                                                        </button>
                                                        <button class='btn btn-secondary btn-icon revoke-btn me-2' 
                                                                data-id='" . $row['maRole'] . "'>
                                                            <i class='fa fa-user-minus'></i>
                                                        </button>
                                                        <form method='POST' style='display:inline;'>
                                                            <input type='hidden' name='maRole' value='" . $row['maRole'] . "'>
                                                            <button type='submit' name='delete' class='btn btn-danger btn-icon' 
                                                                    onclick='return confirm(\"Bạn có chắc chắn muốn xóa vai trò này?\");'>
                                                                <i class='fa fa-trash'></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                  </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-muted'>Không có vai trò nào.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal thêm vai trò -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel"><i class="fas fa-plus me-2"></i> Thêm Vai Trò</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tên Vai Trò</label>
                            <input type="text" name="roleName" class="form-control" placeholder="Nhập tên vai trò"
                                required>
                        </div>
                    </div>
                    <label class="form-label fw-bold">Phân Quyền</label>
                    <div class="permissions-table">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 30%;text-align: start;">Phân quyền</th>
                                    <th style="width: 10%; text-align: end;">Xem</th>
                                    <th style="width: 10%; text-align: end;">Thêm</th>
                                    <th style="width: 10%; text-align: end;">Chỉnh sửa</th>
                                    <th style="width: 10%; text-align: end;">Xóa</th>
                                    <th style="width: 10%; text-align: end;">Gán</th>
                                    <th style="width: 10%; text-align: end;">Thu hồi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($permissionCategories as $category => $actions): ?>
                                    <tr>
                                        <td>
                                            <div class="check-all-label">
                                                <input type="checkbox" class="check-all-checkbox" 
                                                    data-category="<?= strtolower(str_replace(' ', '-', $category)) ?>">
                                                <span><?= htmlspecialchars($category) ?></span>
                                            </div>
                                        </td>
                                        <?php
                                        $actionTypes = ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa', 'Gán', 'Thu hồi'];
                                        foreach ($actionTypes as $actionType) {
                                            $permissionValue = "$actionType " . strtolower(str_replace(['Danh mục ', '[cửa hàng]', '(Biên thể)'], '', $category));
                                            $hasAction = in_array($actionType, $actions);
                                            echo "<td>";
                                            if ($hasAction) {
                                                echo "<div class='form-check'>
                                                            <input class='form-check-input permission-checkbox' style='border: 1px solid black;' type='checkbox' name='permissions[]' value='$permissionValue' data-category='" . strtolower(str_replace(' ', '-', $category)) . "'>
                                                          </div>";
                                            }
                                            echo "</td>";
                                        }
                                        ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="add" class="btn btn-primary">Thêm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal sửa vai trò -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel"><i class="fas fa-edit me-2"></i> Sửa Vai Trò</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="maRole" name="maRole">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tên Vai Trò</label>
                            <input type="text" class="form-control" id="roleName" name="roleName" required>
                        </div>
                    </div>
                    <label class="form-label fw-bold">Phân Quyền</label>
                    <div class="permissions-table">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 30%;text-align: start;">Phân quyền</th>
                                    <th style="width: 10%; text-align: end;">Xem</th>
                                    <th style="width: 10%; text-align: end;">Thêm</th>
                                    <th style="width: 10%; text-align: end;">Chỉnh sửa</th>
                                    <th style="width: 10%; text-align: end;">Xóa</th>
                                    <th style="width: 10%; text-align: end;">Gán</th>
                                    <th style="width: 10%; text-align: end;">Thu hồi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($permissionCategories as $category => $actions): ?>
                                    <tr>
                                        <td>
                                            <div class="check-all-label">
                                                <input type="checkbox" class="check-all-checkbox"
                                                    data-category="<?= strtolower(str_replace(' ', '-', $category)) ?>">
                                                <span><?= htmlspecialchars($category) ?></span>
                                            </div>
                                        </td>
                                        <?php
                                        $actionTypes = ['Xem', 'Thêm', 'Chỉnh sửa', 'Xóa', 'Gán', 'Thu hồi'];
                                        foreach ($actionTypes as $actionType) {
                                            $permissionValue = "$actionType " . strtolower(str_replace(['Danh mục ', '[cửa hàng]', '(Biên thể)'], '', $category));
                                            $hasAction = in_array($actionType, $actions);
                                            echo "<td>";
                                            if ($hasAction) {
                                                echo "<div class='form-check'>
                                                            <input class='form-check-input permission-checkbox' style='border: 1px solid black;' type='checkbox' name='permissions[]' value='$permissionValue' data-category='" . strtolower(str_replace(' ', '-', $category)) . "'>
                                                          </div>";
                                            }
                                            echo "</td>";
                                        }
                                        ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" name="update" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal gán vai trò -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-labelledby="assignModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignModalLabel">
                    <i class="fas fa-user-plus me-2"></i> Gán Vai Trò
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="assignMaRole" name="maRole">
                    <div class="mb-3">
                        <label for="maNguoiDung" class="form-label">Chọn Người Dùng</label>
                        <select name="maNguoiDung" id="maNguoiDung" class="form-select" required>
                            <option value="">-- Chọn người dùng --</option>
                            <?php
                            mysqli_data_seek($usersResult, 0);
                            while ($user = mysqli_fetch_assoc($usersResult)): ?>
                                <option value="<?= $user['maNguoiDung'] ?>"><?= htmlspecialchars($user['ten']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="assign" class="btn btn-primary">
                        <i class="fas fa-check me-2"></i> Gán Vai Trò
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal thu hồi vai trò -->
<div class="modal fade" id="revokeModal" tabindex="-1" aria-labelledby="revokeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="revokeModalLabel">
                    <i class="fas fa-user-minus me-2"></i> Thu Hồi Vai Trò
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="revokeMaRole" name="maRole">
                    <div class="mb-3">
                        <label for="maNguoiDung" class="form-label">Chọn Người Dùng</label>
                        <select name="maNguoiDung" id="maNguoiDung" class="form-select" required>
                            <option value="">-- Chọn người dùng --</option>
                            <?php
                            mysqli_data_seek($revokeUsersResult, 0);
                            while ($user = mysqli_fetch_assoc($revokeUsersResult)): ?>
                                <option value="<?= $user['maNguoiDung'] ?>"><?= htmlspecialchars($user['ten']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="revoke" class="btn btn-primary">
                        <i class="fas fa-check me-2"></i> Thu Hồi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    $(document).ready(function () {
        // Sửa vai trò
        $(".edit-btn").click(function () {
            var data = $(this).data();
            $("#maRole").val(data.id);
            $("#roleName").val(data.rolename);
            $(".permission-checkbox").prop("checked", false);
            var permissions = data.permissions.split(",");
            permissions.forEach(function (perm) {
                $(".permission-checkbox[value='" + perm.trim() + "']").prop("checked", true);
            });
            $('.check-all-checkbox').each(function () {
                var category = $(this).data('category');
                var allChecked = true;
                $("input[data-category='" + category + "']").each(function () {
                    if (!$(this).prop("checked")) {
                        allChecked = false;
                    }
                });
                $(this).prop("checked", allChecked);
            });
            $("#editModal").modal("show");
        });

        // Gán vai trò
        $(".assign-btn").click(function () {
            var maRole = $(this).data('id');
            $("#assignMaRole").val(maRole);
            $("#assignModal").modal("show");
        });

        // Thu hồi vai trò
        $(".revoke-btn").click(function () {
            var maRole = $(this).data('id');
            $("#revokeMaRole").val(maRole);
            $("#revokeModal").modal("show");
        });

        // Xử lý "Check all" cho từng danh mục
        $('.check-all-checkbox').on('change', function () {
            var category = $(this).data('category');
            var isChecked = $(this).prop('checked');
            $("input[data-category='" + category + "']").prop('checked', isChecked);
        });

        // Cập nhật "Check all" khi thay đổi checkbox con
        $('.permission-checkbox').on('change', function () {
            var category = $(this).data('category');
            var allChecked = true;
            $("input[data-category='" + category + "']").each(function () {
                if (!$(this).prop("checked")) {
                    allChecked = false;
                }
            });
            $(this).closest('tr').find('.check-all-checkbox').prop("checked", allChecked);
        });
    });
</script>
</body>

</html>
<?php mysqli_close($conn); ?>