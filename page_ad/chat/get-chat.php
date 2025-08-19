<?php
session_start();
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");

if (!isset($_SESSION['login_ad'])) {
    header("Location: ../../index_ad.php?login");
    exit();
}

if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Lấy ID admin hiện tại
$query = "SELECT nguoidung.maNguoiDung FROM nguoidung 
          JOIN nhanvien ON nguoidung.maNguoiDung = nhanvien.maNguoiDung 
          JOIN taikhoan ON nguoidung.maTK = taikhoan.maTK 
          WHERE taikhoan.maTK = '{$_SESSION['login_ad']}'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $current_staff_id = $row['maNguoiDung']; // ID của nhân viên hiện tại
    $customer_id = mysqli_real_escape_string($conn, $_POST['user_id']); // ID của khách hàng được chọn
    
    $output = "";
    
    // Lấy tất cả tin nhắn của khách hàng và nhân viên
    // 1. Tin nhắn từ khách hàng đến hệ thống (-1)
    // 2. Tin nhắn từ bất kỳ nhân viên nào đến khách hàng
    $sql = "SELECT m.*, 
            n.ten as sender_name,
            CASE WHEN t.maRole IN (SELECT r.maRole FROM role r WHERE r.roleName != 'Khách Hàng') THEN 1 ELSE 0 END as is_staff
            FROM messages m
            LEFT JOIN nguoidung n ON m.outgoing_msg_id = n.maNguoiDung
            LEFT JOIN taikhoan t ON n.maTK = t.maTK
            WHERE (m.outgoing_msg_id = '$customer_id' AND m.incoming_msg_id = '-1')
               OR (m.incoming_msg_id = '$customer_id' AND m.outgoing_msg_id IN (
                   SELECT nv.maNguoiDung FROM nguoidung nv 
                   JOIN taikhoan tk ON nv.maTK = tk.maTK 
                   JOIN role r ON tk.maRole = r.maRole 
                   WHERE r.roleName != 'Khách Hàng'
               ))
            ORDER BY m.created_at ASC";
    
    $query = mysqli_query($conn, $sql);
    
    if ($query && mysqli_num_rows($query) > 0) {
        while ($row = mysqli_fetch_assoc($query)) {
            if ($row['outgoing_msg_id'] == $current_staff_id) {
                // Tin nhắn gửi đi từ nhân viên hiện tại
                $output .= '<div class="message sent mb-3">
                                <div class="message-content" style="background-color: #2196F3; color: white; border-radius: 12px 12px 0 12px;">
                                    <p class="mb-0">'.htmlspecialchars($row['msg']).'</p>
                                </div>
                                <div class="message-meta text-muted" style="text-align: right; color: #90CAF9;">'.date('H:i', strtotime($row['created_at'])).'</div>
                            </div>';
            } elseif ($row['is_staff'] == 1) {
                // Tin nhắn từ nhân viên khác
                $staff_name = !empty($row['sender_name']) ? $row['sender_name'] : 'Nhân viên khác';
                $output .= '<div class="message sent mb-3">
                                <div class="message-content" style="background-color: #2196F3; color: white; border-radius: 12px 12px 0 12px;">
                                    <div class="message-sender" style="color: #90CAF9;">'.$staff_name.'</div>
                                    <p class="mb-0">'.htmlspecialchars($row['msg']).'</p>
                                </div>
                                <div class="message-meta text-muted" style="text-align: right; color: #90CAF9;">'.date('H:i', strtotime($row['created_at'])).'</div>
                            </div>';
            } else {
                // Tin nhắn nhận được từ khách hàng
                $output .= '<div class="message received mb-3">
                                <div class="message-content" style="background-color: #FFFFFF; color: #212121; border: 1px solid #E0E0E0; border-radius: 12px 12px 12px 0;">
                                    <p class="mb-0">'.htmlspecialchars($row['msg']).'</p>
                                </div>
                                <div class="message-meta text-muted" style="color: #757575;">'.date('H:i', strtotime($row['created_at'])).'</div>
                            </div>';
            }
        }
    } else {
        $output .= '<div class="text-center p-3">
                        <p class="text-muted">Chưa có tin nhắn. Hãy bắt đầu cuộc trò chuyện!</p>
                    </div>';
    }
    
    echo $output;
}

mysqli_close($conn);
?> 
