<?php
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Ngăn cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Kết nối database bằng PDO
try {
    $conn = new PDO("mysql:host=localhost;dbname=sport;charset=utf8", "nhomcnm", "nhomcnm");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log("Connection failed: " . $e->getMessage());
    die("Connection failed: " . $e->getMessage());
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['login_ad'])) {
    header("Location: login_ad.php");
    exit();
}

// Kết nối thêm MySQLi cho việc kiểm tra quyền
$mysqli = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$mysqli) {
    error_log("Kết nối CSDL thất bại: " . mysqli_connect_error());
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

$maNguoiDung = $_SESSION['login_ad'];

// Truy vấn quyền
$queryRole = "
    SELECT r.quyen, r.roleName
    FROM nguoidung nd 
    JOIN taikhoan tk ON nd.maTK = tk.maTK 
    JOIN role r ON tk.maRole = r.maRole 
    WHERE nd.maNguoiDung = ?";
$stmt = mysqli_prepare($mysqli, $queryRole);
mysqli_stmt_bind_param($stmt, "i", $maNguoiDung);
mysqli_stmt_execute($stmt);
$resultRole = mysqli_stmt_get_result($stmt);
if (!$resultRole || mysqli_num_rows($resultRole) == 0) {
    die("<script>alert('Không tìm thấy thông tin vai trò của người dùng!'); window.location.href='index_ad.php';</script>");
}
$roleData = mysqli_fetch_assoc($resultRole);
$permissions = array_map('trim', explode(',', $roleData['quyen']));

// Hàm kiểm tra quyền
function hasPermission($permission, $permissions)
{
    return in_array(trim($permission), $permissions);
}

// Kiểm tra quyền cho trang "Lịch đặt sân"
if (!hasPermission('Xem lịch đặt sân', $permissions)) {
    die("<script>alert('Bạn không có quyền truy cập vào trang Lịch Đặt Sân!'); window.location.href='index_ad.php?pos';</script>");
}

// Lấy tháng và năm từ GET hoặc mặc định
$month = isset($_GET['month']) ? (int) $_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int) $_GET['year'] : date('Y');
$month = max(1, min(12, $month));
$year = max(2000, min(2100, $year));

// Lấy trạng thái lọc
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : 'all';

// Lấy danh sách đơn đặt sân
$start_date = sprintf("%d-%02d-01", $year, $month);
$end_date = date('Y-m-t', strtotime($start_date));

$query = "
    SELECT d.maDon, DATE(d.ngayChoi) AS ngayChoi, d.tinhTrang, d.tongTien, 
           c.gioChoi, s.tenSan
    FROM dondatsan d
    LEFT JOIN chitiethoadon c ON d.maDon = c.maDon
    LEFT JOIN san s ON c.maSan = s.maSan
    WHERE d.ngayChoi BETWEEN :start_date AND :end_date
    AND d.loaiDon = 'ONL'
    AND d.tinhTrang IN ('Chờ xác nhận', 'Hoàn thành', 'Đã thanh toán')";
$params = [':start_date' => $start_date, ':end_date' => $end_date];

