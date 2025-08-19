<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!$conn) {
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: index_ad.php?login");
    exit();
}

$maNguoiDung = $_SESSION['login_ad'];

// Truy vấn quyền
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

// Hàm kiểm tra quyền
function hasPermission($permission, $permissions)
{
    return in_array($permission, $permissions);
}

// Quyền cho trang "Quản lý đơn ONLINE"
if (!hasPermission('Xem hóa đơn', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào Quản lý đơn ONLINE!');window.location.href='index_ad.php?pos';</script>");
}

// Xử lý cập nhật trạng thái từ form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_maDon']) && isset($_POST['new_status'])) {
    $maDon = mysqli_real_escape_string($conn, $_POST['update_maDon']);
    $newStatus = mysqli_real_escape_string($conn, $_POST['new_status']);

    $orderQuery = "SELECT tinhTrang, hinhAnh FROM dondatsan WHERE maDon = ?";
    $stmt = mysqli_prepare($conn, $orderQuery);
    mysqli_stmt_bind_param($stmt, "s", $maDon);
    mysqli_stmt_execute($stmt);
    $orderResult = mysqli_stmt_get_result($stmt);
    $orderData = mysqli_fetch_assoc($orderResult);

    if ($orderData) {
        $currentStatus = $orderData['tinhTrang'];
        
        // Chỉ cập nhật khi không phải trạng thái "Hoàn thành" hoặc "Hủy đơn"
        if ($currentStatus !== 'Hoàn thành' && $currentStatus !== 'Hủy đơn') {
            if ($currentStatus === 'Chờ xác nhận') {
                if ($newStatus === 'Hủy đơn') {
                    mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = 'Hủy đơn' WHERE maDon = '$maDon'");
                } elseif ($newStatus === 'Đã thanh toán' && !empty($orderData['hinhAnh'])) {
                    mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = 'Đã thanh toán' WHERE maDon = '$maDon'");
                }
            } elseif ($currentStatus === 'Đã thanh toán') {
                if ($newStatus === 'Hoàn thành' || $newStatus === 'Hủy đơn') {
                    mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = '$newStatus' WHERE maDon = '$maDon'");
                }
            }
        }
    }
}

// Initialize filter and pagination parameters
$search_id = isset($_GET['search_id']) ? mysqli_real_escape_string($conn, $_GET['search_id']) : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Orders per page
$offset = ($page - 1) * $limit;

// Build query with filters
$query = "
    SELECT DISTINCT 
        d.maDon, 
        d.ngayDat, 
        d.ngayChoi, 
        d.tongTien, 
        d.tinhTrang, 
        d.phuongThucThanhToan, 
        d.tongThanhToan,
        d.hinhAnh,
        GROUP_CONCAT(DISTINCT s.tenSan SEPARATOR ', ') AS tenSan,
        GROUP_CONCAT(c.gioChoi SEPARATOR ', ') AS gioChoi,
        k.tenKM,
        k.giaGiam,
        nd.ten AS tenKH,
        nd.sdt AS sdtKH,
        kh.maKH AS maKH
    FROM 
        dondatsan d
    JOIN 
        chitiethoadon c ON d.maDon = c.maDon
    JOIN 
        san s ON c.maSan = s.maSan
    LEFT JOIN 
        khuyenmai k ON d.maKM = k.maKM
    JOIN 
        khachhang kh ON d.maKH = kh.maKH
    JOIN 
        nguoidung nd ON kh.maNguoiDung = nd.maNguoiDung
    WHERE 
        d.loaiDon = 'ONL'";
$params = [];
$types = '';

if ($search_id) {
    $query .= " AND d.maDon = ?";
    $params[] = $search_id;
    $types .= 's';
}

if ($filter_date) {
    $query .= " AND DATE(d.ngayDat) = ?";
    $params[] = $filter_date;
    $types .= 's';
}

