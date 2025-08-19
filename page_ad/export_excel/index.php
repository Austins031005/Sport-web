<?php
// Tắt tất cả output
ini_set('display_errors', 0);
error_reporting(0);

// Sử dụng đường dẫn tuyệt đối thay vì đường dẫn tương đối
$root_path = $_SERVER['DOCUMENT_ROOT'] . '/cnm/sport-web/';
require $root_path . 'vendor/autoload.php';

// Bắt đầu session và output buffering
session_start();

// Kiểm tra extension ZIP
if (!extension_loaded('zip')) {
    echo "<h2>Cảnh báo: Extension ZIP chưa được cài đặt!</h2>";
    echo "<p>PhpSpreadsheet cần extension ZIP để hoạt động. Vui lòng kích hoạt extension ZIP trong file php.ini:</p>";
    echo "<ol>";
    echo "<li>Mở file php.ini trong thư mục C:\\xampp\\php\\</li>";
    echo "<li>Tìm dòng <code>;extension=zip</code> và bỏ dấu ; ở đầu dòng</li>";
    echo "<li>Lưu file và khởi động lại Apache</li>";
    echo "</ol>";
    exit();
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Kiểm tra đăng nhập và quyền
if (!isset($_SESSION['login_ad'])) {
    header("Location: " . $root_path . "index_ad.php?login");
    exit();
}

$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn)
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
mysqli_set_charset($conn, "utf8");

// Kiểm tra quyền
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

function hasPermission($perm, $permissions) {
    return in_array(trim($perm), array_map('trim', $permissions));
}

if (!hasPermission('Xem báo cáo cuối ngày', $permissions)) {

    die("Bạn không có quyền truy cập vào báo cáo!");
}

// Lấy ngày từ tham số
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Truy vấn lấy thông tin về người lập báo cáo
$queryUser = "
    SELECT nd.ten
    FROM nguoidung nd
    WHERE nd.maNguoiDung = ?";
$stmtUser = mysqli_prepare($conn, $queryUser);
mysqli_stmt_bind_param($stmtUser, "i", $maNguoiDung);
mysqli_stmt_execute($stmtUser);
$resultUser = mysqli_stmt_get_result($stmtUser);
$userData = mysqli_fetch_assoc($resultUser);
$reporterName = $userData['ten'] ?? 'Admin';

// Truy vấn dữ liệu
$queryOrders = "
    SELECT 
        dds.maDon,
        dds.ngayChoi,
        dds.ngayDat,
        dds.tongTien,
        dds.tongThanhToan,
        dds.tinhTrang,
        nd_kh.ten AS tenKhachHang,
        nd_kh.sdt AS sdtKhachHang,
        km.giaGiam,
        km.maKM
    FROM dondatsan dds
    JOIN khachhang kh ON dds.maKH = kh.maKH
    JOIN nguoidung nd_kh ON kh.maNguoiDung = nd_kh.maNguoiDung
    LEFT JOIN khuyenmai km ON dds.maKM = km.maKM
    WHERE DATE(dds.ngayDat) = ?";

// Thêm điều kiện lọc theo trạng thái nếu được chỉ định
if ($status !== 'all') {
    $queryOrders .= " AND dds.tinhTrang = ?";
}
$queryOrders .= " ORDER BY dds.maDon ASC";

$stmtOrders = mysqli_prepare($conn, $queryOrders);
if ($status !== 'all') {
    mysqli_stmt_bind_param($stmtOrders, "ss", $date, $status);
} else {
    mysqli_stmt_bind_param($stmtOrders, "s", $date);
}
mysqli_stmt_execute($stmtOrders);
$resultOrders = mysqli_stmt_get_result($stmtOrders);

