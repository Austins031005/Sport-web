<?php
// Import PHPMailer classes trước khi session_start()
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Bao gồm thư viện PHP QR Code
// require_once 'phpqrcode/qrlib.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

include("../layout/header.php");
session_start();

// Kiểm tra xem autoload.php có tồn tại không
$vendor_path = '../../vendor/autoload.php';
$root_vendor_path = $_SERVER['DOCUMENT_ROOT'] . '/project/sport-web/vendor/autoload.php';

if (file_exists($vendor_path)) {
    require_once $vendor_path;
} elseif (file_exists($root_vendor_path)) {
    require_once $root_vendor_path;
} else {
    error_log("PHPMailer autoload not found at: $vendor_path or $root_vendor_path");
}

$final_price = $_SESSION['booking']["final_price"] ?? $_SESSION['booking']["total_price"];
$bookingID = $_SESSION['booking']["order_id"];
$user = $_SESSION['maKH'];
// Kết nối database
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>
<style>
    .bg-breadcrumb {
        background-color: #007bff;
    }

    .container {
        margin-top: 20px;
    }

    .border {
        border: 1px solid #ddd;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .form-control {
        border-radius: 5px;
        border: 1px solid #007bff;
    }

    .form-check-input:checked {
        background-color: #007bff;
        border-color: #007bff;
    }

    .btn-primary {
        background-color: #007bff;
        border: none;
        transition: background-color 0.3s;
    }

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .text-black {
        color: #333;
    }

    h2,
    h4 {
        color: white;
    }

    #qr-code {
        border: 1px solid #ddd;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
</style>

<form method="POST" enctype='multipart/form-data'>
    <div class="container-fluid bg-breadcrumb">
        <div class="container text-center py-5" style="max-width: 900px;">
            <h4 class="text-white display-4 mb-4 wow fadeInDown" data-wow-delay="0.1s">Thanh Toán </h4>
        </div>
    </div>
    <div class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <div class="border p-4">
                        <h2 class="h5 mb-3 text-black">PHƯƠNG THỨC THANH TOÁN</h2>
                        <div class="p-3">
                            <div class="border mb-3">
                                <table class="table">
                                    <tbody>
                                        <tr>
                                            <td>
                                                <input class="form-check-input" type="radio" name="paymentMethod"
                                                    value="Banking" id="banking" onchange="updatePaymentInfo('banking')"
                                                    checked>
                                                <label class="form-check-label" for="banking">
                                                    <img style="width: 90px;height: 40px;"
                                                        src="layout/img/logonganhang.png" alt="">Thanh toán ngân hàng
                                                </label>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input class="form-check-input" type="radio" name="paymentMethod"
                                                    value="Momo" id="momo" onchange="updatePaymentInfo('momo')">
                                                <label class="form-check-label" for="momo">
                                                    <img style="width: 40px;height: 40px;margin-left: 20px;margin-right: 30px;"
                                                        src="layout/img/logomomo.png" alt="">Ví Momo
                                                </label>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>
                                                <input class="form-check-input" type="radio" name="paymentMethod"
                                                    value="Zalopay" id="zalopay"
                                                    onchange="updatePaymentInfo('zalopay')">
                                                <label class="form-check-label" for="zalopay">
                                                    <img style="width: 50px;height: 50px;margin-left: 12px;margin-right: 30px;"
                                                        src="layout/img/logozalopay.png" alt="">Ví ZaloPay
                                                </label>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="border p-4">
                        <h2 class="h5 mb-3 text-black text-center">THÔNG TIN THANH TOÁN</h2>
                        <div class="p-5 bg-white">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="amount" class="form-label">Số tiền cần thanh toán</label>
                                            <input type="text" class="form-control" id="amount" readonly
                                                value="<?php echo number_format($final_price, 0, ',', '.'); ?>đ">
                                        </div>
                                        <div class="mb-3">
                                            <label for="account" class="form-label">Nội dung chuyển khoản</label>
                                            <input type="text" class="form-control" id="account" readonly
                                                value="THANHTOAN-ACEPLUS-<?php echo $bookingID ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label for="bill" class="form-label">Tải hóa đơn lên</label>
                                            <input type="file" class="form-control" id="bill" style="height: 38px;"
                                                name='billImage' accept='image/*'>
                                        </div>

                                        <button type="submit" class="btn btn-primary" style="border-radius: 10px;"
                                            name="btn-submit">Xác nhận</button>
                                    </div>
                                </div>

                                <!-- QR Code Image -->
                                <div class="col-md-6 d-flex align-items-center justify-content-center">
                                    <img id="qr-code" src="layout/img/QR-nganhang.png" alt="QR Code for Payment"
                                        width="100%" height="100%">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    function updatePaymentInfo(paymentMethod) {
        const qrCodeImage = document.getElementById('qr-code');
        qrCodeImage.style.display = 'block';

        switch (paymentMethod) {
            case 'banking':
                qrCodeImage.src = 'layout/img/QR-nganhang.png';
                break;
            case 'momo':
                qrCodeImage.src = 'layout/img/QR-momo.png';
                break;
            case 'zalopay':
                qrCodeImage.src = 'layout/img/QR-zalopay.png';
                break;
            default:
                qrCodeImage.src = '';
                qrCodeImage.style.display = 'none';
        }
    }
    window.onload = function () {
        updatePaymentInfo('banking');
    }
