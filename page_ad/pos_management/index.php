<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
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
    die("<script>alert('Bạn không có quyền truy cập vào Quản lý đơn!');window.location.href='index_ad.php?pos';</script>");
}
// Initialize filter and pagination parameters
$search_id = isset($_GET['search_id']) ? mysqli_real_escape_string($conn, $_GET['search_id']) : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 10; // Orders per page
$offset = ($page - 1) * $limit;

// Build query with filters
$query = "SELECT d.*, k.tenKM 
          FROM dondatsan d 
          LEFT JOIN khuyenmai k ON d.maKM = k.maKM 
          WHERE d.loaiDon = 'POS'";
$params = [];
$types = '';

if ($search_id) {
    $query .= " AND d.maDon = ?";
    $params[] = $search_id;
    $types .= 'i';
}

if ($filter_date) {
    $query .= " AND DATE(d.ngayDat) = ?";
    $params[] = $filter_date;
    $types .= 's';
}

if ($filter_status && in_array($filter_status, ['Chờ xác nhận', 'Hoàn thành'])) {
    $query .= " AND d.tinhTrang = ?";
    $params[] = $filter_status;
    $types .= 's';
}

$query .= " ORDER BY d.ngayDat DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Prepare and execute query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders = $stmt->get_result();

// Get total orders for pagination
$count_query = "SELECT COUNT(*) as total 
                FROM dondatsan d 
                WHERE d.loaiDon = 'POS'";
$count_params = [];
$count_types = '';

if ($search_id) {
    $count_query .= " AND d.maDon = ?";
    $count_params[] = $search_id;
    $count_types .= 'i';
}

if ($filter_date) {
    $count_query .= " AND DATE(d.ngayDat) = ?";
    $count_params[] = $filter_date;
    $count_types .= 's';
}

