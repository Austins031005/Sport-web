<?php
session_start();

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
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

function hasPermission($permission, $permissions)
{
  $hasPerm = in_array($permission, $permissions);
  error_log("Checking permission '$permission': " . ($hasPerm ? "Found" : "Not found"));
  return $hasPerm;
}

// Quyền cho trang "Hóa Đơn"
$canView = hasPermission('Xem hóa đơn', $permissions);

if (!$canView) {
  die("<script>alert('Bạn không có quyền truy cập vào Hóa Đơn!'); window.location.href='index_ad.php';</script>");
}

// Xử lý cập nhật trạng thái từ form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_maDon']) && isset($_POST['new_status'])) {
  $maDon = mysqli_real_escape_string($conn, $_POST['update_maDon']);
  $newStatus = mysqli_real_escape_string($conn, $_POST['new_status']);

  $orderQuery = "SELECT tinhTrang, hinhAnh FROM dondatsan WHERE maDon = '$maDon'";
  $orderResult = mysqli_query($conn, $orderQuery);
  $orderData = mysqli_fetch_assoc($orderResult);

  if ($orderData) {
    $currentStatus = $orderData['tinhTrang'];

    // Chỉ cập nhật khi không phải trạng thái "Hoàn thành" hoặc "Hủy đơn"
    if ($currentStatus !== 'Hoàn thành' && $currentStatus !== 'Hủy đơn') {
      // Trường hợp 1: Từ "Chờ xác nhận" sang "Hủy đơn" hoặc "Đã thanh toán"
      if ($currentStatus === 'Chờ xác nhận') {
        if ($newStatus === 'Hủy đơn') {
          mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = 'Hủy đơn' WHERE maDon = '$maDon'");
        } elseif ($newStatus === 'Đã thanh toán' && !empty($orderData['hinhAnh'])) {
          mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = 'Đã thanh toán' WHERE maDon = '$maDon'");
        }
      }
      // Trường hợp 2: Từ "Đã thanh toán" sang "Hoàn thành" hoặc "Hủy đơn"
      elseif ($currentStatus === 'Đã thanh toán') {
        if ($newStatus === 'Hoàn thành' || $newStatus === 'Hủy đơn') {
          mysqli_query($conn, "UPDATE dondatsan SET tinhTrang = '$newStatus' WHERE maDon = '$maDon'");
        }
      }
    }
  }
}

$tinhTrangFilter = isset($_GET['tinhTrang']) ? $_GET['tinhTrang'] : 'Tất cả';
$searchKeyword = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$ngayDatFilter = isset($_GET['ngayDat']) ? mysqli_real_escape_string($conn, $_GET['ngayDat']) : '';
$ngayChoiFilter = isset($_GET['ngayChoi']) ? mysqli_real_escape_string($conn, $_GET['ngayChoi']) : '';
$customerFilter = isset($_GET['customer']) ? mysqli_real_escape_string($conn, $_GET['customer']) : '';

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
";

$conditions = [];
$conditions[] = "d.loaiDon = 'ONL'"; // Điều kiện cố định
if (!empty($customerFilter)) {
    $conditions[] = "d.maKH = '$customerFilter'";
}
if ($tinhTrangFilter !== 'Tất cả') {
    $conditions[] = "d.tinhTrang = '$tinhTrangFilter'";
}
if (!empty($searchKeyword)) {
    $conditions[] = "d.maDon LIKE '%$searchKeyword%'";
}
if (!empty($ngayDatFilter)) {
    $conditions[] = "d.ngayDat = '$ngayDatFilter'";
}
if (!empty($ngayChoiFilter)) {
    $conditions[] = "d.ngayChoi = '$ngayChoiFilter'";
}

// Áp dụng điều kiện lọc
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " GROUP BY d.maDon ORDER BY d.maDon DESC";

// Thiết lập phân trang
$itemsPerPage = 5;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $itemsPerPage;

// Lấy tổng số bản ghi
$totalQuery = "SELECT COUNT(*) AS total FROM ($query) AS temp";
$totalResult = mysqli_query($conn, $totalQuery);
$totalRow = mysqli_fetch_assoc($totalResult);
$totalPages = ceil($totalRow['total'] / $itemsPerPage);