</script>

<?php
if (isset($_POST['btn-submit'])) {
    $payMethod = $_POST['paymentMethod'];
    $targetDir = "layout/img/bills/";
    $fileName = isset($_FILES["billImage"]["name"]) ? basename($_FILES["billImage"]["name"]) : "";
    $uploadFile = $targetDir . $fileName;
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));

    if (!empty($fileName)) {
        $check = getimagesize($_FILES["billImage"]["tmp_name"]);
        if ($check === false) {
            echo "<script>alert('File không phải là ảnh hợp lệ.');</script>";
            $uploadOk = 0;
        }
        if ($_FILES["billImage"]["size"] > 5000000) {
            echo "<script>alert('Kích thước ảnh quá lớn (tối đa 5MB).');</script>";
            $uploadOk = 0;
        }
        if (!in_array($imageFileType, ["jpg", "png", "jpeg", "gif"])) {
            echo "<script>alert('Chỉ cho phép định dạng JPG, PNG, JPEG, GIF.');</script>";
            $uploadOk = 0;
        }

        if ($uploadOk && move_uploaded_file($_FILES["billImage"]["tmp_name"], $uploadFile)) {
            $ngayDat = date('Y-m-d H:i:s');
            $ngayChoi = $_SESSION['booking']['date'];
            $tongTien = $_SESSION['booking']['total_price'];
            $tinhTrang = 'Chờ xác nhận';
            $phuongThucThanhToan = $payMethod;
            $tongThanhToan = $final_price;
            $hinhAnh = $fileName;
            $maKM = $_SESSION['booking']['discount']['code'] ?? null;

            // Tạo mã QR cho đơn hàng
            $qrFilePath = "layout/img/qrcodes/qr_order_$bookingID.png";
            if (!is_dir('layout/img/qrcodes')) {
                mkdir('layout/img/qrcodes', 0777, true);
            }

            // Lấy tên khách hàng từ cơ sở dữ liệu
            $nameQuery = "SELECT nd.ten FROM nguoidung nd 
                         JOIN khachhang kh ON nd.maNguoiDung = kh.maNguoiDung 
                         WHERE kh.maKH = $user";
            $nameResult = $conn->query($nameQuery);
            $customerName = ($nameResult && $nameRow = $nameResult->fetch_assoc()) ? $nameRow['ten'] : "Khách hàng";

            // Kiểm tra xem các class cần thiết có tồn tại không
            if (class_exists('chillerlan\QRCode\QRCode')) {
                $qrContent = "Mã đơn hàng: $bookingID\n" .
                    "Khách hàng: $customerName\n" .
                    "Tổng thanh toán: " . number_format($tongThanhToan, 0, ',', '.') . " VND\n" .
                    "Ngày đặt: " . date('d/m/Y', strtotime($ngayDat)) . "\n" .
                    "Ngày chơi: " . date('d/m/Y', strtotime($ngayChoi)) . "\n" .
                    "Phương thức: $phuongThucThanhToan";

                // Tạo và lưu QR code bằng thư viện mới
                $options = new QROptions([
                    'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                    'eccLevel' => QRCode::ECC_L,
                    'scale' => 10,
                    'imageBase64' => false,
                ]);

                $qrcode = new QRCode($options);
                $qrcode->render($qrContent, $qrFilePath);
            } else {
                error_log("Lớp QRCode không tồn tại. Kiểm tra thư viện chillerlan/php-qrcode.");
                $qrFilePath = null; // Đặt null để email vẫn gửi mà không đính kèm QR
            }

            if (empty($maKM)) {
                $insertQuery = "
                INSERT INTO dondatsan(ngayDat, ngayChoi, tongTien, tinhTrang, phuongThucThanhToan, tongThanhToan, hinhAnh, maKH, loaiDon) 
                VALUES (STR_TO_DATE('$ngayDat', '%Y-%m-%d %H:%i:%s'), 
                        STR_TO_DATE('$ngayChoi', '%Y-%m-%d'), 
                        $tongTien, 
                        '$tinhTrang', 
                        '$phuongThucThanhToan', 
                        $tongThanhToan, 
                        '$hinhAnh', 
                        $user, 'ONL')";
            } else {
                $insertQuery = "
                INSERT INTO dondatsan(ngayDat, ngayChoi, tongTien, tinhTrang, phuongThucThanhToan, tongThanhToan, hinhAnh, maKM, maKH, loaiDon) 
                VALUES (STR_TO_DATE('$ngayDat', '%Y-%m-%d %H:%i:%s'), 
                        STR_TO_DATE('$ngayChoi', '%Y-%m-%d'), 
                        $tongTien, 
                        '$tinhTrang', 
                        '$phuongThucThanhToan', 
                        $tongThanhToan, 
                        '$hinhAnh', 
                        $maKM, 
                        $user, 'ONL')";
            }

            if ($conn->query($insertQuery)) {
                $maDon = $conn->insert_id;

                try {
                    $conn->begin_transaction();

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

                                $sqlChiTiet = "INSERT INTO chitiethoadon (maDon, maSan, gioChoi, giaSan) 
                                              VALUES (?, ?, ?, ?)
                                              ON DUPLICATE KEY UPDATE giaSan = VALUES(giaSan)";
                                $stmtChiTiet = $conn->prepare($sqlChiTiet);
                                if (!$stmtChiTiet) {
                                    throw new Exception("Prepare chitiethoadon failed: " . $conn->error);
                                }
                                $stmtChiTiet->bind_param("iisi", $maDon, $maSan, $time, $price);
                                if (!$stmtChiTiet->execute()) {
                                    throw new Exception("Insert chitiethoadon failed: " . $stmtChiTiet->error);
                                }

                                $sqlTinhTrang = "INSERT INTO tinhtrangsan (maSan, khungGio, tinhTrang, ngayDat, maDon) 
                                                VALUES (?, ?, 1, ?, ?)
                                                ON DUPLICATE KEY UPDATE tinhTrang = 1";
                                $stmtTinhTrang = $conn->prepare($sqlTinhTrang);
                                if (!$stmtTinhTrang) {
                                    throw new Exception("Prepare tinhtrangsan failed: " . $conn->error);
                                }
                                $stmtTinhTrang->bind_param("issi", $maSan, $time, $ngayChoi, $maDon);
                                if (!$stmtTinhTrang->execute()) {
                                    throw new Exception("Insert tinhtrangsan failed: " . $stmtTinhTrang->error);
                                }
                            }
                        } else {
                            throw new Exception("Không tìm thấy mã sân: $court_name");
                        }
                    }

                    $conn->commit();

                    try {
                        $userQuery = "SELECT nd.ten, tk.email 
                                      FROM nguoidung nd 
                                      JOIN taikhoan tk ON nd.maTK = tk.maTK 
                                      JOIN khachhang kh ON nd.maNguoiDung = kh.maNguoiDung  
                                      WHERE kh.maKH = $user";
                        $userResult = $conn->query($userQuery);

                        if ($userResult && $userRow = $userResult->fetch_assoc()) {
                            $userEmail = $userRow['email'];
                            $userName = $userRow['ten'];

                            error_log("Found user: $userName, $userEmail");

                            $emailContent = prepareEmailContent($maDon, $userName, $ngayChoi, $ngayDat, $tongThanhToan, $phuongThucThanhToan, $_SESSION['booking']['courts']);
                            sendOrderConfirmationEmail($userEmail, $userName, $emailContent, $maDon, $qrFilePath);
                        } else {
                            error_log("Cannot find user information for ID (KH): $user - SQL: $userQuery");
                        }
                    } catch (Exception $emailEx) {
                        error_log("Email error: " . $emailEx->getMessage());
                    }

                    // Xóa file QR code sau khi gửi email
                    if ($qrFilePath && file_exists($qrFilePath)) {
                        unlink($qrFilePath);
                    }

                    unset($_SESSION['booking']);
                    echo "<script>alert('Thanh toán thành công! Chờ xác nhận.');window.location.href = 'index.php?home';</script>";
                } catch (Exception $e) {
                    $conn->rollback();
                    error_log("Database transaction error: " . $e->getMessage());
                    echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>";
                }
            }
        } else {
            echo "<script>alert('Không thể tải ảnh lên. Vui lòng thử lại.');</script>";
        }
    } else {
        echo "<script>alert('Vui lòng tải lên ảnh hóa đơn');</script>";
    }
}

