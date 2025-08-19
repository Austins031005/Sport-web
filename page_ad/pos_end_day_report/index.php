<?php
session_start();

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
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

// Quyền cho trang "Báo cáo cuối ngày"
if (!hasPermission('Xem báo cáo cuối ngày', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào Báo cáo cuối ngày!');window.location.href='index_ad.php?pos';</script>");
}

// Lấy ngày được chọn - mặc định là ngày hiện tại
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selectedDate = date('Y-m-d', strtotime($selectedDate));

// Truy vấn chi tiết đơn đặt sân theo ngày
$queryEndDayOrders = "
    SELECT 
        dds.maDon,
        dds.ngayDat,
        dds.ngayChoi,
        dds.tongTien,
        dds.tongThanhToan,
        dds.tinhTrang,
        km.giaGiam
    FROM dondatsan dds
    LEFT JOIN khuyenmai km ON dds.maKM = km.maKM
    WHERE dds.loaiDon = 'POS' AND DATE(dds.ngayDat) = ?
    AND dds.tinhTrang IN ('Chờ xác nhận', 'Đã thanh toán', 'Hoàn thành')
    ORDER BY dds.maDon ASC";
$stmt3 = mysqli_prepare($conn, $queryEndDayOrders);
mysqli_stmt_bind_param($stmt3, "s", $selectedDate);
mysqli_stmt_execute($stmt3);
$resultEndDayOrders = mysqli_stmt_get_result($stmt3);

$endDayOrders = [];
$endDayTotalOrders = $endDayTotalRevenue = $endDayTotalPaid = $endDayTotalDiscount = 0;

while ($row = mysqli_fetch_assoc($resultEndDayOrders)) {
    $maDon = $row['maDon'];
    $queryDetails = "
        SELECT s.tenSan, cthd.gioChoi
        FROM chitiethoadon cthd
        JOIN san s ON cthd.maSan = s.maSan
        WHERE cthd.maDon = ?";
    $stmt4 = mysqli_prepare($conn, $queryDetails);
    mysqli_stmt_bind_param($stmt4, "i", $maDon);
    mysqli_stmt_execute($stmt4);
    $resultDetails = mysqli_stmt_get_result($stmt4);

    $details = [];
    while ($d = mysqli_fetch_assoc($resultDetails)) {
        $details[] = $d['tenSan'] . ' (' . $d['gioChoi'] . ')';
    }
    mysqli_stmt_close($stmt4);
    
    $row['details'] = implode("<br>", $details);
    $endDayOrders[] = $row;
    $endDayTotalOrders++;
    $endDayTotalRevenue += $row['tongTien'];
    $endDayTotalPaid += $row['tongThanhToan'];
    $endDayTotalDiscount += $row['giaGiam'] ?? 0;
}
mysqli_stmt_close($stmt3);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Báo Cáo Cuối Ngày</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #f0f4f8, #d9e2ec);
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

        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
            color: #fff;
        }

        .card {
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 20px;
            
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            background: linear-gradient(145deg, #3182ce, #2b6cb0);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: bold;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: #f8f9fa;
            color: #333;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(49, 130, 206, 0.1);
        }

        .btn-primary {
            background: linear-gradient(145deg, #3182ce, #2b6cb0);
            border: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(145deg, #2b6cb0, #3182ce);
            transform: translateY(-2px);
        }

        .summary-card {
            background: linear-gradient(145deg, #ffffff, #f0f4f8);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .summary-title {
            font-size: 1rem;
            color: #718096;
            margin-bottom: 10px;
        }

        .summary-value {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0;
        }

        .revenue {
            color: #38a169;
        }

        .orders {
            color: #3182ce;
        }
        
        #order-chart,
        #status-chart {
            max-height: 300px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-240px);
            }
            
            .main-content {
                margin-left: 0;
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
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management"><i
                            class="fas fa-clipboard-list"></i> Quản lý đơn POS</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management_onl"><i class="fas fa-globe"></i> Quản lý đơn ONLINE</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_schedule"><i
                            class="fas fa-calendar-alt"></i> Lịch đặt</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_report"><i
                            class="fas fa-chart-bar"></i> Báo cáo Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link active" href="index_ad.php?pos_end_day_report"><i
                            class="fas fa-chart-bar"></i> Báo cáo cuối ngày</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php"><i
                            class="fas fa-home"></i> Quay về trang chủ</a></li>
            </ul>
        </div>
        <div class="main-content col-10">
            <div class="container-fluid">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold text-dark mb-0"><i class="fas fa-chart-bar me-2"></i>Báo Cáo Cuối ngày</h2>
                    
                </div>
                            <div class="card-body">
                                <!-- Filter Form -->
                                <div class="card mb-4">
                                    <div class="card-body">
                                        <form method="GET" action="" class="row g-3">
                                            <input type="hidden" name="pos_end_day_report" value="1">
                                            <div class="col-md-6">
                                                <label for="date" class="form-label">Chọn Ngày:</label>
                                                <input type="date" id="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" required>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary w-100">
                                                    <i class="fas fa-filter"></i> Thống Kê
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Summary Cards -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="summary-card">
                                            <div class="summary-title">Tổng Số Đơn POS Ngày <?= date('d/m/Y', strtotime($selectedDate)) ?></div>
                                            <div class="summary-value orders"><?= number_format($endDayTotalOrders, 0, ',', '.') ?> đơn</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="summary-card">
                                            <div class="summary-title">Tổng Doanh Thu Ngày <?= date('d/m/Y', strtotime($selectedDate)) ?></div>
                                            <div class="summary-value revenue"><?= number_format($endDayTotalRevenue, 0, ',', '.') ?> VND</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Mã đơn</th>
                                                <th>Ngày đặt</th>
                                                <th>Ngày chơi</th>
                                                <th>Chi tiết sân</th>
                                                <th>Tổng tiền</th>
                                                <th>Đã thanh toán</th>
                                                <th>Giảm giá</th>
                                                <th>Trạng thái</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($endDayOrders as $order): ?>
                                            <tr>
                                                <td><?php echo $order['maDon']; ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($order['ngayDat'])); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($order['ngayChoi'])); ?></td>
                                                <td><?php echo $order['details']; ?></td>
                                                <td><?php echo number_format($order['tongTien']); ?> VNĐ</td>
                                                <td><?php echo number_format($order['tongThanhToan']); ?> VNĐ</td>
                                                <td><?php echo number_format($order['giaGiam'] ?? 0); ?> VNĐ</td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $order['tinhTrang'] == 'Hoàn thành' ? 'success' : 
                                                            ($order['tinhTrang'] == 'Đã thanh toán' ? 'warning' : 'primary'); 
                                                    ?>">
                                                        <?php echo $order['tinhTrang']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 