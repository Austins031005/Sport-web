<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa Sân</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fa;
            font-family: 'Inter', sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: linear-gradient(90deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            justify-content: space-between;
        }

        .save-btn {
            background-color: #22c55e;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-weight: 500;
            transition: background-color 0.3s ease;
            text-decoration: none;
        }

        .save-btn:hover {
            background-color: #16a34a;
        }

        main {
            flex: 1;
            padding: 2rem;
            box-sizing: border-box;
        }

        .card {
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .card h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        .clock-container {
            display: flex;
            justify-content: center;
            gap: 30px;
        }

        .clock {
            position: relative;
            width: 140px;
            height: 140px;
            border: 2px solid #3b82f6;
            border-radius: 50%;
            background: #f9fafb;
        }

        .clock .number {
            position: absolute;
            width: 20px;
            height: 20px;
            text-align: center;
            font-size: 12px;
            font-weight: 500;
            color: #1e3a8a;
            line-height: 20px;
        }

        .number-12 {
            top: 5px;
            left: 50%;
            transform: translateX(-50%);
        }

        .number-1 {
            top: 15px;
            right: 25px;
        }

        .number-2 {
            top: 40px;
            right: 10px;
        }

        .number-3 {
            top: 57px;
            right: 5px;
        }

        .number-4 {
            bottom: 40px;
            right: 10px;
        }

        .number-5 {
            bottom: 15px;
            right: 25px;
        }

        .number-6 {
            bottom: 5px;
            left: 50%;
            transform: translateX(-50%);
        }

        .number-7 {
            bottom: 15px;
            left: 25px;
        }

        .number-8 {
            bottom: 30px;
            left: 10px;
        }

        .number-9 {
            top: 70px;
            left: 5px;
        }

        .number-10 {
            top: 40px;
            left: 10px;
        }

        .number-11 {
            top: 15px;
            left: 25px;
        }

        .clock .hand {
            position: absolute;
            bottom: 50%;
            left: 50%;
            transform-origin: bottom;
            background: #3b82f6;
            border-radius: 2px;
        }

        .hour-hand {
            width: 4px;
            height: 40px;
        }

        .minute-hand {
            width: 2px;
            height: 55px;
        }

        .center {
            width: 10px;
            height: 10px;
            background: #3b82f6;
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 2px solid #ffffff;
        }

        .time-display {
            font-size: 24px;
            font-weight: 500;
            color: #374151;
            text-align: center;
            margin-bottom: 10px;
        }

        .time-slot {
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f9fafb;
            transition: all 0.3s ease;
        }

        .time-slot:hover {
            border-color: #3b82f6;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .time-slot div {
            flex: 1;
        }

        .time-slot label {
            font-size: 14px;
            color: #374151;
            margin-bottom: 8px;
            display: block;
        }

        .time-slot input {
            width: 100%;
            padding: 8px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            font-size: 14px;
            background-color: #f9fafb;
            color: #374151;
        }

        .time-slot .time-input {
            cursor: pointer;
        }

        .time-slot .button-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .clear-slot-btn {
            background-color: #ef4444;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .clear-slot-btn:hover {
            background-color: #dc2626;
        }

        .add-slot-btn {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            font-weight: 500;
            color: #10b981;
        }

        .add-slot-btn:hover {
            color: #059669;
        }

        footer {
            background: white;
            color: #6b7280;
            text-align: center;
            padding: 1rem;
            border-top: 1px solid #e5e7eb;
        }

        .error {
            color: #ef4444;
            font-size: 0.8em;
            margin-top: 4px;
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            font-size: 14px;
            background-color: #f9fafb;
            color: #374151;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus {
            border-color: #3b82f6;
            outline: none;
        }

        img {
            position: relative;
            left: 50px;
        }
    </style>
</head>

<body>
    <?php
    // Kết nối CSDL
    $conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

    // Kiểm tra kết nối
    if (!$conn) {
        die("Kết nối thất bại: " . mysqli_connect_error());
    }

    // Lấy maSan từ URL
    $maSan = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $san = [];
    $giaSan = [];
    $khoangCachGio = 30; // Giá trị mặc định
    
    if ($maSan > 0) {
        // Lấy thông tin sân
        $sqlSan = "SELECT * FROM san WHERE maSan = $maSan";
        $resultSan = mysqli_query($conn, $sqlSan);
        if (mysqli_num_rows($resultSan) > 0) {
            $san = mysqli_fetch_assoc($resultSan);
        } else {
            echo "<div class='message error'>Không tìm thấy sân!</div>";
            exit;
        }

        // Lấy thông tin giá sân
        $sqlGiaSan = "SELECT * FROM giasan WHERE maSan = $maSan ORDER BY khungGioStart";
        $resultGiaSan = mysqli_query($conn, $sqlGiaSan);
        while ($row = mysqli_fetch_assoc($resultGiaSan)) {
            $giaSan[] = $row;
            $khoangCachGio = $row['khoangCachGio']; // Lấy khoảng cách giờ từ bản ghi đầu tiên
        }
    } else {
        echo "<div class='message error'>Mã sân không hợp lệ!</div>";
        exit;
    }

    // Xử lý cập nhật sân khi submit form
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Lấy dữ liệu từ form
        $tenSan = mysqli_real_escape_string($conn, $_POST['tenSan']);
        $gioMoCua = $_POST['gioMoCua'];
        $gioDongCua = $_POST['gioDongCua'];
        $khoangCachGio = (int) $_POST['khoangCachGio'];

        // Lấy danh sách khung giờ và giá từ form
        $khungGioStart = $_POST['khungGioStart'] ?? [];
        $khungGioEnd = $_POST['khungGioEnd'] ?? [];
        $giaKhoangCach = $_POST['giaKhoangCach'] ?? [];

        // Validation 1: Kiểm tra tên sân
        if (empty($tenSan)) {
            echo "<script>alert('Tên sân không được để trống.');</script>";
            exit;
        }

        // Validation 2: Kiểm tra khoảng cách giờ
        if ($khoangCachGio <= 0) {
            echo "<script>alert('Khoảng cách giờ phải lớn hơn 0.');</script>";
            exit;
        }

        // Validation 3: Kiểm tra giờ mở cửa và đóng cửa
        if (strtotime($gioMoCua) >= strtotime($gioDongCua)) {
            echo "<script>alert('Giờ mở cửa phải sớm hơn giờ đóng cửa.');</script>";
            exit;
        }

        // Validation 4: Kiểm tra khung giờ và giá
        $timeSlots = [];
        for ($i = 0; $i < count($khungGioStart); $i++) {
            $start = $khungGioStart[$i];
            $end = $khungGioEnd[$i];
            $gia = !empty($giaKhoangCach[$i]) && is_numeric($giaKhoangCach[$i]) ? (int) $giaKhoangCach[$i] : 0;

            // Kiểm tra giá không âm
            if ($gia <= 0) {
                echo "<script>alert('Giá tiền phải lớn hơn 0 cho khung giờ $start - $end.');</script>";
                exit;
            }

            // Kiểm tra khung giờ hợp lệ
            if (strtotime($start) >= strtotime($end)) {
                echo "<script>alert('Giờ bắt đầu phải sớm hơn giờ kết thúc cho khung giờ $start - $end.');</script>";
                exit;
            }

            // Kiểm tra khung giờ trong khoảng mở/đóng cửa
            if (strtotime($start) < strtotime($gioMoCua) || strtotime($end) > strtotime($gioDongCua)) {
                echo "<script>alert('Khung giờ $start - $end nằm ngoài giờ mở/đóng cửa ($gioMoCua - $gioDongCua).');</script>";
                exit;
            }

            // Kiểm tra trùng khung giờ
            $currentSlot = ['start' => $start, 'end' => $end, 'gia' => $gia];
            foreach ($timeSlots as $slot) {
                $isOverlapping = (strtotime($start) < strtotime($slot['end']) && strtotime($end) > strtotime($slot['start']));
                if ($isOverlapping) {
                    if ($gia != $slot['gia']) {
                        echo "<script>alert('Khung giờ $start - $end trùng với khung giờ khác nhưng có giá khác.');</script>";
                        exit;
                    }
                    echo "<script>alert('Khung giờ $start - $end bị trùng lặp.');</script>";
                    exit;
                }
            }
            $timeSlots[] = $currentSlot;
        }

        // Cập nhật bảng san
        $sqlUpdateSan = "UPDATE san SET tenSan = '$tenSan', gioMoCua = '$gioMoCua', gioDongCua = '$gioDongCua' WHERE maSan = $maSan";
        if (mysqli_query($conn, $sqlUpdateSan)) {
            // Xóa các khung giờ cũ trong bảng giasan
            $sqlDeleteGiaSan = "DELETE FROM giasan WHERE maSan = $maSan";
            if (mysqli_query($conn, $sqlDeleteGiaSan)) {
                // Thêm lại các khung giờ mới
                for ($i = 0; $i < count($khungGioStart); $i++) {
                    $start = mysqli_real_escape_string($conn, $khungGioStart[$i] . ":00");
                    $end = mysqli_real_escape_string($conn, $khungGioEnd[$i] . ":00");
                    $gia = (int) $giaKhoangCach[$i];

                    $sqlInsertGiaSan = "INSERT INTO giasan (maSan, khoangCachGio, giaKhoangCach, khungGioStart, khungGioEnd) 
                                        VALUES ($maSan, $khoangCachGio, $gia, '$start', '$end')";
                    if (!mysqli_query($conn, $sqlInsertGiaSan)) {
                        echo "<script>alert('Lỗi khi lưu giá sân: " . mysqli_error($conn) . "');</script>";
                        exit;
                    }
                }

                echo "<script>alert('Cập nhật sân thành công!'); window.location.href='index_ad.php?court';</script>";
            } else {
                echo "<script>alert('Lỗi khi xóa giá sân cũ: " . mysqli_error($conn) . "');</script>";
            }
        } else {
            echo "<script>alert('Lỗi khi cập nhật sân: " . mysqli_error($conn) . "');</script>";
        }
    }

    // Đóng kết nối
    mysqli_close($conn);
    ?>

    <form id="sanForm" method="POST" action="">
        <header>
            <div class="header-right">
                <span class="text-lg font-semibold">Cấu hình sân • Sửa sân</span>
                <button type="submit" class="save-btn">Lưu sân</button>
            </div>
        </header>
        <main>
            <div class="form-group">
                <label>Tên sân <span class="text-red-500">*</span></label>
                <input type="text" id="tenSan" name="tenSan" placeholder="Nhập tên sân"
                    value="<?php echo htmlspecialchars($san['tenSan']); ?>" required>
                <span class="error" id="tenSanError"></span>
            </div>
            <div class="form-group">
                <label>Số phút tạo khoảng giờ đặt <span class="text-red-500">*</span></label>
                <input type="number" id="khoangCachGio" name="khoangCachGio" value="<?php echo $khoangCachGio; ?>"
                    required>
                <span class="error" id="khoangCachGioError"></span>
            </div>
            <div class="card">
                <h2>Thời gian mở cửa <span class="text-red-500">*</span></h2>
                <div class="clock-container">
                    <div>
                        <div class="time-display" id="open-time"><?php echo substr($san['gioMoCua'], 0, 5); ?></div>
                        <input type="hidden" id="gioMoCua" name="gioMoCua"
                            value="<?php echo substr($san['gioMoCua'], 0, 5); ?>">
                        <span class="error" id="gioMoCuaError"></span>
                        <div class="clock" data-target="open">
                            <div class="center"></div>
                            <div class="hand hour-hand"></div>
                            <div class="hand minute-hand"></div>
                            <div class="number number-12">12</div>
                            <div class="number number-1">1</div>
                            <div class="number number-2">2</div>
                            <div class="number number-3">3</div>
                            <div class="number number-4">4</div>
                            <div class="number number-5">5</div>
                            <div class="number number-6">6</div>
                            <div class="number number-7">7</div>
                            <div class="number number-8">8</div>
                            <div class="number number-9">9</div>
                            <div class="number number-10">10</div>
                            <div class="number number-11">11</div>
                        </div>
                    </div>
                    <div>
                        <div class="time-display" id="close-time"><?php echo substr($san['gioDongCua'], 0, 5); ?></div>
                        <input type="hidden" id="gioDongCua" name="gioDongCua"
                            value="<?php echo substr($san['gioDongCua'], 0, 5); ?>">
                        <span class="error" id="gioDongCuaError"></span>
                        <div class="clock" data-target="close">
                            <div class="center"></div>
                            <div class="hand hour-hand"></div>
                            <div class="hand minute-hand"></div>
                            <div class="number number-12">12</div>
                            <div class="number number-1">1</div>
                            <div class="number number-2">2</div>
                            <div class="number number-3">3</div>
                            <div class="number number-4">4</div>
                            <div class="number number-5">5</div>
                            <div class="number number-6">6</div>
                            <div class="number number-7">7</div>
                            <div class="number number-8">8</div>
                            <div class="number number-9">9</div>
                            <div class="number number-10">10</div>
                            <div class="number number-11">11</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <h2>Giá sân <span class="text-red-500">*</span></h2>
                <div id="time-slots">
                    <?php
                    $slotCount = 0;
                    foreach ($giaSan as $gia) {
                        $slotCount++;
                        echo '<div class="time-slot">
                                <div>
                                    <label>Khung thời gian ' . $slotCount . '</label>
                                    <input type="text" class="time-input start-time" name="khungGioStart[]" value="' . substr($gia['khungGioStart'], 0, 5) . '" readonly required>
                                    <span class="error start-time-error"></span>
                                </div>
                                <div>
                                    <label>Thời gian kết thúc</label>
                                    <input type="text" class="time-input end-time" name="khungGioEnd[]" value="' . substr($gia['khungGioEnd'], 0, 5) . '" readonly required>
                                    <span class="error end-time-error"></span>
                                </div>
                                <div>
                                    <label>Giá tiền</label>
                                    <input type="number" class="gia-input" name="giaKhoangCach[]" value="' . $gia['giaKhoangCach'] . '" placeholder="Giá tiền" required>
                                    <span class="error gia-error"></span>
                                </div>
                                <div class="button-group">
                                    <button type="button" class="clear-slot-btn">Xóa</button>
                                </div>
                            </div>';
                    }
                    ?>
                </div>
                <button type="button" id="add-time-slot" class="add-slot-btn">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Thêm khung giờ
                </button>
            </div>
        </main>
        <footer>
            <p>© 2025 Sport Management. All rights reserved.</p>
        </footer>
    </form>

    <script>
        // Clock functionality
        const clocks = document.querySelectorAll('.clock');
        clocks.forEach(clock => {
            const target = clock.dataset.target;
            const hourHand = clock.querySelector('.hour-hand');
            const minuteHand = clock.querySelector('.minute-hand');
            const timeDisplay = document.getElementById(`${target}-time`);
            const hiddenInput = document.getElementById(`gio${target === 'open' ? 'MoCua' : 'DongCua'}`);

            function updateClock() {
                const [hours, minutes] = timeDisplay.textContent.split(':').map(Number);
                const hourDeg = (hours % 12) * 30 + (minutes / 60) * 30;
                const minuteDeg = minutes * 6;
                hourHand.style.transform = `rotate(${hourDeg}deg)`;
                minuteHand.style.transform = `rotate(${minuteDeg}deg)`;
                hiddenInput.value = timeDisplay.textContent;
            }

            clock.addEventListener('click', () => {
                const newTime = prompt('Nhập giờ (HH:MM)', timeDisplay.textContent);
                if (newTime && /^\d{2}:\d{2}$/.test(newTime)) {
                    timeDisplay.textContent = newTime;
                    updateClock();
                }
            });

            updateClock();
        });

        // Time slot functionality
        const timeSlotsContainer = document.getElementById('time-slots');
        let slotCount = <?php echo $slotCount; ?>;

        function addTimeSlot() {
            slotCount++;
            const newSlot = document.createElement('div');
            newSlot.className = 'time-slot';
            newSlot.innerHTML = `
                <div>
                    <label>Khung thời gian ${slotCount}</label>
                    <input type="text" class="time-input start-time" name="khungGioStart[]" value="06:00" readonly required>
                    <span class="error start-time-error"></span>
                </div>
                <div>
                    <label>Thời gian kết thúc</label>
                    <input type="text" class="time-input end-time" name="khungGioEnd[]" value="12:00" readonly required>
                    <span class="error end-time-error"></span>
                </div>
                <div>
                    <label>Giá tiền</label>
                    <input type="number" class="gia-input" name="giaKhoangCach[]" placeholder="Giá tiền" required>
                    <span class="error gia-error"></span>
                </div>
                <div class="button-group">
                    <button type="button" class="clear-slot-btn">Xóa</button>
                </div>
            `;
            timeSlotsContainer.appendChild(newSlot);
            attachTimeInputListeners(newSlot);
        }

        function attachTimeInputListeners(slot) {
            const timeInputs = slot.querySelectorAll('.time-input');
            timeInputs.forEach(input => {
                input.addEventListener('click', () => {
                    const newTime = prompt('Nhập giờ (HH:MM)', input.value);
                    if (newTime && /^\d{2}:\d{2}$/.test(newTime)) {
                        input.value = newTime;
                    }
                });
            });

            const clearButton = slot.querySelector('.clear-slot-btn');
            clearButton.addEventListener('click', () => {
                if (timeSlotsContainer.children.length > 1) {
                    slot.remove();
                    slotCount--;
                    updateSlotLabels();
                } else {
                    document.getElementById('time-slots').querySelector('.error').textContent = 'Phải có ít nhất một khung thời gian!';
                }
            });
        }

        function updateSlotLabels() {
            const slots = timeSlotsContainer.querySelectorAll('.time-slot');
            slots.forEach((slot, index) => {
                const label = slot.querySelector('label');
                label.textContent = `Khung thời gian ${index + 1}`;
            });
        }

        document.querySelectorAll('.time-slot').forEach(slot => attachTimeInputListeners(slot));
        document.getElementById('add-time-slot').addEventListener('click', addTimeSlot);

        // Validation
        document.getElementById('sanForm').addEventListener('submit', function (event) {
            event.preventDefault();
            let isValid = true;

            // Clear previous errors
            document.querySelectorAll('.error').forEach(error => error.textContent = '');

            // Validate tên sân
            const tenSan = document.getElementById('tenSan').value;
            if (!tenSan.trim()) {
                document.getElementById('tenSanError').textContent = 'Tên sân không được để trống.';
                isValid = false;
            }

            // Validate khoảng cách giờ
            const khoangCachGio = parseInt(document.getElementById('khoangCachGio').value);
            if (isNaN(khoangCachGio) || khoangCachGio <= 0) {
                document.getElementById('khoangCachGioError').textContent = 'Khoảng cách giờ phải lớn hơn 0.';
                isValid = false;
            }

            // Validate giờ mở/đóng cửa
            const gioMoCua = document.getElementById('gioMoCua').value;
            const gioDongCua = document.getElementById('gioDongCua').value;
            if (new Date(`1970-01-01T${gioMoCua}:00`) >= new Date(`1970-01-01T${gioDongCua}:00`)) {
                document.getElementById('gioMoCuaError').textContent = 'Giờ mở cửa phải sớm hơn giờ đóng cửa.';
                isValid = false;
            }

            // Validate time slots
            const timeSlots = document.querySelectorAll('.time-slot');
            const slotData = [];
            timeSlots.forEach((slot, index) => {
                const startTime = slot.querySelector('.start-time').value;
                const endTime = slot.querySelector('.end-time').value;
                const gia = parseInt(slot.querySelector('.gia-input').value);

                // Validate giá
                if (isNaN(gia) || gia <= 0) {
                    slot.querySelector('.gia-error').textContent = 'Giá tiền phải lớn hơn 0.';
                    isValid = false;
                }

                // Validate khung giờ
                if (new Date(`1970-01-01T${startTime}:00`) >= new Date(`1970-01-01T${endTime}:00`)) {
                    slot.querySelector('.start-time-error').textContent = 'Giờ bắt đầu phải sớm hơn giờ kết thúc.';
                    isValid = false;
                }

                // Validate khung giờ trong khoảng mở/đóng cửa
                if (new Date(`1970-01-01T${startTime}:00`) < new Date(`1970-01-01T${gioMoCua}:00`) ||
                    new Date(`1970-01-01T${endTime}:00`) > new Date(`1970-01-01T${gioDongCua}:00`)) {
                    slot.querySelector('.start-time-error').textContent = `Khung giờ phải trong ${gioMoCua} - ${gioDongCua}.`;
                    isValid = false;
                }

                // Validate trùng khung giờ
                const currentSlot = { start: startTime, end: endTime, gia };
                for (const slot of slotData) {
                    const isOverlapping = (
                        new Date(`1970-01-01T${startTime}:00`) < new Date(`1970-01-01T${slot.end}:00`) &&
                        new Date(`1970-01-01T${endTime}:00`) > new Date(`1970-01-01T${slot.start}:00`)
                    );
                    if (isOverlapping) {
                        if (gia !== slot.gia) {
                            slot.querySelector('.start-time-error').textContent = 'Khung giờ trùng nhưng giá khác.';
                            isValid = false;
                        } else {
                            slot.querySelector('.start-time-error').textContent = 'Khung giờ bị trùng lặp.';
                            isValid = false;
                        }
                    }
                }
                slotData.push(currentSlot);
            });

            if (isValid) {
                this.submit();
            }
        });
    </script>
</body>

</html>