if ($filter_status && in_array($filter_status, ['Chờ xác nhận', 'Hoàn thành'])) {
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
    <title>Quản Lý Đơn POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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

        .btn-edit,
        .btn-view,
        .btn-cancel,
        .btn-print {
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: #f6ad55;
            color: white;
        }

        .btn-edit:hover {
            background: #ed9b40;
            transform: translateY(-1px);
        }

        .btn-view {
            background: #38b2ac;
            color: white;
        }

        .btn-view:hover {
            background: #319795;
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: #e53e3e;
            color: white;
        }

        .btn-cancel:hover {
            background: #c53030;
            transform: translateY(-1px);
        }

        .btn-print {
            background: #6b7280;
            color: white;
        }

        .btn-print:hover {
            background: #4b5563;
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

        .status-completed {
            color: #38a169;
            font-weight: 400;
            background: #c6f6d5;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            background: linear-gradient(145deg, #3182ce, #2b6cb0);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 20px;
        }

        .modal-body {
            padding: 25px;
            background: #f7fafc;
        }

        .modal-footer {
            padding: 15px 25px;
            border-top: none;
            background: #f7fafc;
            border-radius: 0 0 12px 12px;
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

        .order-details-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .order-details-card h6 {
            color: #2d3748;
            font-weight: 400;
            margin-bottom: 15px;
        }

        .order-details-card ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .order-details-card ul li {
            padding: 10px 0;
            border-bottom: 1px solid #edf2f7;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-details-card ul li:last-child {
            border-bottom: none;
        }

        .order-details-card .item-name {
            color: #4a5568;
            font-weight: 400;
        }

        .order-details-card .item-price {
            color: #e53e3e;
            font-weight: 400;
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

        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }

            body * {
                visibility: hidden;
            }

            .bill-content,
            .bill-content * {
                visibility: visible;
            }

            .bill-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 !important;
                padding: 3mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                font-size: 7pt !important;
                font-family: Arial, sans-serif !important;
                background: #fff !important;
                overflow: hidden !important;
                height: auto !important;
                page-break-after: avoid !important;
                page-break-inside: avoid !important;
            }

            .bill-header {
                border-bottom: 1px solid #000 !important;
                padding-bottom: 1.5mm !important;
                margin-bottom: 1.5mm !important;
                page-break-inside: avoid !important;
            }

            .bill-header h3 {
                font-size: 9pt !important;
                margin: 0 0 0.3mm !important;
            }

            .bill-header p {
                font-size: 5.5pt !important;
                margin: 0.1mm 0 !important;
                line-height: 1.1 !important;
            }

            .bill-header h4 {
                font-size: 7pt !important;
                margin: 0.3mm 0 !important;
            }

            .bill-details {
                margin-bottom: 2mm !important;
                page-break-inside: avoid !important;
            }

            .bill-details p {
                font-size: 5.5pt !important;
                margin: 0.1mm 0 !important;
                line-height: 1.1 !important;
            }

            .bill-details h5 {
                font-size: 7pt !important;
                margin: 0.5mm 0 !important;
            }

            .bill-details table {
                font-size: 5.5pt !important;
                border-collapse: Collapse !important;
                table-layout: fixed !important;
                width: 100% !important;
                margin: 0 !important;
                page-break-inside: avoid !important;
            }

            .bill-details th,
            .bill-details td {
                border: 1px solid #000 !important;
                padding: 0.8mm !important;
                word-break: break-word !important;
                line-height: 1.0 !important;
                vertical-align: top !important;
            }

            .bill-details th {
                background: none !important;
            }

            .bill-details .total-row {
                font-weight: bold !important;
            }

            .bill-footer,
            .close-modal {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <div class="sidebar">
            <h4 class="text-center mb-4"><i class="fas fa-tachometer-alt"></i> Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos"><i class="fas fa-table-tennis"></i> Đặt
                        sân</a></li>
                <li class="nav-item"><a class="nav-link active" href="index_ad.php?pos_management"><i
                            class="fas fa-clipboard-list"></i> Quản lý đơn POS</a></li>
                <li class="nav-item"><a class="nav-link " href="index_ad.php?pos_management_onl"><i
                            class="fas fa-globe"></i> Quản lý đơn ONLINE</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_schedule"><i
                            class="fas fa-calendar-alt"></i> Lịch đặt</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_report"><i class="fas fa-chart-bar"></i>
                        Báo cáo Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_end_day_report"><i
                            class="fas fa-chart-bar"></i> Báo cáo cuối ngày</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php"><i class="fas fa-home"></i> Quay về trang
                        chủ</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="order-table">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-clipboard-list me-2"></i> Quản Lý Đơn POS</h4>
                <!-- Filter Section -->
                <form method="GET" action="index_ad.php" class="filter-section">
                    <input type="hidden" name="pos_management" value="1">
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
                            <option value="Chờ xác nhận" <?= $filter_status == 'Chờ xác nhận' ? 'selected' : '' ?>>Chờ xác
                                nhận</option>
                            <option value="Hoàn thành" <?= $filter_status == 'Hoàn thành' ? 'selected' : '' ?>>Hoàn thành
                            </option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-filter me-1"></i> Lọc</button>
                </form>

                <!-- Orders Table -->
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Ngày đặt</th>
                            <th>Ngày chơi</th>
                            <th>Tổng tiền</th>
                            <th>Khuyến mãi</th>
                            <th>Tổng thanh toán</th>
                            <th>Phương thức</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders->num_rows > 0): ?>
                            <?php while ($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($order['maDon']) ?></td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($order['ngayDat']))) ?></td>
                                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($order['ngayChoi']))) ?></td>
                                    <td><?= number_format($order['tongTien'], 0, ',', '.') ?> VND</td>
                                    <td><?= htmlspecialchars($order['tenKM'] ?? 'Không có') ?></td>
                                    <td><?= number_format($order['tongThanhToan'], 0, ',', '.') ?> VND</td>
                                    <td><?= htmlspecialchars($order['phuongThucThanhToan']) ?></td>
                                    <td
                                        class="<?= $order['tinhTrang'] == 'Chờ xác nhận' ? 'status-pending' : 'status-completed' ?>">
                                        <?= htmlspecialchars($order['tinhTrang']) ?>
                                    </td>
                                    <td>
                                        <?php if ($order['tinhTrang'] == 'Chờ xác nhận'): ?>
                                            <a href="index_ad.php?pos&edit_order=<?= $order['maDon'] ?>"
                                                class="btn btn-edit btn-sm me-1 mb-2">
                                                <i class="fas fa-edit"></i> Sửa
                                            </a>
                                        <?php endif; ?>
                                        <button class="btn btn-view btn-sm me-1 mb-2"
                                            onclick="viewOrder(<?= $order['maDon'] ?>)">
                                            <i class="fas fa-eye"></i> Xem
                                        </button>
                                        <button class="btn btn-print btn-sm mb-2" onclick="printOrder(<?= $order['maDon'] ?>)">
                                            <i class="fas fa-print"></i> In
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted">Không tìm thấy đơn hàng nào.</td>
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
                                    href="index_ad.php?pos_management=1&page=<?= $page - 1 ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>">Trước</a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="index_ad.php?pos_management=1&page=<?= $i ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link"
                                    href="index_ad.php?pos_management=1&page=<?= $page + 1 ?>&search_id=<?= urlencode($search_id) ?>&filter_date=<?= urlencode($filter_date) ?>&filter_status=<?= urlencode($filter_status) ?>">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Order Detail Modal -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderDetailModalLabel"><i class="fas fa-info-circle me-2"></i> Chi Tiết
                        Đơn Hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="order-details"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i
                            class="fas fa-times me-1"></i> Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        async function viewOrder(orderId) {
            try {
                console.log('Attempting to fetch order details for orderId:', orderId);
                const response = await fetch(`page_ad/pos_management/get_order_details.php?order_id=${orderId}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'text/html'
                    }
                });
                console.log('Response status:', response.status);
                console.log('Response headers:', [...response.headers.entries()]);
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status} ${response.statusText}`);
                }
                const details = await response.text();
                console.log('Response text:', details);
                if (!details || details.trim() === '' || details.includes('Không tìm thấy đơn hàng') || details.includes('Lỗi kết nối')) {
                    throw new Error('Dữ liệu không hợp lệ hoặc không tìm thấy đơn hàng');
                }
                document.getElementById('order-details').innerHTML = details;
                const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
                modal.show();
            } catch (error) {
                console.error('Error fetching order details:', error);
                alert(`Lỗi khi tải chi tiết đơn hàng: ${error.message}`);
            }
        }

        async function printOrder(orderId) {
            try {
                const response = await fetch(`page_ad/pos_management/get_bill.php?order_id=${orderId}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json, text/html'
                    }
                });
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }

                const contentType = response.headers.get('content-type');
                let billHtml;
                if (contentType.includes('application/json')) {
                    const json = await response.json();
                    throw new Error(json.error || 'Lỗi không xác định');
                } else {
                    billHtml = await response.text();
                }

                if (!billHtml || billHtml.trim() === '') {
                    throw new Error('Hóa đơn trống');
                }

                // Create an iframe for printing
                const iframe = document.createElement('iframe');
                iframe.style.display = 'none';
                document.body.appendChild(iframe);
                iframe.contentDocument.write(billHtml);
                iframe.contentDocument.close();

                // Trigger print after content is loaded
                iframe.onload = () => {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                    setTimeout(() => document.body.removeChild(iframe), 1000); // Clean up
                };
            } catch (error) {
                console.error('Error printing bill:', error);
                alert(`Lỗi khi in hóa đơn: ${error.message}`);
            }
        }
    </script>
</body>

</html>
<?php
$stmt->close();
$count_stmt->close();
mysqli_close($conn);
?>