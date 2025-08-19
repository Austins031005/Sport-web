<?php
session_start();

// Database connection
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

/* ------------------------------------------------------------------ */
/*  BILL VARIABLES                                                   */
/* ------------------------------------------------------------------ */
$bill_html = '';   // Contains bill markup
$showBillModal = false; // Flag to display bill modal after page render

/* ------------------------------------------------------------------ */
/*  CHECK EMPLOYEE LOGIN FOR LOCK/CONFIRM                            */
/* ------------------------------------------------------------------ */
if (!isset($_SESSION['maNV']) && (isset($_POST['lock_order']) || isset($_POST['confirm_payment']))) {
    echo "<script>alert('Vui lòng đăng nhập nhân viên!');window.location.href = 'login.php';</script>";
    exit;
}

/* ------------------------------------------------------------------ */
/*  INITIALIZE SESSION BOOKING                                       */
/* ------------------------------------------------------------------ */
function initializeBookingSession()
{
    return [
        'courts' => [],
        'date' => date('Y-m-d'),
        'selected_court' => null,
        'total_price' => 0,
        'discount' => ['amount' => 0, 'code' => '', 'type' => '', 'name' => ''],
        'services' => [],
        'order_id' => null,
        'payment_method' => null,
        'final_price' => 0
    ];
}

if (!isset($_SESSION['booking']) || !is_array($_SESSION['booking'])) {
    $_SESSION['booking'] = initializeBookingSession();
}

/* ------------------------------------------------------------------ */
/*  RESET / LOAD TEMPORARY ORDER FOR EDITING                          */
/* ------------------------------------------------------------------ */

/* 1. RESET BOOKING SESSION KHI TRANG MỚI (KHÔNG EDIT, KHÔNG TƯƠNG TÁC) */
if (
    $_SERVER['REQUEST_METHOD'] === 'GET'          // chỉ khi load trang GET
    && !isset($_GET['edit_order'])
) {            // và không có tham số edit
    $_SESSION['booking'] = initializeBookingSession();
}

/* 2. XOÁ order_id KHI KHÔNG Ở CHẾ ĐỘ CHỈNH SỬA */
if (!isset($_GET['edit_order'])) {
    $_SESSION['booking']['order_id'] = null;
}

/* 3. LOAD TEMP ORDER CHỈ **MỘT LẦN** (khi GET đầu tiên) */
if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit_order'])
    && (empty($_SESSION['booking']['order_id'])        // chưa nạp trước đó
        || $_SESSION['booking']['order_id'] != (int) $_GET['edit_order'])
) {

    $order_id = (int) $_GET['edit_order'];

    /* --- LẤY THÔNG TIN ĐƠN CHỜ XÁC NHẬN --- */
    $query = "SELECT * FROM dondatsan WHERE maDon = ? AND tinhTrang = 'Chờ xác nhận'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        /* -------------------- DISCOUNT -------------------- */
        $discount = [
            'amount' => $row['tongTien'] - $row['tongThanhToan'],
            'code' => $row['maKM'] ?? '',
            'type' => '',
            'name' => ''
        ];

        if (!empty($row['maKM'])) {
            $promo_query = "SELECT tenKM, loaiGiamGia, giaGiam 
                            FROM khuyenmai 
                            WHERE maKM = ? AND trangThai = 1";
            $promo_stmt = $conn->prepare($promo_query);
            $promo_stmt->bind_param("s", $row['maKM']);
            $promo_stmt->execute();
            $promo_res = $promo_stmt->get_result();
            if ($promo = $promo_res->fetch_assoc()) {
                $discount['name'] = $promo['tenKM'];
                $discount['type'] = $promo['loaiGiamGia'];
                $discount['amount'] = ($promo['loaiGiamGia'] === 'Phần trăm')
                    ? $row['tongTien'] * ($promo['giaGiam'] / 100)
                    : $promo['giaGiam'];
            }
            $promo_stmt->close();
        }

        /* -------------------- KHỞI TẠO SESSION BOOKING -------------------- */
        $_SESSION['booking'] = [
            'courts' => [],
            'date' => $row['ngayChoi'],
            'selected_court' => null,
            'total_price' => $row['tongTien'],
            'discount' => $discount,
            'services' => [],
            'order_id' => $order_id,
            'payment_method' => $row['phuongThucThanhToan'],
            'final_price' => $row['tongThanhToan']
        ];

        /* -------------------- NẠP SÂN -------------------- */
        $q_courts = "SELECT c.*, s.tenSan
                     FROM chitiethoadon c
                     JOIN san s ON c.maSan = s.maSan
                     WHERE c.maDon = ?";
        $st_courts = $conn->prepare($q_courts);
        $st_courts->bind_param("i", $order_id);
        $st_courts->execute();
        $res_courts = $st_courts->get_result();
        while ($c = $res_courts->fetch_assoc()) {
            $court_name = $c['tenSan'];
            if (!isset($_SESSION['booking']['courts'][$court_name])) {
                $_SESSION['booking']['courts'][$court_name] = [];
            }
            $_SESSION['booking']['courts'][$court_name][] = [
                'time' => $c['gioChoi'],
                'price' => $c['giaSan']
            ];
        }
        $st_courts->close();

        /* -------------------- NẠP DỊCH VỤ -------------------- */
        $q_services = "SELECT * FROM dichvuthem WHERE maDon = ?";
        $st_serv = $conn->prepare($q_services);
        $st_serv->bind_param("i", $order_id);
        $st_serv->execute();
        $res_serv = $st_serv->get_result();
        while ($s = $res_serv->fetch_assoc()) {
            $_SESSION['booking']['services'][] = [
                'type' => 'Dịch vụ khác',
                'name' => $s['tenDichVu'],
                'price' => $s['giaTien']
            ];
        }
        $st_serv->close();

    } else {
        $_SESSION['booking']['order_id'] = null;
        echo "<script>
                alert('Đơn hàng không tồn tại hoặc không thể chỉnh sửa (maDon: {$order_id})!');
                window.location.href = 'index_ad.php?pos_management';
              </script>";
        exit;
    }
    $stmt->close();
}