try {
    // Tạo file Excel mới
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('BaoCao');

    // Thiết lập tiêu đề
    $sheet->setCellValue('A1', 'BÁO CÁO DOANH THU NGÀY ' . date('d/m/Y', strtotime($date)));
    $sheet->mergeCells('A1:I1');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Thêm thông tin người lập báo cáo
    $sheet->setCellValue('A2', 'Người lập báo cáo: ' . $reporterName);
    $sheet->mergeCells('A2:C2');
    $sheet->setCellValue('G2', 'Ngày lập: ' . date('d/m/Y H:i:s'));
    $sheet->mergeCells('G2:I2');
    
    // Filter status info
    $statusText = ($status === 'all') ? 'Tất cả trạng thái' : 'Trạng thái: ' . $status;
    $sheet->setCellValue('D2', $statusText);
    $sheet->mergeCells('D2:F2');

    // Thiết lập header
    $headers = ['Mã Đơn', 'Khách Hàng', 'Điện Thoại', 'Ngày Đặt', 'Ngày Chơi', 'Sân & Giờ', 'Mã KM', 'Giảm', 'Tổng Tiền', 'Tổng (Sau KM)'];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '3', $header);
        $sheet->getStyle($col . '3')->getFont()->setBold(true);
        $sheet->getStyle($col . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $col++;
    }

    // Đổ dữ liệu
    $row = 4;
    $totalOrders = $totalRevenue = $totalPaid = $totalDiscount = 0;

    while ($order = mysqli_fetch_assoc($resultOrders)) {
        // Lấy chi tiết sân
        $queryDetails = "
            SELECT s.tenSan, cthd.gioChoi
            FROM chitiethoadon cthd
            JOIN san s ON cthd.maSan = s.maSan
            WHERE cthd.maDon = ?";
        $stmtDetails = mysqli_prepare($conn, $queryDetails);
        mysqli_stmt_bind_param($stmtDetails, "i", $order['maDon']);
        mysqli_stmt_execute($stmtDetails);
        $resultDetails = mysqli_stmt_get_result($stmtDetails);

        $details = [];
        while ($d = mysqli_fetch_assoc($resultDetails)) {
            $details[] = $d['tenSan'] . ' (' . $d['gioChoi'] . ')';
        }
        $detailsStr = implode("\n", $details);

        // Đổ dữ liệu vào Excel
        $sheet->setCellValue('A' . $row, $order['maDon']);
        $sheet->setCellValue('B' . $row, $order['tenKhachHang']);
        $sheet->setCellValue('C' . $row, $order['sdtKhachHang']);
        $sheet->setCellValue('D' . $row, date('d/m/Y', strtotime($order['ngayDat'])));
        $sheet->setCellValue('E' . $row, date('d/m/Y', strtotime($order['ngayChoi'])));
        $sheet->setCellValue('F' . $row, $detailsStr);
        $sheet->setCellValue('G' . $row, $order['maKM'] ? $order['maKM'] : '-');
        $sheet->setCellValue('H' . $row, $order['giaGiam'] ? number_format($order['giaGiam'], 0, ',', '.') . ' VND' : '-');
        $sheet->setCellValue('I' . $row, number_format($order['tongTien'], 0, ',', '.') . ' VND');
        $sheet->setCellValue('J' . $row, number_format($order['tongThanhToan'], 0, ',', '.') . ' VND');

        // Định dạng text alignment cho cell chứa nhiều dòng
        $sheet->getStyle('F' . $row)->getAlignment()->setWrapText(true);

        // Cập nhật tổng
        $totalOrders++;
        $totalRevenue += $order['tongTien'];
        $totalPaid += $order['tongThanhToan'];
        $totalDiscount += $order['giaGiam'] ?? 0;

        $row++;
    }

    // Thêm dòng tổng cộng
    $sheet->setCellValue('A' . $row, 'TỔNG CỘNG');
    $sheet->mergeCells('A' . $row . ':G' . $row);
    $sheet->setCellValue('H' . $row, number_format($totalDiscount, 0, ',', '.') . ' VND');
    $sheet->setCellValue('I' . $row, number_format($totalRevenue, 0, ',', '.') . ' VND');
    $sheet->setCellValue('J' . $row, number_format($totalPaid, 0, ',', '.') . ' VND');

    // Định dạng dòng tổng cộng
    $sheet->getStyle('A' . $row . ':J' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row . ':J' . $row)->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setRGB('FFFF00');
    
    // Thêm thông tin thống kê
    $row += 2;
    $sheet->setCellValue('A' . $row, 'THỐNG KÊ:');
    $sheet->getStyle('A' . $row)->getFont()->setBold(true);
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Tổng số đơn:');
    $sheet->setCellValue('B' . $row, $totalOrders);
    
    $row++;
    $sheet->setCellValue('A' . $row, 'Tổng doanh thu:');
    $sheet->setCellValue('B' . $row, number_format($totalPaid, 0, ',', '.') . ' VND');

    // Tự động điều chỉnh độ rộng cột
    foreach (range('A', 'J') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Thiết lập border cho toàn bộ bảng dữ liệu
    $dataLastRow = $row - 3; // Trừ đi 3 dòng thống kê phía dưới
    $sheet->getStyle('A3:J' . $dataLastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

    // Thư mục để lưu file
    $uploadDir = $root_path . 'uploads/excel/';
    
    // Tạo thư mục nếu chưa tồn tại
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Tạo tên file với timestamp để tránh trùng lặp
    $fileName = 'BaoCao_' . date('Ymd_His') . '.xlsx';
    $filePath = $uploadDir . $fileName;
    
    // Lưu file
    $writer = new Xlsx($spreadsheet);
    $writer->save($filePath);
    
    // Chuyển hướng về trang hiện tại với thông báo thành công
    echo '<div style="margin:20px; padding:20px; background:#f8f9fa; border-radius:5px; text-align:center;">';
    echo '<h2 style="color:#28a745;">Xuất báo cáo thành công!</h2>';
    echo '<p>File của bạn đã được tạo thành công. Nhấp vào liên kết bên dưới để tải xuống:</p>';
    echo '<p><a href="/cnm/sport-web/uploads/excel/' . $fileName . '" style="display:inline-block; padding:10px 20px; background:#007bff; color:#fff; text-decoration:none; border-radius:4px; margin-top:10px;">Tải xuống Excel</a></p>';
    echo '<p><a href="javascript:history.back()" style="display:inline-block; margin-top:15px; color:#6c757d;">Quay lại trang báo cáo</a></p>';
    echo '</div>';
} catch (Exception $e) {
    echo '<div style="margin:20px; padding:20px; background:#f8d7da; border-radius:5px; text-align:center;">';
    echo '<h2 style="color:#dc3545;">Lỗi khi tạo báo cáo</h2>';
    echo '<p>' . $e->getMessage() . '</p>';
    echo '<p><a href="javascript:history.back()" style="display:inline-block; margin-top:15px; color:#6c757d;">Quay lại trang báo cáo</a></p>';
    echo '</div>';
} finally {
    if (isset($conn)) {
        mysqli_close($conn);
    }
}
?> 