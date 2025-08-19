<?php
session_start();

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
  error_log("Không tìm thấy vai trò cho maNguoiDung: $maNguoiDung");
  die("Không tìm thấy thông tin vai trò của người dùng!");
}
$roleData = mysqli_fetch_assoc($resultRole);
$permissions = array_map('trim', explode(',', $roleData['quyen']));
error_log("Permissions for maNguoiDung $maNguoiDung: " . implode(', ', $permissions));

// Hàm kiểm tra quyền
function hasPermission($permission, $permissions)
{
  $hasPerm = in_array($permission, $permissions);
  error_log("Checking permission '$permission': " . ($hasPerm ? "Found" : "Not found"));
  return $hasPerm;
}

// Quyền cho trang "Báo cáo đơn đặt"
$canView = hasPermission('Xem báo cáo doanh thu', $permissions); // Sửa thành "Xem báo cáo"
if (!$canView) {
  error_log("User does not have permission to view order report.");
  die("<script>alert('Bạn không có quyền truy cập vào Báo cáo doanh thu!');window.location.href='index_ad.php';</script>");
}

$fromDate = isset($_GET['fromDate']) ? $_GET['fromDate'] : date('Y-m-01');
$toDate = isset($_GET['toDate']) ? $_GET['toDate'] : date('Y-m-t');

$fromDate = date('Y-m-d', strtotime($fromDate));
$toDate = date('Y-m-d', strtotime($toDate));

$query = "
    SELECT DATE(ngayDat) AS ngay, 
           COALESCE(SUM(tongTien), 0) AS doanhThu,
           loaiDon,
           COALESCE(SUM(tongThanhToan), 0) AS tongThanhToan
    FROM dondatsan
    WHERE loaiDon='ONL' AND ngayDat BETWEEN '$fromDate' AND '$toDate'
    GROUP BY DATE(ngayDat)
    ORDER BY ngayDat ASC
";

$result = mysqli_query($conn, $query);
$totalRevenue = 0;
$totalPaid = 0;
$dataChart = [];

while ($row = mysqli_fetch_assoc($result)) {
  $dataChart[] = [
    'date' => $row['ngay'],
    'revenue' => $row['doanhThu'],
    'paid' => $row['tongThanhToan']
  ];
  $totalRevenue += $row['doanhThu'];
  $totalPaid += $row['tongThanhToan'];
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Doanh Thu</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.css">
  <!-- Thêm Google Fonts hỗ trợ tiếng Việt -->
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
</head>

<body>
  <div class="container py-4">
    <h2 class="text-center">THỐNG KÊ DOANH THU</h2>
    <form method="GET" action="index_ad.php" class="row g-3 my-3">
      <input type="hidden" name="dashboard" value="1">
      <div class="col-md-2">
        <input type="date" name="fromDate" class="form-control" value="<?= htmlspecialchars($fromDate) ?>">
      </div>
      <div class="col-md-2">
        <input type="date" name="toDate" class="form-control" value="<?= htmlspecialchars($toDate) ?>">
      </div>
      <div class="col-md-2 text-center align-self-end">
        <button type="submit" class="btn btn-primary">Lọc Doanh Thu</button>
      </div>
    </form>

    <div class="row">
      <div class="row">
        <div class="col-md-8">
          <div class="card p-3 mb-4">
            <h5 class="text-center">DOANH THU THEO NGÀY</h5>
            <div id="mixed-chart" style="height: 300px;"></div>
          </div>
        </div>

        <!-- Biểu đồ Donut tổng doanh thu -->
        <div class="col-md-4">
          <div class="card p-3 text-center">
            <h5 class="fw-bold">TỔNG DOANH THU</h5>
            <div id="donut-chart" style="height: 300px;"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="table-responsive card">
      <table class="table text-center">
        <thead class="table-dark">
          <tr>
            <th>Ngày</th>
            <th>Doanh Thu (VND)</th>
            <th>Doanh Thu Đã trừ Vouchers (VND) </th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dataChart as $data): ?>
            <tr>
              <td><?= htmlspecialchars($data['date']) ?></td>
              <td class="text-primary fw-bold"><?= number_format($data['revenue'], 0, ',', '.') ?></td>
              <td class="text-success fw-bold"><?= number_format($data['paid'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
          <tr class="table-success fw-bold">
            <td>Tổng Cộng</td>
            <td class="text-primary"><?= number_format($totalRevenue, 0, ',', '.') ?> VND</td>
            <td class="text-success"><?= number_format($totalPaid, 0, ',', '.') ?> VND</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Morris.js -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/raphael/2.1.0/raphael-min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/morris.js/0.5.1/morris.min.js"></script>

  <script>
    new Morris.Area({
      element: 'mixed-chart',
      data: <?= json_encode($dataChart) ?>,
      xkey: 'date',
      ykeys: ['revenue', 'paid'],
      labels: ['Doanh thu', 'Doanh thu đã trừ Voucher'],
      lineColors: ['#3399FF', '#5BBD2B'],
      fillOpacity: 0.5,
      behaveLikeLine: true,
      hideHover: 'auto',
      resize: true,
      parseTime: false,
      pointSize: 4,
      gridTextFamily: 'Roboto', // Sử dụng font Roboto cho biểu đồ
      gridTextSize: 12
    });

    new Morris.Donut({
      element: 'donut-chart',
      data: [
        { label: "Doanh Thu", value: <?= $totalRevenue ?> },
        { label: "Sau Voucher", value: <?= $totalPaid ?> }
      ],
      colors: ['#3399FF', '#5BBD2B'],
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

    #mixed-chart,
    #donut-chart {
      max-height: 300px;
    }

    /* Đảm bảo font áp dụng cho biểu đồ */
    .morris-hover,
    .morris-default-style {
      font-family: 'Roboto', sans-serif !important;
    }
  </style>
</body>

</html>
<?php mysqli_close($conn); ?>