if ($filter_status && in_array($filter_status, ['Chờ xác nhận', 'Đã thanh toán', 'Hoàn thành', 'Hủy đơn'])) {
    $query .= " AND d.tinhTrang = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$query .= " GROUP BY d.maDon ORDER BY d.ngayDat DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Prepare and execute query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get total orders for pagination
$count_query = "
    SELECT COUNT(DISTINCT d.maDon) as total 
    FROM dondatsan d
    JOIN chitiethoadon c ON d.maDon = c.maDon
    JOIN san s ON c.maSan = s.maSan
    LEFT JOIN khuyenmai k ON d.maKM = k.maKM
    JOIN khachhang kh ON d.maKH = kh.maKH
    JOIN nguoidung nd ON kh.maNguoiDung = nd.maNguoiDung
    WHERE d.loaiDon = 'ONL'";
$count_params = [];
$count_types = '';

if ($search_id) {
    $count_query .= " AND d.maDon = ?";
    $count_params[] = $search_id;
    $count_types .= 's';
}

if ($filter_date) {
    $count_query .= " AND DATE(d.ngayDat) = ?";
    $count_params[] = $filter_date;
    $count_types .= 's';
}

if ($filter_status && in_array($filter_status, ['Chờ xác nhận', 'Đã thanh toán', 'Hoàn thành', 'Hủy đơn'])) {
    $count_query .= " AND d.tinhTrang = ?";
    $count_params[] = $filter_status;
    $count_types .= 's';
}

$count_stmt = $conn->prepare($count_query);
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$total_orders = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_orders / $limit);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Đơn ONLINE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f0f4f8, #d9e2ec);
            font-family: 'Inter', sans-serif;
            color: #1a202c;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            position: fixed;
            background: linear-gradient(180deg, #1e90ff, #003087);
            color: white;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .sidebar .nav-link {
            color: #d1d4d6;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            transform: translateX(5px);
        }

        .main-content {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .order-table {
            background: #fff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }

        .order-table:hover {
            transform: translateY(-5px);
        }

        .filter-section {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            background: #f7fafc;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .filter-section .form-control,
        .filter-section .form-select {
            border-radius: 8px;
            border: 1px solid #cbd5e0;
            transition: all 0.3s ease;
        }

        .filter-section .form-control:focus,
        .filter-section .form-select:focus {
            border-color: #3182ce;
            box-shadow: 0 0 0 3px rgba(49, 130, 206, 0.1);
        }

        .btn-filter {
            background: linear-gradient(145deg, #3182ce, #2b6cb0);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-filter:hover {
            background: linear-gradient(145deg, #2b6cb0, #3182ce);
            transform: translateY(-2px);
        }

        .btn-success,
        .btn-danger {
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .btn-success {
            background: #38b2ac;
            color: white;
        }

        .btn-success:hover {
            background: #319795;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: #e53e3e;
            color: white;
        }

        .btn-danger:hover {
            background: #c53030;
            transform: translateY(-1px);
        }

        .table {
            border-collapse: separate;
            border-spacing: 0 10px;
        }

        .table th,
        .table td {
            padding: 15px;
            vertical-align: middle;
            border: none;
        }

        .table th {
            background: #edf2f7;
            color: #2d3748;
            font-weight: 400;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .status-pending {
            color: #d69e2e;
            font-weight: 400;
            background: #fefcbf;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-paid {
            color: #2e7d32;
            font-weight: 400;
            background: #e8f5e9;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-completed {
            color: #38a169;
            font-weight: 400;
            background: #c6f6d5;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-cancelled {
            color: #c62828;
            font-weight: 400;
            background: #ffebee;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .payment-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
            background-color: #fff3e0;
            color: #ef6c00;
        }

        .receipt-image {
            max-width: 100px;
            cursor: pointer;
            border-radius: 8px;
            transition: transform 0.3s ease;
        }

        .receipt-image:hover {
            transform: scale(1.1);
        }

        .pagination {
            justify-content: center;
            margin-top: 20px;
        }

        .page-link {
            border-radius: 6px;
            margin: 0 5px;
            color: #3182ce;
            border: 1px solid #cbd5e0;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: #3182ce;
            color: white;
            border-color: #3182ce;
        }

        .page-item.active .page-link {
            background: #3182ce;
            border-color: #3182ce;
            color: white;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-240px);
            }

            .main-content {
                margin-left: 0;
            }

            .filter-section {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <div class="sidebar">
            <h4 class="text-center mb-4"><i class="fas fa-tachometer-alt"></i> Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos"><i class="fas fa-table-tennis"></i> Đặt sân</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management"><i class="fas fa-clipboard-list"></i> Quản lý đơn POS</a></li>
                <li class="nav-item"><a class="nav-link active" href="index_ad.php?pos_management_onl"><i class="fas fa-globe"></i> Quản lý đơn ONLINE</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_schedule"><i class="fas fa-calendar-alt"></i> Lịch đặt</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_report"><i class="fas fa-chart-bar"></i> Báo cáo Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_end_day_report"><i class="fas fa-chart-bar"></i> Báo cáo cuối ngày</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php"><i class="fas fa-home"></i> Quay về trang chủ</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="order-table">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-globe me-2"></i> Quản Lý Đơn ONLINE</h4>
                <!-- Filter Section -->
                <form method="GET" action="index_ad.php" class="filter-section">
                    <input type="hidden" name="pos_management_onl" value="1">
                    <div class="flex-fill">
                        <input type="text" name="search_id" class="form-control" placeholder="Tìm kiếm mã đơn"
                            value="<?= htmlspecialchars($search_id) ?>">
                    </div>
                    <div class="flex-fill">
                        <input type="date" name="filter_date" class="form-control"
                            value="<?= htmlspecialchars($filter_date) ?>">
                    </div>
                    <div class="flex-fill">
                        <select name="filter_status" class="form-select">
                            <option value="">Tất cả trạng thái</option>
                            <option value="Chờ xác nhận" <?= $filter_status == 'Chờ xác nhận' ? 'selected' : '' ?>>Chờ xác nhận</option>
                            <option value="Đã thanh toán" <?= $filter_status == 'Đã thanh toán' ? 'selected' : '' ?>>Đã thanh toán</option>
                            <option value="Hoàn thành" <?= $filter_status == 'Hoàn thành' ? 'selected' : '' ?>>Hoàn thành</option>
                            <option value="Hủy đơn" <?= $filter_status == 'Hủy đơn' ? 'selected' : '' ?>>Hủy đơn</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-filter me-1"></i> Lọc</button>
                </form>

                <!-- Orders Table -->
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã Đơn</th>
                            <th>Khách Hàng</th>
                            <th>Ngày Đặt</th>
                            <th>Ngày Chơi</th>
                            <th>Sân & Giờ</th>
                            <th>Thanh Toán</th>
                            <th>Khuyến Mãi</th>
                            <th>Hóa Đơn</th>
                            <th style="width: 150px;">Tình Trạng</th>
                            <th style="width: 150px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['maDon']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($row['tenKH']) ?><br>
                                        <small class="text-muted"><?= htmlspecialchars($row['sdtKH']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($row['ngayDat'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['ngayChoi'])) ?></td>
                                    <td>
                                        <?php
                                        $sans = explode(', ', $row['tenSan']);
                                        $gios = explode(', ', $row['gioChoi']);
                                        for ($i = 0; $i < count($sans); $i++) {
                                            echo htmlspecialchars($sans[$i]) . ' (' . htmlspecialchars($gios[$i]) . ')<br>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="payment-badge">
                                            <?= htmlspecialchars($row['phuongThucThanhToan']) ?>
                                        </div>
                                        <div class="mt-1">
                                            <strong><?= number_format($row['tongThanhToan'], 0, ',', '.') ?> VND</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($row['giaGiam']): ?>
                                            <span class="text-danger">
                                                <?= htmlspecialchars($row['tenKM'] ?? 'Không có') ?><br>
                                                Giảm: <?= number_format($row['giaGiam'], 0, ',', '.') ?> VND
                                            </span>
                                        <?php else: ?>
                                            Không có
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['hinhAnh']): ?>
                                            <a href="layout/img/bills/<?= htmlspecialchars($row['hinhAnh']) ?>" data-lightbox="receipt-<?= $row['maDon'] ?>" data-title="Hóa đơn đơn hàng #<?= $row['maDon'] ?>">
                                                <img src="layout/img/bills/<?= htmlspecialchars($row['hinhAnh']) ?>" alt="Hóa đơn" class="receipt-image">
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Chưa có</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        switch ($row['tinhTrang']) {
                                            case 'Chờ xác nhận':
                                                $statusClass = 'status-pending';
                                                break;
                                            case 'Đã thanh toán':
                                                $statusClass = 'status-paid';
                                                break;
                                            case 'Hoàn thành':
                                                $statusClass = 'status-completed';
                                                break;
                                            case 'Hủy đơn':
                                                $statusClass = 'status-cancelled';
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge <?= $statusClass ?>">
                                            <?= htmlspecialchars($row['tinhTrang']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['tinhTrang'] !== 'Hoàn thành' && $row['tinhTrang'] !== 'Hủy đơn'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="update_maDon" value="<?= $row['maDon'] ?>">
                                                <?php if ($row['tinhTrang'] === 'Chờ xác nhận'): ?>
                                                    <?php if (!empty($row['hinhAnh'])): ?>
                                                        <button type="submit" name="new_status" value="Đã thanh toán" class="btn btn-success btn-sm mb-1">
                                                            <i class="fas fa-check"></i> Xác nhận
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="submit" name="new_status" value="Hủy đơn" class="btn btn-danger btn-sm mb-1">
                                                        <i class="fas fa-times"></i> Hủy
                                                    </button>
                                                <?php elseif ($row['tinhTrang'] === 'Đã thanh toán'): ?>
                                                    <button type="submit" name="new_status" value="Hoàn thành" class="btn btn-success btn-sm mb-1">
                                                        <i class="fas fa-check-double"></i> Hoàn thành
                                                    </button>
                                                    <button type="submit" name="new_status" value="Hủy đơn" class="btn btn-danger btn-sm mb-1">
                                                        <i class="fas fa-times"></i> Hủy
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted">Không tìm thấy đơn hàng nào.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link"
                                    href="index_ad.php?pos_management_onl=1&page=<?= $page - 1 ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>">Trước</a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="index_ad.php?pos_management_onl=1&page=<?= $i ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link"
                                    href="index_ad.php?pos_management_onl=1&page=<?= $page + 1 ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
</body>
</html>

<?php
$stmt->close();
$count_stmt->close();
mysqli_close($conn);
?>