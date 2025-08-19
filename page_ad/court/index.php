<?php
session_start();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Kết nối CSDL
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    die("<div class='message error'>Kết nối CSDL thất bại: " . mysqli_connect_error() . "</div>");
}
mysqli_set_charset($conn, "utf8");

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
    exit();
}

// Tạo CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Lấy quyền của người dùng
$maNguoiDung = $_SESSION['login_ad'];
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
    die("<script>alert('Không tìm thấy thông tin vai trò!');window.location.href='index_ad.php';</script>");
}
$roleData = mysqli_fetch_assoc($resultRole);
$permissions = array_map('trim', explode(',', $roleData['quyen']));
error_log("Permissions for maNguoiDung $maNguoiDung: " . implode(', ', $permissions));

// Hàm kiểm tra quyền
function hasPermission($permission, $permissions) {
    return in_array($permission, $permissions);
}

// Quyền cho trang "Quản Lý Sân"
$canView = hasPermission('Xem sân', $permissions);
$canAdd = hasPermission('Thêm sân', $permissions);
$canEdit = hasPermission('Chỉnh sửa sân', $permissions);
$canDelete = hasPermission('Xóa sân', $permissions);

if (!$canView) {
    die("<script>alert('Bạn không có quyền truy cập vào Quản Lý Sân!');window.location.href='index_ad.php';</script>");
}

// Hàm format tiền VND
function formatVND($number) {
    return number_format($number, 0, ',', '.') . ' VND';
}

// Xử lý xóa sân
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete']) && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    if (!$canDelete) {
        echo "<div class='message error'>Bạn không có quyền xóa sân!</div>";
    } else {
        $maSan = intval($_POST['maSan']);
        mysqli_begin_transaction($conn);
        try {
            // Xóa từ bảng giasan
            $sqlDeleteGiaSan = "DELETE FROM giasan WHERE maSan = ?";
            $stmt = mysqli_prepare($conn, $sqlDeleteGiaSan);
            mysqli_stmt_bind_param($stmt, "i", $maSan);
            mysqli_stmt_execute($stmt);

            // Xóa từ bảng san
            $sqlDeleteSan = "DELETE FROM san WHERE maSan = ?";
            $stmt = mysqli_prepare($conn, $sqlDeleteSan);
            mysqli_stmt_bind_param($stmt, "i", $maSan);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);
            echo "<script>alert('Xóa sân thành công!'); window.location.href='index_ad.php?court';</script>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            error_log("Delete court failed: " . $e->getMessage());
            echo "<div class='message error'>Lỗi khi xóa sân: " . $e->getMessage() . "</div>";
        }
    }
}

// Lấy danh sách sân
$perPage = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sql = "
    SELECT s.maSan, s.tenSan, s.gioMoCua, s.gioDongCua, 
           GROUP_CONCAT(TIME_FORMAT(g.khungGioStart, '%H:%i'), ' - ', TIME_FORMAT(g.khungGioEnd, '%H:%i') SEPARATOR '|') as khungGio,
           GROUP_CONCAT(g.giaKhoangCach SEPARATOR '|') as gia
    FROM san s
    LEFT JOIN giasan g ON s.maSan = g.maSan
    WHERE s.tenSan LIKE ?
    GROUP BY s.maSan
    LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$searchParam = "%$search%";
mysqli_stmt_bind_param($stmt, "sii", $searchParam, $perPage, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Đếm tổng số sân để phân trang
$sqlCount = "SELECT COUNT(*) as total FROM san WHERE tenSan LIKE ?";
$stmtCount = mysqli_prepare($conn, $sqlCount);
mysqli_stmt_bind_param($stmtCount, "s", $searchParam);
mysqli_stmt_execute($stmtCount);
$totalCourts = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = ceil($totalCourts / $perPage);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh Sách Sân</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fa;
            font-family: 'Inter', sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: linear-gradient(90deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: white;
        }

        .add-btn {
            background-color: #22c55e;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-weight: 500;
            transition: background-color 0.3s ease;
            text-decoration: none;
        }

        .add-btn:hover {
            background-color: #16a34a;
        }

        main {
            flex: 1;
            padding: 2rem;
            box-sizing: border-box;
        }

        .card {
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .card h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        th,
        td {
            padding: 0.75rem;
            text-align: left;
        }

        th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
            white-space: nowrap;
        }

        td {
            color: #374151;
            border-bottom: 1px solid #e5e7eb;
        }

        .time-list,
        .price-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .time-list li,
        .price-list li {
            padding: 0.25rem 0;
            color: #374151;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .edit-btn {
            background-color: #3b82f6;
            color: white;
            margin-right: 0.5rem;
        }

        .edit-btn:hover {
            background-color: #2563eb;
        }

        .delete-btn {
            background-color: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background-color: #dc2626;
        }

        .message {
            padding: 0.75rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
            text-align: center;
            font-weight: 500;
        }

        .success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .error {
            background-color: #fee2e2;
            color: #991b1b;
        }

        img {
            position: relative;
            left: 50px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 1rem;
        }

        .pagination a {
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.375rem;
            text-decoration: none;
            color: #374151;
        }

        .pagination a.active {
            background-color: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .pagination a:hover {
            background-color: #f3f4f6;
        }
    </style>
</head>
<body>
    <header>
        <h1>Quản Lý Sân • Danh Sách Sân</h1>
        <div class="flex justify-end">
            <?php if ($canAdd): ?>
                <a href="index_ad.php?setting_court" class="add-btn">Thêm Sân Mới</a>
            <?php endif; ?>
        </div>
    </header>
    <main>
        <div class="card">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Tên Sân</th>
                            <th>Giờ Mở Cửa</th>
                            <th>Giờ Đóng Cửa</th>
                            <th>Khung Giờ</th>
                            <th>Giá Tiền</th>
                            <th>Hành Động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                            // Xử lý khung giờ
                            $khungGio = $row['khungGio'] ? explode('|', $row['khungGio']) : [];
                            $khungGioHtml = '<ul class="time-list">';
                            foreach ($khungGio as $time) {
                                $khungGioHtml .= '<li>' . htmlspecialchars($time) . '</li>';
                            }
                            $khungGioHtml .= '</ul>';
                            if (empty($khungGio)) {
                                $khungGioHtml = 'Chưa có khung giờ';
                            }

                            // Xử lý giá tiền
                            $gia = $row['gia'] ? explode('|', $row['gia']) : [];
                            $giaHtml = '<ul class="price-list">';
                            foreach ($gia as $price) {
                                $giaHtml .= '<li>' . formatVND($price) . '</li>';
                            }
                            $giaHtml .= '</ul>';
                            if (empty($gia)) {
                                $giaHtml = 'Chưa có giá';
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['tenSan']); ?></td>
                                <td><?php echo substr($row['gioMoCua'], 0, 5); ?></td>
                                <td><?php echo substr($row['gioDongCua'], 0, 5); ?></td>
                                <td><?php echo $khungGioHtml; ?></td>
                                <td><?php echo $giaHtml; ?></td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <a href="index_ad.php?edit_court&id=<?php echo $row['maSan']; ?>" class="action-btn edit-btn">Sửa</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="maSan" value="<?php echo $row['maSan']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <button type="submit" name="delete" class="action-btn delete-btn" onclick="return confirm('Bạn có chắc muốn xóa sân này?');">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$canEdit && !$canDelete): ?>
                                        <span class="text-gray-500">Không có quyền thao tác</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <!-- Phân trang -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="index_ad.php?court&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="message error">Chưa có sân nào trong hệ thống.</div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
<?php mysqli_close($conn); ?>