/* ------------------------------------------------------------------ */
/*  BILL GENERATION FUNCTION                                         */
/* ------------------------------------------------------------------ */
function generateBill($booking, $type = 'Tạm Tính', $order_id = null)
{
    $date = $booking['date'] ?? date('Y-m-d');
    $courts = $booking['courts'] ?? [];
    $services = $booking['services'] ?? [];
    $total_price = $booking['total_price'] ?? 0;
    $discount = $booking['discount'] ?? ['amount' => 0, 'code' => '', 'type' => '', 'name' => ''];
    $final_price = $booking['final_price'] ?? $total_price;
    $payment_method = $booking['payment_method'] ?? 'Chưa chọn';

    ob_start();
    ?>
    <div class="bill-modal" id="billModal">
        <div class="bill-content">
            <span class="close-modal" onclick="closeBillModal()">×</span>
            <div class="bill-header">
                <h3>A Plus</h3>
                <p class="small-text">12 Nguyễn Văn Bảo, Gò Vấp, HCM</p>
                <p class="small-text">Hotline: 0123456789</p>
                <p class="small-text">Ngày in: <?= date('d/m/Y H:i') ?></p>
                <h4><?= $type == 'Tạm Tính' ? 'Bill Tạm Tính' : 'Hóa Đơn Thanh Toán' ?></h4>
                <?php if ($order_id): ?>
                    <p class="small-text">Mã đơn: <?= htmlspecialchars($order_id, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
            <div class="bill-details">
                <p class="small-text">Ngày chơi: <?= date('d/m/Y', strtotime($date)) ?></p>
                <h5>Chi tiết đơn hàng</h5>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 20%;">Mục</th>
                            <th style="width: 50%;">Thông tin</th>
                            <th style="width: 30%;">Giá (VND)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courts as $court_name => $bookings): ?>
                            <tr>
                                <td>Sân</td>
                                <td>
                                    <?= htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') ?>
                                    (<?php
                                    $times = array_map(function ($b) {
                                        return htmlspecialchars($b['time'], ENT_QUOTES, 'UTF-8');
                                    }, $bookings);
                                    echo implode(', ', $times);
                                    ?>)
                                </td>
                                <td>
                                    <?php
                                    $total_court_price = array_sum(array_column($bookings, 'price'));
                                    echo number_format($total_court_price, 0, ',', '.');
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td>Dịch vụ</td>
                                <td>
                                    <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
                                    (<?= htmlspecialchars($service['type'], ENT_QUOTES, 'UTF-8') ?>)
                                </td>
                                <td><?= number_format($service['price'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="2" class="total-row">Tổng tiền</td>
                            <td class="total-row"><?= number_format($total_price, 0, ',', '.') ?></td>
                        </tr>
                        <?php if ($discount['amount'] > 0): ?>
                            <tr>
                                <td colspan="2">Khuyến mãi (<?= htmlspecialchars($discount['name'], ENT_QUOTES, 'UTF-8') ?>)
                                </td>
                                <td>-<?= number_format($discount['amount'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="2" class="total-row">Tổng thanh toán</td>
                            <td class="total-row"><?= number_format($final_price, 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
                <?php if ($type == 'Thanh Toán'): ?>
                    <p class="small-text">Phương thức: <?= htmlspecialchars($payment_method, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
            <div class="bill-footer">
                <button class="btn-print" onclick="printBill()">In hóa đơn</button>
                <button class="btn-close-bill" onclick="closeBillModal()">Đóng</button>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ------------------------------------------------------------------ */
/*  HANDLE POST REQUESTS                                             */
/* ------------------------------------------------------------------ */
function calculateTotalPrice($booking)
{
    $total = 0;

    foreach ($booking['courts'] as $court => $courtBookings) {
        foreach ($courtBookings as $item) {
            $total += (int) $item['price'];
        }
    }

    foreach ($booking['services'] as $service) {
        $total += (int) $service['price'];
    }

    return $total;
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Set booking date
    if (isset($_POST['date']) && !empty($_POST['date'])) {
        $date = date('Y-m-d', strtotime($_POST['date']));
        if ($date >= date('Y-m-d')) {
            $_SESSION['booking']['date'] = $date;
        }
    }

    // Set selected court
    if (isset($_POST['court'])) {
        $_SESSION['booking']['selected_court'] = mysqli_real_escape_string($conn, $_POST['court']);
    }

    // Add or remove time slot
    if (isset($_POST['time_slot']) && isset($_POST['price']) && isset($_SESSION['booking']['selected_court'])) {
        $selected_court = $_SESSION['booking']['selected_court'];
        $selected_time = $_POST['time_slot'];
        $price = (int) $_POST['price'];
        $date = $_SESSION['booking']['date'];

        // Validate if the time slot is already booked
        $stmt = $conn->prepare("SELECT maSan FROM san WHERE tenSan = ?");
        $stmt->bind_param("s", $selected_court);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $maSan = $row['maSan'];
            $query_booked = "SELECT khungGio FROM tinhtrangsan WHERE maSan = ? AND ngayDat = ? AND khungGio = ?";
            $stmt_booked = $conn->prepare($query_booked);
            $stmt_booked->bind_param("iss", $maSan, $date, $selected_time);
            $stmt_booked->execute();
            $result_booked = $stmt_booked->get_result();

            if ($result_booked->num_rows > 0) {
                echo "<script>alert('Khung giờ này đã được đặt, vui lòng chọn khung giờ khác.');window.location.href = window.location.href;</script>";
                $stmt_booked->close();
                $stmt->close();
                exit;
            }
            $stmt_booked->close();
        }
        $stmt->close();

        if (!isset($_SESSION['booking']['courts'][$selected_court])) {
            $_SESSION['booking']['courts'][$selected_court] = [];
        }

        $time_exists = false;
        foreach ($_SESSION['booking']['courts'][$selected_court] as $key => $booking_time) {
            if ($booking_time['time'] == $selected_time) {
                unset($_SESSION['booking']['courts'][$selected_court][$key]);
                $time_exists = true;
                break;
            }
        }

        if (!$time_exists) {
            $_SESSION['booking']['courts'][$selected_court][] = [
                'time' => $selected_time,
                'price' => $price
            ];
        }

        $_SESSION['booking']['courts'][$selected_court] = array_values($_SESSION['booking']['courts'][$selected_court]);
    }

    // Remove time slot
    if (isset($_POST['remove_time_slot']) && isset($_POST['court'])) {
        $court = mysqli_real_escape_string($conn, $_POST['court']);
        $time = mysqli_real_escape_string($conn, $_POST['remove_time_slot']);

        if (isset($_SESSION['booking']['courts'][$court])) {
            foreach ($_SESSION['booking']['courts'][$court] as $key => $booking_time) {
                if ($booking_time['time'] == $time) {
                    unset($_SESSION['booking']['courts'][$court][$key]);
                    break;
                }
            }
            $_SESSION['booking']['courts'][$court] = array_values($_SESSION['booking']['courts'][$court]);
        }
    }

    // Add service
    if (isset($_POST['add_service'])) {
        $service_type = $_POST['service_type'];
        $service_name = $_POST['service_name'];
        $service_price = (int) $_POST['service_price'];

        if (!empty($service_name) && $service_price > 0) {
            $_SESSION['booking']['services'][] = [
                'type' => $service_type,
                'name' => $service_name,
                'price' => $service_price
            ];
        }
    }

    // Remove service
    if (isset($_POST['remove_service'])) {
        $index = (int) $_POST['remove_service'];
        if (isset($_SESSION['booking']['services'][$index])) {
            unset($_SESSION['booking']['services'][$index]);
            $_SESSION['booking']['services'] = array_values($_SESSION['booking']['services']);
        }
    }

    // Apply promotion
    if (isset($_POST['apply_promotion']) && isset($_POST['promotion_id'])) {
        $discount_id = mysqli_real_escape_string($conn, $_POST['promotion_id']);
        $query = "SELECT * FROM khuyenmai WHERE maKM = ? AND trangThai = 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $discount_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $discount_amount = $row['giaGiam'];
            $discount_type = $row['loaiGiamGia'];
            $total_price = calculateTotalPrice($_SESSION['booking']);
            $discount_value = ($discount_type == 'Phần trăm') ?
                $total_price * ($discount_amount / 100) : $discount_amount;

            $_SESSION['booking']['discount'] = [
                'amount' => $discount_value,
                'code' => $row['maKM'],
                'type' => $discount_type,
                'name' => $row['tenKM']
            ];
            $_SESSION['booking']['final_price'] = $total_price - $discount_value;
        }
        $stmt->close();
    }

    // Remove promotion
    if (isset($_POST['remove_promotion'])) {
        $_SESSION['booking']['discount'] = ['amount' => 0, 'code' => '', 'type' => '', 'name' => ''];
        $_SESSION['booking']['final_price'] = calculateTotalPrice($_SESSION['booking']);
    }

    // Set payment method
    if (isset($_POST['payment_method'])) {
        $allowed_methods = ['Tiền mặt', 'Momo', 'Zalopay', 'Bank'];
        $method = mysqli_real_escape_string($conn, $_POST['payment_method']);
        if (in_array($method, $allowed_methods)) {
            $_SESSION['booking']['payment_method'] = $method;
        }
    }

    // Lock order or confirm payment
    if (isset($_POST['lock_order']) || isset($_POST['confirm_payment'])) {
        $total_price = calculateTotalPrice($_SESSION['booking']);
        $_SESSION['booking']['total_price'] = $total_price;
        $_SESSION['booking']['final_price'] = $total_price - ($_SESSION['booking']['discount']['amount'] ?? 0);

        $user = isset($_SESSION['maKH']) ? (int) $_SESSION['maKH'] : 1;
        $ngayDat = date('Y-m-d H:i:s');
        $ngayChoi = $_SESSION['booking']['date'];
        $tongTien = $total_price;
        $tinhTrang = isset($_POST['lock_order']) ? 'Chờ xác nhận' : 'Hoàn thành';
        $phuongThucThanhToan = $_SESSION['booking']['payment_method'] ?? 'Tiền mặt';
        $tongThanhToan = $_SESSION['booking']['final_price'];
        $maKM = $_SESSION['booking']['discount']['code'] ?: null;
        $loaiDon = "POS";
        $order_id = $_SESSION['booking']['order_id'];

        $conn->begin_transaction();
        try {
            if ($order_id && is_numeric($order_id) && $order_id > 0) {
                $stmt = $conn->prepare("SELECT maDon FROM dondatsan WHERE maDon = ? AND tinhTrang = 'Chờ xác nhận'");
                $stmt->bind_param("i", $order_id);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows === 0) {
                    $_SESSION['booking']['order_id'] = null;
                    throw new Exception("Đơn hàng không tồn tại hoặc không ở trạng thái Chờ xác nhận (maDon: $order_id)!");
                }

                if (empty($maKM)) {
                    $updateQuery = "
                        UPDATE dondatsan 
                        SET ngayDat = ?, ngayChoi = ?, tongTien = ?, tinhTrang = ?, phuongThucThanhToan = ?, 
                        tongThanhToan = ?, maKH = ?, maNV = ?, loaiDon = ?, maKM = NULL
                        WHERE maDon = ?";
                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("ssisssiisi", $ngayDat, $ngayChoi, $tongTien, $tinhTrang, $phuongThucThanhToan, $tongThanhToan, $user, $_SESSION['maNV'], $loaiDon, $order_id);
                } else {
                    $updateQuery = "
                        UPDATE dondatsan 
                        SET ngayDat = ?, ngayChoi = ?, tongTien = ?, tinhTrang = ?, phuongThucThanhToan = ?, 
                        tongThanhToan = ?, maKM = ?, maKH = ?, maNV = ?, loaiDon = ?
                        WHERE maDon = ?";
                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("ssissssiisi", $ngayDat, $ngayChoi, $tongTien, $tinhTrang, $phuongThucThanhToan, $tongThanhToan, $maKM, $user, $_SESSION['maNV'], $loaiDon, $order_id);
                }

                $stmt->execute();
                if ($stmt->affected_rows === 0) {
                    throw new Exception("Không thể cập nhật đơn hàng (maDon: $order_id)!");
                }

                $tables = ['chitiethoadon', 'dichvuthem', 'tinhtrangsan'];
                foreach ($tables as $table) {
                    $stmt = $conn->prepare("DELETE FROM $table WHERE maDon = ?");
                    $stmt->bind_param("i", $order_id);
                    $stmt->execute();
                }
            } else {
                if (empty($maKM)) {
                    $insertQuery = "
                        INSERT INTO dondatsan (ngayDat, ngayChoi, tongTien, tinhTrang, phuongThucThanhToan, tongThanhToan, maKH, maNV, loaiDon) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($insertQuery);
                    $stmt->bind_param("ssisssiis", $ngayDat, $ngayChoi, $tongTien, $tinhTrang, $phuongThucThanhToan, $tongThanhToan, $user, $_SESSION['maNV'], $loaiDon);
                } else {
                    $insertQuery = "
                        INSERT INTO dondatsan (ngayDat, ngayChoi, tongTien, tinhTrang, phuongThucThanhToan, tongThanhToan, maKM, maKH, maNV, loaiDon) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($insertQuery);
                    $stmt->bind_param("ssissssiis", $ngayDat, $ngayChoi, $tongTien, $tinhTrang, $phuongThucThanhToan, $tongThanhToan, $maKM, $user, $_SESSION['maNV'], $loaiDon);
                }

                $stmt->execute();
                if ($stmt->affected_rows === 0) {
                    throw new Exception("Không thể tạo đơn hàng mới!");
                }
                $order_id = $conn->insert_id;
                $_SESSION['booking']['order_id'] = $order_id;
            }

            foreach ($_SESSION['booking']['courts'] as $court_name => $bookings) {
                $stmt = $conn->prepare("SELECT maSan FROM san WHERE tenSan = ?");
                $stmt->bind_param("s", $court_name);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $maSan = $row['maSan'];
                    foreach ($bookings as $booking) {
                        $time = $booking['time'];
                        $price = $booking['price'];
                        $sqlChiTiet = "INSERT INTO chitiethoadon (maDon, maSan, gioChoi, giaSan) VALUES (?, ?, ?, ?)";
                        $stmtChiTiet = $conn->prepare($sqlChiTiet);
                        $stmtChiTiet->bind_param("iisi", $order_id, $maSan, $time, $price);
                        $stmtChiTiet->execute();
                        if ($stmtChiTiet->affected_rows === 0) {
                            throw new Exception("Không thể thêm chi tiết hóa đơn!");
                        }

                        $sqlTinhTrang = "INSERT INTO tinhtrangsan (maSan, khungGio, tinhTrang, ngayDat, maDon) VALUES (?, ?, 1, ?, ?)";
                        $stmtTinhTrang = $conn->prepare($sqlTinhTrang);
                        $stmtTinhTrang->bind_param("issi", $maSan, $time, $ngayChoi, $order_id);
                        $stmtTinhTrang->execute();
                        if ($stmtTinhTrang->affected_rows === 0) {
                            throw new Exception("Không thể thêm trạng thái sân!");
                        }
                    }
                }
                $stmt->close();
            }

            foreach ($_SESSION['booking']['services'] as $service) {
                $sqlDichVu = "INSERT INTO dichvuthem (maDon, tenDichVu, giaTien) VALUES (?, ?, ?)";
                $stmtDichVu = $conn->prepare($sqlDichVu);
                $stmtDichVu->bind_param("isi", $order_id, $service['name'], $service['price']);
                $stmtDichVu->execute();
                if ($stmtDichVu->affected_rows === 0) {
                    throw new Exception("Không thể thêm dịch vụ!");
                }
            }

            $conn->commit();
            $bill_type = isset($_POST['lock_order']) ? 'Tạm Tính' : 'Thanh Toán';
            $bill_html = generateBill($_SESSION['booking'], $bill_type, $order_id);
            $showBillModal = true;

            $_SESSION['booking'] = initializeBookingSession();
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Order processing error: " . $e->getMessage());
            echo "<script>alert('Lỗi: " . addslashes($e->getMessage()) . "');window.location.href = 'index_ad.php?pos';</script>";
            exit;
        }
    }

    // Clean up empty court bookings
    foreach ($_SESSION['booking']['courts'] as $court => $times) {
        if (empty($times)) {
            unset($_SESSION['booking']['courts'][$court]);
        }
    }

    // Update totals
    $total_price = calculateTotalPrice($_SESSION['booking']);
    $_SESSION['booking']['total_price'] = $total_price;
    $_SESSION['booking']['final_price'] = $total_price - ($_SESSION['booking']['discount']['amount'] ?? 0);
}

/* ------------------------------------------------------------------ */
/*  FETCH COURT AND PROMOTION DATA                                   */
/* ------------------------------------------------------------------ */
$booking = $_SESSION['booking'] ?? [];
$date = $booking['date'] ?? date('Y-m-d');
$courts = $booking['courts'] ?? [];
$services = $booking['services'] ?? [];
$selected_court = $booking['selected_court'] ?? null;
$total_price = $booking['total_price'] ?? 0;
$discount = $booking['discount'] ?? ['amount' => 0, 'code' => '', 'type' => '', 'name' => ''];
$final_price = $booking['final_price'] ?? $total_price;

$str = "SELECT maSan, tenSan FROM san";
$result = $conn->query($str);

$query = "SELECT * FROM khuyenmai WHERE trangThai = 1";
$promotions = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Đặt Sân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background: #e6ecf0;
            font-family: 'Roboto', sans-serif;
            color: #2c3e50;
            margin: 0;
            padding: 0;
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
            margin-left: 260px;
            padding: 20px;
            display: flex;
            max-width: calc(100% - 260px);
        }

        .court-section {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            flex-grow: 1;
            max-width: calc(100% - 620px);
        }

        .court-row {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .court-name {
            width: 150px;
            font-weight: 600;
            font-size: 16px;
            color: #2c3e50;
        }

        .time-slots-container {
            width: 100%;
            overflow-x: auto;
            scrollbar-width: thin;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x;
        }

        .time-slots-container::-webkit-scrollbar {
            height: 8px;
        }

        .time-slots-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .time-slots-container::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .time-slots-container::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        .time-slots {
            display: flex;
            width: max-content;
            padding-bottom: 10px;
            user-select: none;
        }

        .time-slot {
            display: inline-block;
            width: 80px;
            height: 60px;
            margin-right: 10px;
            text-align: center;
            padding-top: 10px;
            background: #dfe6e9;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid #b2bec3;
            flex-shrink: 0;
            line-height: 1.2;
        }

        .time-slot.past {
            background: #ff7675;
            color: white;
            cursor: not-allowed;
        }

        .time-slot.selected {
            background: #00b894;
            color: white;
        }

        .time-slot.available {
            background: #74b9ff;
            color: white;
        }

        .time-slot.booked {
            background: #636e72;
            color: white;
            cursor: not-allowed;
        }

        .time-slot:hover.available {
            background: #0984e3;
        }

        .aside-container {
            margin-left: 20px;
            display: flex;
            gap: 20px;
            width: 600px;
            flex-shrink: 0;
        }

        .order-summary,
        .cart-summary {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            width: 290px;
            flex-shrink: 0;
        }

        .btn-custom {
            background: #0984e3;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
        }

        .btn-custom:hover {
            background: #0765b1;
        }

        .btn-thanh-toan {
            background: #00b894;
            color: white;
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 5px;
        }

        .btn-khoa-don {
            background: #636e72;
            color: white;
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .btn-thanh-toan:hover,
        .btn-khoa-don:hover {
            opacity: 0.9;
        }

        .legend {
            margin-top: 10px;
            font-size: 14px;
            display: flex;
            gap: 15px;
        }

        .legend span {
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-right: 5px;
            border-radius: 3px;
        }

        .legend .past {
            background: #ff7675;
        }

        .legend .selected {
            background: #00b894;
        }

        .legend .available {
            background: #74b9ff;
        }

        .legend .booked {
            background: #636e72;
        }

        .btn-remove {
            color: #ff7675;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 16px;
            transition: color 0.2s;
        }

        .btn-remove:hover {
            color: #e63946;
        }

        .cart-icon {
            font-size: 40px;
            color: #ff7675;
        }

        .promotion-modal,
        .payment-modal,
        .service-modal,
        .bill-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .promotion-content,
        .payment-content,
        .service-content {
            position: relative;
            background: white;
            width: 90%;
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            border-radius: 12px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .bill-content {
            position: relative;
            background: white;
            width: 120mm !important;
            max-width: 120mm !important;
            margin: 5% auto;
            padding: 10mm;
            border-radius: 12px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
            font-size: 12pt;
        }

        .promotion-item,
        .payment-item {
            border: 2px solid #e9ecef;
            padding: 20px;
            margin: 15px 0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .promotion-item:hover,
        .payment-item:hover {
            border-color: #007bff;
            background: linear-gradient(145deg, #f8f9fa, #ffffff);
        }

        .promotion-item.selected,
        .payment-item.selected {
            border-color: #007bff;
            background: linear-gradient(145deg, #e7f1ff, #f8f9fa);
        }

        .close-modal {
            position: absolute;
            right: 10px;
            top: 10px;
            font-size: 20px;
            cursor: pointer;
            color: #dc3545;
            transition: color 0.2s;
        }

        .close-modal:hover {
            color: #b02a37;
        }

        .btn-apply {
            background: linear-gradient(145deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            width: 100%;
            margin-top: 15px;
        }

        .btn-close-modal {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            width: 100%;
            margin-top: 10px;
        }

        .promotion-badge {
            display: inline-flex;
            align-items: center;
            padding: 8px 15px;
            background: linear-gradient(145deg, #e7f1ff, #f8f9fa);
            color: #007bff;
            border-radius: 8px;
            margin-top: 10px;
        }

        .btn-remove-promotion {
            color: #dc3545;
            cursor: pointer;
            margin-left: 10px;
            font-size: 1.2rem;
        }

        .service-form .form-label {
            font-weight: 500;
            margin-bottom: 5px;
        }

        .service-form .form-control,
        .service-form .form-select {
            margin-bottom: 15px;
        }

        .cart-item {
            margin-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 10px;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item strong {
            display: block;
            margin-bottom: 8px;
            font-size: 1.1rem;
            color: #2c3e50;
        }

        .cart-item-details {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-info .court-name {
            font-weight: 600;
            font-size: 1rem;
            color: #2c3e50;
        }

        .cart-item-info .time-slot {
            display: block;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .cart-item-price {
            text-align: right;
            margin-left: 10px;
        }

        .cart-item-price .price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #e63946;
        }

        .cart-item-price .btn-remove {
            margin-top: 5px;
        }

        .bill-header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 5px;
        }

        .bill-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 20pt;
            font-weight: 700;
        }

        .bill-header p {
            margin: 1px 0;
            color: #6c757d;
            font-size: 10pt;
        }

        .bill-header .small-text {
            font-size: 8pt;
        }

        .bill-header h4 {
            margin: 3px 0;
            font-size: 14pt;
        }

        .bill-details {
            margin-bottom: 10px;
        }

        .bill-details p {
            margin: 2px 0;
            font-size: 10pt;
        }

        .bill-details .small-text {
            font-size: 8pt;
        }

        .bill-details h5 {
            font-size: 12pt;
            margin: 5px 0;
        }

        .bill-details table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            table-layout: fixed;
        }

        .bill-details th,
        .bill-details td {
            border: 1px solid #dee2e6;
            padding: 4px;
            text-align: left;
            word-break: break-word;
        }

        .bill-details th {
            background: #f1f3f5;
            font-weight: 600;
            color: #2c3e50;
        }

        .bill-details .total-row {
            font-weight: 700;
            background: #f8f9fa;
        }

        .bill-footer {
            text-align: center;
            margin-top: 10px;
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .btn-print,
        .btn-close-bill {
            background: #007bff;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 10pt;
        }

        .btn-close-bill {
            background: #6c757d;
        }

        .btn-print:hover {
            background: #0056b3;
        }

        .btn-close-bill:hover {
            background: #5c636a;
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
                border-collapse: collapse !important;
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
                <li class="nav-item"><a class="nav-link active" href="index_ad.php?pos"><i
                            class="fas fa-table-tennis"></i> Đặt sân</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management"><i
                            class="fas fa-clipboard-list"></i> Quản lý đơn POS</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management_onl"><i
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
            <div class="court-section">
                <div class="mb-3 d-flex align-items-center">
                    <label class="form-label me-3">Chọn ngày</label>
                    <form method="POST">
                        <input type="date" id="date" name="date" class="form-control w-auto d-inline-block"
                            value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()"
                            required>
                    </form>
                </div>
                <?php
                if (mysqli_num_rows($result) > 0) {
                    mysqli_data_seek($result, 0);
                    while ($row = mysqli_fetch_assoc($result)) {
                        $court_name = $row['tenSan'];
                        ?>
                        <div class="court-row">
                            <div class="court-name"><?= htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="time-slots-container">
                                <div class="time-slots" data-court="<?= htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php
                                    if ($date) {
                                        $query_masan = "SELECT maSan FROM san WHERE tenSan = ?";
                                        $stmt_masan = $conn->prepare($query_masan);
                                        $stmt_masan->bind_param("s", $court_name);
                                        $stmt_masan->execute();
                                        $result_masan = $stmt_masan->get_result();

                                        if ($row_masan = $result_masan->fetch_assoc()) {
                                            $maSan = $row_masan['maSan'];
                                            $query = "SELECT khungGioStart, khungGioEnd, giaKhoangCach, khoangCachGio FROM giasan WHERE maSan = ? ORDER BY khungGioStart";
                                            $stmt = $conn->prepare($query);
                                            $stmt->bind_param("i", $maSan);
                                            $stmt->execute();
                                            $result_slots = $stmt->get_result();

                                            $time_slots = [];
                                            while ($row_slot = $result_slots->fetch_assoc()) {
                                                $start = strtotime($row_slot['khungGioStart']);
                                                $end = strtotime($row_slot['khungGioEnd']);
                                                $interval = $row_slot['khoangCachGio'] * 60;
                                                $price = $row_slot['giaKhoangCach'];

                                                $current_date = date('Y-m-d');
                                                $current_time = strtotime(date('H:i'));

                                                for ($time = $start; $time < $end; $time += $interval) {
                                                    $slot_start = strtotime(date('H:i', $time));
                                                    $slot_end = strtotime(date('H:i', $time + $interval));

                                                    if ($date == $current_date && $slot_end <= $current_time) {
                                                        continue;
                                                    }
                                                    if ($date < $current_date) {
                                                        continue;
                                                    }

                                                    $time_slots[] = [
                                                        'time' => date('H:i', $time) . " - " . date('H:i', $time + $interval),
                                                        'price' => $price
                                                    ];
                                                }
                                            }

                                            $query_booked = "SELECT khungGio FROM tinhtrangsan WHERE maSan = ? AND ngayDat = ?";
                                            $stmt_booked = $conn->prepare($query_booked);
                                            $stmt_booked->bind_param("is", $maSan, $date);
                                            $stmt_booked->execute();
                                            $result_booked = $stmt_booked->get_result();

                                            $booked_times = [];
                                            while ($row_booked = $result_booked->fetch_assoc()) {
                                                $booked_times[] = $row_booked['khungGio'];
                                            }

                                            foreach ($time_slots as $slot) {
                                                $is_booked = in_array($slot['time'], $booked_times);
                                                $is_selected = false;

                                                if (isset($_SESSION['booking']['courts'][$court_name])) {
                                                    foreach ($_SESSION['booking']['courts'][$court_name] as $booking) {
                                                        if ($booking['time'] == $slot['time']) {
                                                            $is_selected = true;
                                                            break;
                                                        }
                                                    }
                                                }

                                                $time_class = $is_booked ? 'booked' : ($is_selected ? 'selected' : 'available');
                                                if ($date == date('Y-m-d') && strtotime(explode(" - ", $slot['time'])[0]) < $current_time) {
                                                    $time_class = 'past';
                                                }
                                                $time_parts = explode(" - ", $slot['time']);
                                                $display_time = $time_parts[0] . "<br>" . $time_parts[1];

                                                if ($is_booked) {
                                                    echo "<div class='time-slot $time_class' title='Đã có người đặt'>$display_time</div>";
                                                } elseif ($is_selected) {
                                                    echo "<div class='time-slot $time_class' title='Đã chọn' 
                                                            onclick=\"removeTimeSlot('" . htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') . "', '" . htmlspecialchars($slot['time'], ENT_QUOTES, 'UTF-8') . "')\">$display_time</div>";
                                                } else {
                                                    echo "<form method='POST' style='display:inline;'>
                                                              <input type='hidden' name='time_slot' value='" . htmlspecialchars($slot['time'], ENT_QUOTES, 'UTF-8') . "'>
                                                              <input type='hidden' name='court' value='" . htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') . "'>
                                                              <input type='hidden' name='price' value='{$slot['price']}'>
                                                              <button type='submit' class='time-slot $time_class' title='Chọn khung giờ'>$display_time</button>
                                                          </form>";
                                                }
                                            }
                                            $stmt_booked->close();
                                            $stmt->close();
                                        }
                                        $stmt_masan->close();
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php }
                }
                ?>
                <div class="legend mt-3">
                    <span class="past"></span>Thời gian đã qua
                    <span class="selected"></span>Đang chọn
                    <span class="available"></span>Trống
                    <span class="booked"></span>Đã có người đặt
                </div>
            </div>

            <div class="aside-container">
                <div class="cart-summary">
                    <h5><i class="fas fa-shopping-cart cart-icon"></i> Giỏ hàng</h5>
                    <?php if (!empty($courts) || !empty($services)): ?>
                        <div class="cart-items">
                            <?php if (!empty($courts)): ?>
                                <div class="cart-item">
                                    <strong>Sân đặt</strong>
                                    <?php foreach ($courts as $court_name => $bookings): ?>
                                        <?php foreach ($bookings as $booking): ?>
                                            <div class="cart-item-details">
                                                <div class="cart-item-info">
                                                    <span
                                                        class="court-name"><?= htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span
                                                        class="time-slot"><?= htmlspecialchars($booking['time'], ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                                <div class="cart-item-price">
                                                    <div class="price"><?= number_format($booking['price'], 0, ',', '.') ?> VND</div>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="court"
                                                            value="<?= htmlspecialchars($court_name, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="remove_time_slot"
                                                            value="<?= htmlspecialchars($booking['time'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <button type="submit" class="btn-remove"><i class="fas fa-times"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($services)): ?>
                                <div class="cart-item">
                                    <strong>Dịch vụ thêm</strong>
                                    <?php foreach ($services as $index => $service): ?>
                                        <div class="cart-item-details">
                                            <div class="cart-item-info">
                                                <span
                                                    class="court-name"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span
                                                    class="time-slot"><?= htmlspecialchars($service['type'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <div class="cart-item-price">
                                                <div class="price"><?= number_format($service['price'], 0, ',', '.') ?> VND</div>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="remove_service" value="<?= $index ?>">
                                                    <button type="submit" class="btn-remove"><i class="fas fa-times"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Chưa có khung giờ hoặc dịch vụ nào được chọn.</p>
                    <?php endif; ?>
                    <button class="btn btn-custom mt-3" onclick="openServiceModal()">Thêm dịch vụ</button>
                </div>

                <div class="order-summary">
                    <h5>Thanh toán</h5>
                    <div class="mb-3">
                        <label class="form-label">Tổng tiền</label>
                        <div class="input-group">
                            <input type="text" class="form-control"
                                value="<?= number_format($total_price, 0, ',', '.') ?> đ" readonly>
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="openPromotionModal()">Khuyến mãi</button>
                        </div>
                        <?php if ($discount['code'] && $discount['name']): ?>
                            <div class="promotion-badge">
                                <?= htmlspecialchars($discount['name'], ENT_QUOTES, 'UTF-8') ?>
                                <form method="POST" style="display: inline;"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa khuyến mãi này?');">
                                    <input type="hidden" name="remove_promotion" value="1">
                                    <button type="submit" class="btn-remove-promotion"
                                        style="border: none; background: none;">×</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Hình thức thanh toán</label>
                        <div class="input-group">
                            <input type="text" class="form-control"
                                value="<?= htmlspecialchars($_SESSION['booking']['payment_method'] ?? 'Chưa chọn', ENT_QUOTES, 'UTF-8') ?>"
                                readonly>
                            <button type="button" class="btn btn-outline-secondary"
                                onclick="openPaymentModal()">Thêm</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tổng phải thanh toán</label>
                        <input type="text" class="form-control"
                            value="<?= number_format($final_price, 0, ',', '.') ?> đ" readonly>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="lock_order" value="1">
                        <button type="submit" class="btn btn-khoa-don mb-2">Khóa đơn</button>
                    </form>
                    <form method="POST">
                        <input type="hidden" name="confirm_payment" value="1">
                        <button type="submit" class="btn btn-thanh-toan">Thanh toán</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Promotion Modal -->
    <div id="promotionModal" class="promotion-modal">
        <div class="promotion-content">
            <span class="close-modal" onclick="closePromotionModal()">×</span>
            <h5>Chọn khuyến mãi</h5>
            <form method="POST">
                <div id="promotion-list">
                    <?php
                    mysqli_data_seek($promotions, 0);
                    while ($promo = mysqli_fetch_assoc($promotions)):
                        ?>
                        <div class="promotion-item"
                            onclick="selectPromotion('<?php echo htmlspecialchars($promo['maKM'], ENT_QUOTES, 'UTF-8'); ?>', this)">
                            <h6><?php echo htmlspecialchars($promo['tenKM'], ENT_QUOTES, 'UTF-8'); ?></h6>
                            <p><?php echo htmlspecialchars($promo['noiDungChuongTrinh'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <strong class="text-danger">
                                <?php
                                if ($promo['loaiGiamGia'] == 'Phần trăm') {
                                    echo "Giảm " . $promo['giaGiam'] . "%";
                                } else {
                                    echo "Giảm " . number_format($promo['giaGiam'], 0, ',', '.') . "đ";
                                }
                                ?>
                            </strong>
                        </div>
                    <?php endwhile; ?>
                </div>
                <input type="hidden" name="promotion_id" id="selected_discount">
                <button type="submit" name="apply_promotion" class="btn-apply">Áp dụng khuyến mãi</button>
            </form>
        </div>
    </div>

    <!-- Payment Method Modal -->
    <div id="paymentModal" class="payment-modal">
        <div class="payment-content">
            <span class="close-modal" onclick="closePaymentModal()">×</span>
            <h5>Chọn hình thức thanh toán</h5>
            <form method="POST">
                <div id="payment-list">
                    <div class="payment-item" onclick="selectPayment('Tiền mặt', this)">
                        <h6>Tiền mặt</h6>
                        <p>Thanh toán bằng tiền mặt tại quầy</p>
                    </div>
                    <div class="payment-item" onclick="selectPayment('Momo', this)">
                        <h6>Momo</h6>
                        <p>Thanh toán qua ví Momo</p>
                    </div>
                    <div class="payment-item" onclick="selectPayment('Zalopay', this)">
                        <h6>Zalopay</h6>
                        <p>Thanh toán qua ví Zalopay</p>
                    </div>
                    <div class="payment-item" onclick="selectPayment('Bank', this)">
                        <h6>Chuyển khoản ngân hàng</h6>
                        <p>Thanh toán qua chuyển khoản ngân hàng</p>
                    </div>
                </div>
                <input type="hidden" name="payment_method" id="selected_payment">
                <button type="submit" class="btn-apply">Áp dụng</button>
            </form>
        </div>
    </div>

    <!-- Service Modal -->
    <div id="serviceModal" class="service-modal">
        <div class="service-content">
            <span class="close-modal" onclick="closeServiceModal()">×</span>
            <h5>Thêm dịch vụ</h5>
            <form method="POST" class="service-form">
                <div>
                    <label class="form-label">Loại dịch vụ</label>
                    <select name="service_type" class="form-select" required>
                        <option value="Thêm giờ">Thêm giờ</option>
                        <option value="Đồ uống">Đồ uống</option>
                        <option value="Đồ ăn">Đồ ăn</option>
                        <option value="Thuê vợt">Thuê vợt</option>
                        <option value="Dịch vụ khác">Dịch vụ khác</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Tên dịch vụ</label>
                    <input type="text" name="service_name" class="form-control" placeholder="Nhập tên dịch vụ" required>
                </div>
                <div>
                    <label class="form-label">Giá tiền</label>
                    <input type="number" name="service_price" class="form-control" placeholder="Nhập giá tiền" min="0"
                        required>
                </div>
                <button type="submit" name="add_service" class="btn-apply">Thêm dịch vụ</button>
                <button type="button" class="btn-close-modal" onclick="closeServiceModal()">Đóng</button>
            </form>
        </div>
    </div>

    <?php if ($showBillModal && $bill_html) {
        echo $bill_html;
    } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const timeSlotContainers = document.querySelectorAll('.time-slots-container');
            let isSyncing = false;

            timeSlotContainers.forEach(container => {
                container.addEventListener('scroll', function () {
                    if (!isSyncing) {
                        isSyncing = true;
                        const scrollLeft = this.scrollLeft;
                        timeSlotContainers.forEach(otherContainer => {
                            if (otherContainer !== this) {
                                otherContainer.scrollLeft = scrollLeft;
                            }
                        });
                        isSyncing = false;
                    }
                });
            });

            const dateInput = document.getElementById('date');
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const formattedToday = `${yyyy}-${mm}-${dd}`;

            if (!dateInput.value) {
                dateInput.value = formattedToday;
                dateInput.form.submit();
            }

            dateInput.min = formattedToday;

            <?php if ($showBillModal): ?>
                const billModal = document.getElementById('billModal');
                if (billModal) {
                    billModal.style.display = 'block';
                }
            <?php endif; ?>
        });

        function removeTimeSlot(court, time) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            const courtInput = document.createElement('input');
            courtInput.type = 'hidden';
            courtInput.name = 'court';
            courtInput.value = court;
            const timeInput = document.createElement('input');
            timeInput.type = 'hidden';
            timeInput.name = 'remove_time_slot';
            timeInput.value = time;
            form.appendChild(courtInput);
            form.appendChild(timeInput);
            document.body.appendChild(form);
            form.submit();
        }

        function openPromotionModal(event) {
            if (event) event.preventDefault();
            document.getElementById('promotionModal').style.display = 'block';
        }

        function closePromotionModal() {
            document.getElementById('promotionModal').style.display = 'none';
        }

        function selectPromotion(promotionId, element) {
            document.querySelectorAll('.promotion-item').forEach(item => item.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selected_discount').value = promotionId;
        }

        function openPaymentModal(event) {
            if (event) event.preventDefault();
            document.getElementById('paymentModal').style.display = 'block';
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }

        function selectPayment(method, element) {
            document.querySelectorAll('.payment-item').forEach(item => item.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selected_payment').value = method;
        }

        function openServiceModal(event) {
            if (event) event.preventDefault();
            document.getElementById('serviceModal').style.display = 'block';
        }

        function closeServiceModal() {
            document.getElementById('serviceModal').style.display = 'none';
        }

        function printBill() {
            const billModal = document.getElementById('billModal');
            if (billModal && billModal.style.display === 'block') {
                window.print();
            }
        }

        function closeBillModal() {
            const billModal = document.getElementById('billModal');
            if (billModal) {
                billModal.style.display = 'none';
                window.location.href = 'index_ad.php?pos_management';
            }
        }

        window.onclick = function (event) {
            const promotionModal = document.getElementById('promotionModal');
            const paymentModal = document.getElementById('paymentModal');
            const serviceModal = document.getElementById('serviceModal');
            const billModal = document.getElementById('billModal');
            if (event.target === promotionModal) {
                closePromotionModal();
            }
            if (event.target === paymentModal) {
                closePaymentModal();
            }
            if (event.target === serviceModal) {
                closeServiceModal();
            }
            if (event.target === billModal) {
                closeBillModal();
            }
        };
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Khôi phục vị trí cuộn
            document.querySelectorAll('.time-slots-container').forEach((container, idx) => {
                const key = 'tscroll_' + idx;
                const saved = sessionStorage.getItem(key);
                if (saved !== null) container.scrollLeft = +saved;

                // Lưu vị trí mỗi khi cuộn
                container.addEventListener('scroll', () => {
                    sessionStorage.setItem(key, container.scrollLeft);
                });
            });
        });
    </script>
</body>

</html>
<?php mysqli_close($conn); ?>