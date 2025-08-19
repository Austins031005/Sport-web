<?php
namespace SportWeb;
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

/**
 * Lớp Chat - Xử lý kết nối WebSocket cho hệ thống chat realtime
 */
class Chat implements MessageComponentInterface {
    protected $clients;
    protected $users = [];
    protected $conn;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        echo "Chat WebSocket Server đã khởi động!\n";
        
        // Kết nối đến database
        $this->conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
        if (!$this->conn) {
            die("Kết nối database thất bại: " . mysqli_connect_error());
        }
        mysqli_set_charset($this->conn, "utf8");
        echo "Đã kết nối tới database!\n";
    }

    /**
     * Khi có kết nối WebSocket mới
     */
    public function onOpen(ConnectionInterface $conn) {
        // Lưu kết nối mới
        $this->clients->attach($conn);
        $conn->connectionId = uniqid(); // Tạo ID duy nhất cho kết nối
        
        echo "Kết nối mới! (ID: {$conn->connectionId})\n";
        
        // Lấy token từ query string (nếu có)
        $querystring = $conn->httpRequest->getUri()->getQuery();
        parse_str($querystring, $queryarray);

        if (isset($queryarray['token'])) {
            // Xác thực người dùng bằng token (nếu cần)
            // TODO: Kiểm tra token trong cơ sở dữ liệu
        }
    }

    /**
     * Khi nhận được tin nhắn từ client
     */
    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        echo "Nhận tin nhắn: " . $msg . "\n";
        
        // Kiểm tra cấu trúc tin nhắn
        if (!isset($data['type'])) {
            echo "Định dạng tin nhắn không hợp lệ\n";
            return;
        }
        
        switch ($data['type']) {
            case 'auth':
                // Xác thực người dùng và lưu thông tin
                if (isset($data['userId'])) {
                    $userId = mysqli_real_escape_string($this->conn, $data['userId']);
                    $this->users[$from->connectionId] = $userId;
                    echo "Người dùng {$userId} đã xác thực với kết nối {$from->connectionId}\n";
                    
                    // Cập nhật trạng thái online trong database nếu có các cột này
                    $checkColumns = "SHOW COLUMNS FROM nguoidung LIKE 'trang_thai_online'";
                    $columnsResult = mysqli_query($this->conn, $checkColumns);
                    if (mysqli_num_rows($columnsResult) > 0) {
                        $sql = "UPDATE nguoidung SET trang_thai_online = 1 WHERE maNguoiDung = '$userId'";
                        mysqli_query($this->conn, $sql);
                    }
                    
                    $checkLastActivity = "SHOW COLUMNS FROM nguoidung LIKE 'last_activity'";
                    $lastActivityResult = mysqli_query($this->conn, $checkLastActivity);
                    if (mysqli_num_rows($lastActivityResult) > 0) {
                        $sql = "UPDATE nguoidung SET last_activity = NOW() WHERE maNguoiDung = '$userId'";
                        mysqli_query($this->conn, $sql);
                    }
                    
                    // Gửi xác nhận xác thực thành công
                    $from->send(json_encode([
                        'type' => 'auth_success',
                        'userId' => $userId
                    ]));
                    
                    // Thông báo cho các người dùng khác về việc người dùng này online
                    $this->notifyUserStatus($userId, 'online');
                }
                break;
                
            case 'message':
                // Xử lý tin nhắn mới
                if (!isset($this->users[$from->connectionId])) {
                    echo "Tin nhắn chưa được xác thực\n";
                    return;
                }
                
                $outgoingId = $this->users[$from->connectionId];
                $outgoingId = mysqli_real_escape_string($this->conn, $outgoingId);
                $message = mysqli_real_escape_string($this->conn, $data['message']);
                $incomingId = isset($data['to']) ? mysqli_real_escape_string($this->conn, $data['to']) : '-1';
                
                // Kiểm tra vai trò người gửi
                $isStaff = false;
                $checkRole = "SELECT r.roleName FROM nguoidung n 
                           JOIN taikhoan t ON n.maTK = t.maTK 
                           JOIN role r ON t.maRole = r.maRole
                           WHERE n.maNguoiDung = '$outgoingId'";
                $roleResult = mysqli_query($this->conn, $checkRole);
                if ($roleResult && mysqli_num_rows($roleResult) > 0) {
                    $roleData = mysqli_fetch_assoc($roleResult);
                    $isStaff = ($roleData['roleName'] != 'Khách Hàng');
                }
                
                // Lưu tin nhắn vào CSDL
                if ($isStaff) {
                    // Nhân viên gửi tin nhắn đến khách hàng
                    $sql = "INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg, admin_message) 
                            VALUES ('$incomingId', '$outgoingId', '$message', 1)";
                } else {
                    // Khách hàng gửi tin nhắn đến nhóm nhân viên
                    $sql = "INSERT INTO messages (incoming_msg_id, outgoing_msg_id, msg, admin_message) 
                            VALUES ('-1', '$outgoingId', '$message', 0)";
                }
                
                if (mysqli_query($this->conn, $sql)) {
                    $newMsgId = mysqli_insert_id($this->conn);
                    
                    // Lấy thông tin về tin nhắn vừa tạo
                    $msgQuery = "SELECT m.*, n.ten FROM messages m
                               LEFT JOIN nguoidung n ON n.maNguoiDung = m.outgoing_msg_id
                               WHERE m.msg_id = $newMsgId";
                    $result = mysqli_query($this->conn, $msgQuery);
                    
                    if ($result && $row = mysqli_fetch_assoc($result)) {
                        // Tạo cấu trúc tin nhắn
                        $messageData = [
                            'type' => 'new_message',
                            'id' => $row['msg_id'],
                            'from' => $row['outgoing_msg_id'],
                            'to' => $row['incoming_msg_id'],
                            'message' => $row['msg'],
                            'time' => date('H:i', strtotime($row['created_at'])),
                            'sender_name' => $isStaff ? 'Ace Plus' : (isset($row['ten']) ? $row['ten'] : 'Người dùng'),
                            'is_admin_message' => $isStaff,
                            'customer_id' => $isStaff ? $incomingId : $outgoingId
                        ];
                        
                        // Gửi tin nhắn đến tất cả người dùng liên quan
                        $this->broadcastGroupMessage($messageData, $isStaff);
                    }
                } else {
                    echo "Lỗi lưu tin nhắn: " . mysqli_error($this->conn) . "\n";
                    $from->send(json_encode([
                        'type' => 'error',
                        'message' => 'Không thể lưu tin nhắn: ' . mysqli_error($this->conn)
                    ]));
                }
                break;
                
            case 'admin_auth':
                // Xác thực admin
                if (isset($data['adminId'])) {
                    $adminId = mysqli_real_escape_string($this->conn, $data['adminId']);
                    // Kiểm tra xem người dùng có quyền admin không
                    $checkAdmin = "SELECT n.*, t.maRole, r.roleName FROM nguoidung n 
                                JOIN taikhoan t ON n.maTK = t.maTK 
                                JOIN role r ON t.maRole = r.maRole
                                WHERE n.maNguoiDung = '$adminId' AND r.roleName != 'Khách Hàng'";
                    $result = mysqli_query($this->conn, $checkAdmin);
                    
                    if (mysqli_num_rows($result) > 0) {
                        $this->users[$from->connectionId] = $adminId;
                        $this->users[$from->connectionId . '_type'] = 'admin';
                        
                        echo "Admin {$adminId} đã xác thực\n";
                        $from->send(json_encode([
                            'type' => 'auth_success',
                            'userId' => $adminId,
                            'isAdmin' => true
                        ]));
                        
                        // Cập nhật trạng thái online trong database
                        $checkColumns = "SHOW COLUMNS FROM nguoidung LIKE 'trang_thai_online'";
                        $columnsResult = mysqli_query($this->conn, $checkColumns);
                        if (mysqli_num_rows($columnsResult) > 0) {
                            $sql = "UPDATE nguoidung SET trang_thai_online = 1 WHERE maNguoiDung = '$adminId'";
                            mysqli_query($this->conn, $sql);
                        }
                        
                        $checkLastActivity = "SHOW COLUMNS FROM nguoidung LIKE 'last_activity'";
                        $lastActivityResult = mysqli_query($this->conn, $checkLastActivity);
                        if (mysqli_num_rows($lastActivityResult) > 0) {
                            $sql = "UPDATE nguoidung SET last_activity = NOW() WHERE maNguoiDung = '$adminId'";
                            mysqli_query($this->conn, $sql);
                        }
                    } else {
                        $from->send(json_encode([
                            'type' => 'error',
                            'message' => 'Không có quyền admin'
                        ]));
                    }
                }
                break;
                
            case 'get_online_users':
                // Trả về danh sách người dùng đang online
                if (isset($this->users[$from->connectionId . '_type']) && $this->users[$from->connectionId . '_type'] === 'admin') {
                    $this->sendOnlineUsersList($from);
                }
                break;
        }
    }

    /**
     * Gửi tin nhắn đến nhóm người dùng
     */
    protected function broadcastGroupMessage($messageData, $isFromStaff) {
        $fromUserId = $messageData['from'];
        $customerId = $messageData['customer_id'];
        
        foreach ($this->clients as $client) {
            if (isset($this->users[$client->connectionId])) {
                $userId = $this->users[$client->connectionId];
                
                // Kiểm tra xem client này có phải là nhân viên hay không
                $isStaffClient = false;
                if (isset($this->users[$client->connectionId . '_type']) && 
                    $this->users[$client->connectionId . '_type'] === 'admin') {
                    $isStaffClient = true;
                }
                
                // Xác định liệu client này có nên nhận tin nhắn hay không
                $shouldReceive = false;
                
                if ($userId == $fromUserId) {
                    // Người gửi luôn nhận tin nhắn của mình
                    $shouldReceive = true;
                    $messageData['from_me'] = true;
                } else if ($isStaffClient && $isFromStaff) {
                    // Nhân viên nhận tin nhắn từ nhân viên khác
                    $shouldReceive = true;
                    $messageData['from_me'] = false;
                    // Thêm thông tin người nhận (khách hàng) cho nhân viên khác
                    $messageData['customer_id'] = $customerId;
                } else if ($isStaffClient && !$isFromStaff) {
                    // Nhân viên nhận tin nhắn từ khách hàng
                    $shouldReceive = true;
                    $messageData['from_me'] = false;
                    $messageData['customer_id'] = $customerId;
                } else if (!$isStaffClient && $isFromStaff && $userId == $customerId) {
                    // Khách hàng nhận tin nhắn từ nhân viên
                    $shouldReceive = true;
                    $messageData['from_me'] = false;
                }
                
                if ($shouldReceive) {
                    $client->send(json_encode($messageData));
                }
            }
        }
    }

    /**
     * Gửi tin nhắn riêng tư
     */
    protected function sendPrivateMessage($messageData) {
        $fromUserId = $messageData['from'];
        $toUserId = $messageData['to'];
        
        // Gửi tin nhắn cho người gửi
        $this->sendToSpecificUser($fromUserId, $messageData, true);
        
        // Gửi tin nhắn cho người nhận
        $messageSent = $this->sendToSpecificUser($toUserId, $messageData);
        
        // Nếu không gửi được (người dùng offline), cập nhật trạng thái tin nhắn chưa đọc
        if (!$messageSent) {
            $msgId = $messageData['id'];
            $sql = "UPDATE messages SET status = 'unread' WHERE msg_id = $msgId";
            mysqli_query($this->conn, $sql);
        }
    }

    /**
     * Gửi tin nhắn cho tất cả nhân viên và khách hàng liên quan
     */
    protected function broadcastChatMessage($messageData, $isFromAdmin) {
        $fromUserId = $messageData['from'];
        $customerId = $messageData['customer_id'];
        
        foreach ($this->clients as $client) {
            if (isset($this->users[$client->connectionId])) {
                $userId = $this->users[$client->connectionId];
                $isAdmin = isset($this->users[$client->connectionId . '_type']) && 
                           $this->users[$client->connectionId . '_type'] === 'admin';
                
                // Quyết định xem có gửi tin nhắn cho client này không
                $shouldSend = false;
                
                if ($userId == $fromUserId) {
                    // Người gửi luôn nhận được tin nhắn của chính họ
                    $shouldSend = true;
                    $messageData['from_me'] = true;
                } else if ($isAdmin) {
                    // Tất cả nhân viên đều nhận được tin nhắn này, bất kể ai gửi
                    $shouldSend = true;
                    $messageData['from_me'] = false;
                    
                    // Thêm thông tin cho nhân viên biết đây là tin nhắn của khách hàng nào
                    if (!$isFromAdmin) {
                        $messageData['customer_id'] = $customerId;
                    }
                } else if ($userId == $customerId) {
                    // Khách hàng nhận được tin nhắn nếu đó là tin nhắn dành cho họ
                    $shouldSend = true;
                    $messageData['from_me'] = false;
                }
                
                if ($shouldSend) {
                    $client->send(json_encode($messageData));
                }
            }
        }
    }

    /**
     * Gửi tin nhắn đến người dùng cụ thể
     */
    protected function sendToSpecificUser($userId, $messageData, $isFromMe = false) {
        $sent = false;
        
        if ($isFromMe) {
            $messageData['from_me'] = true;
        } else {
            $messageData['from_me'] = false;
        }
        
        foreach ($this->clients as $client) {
            if (isset($this->users[$client->connectionId]) && $this->users[$client->connectionId] == $userId) {
                $client->send(json_encode($messageData));
                $sent = true;
                break;
            }
        }
        
        return $sent;
    }

    /**
     * Gửi danh sách người dùng đang online cho admin
     */
    protected function sendOnlineUsersList($connection) {
        $activeUsers = [];
        
        foreach ($this->users as $connId => $userId) {
            // Bỏ qua các khóa không phải connectionId
            if (strpos($connId, '_type') !== false) continue;
            
            // Lấy thông tin người dùng từ database
            $sql = "SELECT maNguoiDung, ten FROM nguoidung WHERE maNguoiDung = '$userId'";
            $result = mysqli_query($this->conn, $sql);
            
            if ($result && $row = mysqli_fetch_assoc($result)) {
                $activeUsers[] = [
                    'user_id' => $row['maNguoiDung'],
                    'name' => $row['ten'],
                    'is_admin' => isset($this->users[$connId . '_type']) && $this->users[$connId . '_type'] === 'admin'
                ];
            }
        }
        
        $connection->send(json_encode([
            'type' => 'online_users',
            'users' => $activeUsers
        ]));
    }

    /**
     * Thông báo trạng thái người dùng (online/offline)
     */
    protected function notifyUserStatus($userId, $status) {
        foreach ($this->clients as $client) {
            if (isset($this->users[$client->connectionId])) {
                $client->send(json_encode([
                    'type' => 'user_status',
                    'user_id' => $userId,
                    'status' => $status
                ]));
            }
        }
    }

    /**
     * Khi kết nối đóng
     */
    public function onClose(ConnectionInterface $conn) {
        // Nếu đây là người dùng đã xác thực, cập nhật trạng thái
        if (isset($conn->connectionId) && isset($this->users[$conn->connectionId])) {
            $userId = $this->users[$conn->connectionId];
            echo "Kết nối {$conn->connectionId} đã ngắt (Người dùng: {$userId})\n";
            
            // Cập nhật trạng thái offline trong database
            $checkColumns = "SHOW COLUMNS FROM nguoidung LIKE 'trang_thai_online'";
            $columnsResult = mysqli_query($this->conn, $checkColumns);
            if (mysqli_num_rows($columnsResult) > 0) {
                $sql = "UPDATE nguoidung SET trang_thai_online = 0 WHERE maNguoiDung = '$userId'";
                mysqli_query($this->conn, $sql);
            }
            
            $checkLastActivity = "SHOW COLUMNS FROM nguoidung LIKE 'last_activity'";
            $lastActivityResult = mysqli_query($this->conn, $checkLastActivity);
            if (mysqli_num_rows($lastActivityResult) > 0) {
                $sql = "UPDATE nguoidung SET last_activity = NOW() WHERE maNguoiDung = '$userId'";
                mysqli_query($this->conn, $sql);
            }
            
            // Thông báo cho các người dùng khác
            $this->notifyUserStatus($userId, 'offline');
            
            // Xóa khỏi danh sách người dùng
            unset($this->users[$conn->connectionId]);
            if (isset($this->users[$conn->connectionId . '_type'])) {
                unset($this->users[$conn->connectionId . '_type']);
            }
        }
        
        // Loại bỏ kết nối
        $this->clients->detach($conn);
        
        echo "Kết nối {$conn->connectionId} đã ngắt\n";
    }

    /**
     * Khi có lỗi xảy ra
     */
    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "Đã xảy ra lỗi: {$e->getMessage()}\n";
        $conn->close();
    }
} 