/**
 * Chuẩn bị nội dung email cho đơn đặt sân
 */
function prepareEmailContent($maDon, $userName, $ngayChoi, $ngayDat, $tongTien, $phuongThucThanhToan, $courts)
{
    $courtDetails = '';

    foreach ($courts as $court_name => $bookings) {
        $courtDetails .= "<tr><td colspan='2'><strong>Sân: $court_name</strong></td></tr>";

        foreach ($bookings as $booking) {
            $time = $booking['time'];
            $price = number_format($booking['price'], 0, ',', '.');

            $courtDetails .= "
            <tr>
                <td>$time</td>
                <td>$price đ</td>
            </tr>";
        }
    }

    $formattedTongTien = number_format($tongTien, 0, ',', '.');
    $formattedNgayDat = date('d/m/Y', strtotime($ngayDat));
    $formattedNgayChoi = date('d/m/Y', strtotime($ngayChoi));

    $emailContent = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; }
            .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { background-color: #f5f5f5; padding: 15px; text-align: center; font-size: 12px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
            th { background-color: #f2f2f2; }
            .qr-code { text-align: center; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Ace Plus - Xác Nhận Đơn Đặt Sân</h1>
            </div>
            <div class='content'>
                <p>Xin chào <strong>$userName</strong>,</p>
                <p>Cảm ơn bạn đã đặt sân tại Ace Plus. Dưới đây là thông tin chi tiết về đơn hàng của bạn:</p>
                
                <p><strong>Mã đơn hàng:</strong> #$maDon</p>
                <p><strong>Ngày đặt:</strong> $formattedNgayDat</p>
                <p><strong>Ngày chơi:</strong> $formattedNgayChoi</p>
                <p><strong>Phương thức thanh toán:</strong> $phuongThucThanhToan</p>
                
                <h3>Chi tiết đơn hàng:</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Khung giờ</th>
                            <th>Giá tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        $courtDetails
                    </tbody>
                    <tfoot>
                        <tr>
                            <td><strong>Tổng thanh toán:</strong></td>
                            <td><strong>$formattedTongTien đ</strong></td>
                        </tr>
                    </tfoot>
                </table>
                
                <p>Trạng thái: <strong>Chờ xác nhận</strong></p>
                <p class='qr-code'>Mã QR đơn hàng của bạn (vui lòng quét để xem thông tin):</p>
                <p class='qr-code'>Đính kèm trong email (qr_order_$maDon.png)</p>
                
            </div>
            <div class='footer'>
                <p>© 2025 Ace Plus. Tất cả các quyền được bảo lưu.</p>
                <p>Địa chỉ: số 04 Đường Nguyễn Văn Bảo, Quận Gò Vấp, TPHCM</p>
                <p>Hotline: 0123456789</p>
            </div>
            <p>Đơn hàng của bạn sẽ được xác nhận trong thời gian sớm nhất.</p>
                <p>Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi.</p>
        </div>
    </body>
    </html>";

    return $emailContent;
}

/**
 * Gửi email xác nhận đơn hàng với QR code đính kèm
 */
function sendOrderConfirmationEmail($userEmail, $userName, $emailContent, $orderID, $qrFilePath)
{
    // Kiểm tra xem PHPMailer có tồn tại không
    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        error_log("PHPMailer class not found");
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'phamquan100503@gmail.com'; // Email của bạn
        $mail->Password = 'iuea etde iodm jtfi'; // Password của bạn
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8'; // Thêm charset để hiển thị tiếng Việt

        $mail->setFrom('phamquan100503@gmail.com', 'Ace Plus');
        $mail->addAddress($userEmail, $userName);

        // Đính kèm file QR code
        if (file_exists($qrFilePath)) {
            $mail->addAttachment($qrFilePath, "qr_order_$orderID.png");
        } else {
            error_log("QR code file not found: $qrFilePath");
        }

        $mail->isHTML(true);
        $mail->Subject = 'Xác nhận đơn đặt sân #' . $orderID . ' - Ace Plus';
        $mail->Body = $emailContent;

        if ($mail->send()) {
            error_log("Email sent successfully to: $userEmail");
            return true;
        } else {
            error_log("Email could not be sent: " . $mail->ErrorInfo);
            return false;
        }
    } catch (Exception $e) {
        error_log("Email exception: " . $e->getMessage());
        return false;
    }
}
?>

<?php include("../layout/footer.php"); ?>