// Áp dụng giới hạn phân trang
$query .= " LIMIT $itemsPerPage OFFSET $offset";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hóa Đơn</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
</head>

<body>
  <div class="container-fluid py-4">
    <div class="row">
      <div class="col-12">
        <div class="card my-4">
          <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
            <div class="bg-gradient-primary shadow-primary border-radius-lg pt-4 pb-3">
              <h6 class="text-white text-capitalize ps-3">HÓA ĐƠN</h6>
            </div>
          </div>

          <div class="card-body px-0">
            <?php if (!empty($customerFilter)): ?>
              <div align="center" style="font-size: 25px;">
                Hiển thị hóa đơn của khách hàng có mã: <strong><?= htmlspecialchars($customerFilter) ?></strong>
              </div>
            <?php endif; ?>

            <!-- Phần lọc -->
            <div class="filter-section p-3">
              <div class="row g-3 align-items-end">
                <!-- Lọc theo tình trạng -->
                <div class="col-md-3 col-sm-6">
                  <form method="GET" class="filter-form">
                    <label for="tinhTrang" class="form-label fw-bold">Tình Trạng</label>
                    <select name="tinhTrang" id="tinhTrang" class="form-select filter-input mb-3"
                      onchange="this.form.submit()">
                      <option value="Tất cả" <?= $tinhTrangFilter == 'Tất cả' ? 'selected' : '' ?>>Tất cả</option>
                      <option value="Chờ xác nhận" <?= $tinhTrangFilter == 'Chờ xác nhận' ? 'selected' : '' ?>>Chờ xác nhận
                      </option>
                      <option value="Đã thanh toán" <?= $tinhTrangFilter == 'Đã thanh toán' ? 'selected' : '' ?>>Đã thanh
                        toán</option>
                      <option value="Hoàn thành" <?= $tinhTrangFilter == 'Hoàn thành' ? 'selected' : '' ?>>Hoàn thành
                      </option>
                      <option value="Hủy đơn" <?= $tinhTrangFilter == 'Hủy đơn' ? 'selected' : '' ?>>Hủy đơn</option>
                    </select>
                    <input type="hidden" name="order_ad" value="1">
                    <input type="hidden" name="ngayDat" value="<?= htmlspecialchars($ngayDatFilter) ?>">
                    <input type="hidden" name="ngayChoi" value="<?= htmlspecialchars($ngayChoiFilter) ?>">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchKeyword) ?>">
                    <input type="hidden" name="customer" value="<?= htmlspecialchars($customerFilter) ?>">
                    <input type="hidden" name="page" value="1">
                  </form>
                </div>

                <!-- Lọc theo ngày đặt -->
                <div class="col-md-3 col-sm-6">
                  <form method="GET" class="filter-form">
                    <label for="ngayDat" class="form-label fw-bold">Ngày Đặt</label>
                    <div class="input-group">
                      <input type="date" name="ngayDat" id="ngayDat" class="form-control filter-input"
                        value="<?= htmlspecialchars($ngayDatFilter) ?>">
                      <button type="submit" class="btn btn-primary filter-btn">Lọc</button>
                    </div>
                    <input type="hidden" name="order_ad" value="1">
                    <input type="hidden" name="tinhTrang" value="<?= htmlspecialchars($tinhTrangFilter) ?>">
                    <input type="hidden" name="ngayChoi" value="<?= htmlspecialchars($ngayChoiFilter) ?>">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchKeyword) ?>">
                    <input type="hidden" name="customer" value="<?= htmlspecialchars($customerFilter) ?>">
                    <input type="hidden" name="page" value="1">
                  </form>
                </div>

                <!-- Lọc theo ngày chơi -->
                <div class="col-md-3 col-sm-6">
                  <form method="GET" class="filter-form">
                    <label for="ngayChoi" class="form-label fw-bold">Ngày Chơi</label>
                    <div class="input-group">
                      <input type="date" name="ngayChoi" id="ngayChoi" class="form-control filter-input"
                        value="<?= htmlspecialchars($ngayChoiFilter) ?>">
                      <button type="submit" class="btn btn-primary filter-btn">Lọc</button>
                    </div>
                    <input type="hidden" name="order_ad" value="1">
                    <input type="hidden" name="tinhTrang" value="<?= htmlspecialchars($tinhTrangFilter) ?>">
                    <input type="hidden" name="ngayDat" value="<?= htmlspecialchars($ngayDatFilter) ?>">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchKeyword) ?>">
                    <input type="hidden" name="customer" value="<?= htmlspecialchars($customerFilter) ?>">
                    <input type="hidden" name="page" value="1">
                  </form>
                </div>

                <!-- Tìm kiếm theo mã đơn -->
                <div class="col-md-3 col-sm-6">
                  <form method="GET" class="filter-form">
                    <label for="search" class="form-label fw-bold">Tìm Theo Mã Đơn</label>
                    <div class="input-group">
                      <input type="text" name="search" id="search" class="form-control filter-input"
                        placeholder="Nhập mã đơn..." value="<?= htmlspecialchars($searchKeyword) ?>">
                      <button class="btn btn-primary filter-btn" type="submit">Tìm</button>
                    </div>
                    <input type="hidden" name="order_ad" value="1">
                    <input type="hidden" name="tinhTrang" value="<?= htmlspecialchars($tinhTrangFilter) ?>">
                    <input type="hidden" name="ngayDat" value="<?= htmlspecialchars($ngayDatFilter) ?>">
                    <input type="hidden" name="ngayChoi" value="<?= htmlspecialchars($ngayChoiFilter) ?>">
                    <input type="hidden" name="customer" value="<?= htmlspecialchars($customerFilter) ?>">
                    <input type="hidden" name="page" value="1">
                  </form>
                </div>
              </div>
            </div>

            <!-- Nút xóa bộ lọc -->
            <div class="row pb-2">
              <div class="col-12 text-end pe-4">
                <a href="index_ad.php?order_ad" class="btn btn-secondary">Xóa bộ lọc</a>
              </div>
            </div>

            <div class="table-responsive p-3">
              <table class="table align-items-center mb-0">
                <thead>
                  <tr class="text-center">
                    <th>Mã Đơn</th>
                    <th>Ngày Đặt</th>
                    <th>Ngày Chơi</th>
                    <th>Tổng Tiền</th>
                    <th>Tình Trạng</th>
                    <th class="text-wrap">PT Thanh Toán</th>
                    <th class="text-wrap">SĐT</th>
                    <th>Hình Ảnh</th>
                    <th>Xem Chi Tiết</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                      $statusColor = '';
                      switch ($row['tinhTrang']) {
                        case 'Hoàn thành':
                          $statusColor = 'text-success';
                          break;
                        case 'Đã thanh toán':
                          $statusColor = 'text-warning';
                          break;
                        case 'Chờ xác nhận':
                          $statusColor = 'text-primary';
                          break;
                        case 'Hủy đơn':
                          $statusColor = 'text-danger';
                          break;
                        default:
                          $statusColor = 'text-secondary';
                      }

                      $canUpdate = (($row['tinhTrang'] === 'Chờ xác nhận' && !empty($row['hinhAnh'])) ||
                        $row['tinhTrang'] === 'Đã thanh toán') &&
                        $row['tinhTrang'] !== 'Hoàn thành' && $row['tinhTrang'] !== 'Hủy đơn';

                      $updateLink = $canUpdate ?
                        "data-bs-toggle='modal' data-bs-target='#updateStatusModal' data-madon='{$row['maDon']}' data-tinhtrang='{$row['tinhTrang']}' style='cursor:pointer; color:blue; text-decoration:underline;'" : "";

                      echo "<tr class='text-center'>
                            <td {$updateLink}>{$row['maDon']}</td>
                            <td>{$row['ngayDat']}</td>
                            <td>{$row['ngayChoi']}</td>
                            <td class='text-primary fw-bold'>" . number_format($row['tongTien'], 0, ',', '.') . " VND</td>
                            <td class='{$statusColor} fw-bold'>{$row['tinhTrang']}</td>
                            <td class='text-wrap'>{$row['phuongThucThanhToan']}</td>
                            <td class='text-wrap'>{$row['sdtKH']}</td>
                            <td>";

                      if (!empty($row['hinhAnh'])) {
                        echo "<a href='layout/img/bills/{$row['hinhAnh']}' data-lightbox='bill-image' data-title='Hóa đơn {$row['maDon']}'>
                                <img src='layout/img/bills/{$row['hinhAnh']}' alt='Hóa đơn' width='100' height='100' class='img-thumbnail' style='cursor:pointer'>
                            </a>";
                      } else {
                        echo "<span class='text-muted'>Chưa có hình ảnh</span>";
                      }

                      echo "</td>
                            <td>
                                <button class='btn btn-primary btn-sm detail-btn'
                                        data-bs-toggle='modal' 
                                        data-bs-target='#orderDetailModal'
                                        data-madon='{$row['maDon']}'
                                        data-ngaydat='{$row['ngayDat']}'
                                        data-ngaychoi='{$row['ngayChoi']}'
                                        data-tongtien=" . number_format($row['tongTien'], 0, ',', '.') . "
                                        data-tongthanhtoan=" . number_format($row['tongThanhToan'], 0, ',', '.') . "
                                        data-tinhtrang='{$row['tinhTrang']}'
                                        data-phuongthuc='{$row['phuongThucThanhToan']}'
                                        data-tenkh='{$row['tenKH']}'
                                        data-sdtkh='{$row['sdtKH']}'
                                        data-tensan='{$row['tenSan']}'
                                        data-giochoi='{$row['gioChoi']}'
                                        data-tenkm='" . ($row['tenKM'] ?? '') . "'
                                        data-giagiam='" . ($row['giaGiam'] ? number_format($row['giaGiam'], 0, ',', '.') . ' VND' : '') . "'
                                        data-hinhanh='{$row['hinhAnh']}'>
                                    Chi Tiết
                                </button>
                            </td>
                          </tr>";
                    }
                  } else {
                    echo "<tr><td colspan='9' class='text-center py-4 text-muted'>Không tìm thấy đơn hàng nào.</td></tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
              <nav>
                <ul class="pagination">
                  <?php
                  if ($page > 1) {
                    $prevPageUrl = '?order_ad=1&page=' . ($page - 1);
                    if (!empty($tinhTrangFilter) && $tinhTrangFilter != 'Tất cả')
                      $prevPageUrl .= '&tinhTrang=' . urlencode($tinhTrangFilter);
                    if (!empty($ngayDatFilter))
                      $prevPageUrl .= '&ngayDat=' . urlencode($ngayDatFilter);
                    if (!empty($ngayChoiFilter))
                      $prevPageUrl .= '&ngayChoi=' . urlencode($ngayChoiFilter);
                    if (!empty($searchKeyword))
                      $prevPageUrl .= '&search=' . urlencode($searchKeyword);
                    if (!empty($customerFilter))
                      $prevPageUrl .= '&customer=' . urlencode($customerFilter);

                    echo '<li class="page-item"><a class="page-link" href="' . $prevPageUrl . '">Trước</a></li>';
                  }

                  for ($i = 1; $i <= $totalPages; $i++) {
                    $activeClass = ($i == $page) ? 'active' : '';
                    $pageUrl = '?order_ad=1&page=' . $i;
                    if (!empty($tinhTrangFilter) && $tinhTrangFilter != 'Tất cả')
                      $pageUrl .= '&tinhTrang=' . urlencode($tinhTrangFilter);
                    if (!empty($ngayDatFilter))
                      $pageUrl .= '&ngayDat=' . urlencode($ngayDatFilter);
                    if (!empty($ngayChoiFilter))
                      $pageUrl .= '&ngayChoi=' . urlencode($ngayChoiFilter);
                    if (!empty($searchKeyword))
                      $pageUrl .= '&search=' . urlencode($searchKeyword);
                    if (!empty($customerFilter))
                      $pageUrl .= '&customer=' . urlencode($customerFilter);

                    echo '<li class="page-item ' . $activeClass . '"><a class="page-link" href="' . $pageUrl . '">' . $i . '</a></li>';
                  }

                  if ($page < $totalPages) {
                    $nextPageUrl = '?order_ad=1&page=' . ($page + 1);
                    if (!empty($tinhTrangFilter) && $tinhTrangFilter != 'Tất cả')
                      $nextPageUrl .= '&tinhTrang=' . urlencode($tinhTrangFilter);
                    if (!empty($ngayDatFilter))
                      $nextPageUrl .= '&ngayDat=' . urlencode($ngayDatFilter);
                    if (!empty($ngayChoiFilter))
                      $nextPageUrl .= '&ngayChoi=' . urlencode($ngayChoiFilter);
                    if (!empty($searchKeyword))
                      $nextPageUrl .= '&search=' . urlencode($searchKeyword);
                    if (!empty($customerFilter))
                      $nextPageUrl .= '&customer=' . urlencode($customerFilter);
                    echo '<li class="page-item"><a class="page-link" href="' . $nextPageUrl . '">Sau</a></li>';
                  }
                  ?>
                </ul>
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal chi tiết hóa đơn -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel"
      aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header bg-gradient-primary text-white text-center">
            <h5 class="modal-title w-100" id="orderDetailModalLabel">HÓA ĐƠN THANH TOÁN</h5>
          </div>
          <div class="modal-body bill-style">
            <div class="bill-header text-center mb-4">
              <h3 class="fw-bold">SÂN CẦU LÔNG ACEPLUS</h3>
              <p>Địa chỉ: 123 Đường Phan Văn Trị, Quận Gò Vấp, TP. Hồ Chí Minh</p>
              <p>Số điện thoại: 0123 456 789</p>
              <hr class="border-dashed">
            </div>
            <div class="bill-info row mb-4">
              <div class="col-6">
                <p><strong>Mã Hóa Đơn:</strong> <span id="detail-maDon"></span></p>
                <p><strong>Ngày Đặt:</strong> <span id="detail-ngayDat"></span></p>
              </div>
              <div class="col-6 text-start">
                <p><strong>Khách Hàng:</strong> <span id="detail-tenKH"></span></p>
                <p><strong>SĐT:</strong> <span id="detail-sdtKH"></span></p>
              </div>
            </div>
            <div class="bill-details mb-4">
              <h5 class="fw-bold">CHI TIẾT ĐẶT SÂN</h5>
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>Tên Sân</th>
                    <th>Ngày Chơi</th>
                    <th>Giờ Chơi</th>
                    <th>Tình Trạng</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><span id="detail-tenSan"></span></td>
                    <td><span id="detail-ngayChoi"></span></td>
                    <td><span id="detail-gioChoi"></span></td>
                    <td><span id="detail-tinhTrang"></span></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="bill-payment mb-4">
              <h5 class="fw-bold">THÔNG TIN THANH TOÁN</h5>
              <p><strong>Phương Thức Thanh Toán:</strong> <span id="detail-phuongThuc"></span></p>
              <p><strong>Tổng Tiền:</strong> <span id="detail-tongTien"></span></p>
              <p><strong>Tổng Thanh Toán:</strong> <span id="detail-tongThanhToan"></span></p>
            </div>
            <div class="bill-footer text-center">
              <hr class="border-dashed">
              <p>Cảm ơn quý khách đã sử dụng dịch vụ của chúng tôi!</p>
              <p>Hotline hỗ trợ: 0123 456 789</p>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal cập nhật trạng thái -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel"
      aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-gradient-info text-white">
            <h5 class="modal-title" id="updateStatusModalLabel">Cập Nhật Trạng Thái</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form method="POST" id="updateStatusForm">
              <input type="hidden" name="update_maDon" id="update_maDon">
              <div class="mb-3">
                <label for="new_status" class="form-label">Chọn trạng thái mới:</label>
                <select name="new_status" id="new_status" class="form-select" required>
                  <option value="">-- Chọn trạng thái --</option>
                </select>
              </div>
              <button type="submit" class="btn btn-primary">Cập Nhật</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    $(document).ready(function () {
      $('.detail-btn').click(function () {
        const maDon = $(this).data('madon');
        const ngayDat = $(this).data('ngaydat');
        const ngayChoi = $(this).data('ngaychoi');
        const tongTien = $(this).data('tongtien');
        const tongThanhToan = $(this).data('tongthanhtoan');
        const tinhTrang = $(this).data('tinhtrang');
        const phuongThuc = $(this).data('phuongthuc');
        const tenKH = $(this).data('tenkh');
        const sdtKH = $(this).data('sdtkh');
        const tenSan = $(this).data('tensan');
        const gioChoi = $(this).data('giochoi');
        const tenKM = $(this).data('tenkm') ? $(this).data('tenkm') + ' (Giảm ' + $(this).data('giagiam') + ')' : 'Không có';
        const hinhAnh = $(this).data('hinhanh');

        $('#detail-maDon').text(maDon);
        $('#detail-ngayDat').text(ngayDat);
        $('#detail-ngayChoi').text(ngayChoi);
        $('#detail-tongTien').text(tongTien + ' VND');
        $('#detail-tongThanhToan').text(tongThanhToan + ' VND');
        $('#detail-tinhTrang').text(tinhTrang).removeClass().addClass(tinhTrang === 'Hoàn thành' ? 'text-success' : (tinhTrang === 'Đã thanh toán' ? 'text-warning' : (tinhTrang === 'Chờ xác nhận' ? 'text-primary' : 'text-danger')));
        $('#detail-phuongThuc').text(phuongThuc);
        $('#detail-tenKH').text(tenKH);
        $('#detail-sdtKH').text(sdtKH);
        $('#detail-tenSan').text(tenSan);
        $('#detail-gioChoi').text(gioChoi);
      });

      $('#updateStatusModal').on('show.bs.modal', function (event) {
        const button = $(event.relatedTarget);
        const maDon = button.data('madon');
        const tinhTrang = button.data('tinhtrang');
        const modal = $(this);
        modal.find('#update_maDon').val(maDon);
        const select = modal.find('#new_status');
        select.empty().append('<option value="">-- Chọn trạng thái --</option>');

        if (tinhTrang === 'Chờ xác nhận') {
          select.append('<option value="Đã thanh toán">Đã thanh toán</option>');
          select.append('<option value="Hủy đơn">Hủy đơn</option>');
        } else if (tinhTrang === 'Đã thanh toán') {
          select.append('<option value="Hoàn thành">Hoàn thành</option>');
          select.append('<option value="Hủy đơn">Hủy đơn</option>');
        }
      });

      $('#updateStatusForm').on('submit', function (e) {
        e.preventDefault();
        if (confirm(`Xác nhận cập nhật trạng thái đơn #${$('#update_maDon').val()}?`)) {
          this.submit();
        }
      });
    });
  </script>

  <style>
    .filter-section {
      background-color: #f8f9fa;
      border-radius: 8px;
      margin-bottom: 1.5rem;
      padding: 1.5rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .filter-form {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }

    .form-label {
      font-size: 0.9rem;
      color: #344767;
      margin-bottom: 0.25rem;
    }

    .filter-input {
      height: 38px;
      border-radius: 6px;
      border: 1px solid #ced4da;
      transition: border-color 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }

    .filter-input:focus {
      border-color: #3f57f7;
      box-shadow: 0 0 0 0.2rem rgba(63, 87, 247, 0.25);
    }

    .filter-btn {
      height: 38px;
      border-radius: 6px;
      padding: 0 1rem;
      font-size: 0.875rem;
      transition: background-color 0.2s ease-in-out;
    }

    .filter-btn:hover {
      background-color: #2f4cd6;
    }

    .input-group {
      align-items: stretch;
    }

    .input-group .form-control {
      border-top-right-radius: 0;
      border-bottom-right-radius: 0;
    }

    .input-group .filter-btn {
      border-top-left-radius: 0;
      border-bottom-left-radius: 0;
    }

    .page-item.active .page-link {
      z-index: 3;
      color: #fff;
      background-color: #3f57f7;
      border-color: #3f57f7;
    }

    .text-wrap {
      max-width: 100px;
      overflow-wrap: break-word;
      word-wrap: break-word;
      overflow: hidden;
    }

    @media (max-width: 767.98px) {
      .filter-section {
        padding: 1rem;
      }

      .filter-form {
        margin-bottom: 1rem;
      }

      .col-sm-6 {
        margin-bottom: 0.5rem;
      }
    }
  </style>

</body>

</html>

<?php mysqli_close($conn); ?>