if ($filter_status !== 'all') {
    $query .= " AND d.tinhTrang = :status";
    $params[':status'] = $filter_status;
}

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $bookings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $date = date('Y-m-d', strtotime($row['ngayChoi']));
        if ($date === '1970-01-01' || empty($date)) {
            error_log("Invalid date for booking: " . print_r($row, true));
            continue;
        }
        $bookings[$date][] = $row;
    }

    // Sort bookings by gioChoi and tenSan
    foreach ($bookings as $date => &$booking_list) {
        usort($booking_list, function ($a, $b) {
            // Sort by gioChoi (time) first
            $time_compare = strcmp($a['gioChoi'] ?? '00:00', $b['gioChoi'] ?? '00:00');
            if ($time_compare !== 0) {
                return $time_compare;
            }
            // If times are equal, sort by tenSan (court name)
            // Extract number from tenSan (e.g., "Sân 1" -> 1) for numerical sorting
            $court_a = preg_match('/Sân (\d+)/i', $a['tenSan'] ?? '', $matches_a) ? (int) $matches_a[1] : $a['tenSan'];
            $court_b = preg_match('/Sân (\d+)/i', $b['tenSan'] ?? '', $matches_b) ? (int) $matches_b[1] : $b['tenSan'];
            return is_numeric($court_a) && is_numeric($court_b) ? $court_a - $court_b : strcmp($a['tenSan'] ?? '', $b['tenSan'] ?? '');
        });
    }
} catch (PDOException $e) {
    error_log("Query failed: " . $e->getMessage());
    die("Query failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="cache-control" content="no-cache">
    <meta http-equiv="pragma" content="no-cache">
    <meta http-equiv="expires" content="0">
    <title>Lịch Đặt Sân (App)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background: #f5f7fa;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #1a2b49;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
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

        .sidebar h4 {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            letter-spacing: 0.5px;
            text-align: center;
        }

        .main-content {
            margin-left: 260px;
            padding: 40px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .calendar-header {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 30px;
            background: #ffffff;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            gap: 20px;
        }

        .calendar-header .month-nav {
            font-size: 1.4rem;
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .calendar-header button {
            background: none;
            border: none;
            font-size: 1.4rem;
            color: #3b82f6;
            cursor: pointer;
            padding: 0 10px;
            transition: color 0.3s ease;
        }

        .calendar-header button:hover {
            color: #1e40af;
        }

        .calendar-header .current-date {
            margin: 0 15px;
        }

        .calendar-container {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: none;
            height: calc(100vh - 300px);
            overflow-y: auto;
        }

        .calendar {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 12px;
            width: 100%;
        }

        .day-header {
            text-align: center;
            font-weight: 600;
            color: #4b5eAA;
            padding: 8px 0;
            background: #f9fafb;
            border-radius: 8px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .day-cell {
            min-height: 80px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px;
            text-align: right;
            position: relative;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            width: 100%;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .day-cell[data-bookings] {
            cursor: pointer;
        }

        .day-cell:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        }

        .day-cell .date {
            font-weight: 600;
            color: #1a2b49;
            font-size: 1rem;
            margin-bottom: 5px;
        }

        .booking {
            padding: 4px 8px;
            margin: 3px 0;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #fff;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            transition: background 0.3s ease, transform 0.2s ease;
            cursor: pointer;
        }

        .booking.pending {
            background: #60a5fa;
            border: 1px dashed #1e40af;
        }

        .booking.completed {
            background: #34d399;
            border: 1px solid #166534;
        }

        .booking.paid {
            background: #facc15;
            border: 1px solid #ca8a04;
        }

        .booking:hover {
            transform: scale(1.02);
            opacity: 0.95;
        }

        .today {
            background: #e0f2fe;
            border: 2px solid #3b82f6;
        }

        .view-more {
            background: #3b82f6;
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 0.75rem;
            cursor: pointer;
            margin-top: 5px;
            transition: background 0.3s ease;
        }

        .view-more:hover {
            background: #1e40af;
        }

        .filter-section {
            margin-bottom: 30px;
            background: #ffffff;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .filter-section .status-filter,
        .filter-section .legend {
            flex: 1;
        }

        .filter-section select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #d1d9e6;
            background: #f9fafb;
            font-size: 1rem;
            font-weight: 500;
            color: #1a2b49;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .filter-section select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .legend {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            background: none;
            padding: 0;
            box-shadow: none;
        }

        .legend-item span {
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-right: 8px;
            border-radius: 4px;
            vertical-align: middle;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .calendar {
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            }

            .calendar-header {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }

            .filter-section {
                flex-direction: column;
                gap: 15px;
            }

            .calendar-container {
                height: calc(100vh - 250px);
            }
        }
    </style>
</head>

<body>
    <div class="d-flex">
        <div class="sidebar">
            <h4 class="text-center mb-4"><i class="fas fa-tachometer-alt"></i> Menu</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos"><i class="fas fa-table-tennis"></i> Đặt
                        sân</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management"><i
                            class="fas fa-clipboard-list"></i> Quản lý đơn POS</a></li>
                <li class="nav-item"><a class="nav-link" href="index_ad.php?pos_management_onl"><i
                            class="fas fa-globe"></i> Quản lý đơn ONLINE</a></li>
                <li class="nav-item"><a class="nav-link active" href="index_ad.php?pos_schedule"><i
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
            <div class="container-fluid" style="width: 1300px;">
                <h2 class="mb-4">Lịch Đặt Sân (Online)</h2>

                <div class="filter-section">
                    <div class="status-filter">
                        <form method="GET" action="index_ad.php" class="d-flex align-items-center gap-3">
                            <input type="hidden" name="pos_schedule">
                            <label class="form-label">Trạng thái</label>
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                <option value="Chờ xác nhận" <?= $filter_status === 'Chờ xác nhận' ? 'selected' : '' ?>>Chờ
                                    xác nhận</option>
                                <option value="Hoàn thành" <?= $filter_status === 'Hoàn thành' ? 'selected' : '' ?>>Hoàn
                                    thành</option>
                                <option value="Đã thanh toán" <?= $filter_status === 'Đã thanh toán' ? 'selected' : '' ?>>
                                    Đã thanh toán</option>
                            </select>
                            <input type="hidden" name="month" value="<?= $month ?>">
                            <input type="hidden" name="year" value="<?= $year ?>">
                        </form>
                    </div>
                    <div class="legend">
                        <span class="legend-item"><span class="booking pending"></span> Online, Chờ xác nhận</span>
                        <span class="legend-item"><span class="booking completed"></span> Online, Hoàn thành</span>
                        <span class="legend-item"><span class="booking paid"></span> Online, Đã thanh toán</span>
                    </div>
                </div>

                <div class="calendar-header">
                    <button onclick="changeMonth(-1)">
                        < </button>
                            <div class="month-nav">
                                <span class="current-date"><?= date('d M Y', strtotime("$year-$month-01")) ?></span>
                            </div>
                            <button onclick="changeMonth(1)">></button>
                </div>

                <div class="calendar-container">
                    <div class="calendar">
                        <?php
                        $days = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
                        foreach ($days as $day) {
                            echo "<div class='day-header'>$day</div>";
                        }

                        $first_day = date('N', strtotime("$year-$month-01")) - 1;
                        $days_in_month = date('t', strtotime("$year-$month-01"));

                        for ($i = 0; $i < $first_day; $i++) {
                            echo "<div class='day-cell'></div>";
                        }

                        for ($day = 1; $day <= $days_in_month; $day++) {
                            $date_str = sprintf("%d-%02d-%02d", $year, $month, $day);
                            $is_today = $date_str === date('Y-m-d');
                            echo "<div class='day-cell " . ($is_today ? 'today' : '') . "' data-date='$date_str'>";
                            echo "<div class='date'>$day</div>";

                            if (isset($bookings[$date_str])) {
                                $booking_count = count($bookings[$date_str]);
                                // Already sorted in PHP, just take first 3
                                $visible_bookings = array_slice($bookings[$date_str], 0, 3);
                                foreach ($visible_bookings as $booking) {
                                    $class = 'pending'; // Giá trị mặc định
                                    if ($booking['tinhTrang'] === 'Chờ xác nhận') {
                                        $class = 'pending';
                                    } elseif ($booking['tinhTrang'] === 'Hoàn thành') {
                                        $class = 'completed';
                                    } elseif ($booking['tinhTrang'] === 'Đã thanh toán') {
                                        $class = 'paid';
                                    }
                                    $time = htmlspecialchars($booking['gioChoi'] ?? 'N/A');
                                    $court = htmlspecialchars($booking['tenSan'] ?? 'N/A');
                                    $maDon = htmlspecialchars($booking['maDon']);
                                    echo "<div class='booking $class' data-ma-don='$maDon'>$time $court (App)</div>";
                                }
                                if ($booking_count > 3) {
                                    echo "<button class='view-more' onclick='showModal(\"$date_str\")'>Xem thêm</button>";
                                    $jsonBookings = json_encode($bookings[$date_str], JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_APOS);
                                    echo "<script>document.querySelector('[data-date=\"$date_str\"]').dataset.bookings = '$jsonBookings';</script>";
                                }
                            }
                            echo "</div>";
                        }

                        $total_cells = $first_day + $days_in_month;
                        while ($total_cells % 7 !== 0) {
                            echo "<div class='day-cell'></div>";
                            $total_cells++;
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bookingModalLabel">Chi tiết đặt sân</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Highlight today's date
            document.querySelectorAll('.today').forEach(cell => cell.classList.remove('today'));
            const today = new Date().toISOString().split('T')[0];
            const todayCell = document.querySelector(`[data-date="${today}"]`);
            if (todayCell) todayCell.classList.add('today');

            // Sự kiện click cho .booking
            document.querySelectorAll('.booking').forEach(booking => {
                booking.addEventListener('click', function (e) {
                    e.stopPropagation(); // Ngăn sự kiện lan lên .day-cell
                    const maDon = this.dataset.maDon;
                    if (maDon) {
                        console.log('Booking clicked, maDon:', maDon); // Debug
                        window.location.href = `index_ad.php?search=${maDon}&pos_management_onl=1&t=${Date.now()}`;
                    } else {
                        console.error('No maDon found for this booking');
                    }
                });
            });

            // Sự kiện click cho .day-cell
            document.querySelectorAll('.day-cell[data-bookings]').forEach(cell => {
                cell.addEventListener('click', function (e) {
                    if (e.target.classList.contains('view-more') || e.target.classList.contains('booking')) return;
                    try {
                        const bookings = JSON.parse(this.dataset.bookings);
                        if (bookings?.length > 0) {
                            console.log('Day cell clicked, maDon:', bookings[0].maDon); // Debug
                            window.location.href = `index_ad.php?search=${bookings[0].maDon}&pos_management_onl=1&t=${Date.now()}`;
                        }
                    } catch (e) {
                        console.error('Error parsing bookings:', e);
                    }
                });
            });
        });

        function changeMonth(direction) {
            const newMonth = <?= $month ?> + direction;
            const newYear = newMonth < 1 ? <?= $year ?> - 1 : newMonth > 12 ? <?= $year ?> + 1 : <?= $year ?>;
            const adjustedMonth = newMonth < 1 ? 12 : newMonth > 12 ? 1 : newMonth;
            window.location.href = `index_ad.php?pos_schedule&month=${adjustedMonth}&year=${newYear}&status=<?= urlencode($filter_status) ?>&t=${Date.now()}`;
        }

        function showModal(date) {
            try {
                const cell = document.querySelector(`[data-date="${date}"]`);
                if (!cell || !cell.dataset.bookings) {
                    console.error(`No bookings found for date ${date}`);
                    alert('Không tìm thấy lịch đặt cho ngày này.');
                    return;
                }

                let bookings = JSON.parse(cell.dataset.bookings);
                // Sort bookings by gioChoi and tenSan
                bookings.sort((a, b) => {
                    // Sort by gioChoi (time) first
                    const timeCompare = (a.gioChoi || '00:00').localeCompare(b.gioChoi || '00:00');
                    if (timeCompare !== 0) return timeCompare;
                    // If times are equal, sort by tenSan (court name)
                    const courtA = a.tenSan.match(/Sân (\d+)/i)?.[1] || a.tenSan;
                    const courtB = b.tenSan.match(/Sân (\d+)/i)?.[1] || b.tenSan;
                    return isNaN(courtA) || isNaN(courtB) ?
                        (a.tenSan || '').localeCompare(b.tenSan || '') :
                        courtA - courtB;
                });

                const modalBody = document.getElementById('modalBody');
                modalBody.innerHTML = `<h6>Lịch đặt ngày ${new Date(date).toLocaleDateString('vi-VN')}</h6><ul>`;
                bookings.forEach(booking => {
                    const status = booking.tinhTrang === 'Chờ xác nhận' ? 'pending' :
                        booking.tinhTrang === 'Hoàn thành' ? 'completed' : 'paid';
                    const time = booking.gioChoi || 'N/A';
                    const court = booking.tenSan || 'N/A';
                    modalBody.innerHTML += `<li class="booking ${status}" data-ma-don="${booking.maDon}" style="cursor: pointer;">${time} ${court} (App) [Mã đơn: ${booking.maDon}]</li>`;
                });
                modalBody.innerHTML += '</ul>';

                // Add click event listeners to modal booking items
                const modalBookings = modalBody.querySelectorAll('.booking');
                modalBookings.forEach(booking => {
                    booking.addEventListener('click', function () {
                        const maDon = this.dataset.maDon;
                        if (maDon) {
                            window.location.href = `index_ad.php?search_id=${maDon}&pos_management_onl=1&t=${Date.now()}`;
                        }
                    });
                });

                new bootstrap.Modal(document.getElementById('bookingModal')).show();
            } catch (e) {
                console.error('Error in showModal:', e);
                alert('Có lỗi xảy ra khi hiển thị lịch đặt. Vui lòng thử lại.');
            }
        }
    </script>
</body>

</html>
<?php
$conn = null;
?>