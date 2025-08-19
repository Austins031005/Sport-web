<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!$conn) {
    http_response_code(500);
    echo "Lỗi kết nối cơ sở dữ liệu";
    exit;
}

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
    <!DOCTYPE html>
    <html lang="vi">

    <head>
        <meta charset="UTF-8">
        <title>Hóa Đơn</title>
        <style>
            .bill-content {
                position: relative;
                background: white;
                width: 80mm;
                max-width: 80mm;
                margin: 0;
                padding: 3mm;
                font-size: 7pt;
                font-family: Arial, sans-serif;
                overflow: hidden;
                height: auto;
                page-break-after: avoid;
                page-break-inside: avoid;
            }

            .bill-header {
                text-align: center;
                border-bottom: 1px solid #000;
                padding-bottom: 1.5mm;
                margin-bottom: 1.5mm;
                page-break-inside: avoid;
            }

            .bill-header h3 {
                font-size: 9pt;
                margin: 0 0 0.3mm;
            }

            .bill-header p {
                font-size: 5.5pt;
                margin: 0.1mm 0;
                line-height: 1.1;
            }

            .bill-header h4 {
                font-size: 7pt;
                margin: 0.3mm 0;
            }

            .bill-details {
                margin-bottom: 2mm;
                page-break-inside: avoid;
            }

            .bill-details p {
                font-size: 5.5pt;
                margin: 0.1mm 0;
                line-height: 1.1;
            }

            .bill-details h5 {
                font-size: 7pt;
                margin: 0.5mm 0;
            }

            .bill-details table {
                font-size: 5.5pt;
                border-collapse: collapse;
                table-layout: fixed;
                width: 100%;
                margin: 0;
                page-break-inside: avoid;
            }

            .bill-details th,
            .bill-details td {
                border: 1px solid #000;
                padding: 0.8mm;
                word-break: break-word;
                line-height: 1.0;
                vertical-align: top;
            }

            .bill-details th {
                background: none;
            }

            .bill-details .total-row {
                font-weight: bold;
            }

            .bill-footer,
            .close-modal {
                display: none;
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
            }
        </style>
    </head>

    <body>
        <div class="bill-content">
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
        </div>
    </body>

    </html>
    <?php
    return ob_get_clean();
}

if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    http_response_code(400);
    echo "Mã đơn hàng không hợp lệ";
    exit;
}

$order_id = (int) $_GET['order_id'];
$query = "SELECT * FROM dondatsan WHERE maDon = ? AND loaiDon = 'POS'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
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

    $booking = [
        'courts' => [],
        'date' => $row['ngayChoi'],
        'total_price' => $row['tongTien'],
        'discount' => $discount,
        'services' => [],
        'order_id' => $order_id,
        'payment_method' => $row['phuongThucThanhToan'],
        'final_price' => $row['tongThanhToan']
    ];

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
        if (!isset($booking['courts'][$court_name])) {
            $booking['courts'][$court_name] = [];
        }
        $booking['courts'][$court_name][] = [
            'time' => $c['gioChoi'],
            'price' => $c['giaSan']
        ];
    }
    $st_courts->close();

    $q_services = "SELECT * FROM dichvuthem WHERE maDon = ?";
    $st_serv = $conn->prepare($q_services);
    $st_serv->bind_param("i", $order_id);
    $st_serv->execute();
    $res_serv = $st_serv->get_result();
    while ($s = $res_serv->fetch_assoc()) {
        $booking['services'][] = [
            'type' => 'Dịch vụ khác',
            'name' => $s['tenDichVu'],
            'price' => $s['giaTien']
        ];
    }
    $st_serv->close();

    $bill_type = $row['tinhTrang'] == 'Hoàn thành' ? 'Thanh Toán' : 'Tạm Tính';
    header('Content-Type: text/html; charset=UTF-8');
    echo generateBill($booking, $bill_type, $order_id);
} else {
    http_response_code(404);
    echo "Không tìm thấy đơn hàng";
}
$stmt->close();
mysqli_close($conn);
exit;
?>