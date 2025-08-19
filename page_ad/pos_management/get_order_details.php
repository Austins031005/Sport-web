<?php
header('Content-Type: text/html; charset=UTF-8');
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    error_log("get_order_details.php - Connection failed: " . mysqli_connect_error());
    echo "Lỗi kết nối cơ sở dữ liệu.";
    exit;
}

$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
error_log("get_order_details.php - Received order_id: $order_id");
if ($order_id <= 0) {
    error_log("get_order_details.php - Invalid order_id: $order_id");
    echo "Mã đơn hàng không hợp lệ.";
    exit;
}

// Fetch order details
$query = "SELECT d.*, k.tenKM 
          FROM dondatsan d 
          LEFT JOIN khuyenmai k ON d.maKM = k.maKM 
          WHERE d.maDon = ? AND d.loaiDon = 'POS'";
$stmt = $conn->prepare($query);
if (!$stmt) {
    error_log("get_order_details.php - Prepare failed: " . $conn->error);
    echo "Lỗi truy vấn cơ sở dữ liệu.";
    exit;
}
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if (!$order) {
    error_log("get_order_details.php - Order not found for order_id: $order_id");
    echo "Không tìm thấy đơn hàng.";
    exit;
}
error_log("get_order_details.php - Order found: " . json_encode($order));

// Fetch courts
$query_courts = "SELECT c.*, s.tenSan 
                 FROM chitiethoadon c 
                 JOIN san s ON c.maSan = s.maSan 
                 WHERE c.maDon = ?";
$stmt_courts = $conn->prepare($query_courts);
if (!$stmt_courts) {
    error_log("get_order_details.php - Courts prepare failed: " . $conn->error);
    echo "Lỗi truy vấn sân.";
    exit;
}
$stmt_courts->bind_param("i", $order_id);
$stmt_courts->execute();
$courts = $stmt_courts->get_result();
error_log("get_order_details.php - Courts found: " . $courts->num_rows);

// Fetch services
$query_services = "SELECT * FROM dichvuthem WHERE maDon = ?";
$stmt_services = $conn->prepare($query_services);
if (!$stmt_services) {
    error_log("get_order_details.php - Services prepare failed: " . $conn->error);
    echo "Lỗi truy vấn dịch vụ.";
    exit;
}
$stmt_services->bind_param("i", $order_id);
$stmt_services->execute();
$services = $stmt_services->get_result();
error_log("get_order_details.php - Services found: " . $services->num_rows);

$output = '<div class="order-details-card">';
$output .= '<h6>Thông tin đơn hàng</h6>';
$output .= '<ul>';
$output .= '<li><span class="item-name">Mã đơn:</span><span>' . htmlspecialchars($order['maDon']) . '</span></li>';
$output .= '<li><span class="item-name">Ngày đặt:</span><span>' . htmlspecialchars(date('d/m/Y H:i', strtotime($order['ngayDat']))) . '</span></li>';
$output .= '<li><span class="item-name">Ngày chơi:</span><span>' . htmlspecialchars(date('d/m/Y', strtotime($order['ngayChoi']))) . '</span></li>';
$output .= '<li><span class="item-name">Khuyến mãi:</span><span>' . htmlspecialchars($order['tenKM'] ?? 'Không có') . '</span></li>';
$output .= '<li><span class="item-name">Phương thức thanh toán:</span><span>' . htmlspecialchars($order['phuongThucThanhToan']) . '</span></li>';
$output .= '<li><span class="item-name">Trạng thái:</span><span class="' . ($order['tinhTrang'] == 'Chờ xác nhận' ? 'status-pending' : 'status-completed') . '">' . htmlspecialchars($order['tinhTrang']) . '</span></li>';
$output .= '</ul></div>';

$output .= '<div class="order-details-card">';
$output .= '<h6>Sân đặt</h6>';
$output .= '<ul>';
if ($courts->num_rows > 0) {
    while ($court = $courts->fetch_assoc()) {
        $output .= '<li><span class="item-name">' . htmlspecialchars($court['tenSan']) . ' - ' . htmlspecialchars($court['gioChoi']) . '</span>';
        $output .= '<span class="item-price">' . number_format($court['giaSan'], 0, ',', '.') . ' VND</span></li>';
    }
} else {
    $output .= '<li><span class="item-name">Không có sân được đặt.</span></li>';
}
$output .= '</ul></div>';

$output .= '<div class="order-details-card">';
$output .= '<h6>Dịch vụ thêm</h6>';
$output .= '<ul>';
if ($services->num_rows > 0) {
    while ($service = $services->fetch_assoc()) {
        $output .= '<li><span class="item-name">' . htmlspecialchars($service['tenDichVu']) . '</span>';
        $output .= '<span class="item-price">' . number_format($service['giaTien'], 0, ',', '.') . ' VND</span></li>';
    }
} else {
    $output .= '<li><span class="item-name">Không có dịch vụ thêm.</span></li>';
}
$output .= '</ul></div>';

error_log("get_order_details.php - Output generated for order_id: $order_id");
echo $output;

$stmt->close();
$stmt_courts->close();
$stmt_services->close();
mysqli_close($conn);
?>