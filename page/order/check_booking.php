<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    die(json_encode(['error' => 'Connection failed: ' . mysqli_connect_error()]));
}

header('Content-Type: application/json');

// Get data from AJAX request
$input = json_decode(file_get_contents('php://input'), true);
$date = $input['date'] ?? null;
$courts = $input['courts'] ?? [];

if (!$date || empty($courts)) {
    echo json_encode(['error' => 'Dữ liệu không hợp lệ']);
    exit;
}

$conflicts = [];

foreach ($courts as $court_name => $bookings) {
    // Lấy maSan từ tenSan
    $query_masan = "SELECT maSan FROM san WHERE tenSan = ?";
    $stmt_masan = mysqli_prepare($conn, $query_masan);
    mysqli_stmt_bind_param($stmt_masan, "s", $court_name);
    mysqli_stmt_execute($stmt_masan);
    $result_masan = mysqli_stmt_get_result($stmt_masan);
    $row_masan = mysqli_fetch_assoc($result_masan);

    if (!$row_masan) {
        continue;
    }
    $maSan = $row_masan['maSan'];

    // Kiểm tra từng khung giờ trong giỏ hàng
    foreach ($bookings as $key => $booking) {
        $time_slot = $booking['time'];
        $query_booked = "SELECT khungGio FROM tinhtrangsan WHERE maSan = ? AND ngayDat = ?";
        $stmt_booked = mysqli_prepare($conn, $query_booked);
        mysqli_stmt_bind_param($stmt_booked, "is", $maSan, $date);
        mysqli_stmt_execute($stmt_booked);
        $result_booked = mysqli_stmt_get_result($stmt_booked);

        $booked_times = [];
        while ($row = mysqli_fetch_assoc($result_booked)) {
            $booked_slots = explode(", ", $row['khungGio']);
            $booked_times = array_merge($booked_times, $booked_slots);
        }

        // Nếu khung giờ đã được đặt, thêm vào mảng conflicts và xóa khỏi session
        if (in_array($time_slot, $booked_times)) {
            $conflicts[] = [
                'court' => $court_name,
                'time' => $time_slot
            ];
            // Xóa khung giờ khỏi giỏ hàng
            unset($_SESSION['booking']['courts'][$court_name][$key]);
            $_SESSION['booking']['courts'][$court_name] = array_values($_SESSION['booking']['courts'][$court_name]);
            if (empty($_SESSION['booking']['courts'][$court_name])) {
                unset($_SESSION['booking']['courts'][$court_name]);
            }
        }
    }
}

// Cập nhật lại tổng tiền
$total_price = 0;
foreach ($_SESSION['booking']['courts'] as $court => $bookings) {
    foreach ($bookings as $booking) {
        $total_price += $booking['price'];
    }
}
$_SESSION['booking']['total_price'] = $total_price;

// Prepare response
if (!empty($conflicts)) {
    $conflict_messages = [];
    foreach ($conflicts as $conflict) {
        $conflict_messages[] = "Khung giờ {$conflict['time']} tại sân {$conflict['court']} đã có người đặt.";
    }
    $message = implode(" ", $conflict_messages);
    echo json_encode(['conflicts' => $conflicts, 'message' => $message]);
} else {
    echo json_encode(['conflicts' => []]);
}

mysqli_close($conn);
?>