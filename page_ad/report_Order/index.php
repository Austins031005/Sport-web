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

// Quyền cho trang "Báo cáo đơn đặt"
if (!hasPermission('Xem báo cáo đơn đặt', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào Báo cáo đơn đặt!');window.location.href='index_ad.php';</script>");
}

// Lấy khoảng thời gian lọc
$fromDate = isset($_GET['fromDate']) ? $_GET['fromDate'] : date('Y-m-01');
$toDate = isset($_GET['toDate']) ? $_GET['toDate'] : date('Y-m-t');
$fromDate = date('Y-m-d', strtotime($fromDate));
$toDate = date('Y-m-d', strtotime($toDate));

// Truy vấn số lượng đơn đặt theo ngày
$query = "
    SELECT DATE(ngayDat) AS ngay,ngayChoi,loaiDon, COUNT(*) AS soLuongDon
    FROM dondatsan
    WHERE loaiDon='ONL' AND ngayDat BETWEEN '$fromDate' AND '$toDate'
    GROUP BY DATE(ngayDat)
    ORDER BY ngayDat ASC
";
$result = mysqli_query($conn, $query);
$totalOrders = 0;
$dataChart = [];

while ($row = mysqli_fetch_assoc($result)) {
    $dataChart[] = [
        'date' => $row['ngay'],
        'datePlay' => $row['ngayChoi'],
        'orders' => $row['soLuongDon']
    ];
    $totalOrders += $row['soLuongDon'];
}

// Truy vấn số lượng đơn theo trạng thái
$queryStatus = "
    SELECT tinhTrang, COUNT(*) AS soLuong
    FROM dondatsan
    WHERE ngayDat BETWEEN '$fromDate' AND '$toDate'
    GROUP BY tinhTrang
";
$resultStatus = mysqli_query($conn, $queryStatus);
$statusData = [];
$statusColors = [
    'Chờ xác nhận' => '#3366FF', // Red
    'Hoàn thành' => '#01DF01', // Green
    'Đã thanh toán' => '#FFFF66',// Yellow
    'Hủy đơn' => '#FF3333' // Red
];
while ($row = mysqli_fetch_assoc($resultStatus)) {
    $statusData[] = [
        'label' => $row['tinhTrang'],
        'value' => $row['soLuong']
    ];
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container py-4">
        <h2 class="text-center mb-4">THỐNG KÊ ĐƠN ĐẶT</h2>

        <form method="GET" action="index_ad.php" class="row g-3 my-3">
            <input type="hidden" name="report_Order" value="1">
            <div class="col-md-2">
                <input type="date" name="fromDate" class="form-control" value="<?= htmlspecialchars($fromDate) ?>"
                    required>
            </div>
            <div class="col-md-2">
                <input type="date" name="toDate" class="form-control" value="<?= htmlspecialchars($toDate) ?>" required>
            </div>
            <div class="col-md-2 text-center align-self-end">
                <button type="submit" class="btn btn-primary">Lọc Đơn Đặt</button>
            </div>
        </form>


        <div class="row">
            <div class="col-md-8">
                <div class="card p-3 mb-4">
                    <h5 class="text-center">SỐ LƯỢNG ĐƠN ĐẶT THEO NGÀY</h5>
                    <div id="order-chart" style="height: 300px;"></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 text-center">
                    <h5 class="fw-bold">TỶ LỆ TRẠNG THÁI ĐƠN</h5>
                    <div id="status-chart" style="height: 300px;"></div>
                </div>
            </div>
        </div>

        <div class="table-responsive card mt-4">
            <table class="table text-center">
                <thead class="table-dark">
                    <tr>
                        <th>Ngày Đặt</th>
                        <th>Ngày Chơi</th>
                        <th>Số Lượng Đơn</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dataChart as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['date']) ?></td>
                            <td><?= htmlspecialchars($data['datePlay']) ?></td>
                            <td class="text-primary fw-bold"><?= number_format($data['orders'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-success fw-bold">
                        <td>Tổng Cộng</td>
                        <td></td>
                        <td class="text-primary"><?= number_format($totalOrders, 0, ',', '.') ?> Đơn</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/raphael/2.1.0/raphael-min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.min.js"></script>

    <script>
        new Morris.Bar({
            element: 'order-chart',
            data: <?= json_encode($dataChart) ?>,
            xkey: 'date',
            ykeys: ['orders'],
            labels: ['Số lượng đơn'],
            barColors: ['#3366FF'],
            hideHover: 'auto',
            resize: true,
            gridTextFamily: 'Roboto',
            gridTextSize: 12
        });

        const statusData = <?= json_encode($statusData) ?>;
        const statusColorsMap = <?= json_encode($statusColors) ?>;

        const donutColors = statusData.map(item => statusColorsMap[item.label] || '#FFFF66');

        new Morris.Donut({
            element: 'status-chart',
            data: statusData,
            colors: donutColors,
            resize: true,
            labelSize: 14
        });
    </script>

    <style>
        body {
            font-family: 'Roboto', sans-serif;
        }

        .card {
            padding: 10px;
            border-radius: 15px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
        }

        #order-chart,
        #status-chart {
            max-height: 300px;
        }


        text {
            font-family: 'Roboto', sans-serif !important;
        }
    </style>

</body>

</html>

<?php mysqli_close($conn); ?>