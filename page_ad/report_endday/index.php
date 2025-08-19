<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn)
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8");

if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
    exit();
}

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
$permissions = explode(",", $roleData['quyen']);

function hasPermission($perm, $permissions)
{
    return in_array(trim($perm), array_map('trim', $permissions));
}
if (!hasPermission('Xem báo cáo cuối ngày', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào báo cáo!');window.location.href='index_ad.php';</script>");
}

$today = date('Y-m-d');

$queryOrders = "
    SELECT 
        dds.maDon,
        dds.ngayChoi,
        dds.tongTien,
        dds.tongThanhToan,
        dds.tinhTrang,
        nd_kh.ten AS tenKhachHang,
        nd_kh.sdt AS sdtKhachHang,
        km.giaGiam
    FROM dondatsan dds
    JOIN khachhang kh ON dds.maKH = kh.maKH
    JOIN nguoidung nd_kh ON kh.maNguoiDung = nd_kh.maNguoiDung
    LEFT JOIN khuyenmai km ON dds.maKM = km.maKM
    WHERE DATE(dds.ngayDat) = ?
    AND dds.tinhTrang IN ('Chờ xác nhận', 'Đã thanh toán', 'Hoàn thành') AND loaiDon='ONL'
    ORDER BY dds.maDon ASC";
$stmtOrders = mysqli_prepare($conn, $queryOrders);
mysqli_stmt_bind_param($stmtOrders, "s", $today);
mysqli_stmt_execute($stmtOrders);
$resultOrders = mysqli_stmt_get_result($stmtOrders);

$orders = [];
$totalOrders = $totalRevenue = $totalPaid = $totalDiscount = 0;

while ($row = mysqli_fetch_assoc($resultOrders)) {
    $maDon = $row['maDon'];
    $queryDetails = "
        SELECT s.tenSan, cthd.gioChoi
        FROM chitiethoadon cthd
        JOIN san s ON cthd.maSan = s.maSan
        WHERE cthd.maDon = ?";
    $stmtDetails = mysqli_prepare($conn, $queryDetails);
    mysqli_stmt_bind_param($stmtDetails, "i", $maDon);
    mysqli_stmt_execute($stmtDetails);
    $resultDetails = mysqli_stmt_get_result($stmtDetails);

    $details = [];
    while ($d = mysqli_fetch_assoc($resultDetails)) {
        $details[] = $d['tenSan'] . ' (' . $d['gioChoi'] . ')';
    }
    $row['details'] = implode("<br>", $details);

    $orders[] = $row;
    $totalOrders++;
    $totalRevenue += $row['tongTien'];
    $totalPaid += $row['tongThanhToan'];
    $totalDiscount += $row['giaGiam'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Báo Cáo Đơn Trong Ngày</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #e9ecef;
        }

        .table-container {
            background: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-top: 30px;
        }

        h2 {
            color: #343a40;
            margin-bottom: 20px;
        }

        .table th {
            background-color: #007bff;
            color: white;
            text-align: center;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #f8f9fa;
        }

        .summary {
            font-size: 1.2rem;
            margin-top: 20px;
            text-align: right;
            font-weight: bold;
        }

        .btn-logout {
            float: right;
        }

        @media (max-width: 768px) {
            h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="container my-5">
        <div class="table-container">
            <?php if (empty($orders)): ?>
                <div class="alert alert-info text-center">Không có đơn đặt nào trong ngày.</div>
            <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="text-center mb-0">BÁO CÁO CUỐI NGÀY - <?= htmlspecialchars($today) ?></h2>
                <a href="index_ad.php?export_excel&date=<?= $today ?>" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </a>
            </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Mã Đơn</th>
                                <th>Khách Hàng</th>
                                <th>Điện Thoại</th>
                                <th>Ngày Chơi</th>
                                <th>Sân & Giờ</th>
                                <th>Giảm</th>
                                <th>Tổng Tiền</th>
                                <th>Tổng (Sau Voucher)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td class="text-center"><?= $order['maDon'] ?></td>
                                    <td><?= htmlspecialchars($order['tenKhachHang']) ?></td>
                                    <td class="text-center"><?= htmlspecialchars($order['sdtKhachHang']) ?></td>
                                    <td class="text-center"><?= htmlspecialchars($order['ngayChoi']) ?></td>
                                    <td class="text-center"><?= $order['details'] ?></td>
                                    <td class="text-end">
                                        <?= $order['giaGiam'] ? number_format($order['giaGiam'], 0, ',', '.') . ' VND' : '-' ?>
                                    </td>
                                    <td class="text-end text-primary"><?= number_format($order['tongTien'], 0, ',', '.') ?> VND
                                    </td>
                                    <td class="text-end text-success"><?= number_format($order['tongThanhToan'], 0, ',', '.') ?>
                                        VND</td>
                                </tr>
                                <tr></tr>
                                <tr></tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-warning fw-bold">
                                <td colspan="5" class="text-start">TỔNG CỘNG</td>
                                <td class="text-end text-danger"><?= number_format($totalDiscount, 0, ',', '.') ?> VND</td>
                                <td class="text-end text-primary"><?= number_format($totalRevenue, 0, ',', '.') ?> VND</td>
                                <td class="text-end text-success"><?= number_format($totalPaid, 0, ',', '.') ?> VND</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>

<?php mysqli_close($conn); ?>