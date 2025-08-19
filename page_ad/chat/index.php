<?php
// Kiểm tra phiên đăng nhập admin
if (!isset($_SESSION['login_ad'])) {
    header("Location: index_ad.php");
    exit();
}

// Kiểm tra quyền truy cập trang chat
if (!isset($_SESSION['quyen'])) {
    echo "<script>alert('Bạn không có quyền truy cập chức năng chat!'); window.location.href='index_ad.php';</script>";
    exit();
}

$permissions = explode(',', $_SESSION['quyen']);
$hasAccessToChat = false;

// Kiểm tra quyền "Xem chat" trong danh sách quyền
foreach ($permissions as $permission) {
    if (trim($permission) === 'Xem chat') {
        $hasAccessToChat = true;
        break;
    }
}

if (!$hasAccessToChat) {
    echo "<script>alert('Bạn không có quyền truy cập chức năng chat!'); window.location.href='index_ad.php';</script>";
    exit();
}

// Kết nối database
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8");

$admin_id = $_SESSION['login_ad'];

// Lấy thông tin admin
$sql = "SELECT * FROM nguoidung WHERE maNguoiDung = '$admin_id'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo '<div class="alert alert-danger">Không tìm thấy thông tin người dùng</div>';
    exit();
}

$admin = mysqli_fetch_assoc($result);

// Lấy danh sách người dùng có tin nhắn với hệ thống
$users_query = "SELECT DISTINCT u.maNguoiDung, u.ten, u.trang_thai_online,
                (SELECT COUNT(*) FROM messages 
                 WHERE incoming_msg_id = '$admin_id' 
                   AND outgoing_msg_id = u.maNguoiDung 
                   AND status = 'unread') as unread_count,
                (SELECT created_at FROM messages
                 WHERE (incoming_msg_id = '$admin_id' AND outgoing_msg_id = u.maNguoiDung)
                    OR (incoming_msg_id = u.maNguoiDung AND outgoing_msg_id = '$admin_id')
                 ORDER BY created_at DESC LIMIT 1) as last_message_time
                FROM nguoidung u
                LEFT JOIN messages m ON (u.maNguoiDung = m.incoming_msg_id OR u.maNguoiDung = m.outgoing_msg_id)
                JOIN taikhoan t ON u.maTK = t.maTK
                JOIN role r ON t.maRole = r.maRole
                WHERE u.maNguoiDung != '$admin_id' AND r.roleName = 'Khách Hàng'
                GROUP BY u.maNguoiDung
                ORDER BY last_message_time DESC";

$users_result = mysqli_query($conn, $users_query);

if (!$users_result) {
    echo '<div class="alert alert-danger">Lỗi truy vấn: ' . mysqli_error($conn) . '</div>';
}
?>

<!-- <h1 class="h3 mb-2 text-gray-800">Quản lý Chat</h1> -->
<h6 class="mb-4 mt-4 bg-info text-white p-3 rounded">QUẢN LÝ VÀ HỖ TRỢ KHÁCH HÀNG.</h6>

<div class="row">
    <div class="col-lg-4 col-md-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary" id="chat-title"><?= isset($firstName) ? "Chat với $firstName" : "Chọn một người dùng để chat" ?></h6>
                <span id="connection-status" class="badge badge-secondary">Đang kết nối...</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" id="user-list">
                    <?php if ($users_result && mysqli_num_rows($users_result) > 0): ?>
                        <?php 
                        $first = true;
                        $firstUserId = null;
                        $firstName = null;
                        while ($user = mysqli_fetch_assoc($users_result)): 
                            if ($first) {
                                $firstUserId = $user['maNguoiDung'];
                                $firstName = $user['ten'];
                            }
                        ?>
                    <a href="#" class="list-group-item list-group-item-action bg-light border-0 <?= $first ? 'active' : '' ?>" data-user-id="<?= $user['maNguoiDung'] ?>" onclick="selectChat('<?= $user['maNguoiDung'] ?>', '<?= $user['ten'] ?>')">
                        <div class="d-flex w-100 justify-content-between align-items-center">
                        <div class="user-info d-flex align-items-center">
                            <div>
                                <h6 class="mb-0"><?= $user['ten'] ?></h6>
                            </div>
                        </div>
                            <?php if ($user['unread_count'] > 0): ?>
                                <span class="badge badge-danger badge-pill" id="unread-<?= $user['maNguoiDung'] ?>"><?= $user['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center p-3">
                            <p class="text-muted">Chưa có người dùng nào chat</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8 col-md-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <!-- <h6 class="m-0 font-weight-bold text-primary" id="chat-title">Chat với tất cả người dùng</h6> -->
                <div>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshChat()">
                        <i class="fas fa-sync-alt"></i> Làm mới
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="chat-container">
                    <div class="chat-messages" id="chat-messages"></div>
                    <form class="chat-input-form" id="chat-form">
                        <input type="hidden" id="recipient-id" value="<?= isset($firstUserId) ? $firstUserId : '' ?>">
                        <div class="input-group">
                            <input type="text" class="form-control" id="message-input" placeholder="Nhập tin nhắn...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.chat-container {
    display: flex;
    flex-direction: column;
    height: 500px;
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 15px;
    background-color:#f9f9f9; /* Xanh dương nhạt */
    border-radius: 10px;
    margin-bottom: 15px;
    border: 1px solid #eee;
}

.chat-input-form {
    padding-top: 10px;
}

.input-group input {
    border: 1px solid #eee;
    padding: 10px;
    border-radius: 10px;
    background: #FFFFFF;
    transition: border-color 0.3s;
    height: 50px;
}

.input-group input:focus {
    border-color: #1976D2; /* Xanh dương đậm */
    outline: none;
}

.input-group .btn-primary {
    background: #1976D2; /* Xanh dương đậm */
    border: none;
    transition: background-color 0.3s;
    margin-left: 10px;
    padding: 0 15px;
    height: 50px;
}

.input-group .btn-primary:hover {
    background: #1565C0; /* Xanh dương tối hơn */
}

.message {
    margin-bottom: 15px;
    max-width: 70%; /* Sửa lỗi max-width từ 10% */
}

.message.sent {
    margin-left: auto;
}

.message-content {
    padding: 10px 15px;
    border-radius: 12px;
    word-wrap: break-word;
}

.sent .message-content {
    background-color: #2196F3; /* Xanh dương */
    color: white;
    border-radius: 12px 12px 0 12px;
}

.received .message-content {
    background-color: #FFFFFF;
    color: #212121;
    border: 1px solid #E0E0E0;
    border-radius: 12px 12px 12px 0;
}

.message-meta {
    font-size: 0.75rem;
    margin-top: 5px;
    color: #757575;
}

.sent .message-meta {
    text-align: right;
    color: #90CAF9; /* Xanh dương nhạt */
}

.message-sender {
    font-weight: bold;
    font-size: 0.8em;
    color: #1976D2; /* Xanh dương đậm */
    margin-bottom: 3px;
}

.user-info {
    overflow: hidden;
}

.status-indicator-wrapper {
    display: inline-block;
    position: relative;
    width: 16px;
    height: 16px;
    margin-right: 10px;
}

.status-dot {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    display: inline-block;
    border: 2px solid white;
}

.bg-success {
    background-color: #4CAF50 !important; /* Xanh lá */
}

.bg-danger {
    background-color: #F44336 !important; /* Đỏ */
}

.list-group-item {
    cursor: pointer;
    transition: background-color 0.3s;
}

.list-group-item:hover {
    background-color: #BBDEFB; /* Xanh dương nhạt */
}

.list-group-item.active {
    background-color: #1976D2; /* Xanh dương đậm */
    color: white;
}

.badge-success {
    background-color: #4CAF50; /* Xanh lá */
    color: white;
}

.badge-danger {
    background-color: #F44336; /* Đỏ */
    color: white;
}

.badge-secondary {
    background-color: #757575; /* Xám */
    color: white;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const messageInput = document.getElementById('message-input');
    const recipientInput = document.getElementById('recipient-id');
    const connectionStatus = document.getElementById('connection-status');
    
    let socket;
    let isConnected = false;
    const adminId = "<?= $admin_id ?>";
    let currentChatUser = "<?= isset($firstUserId) ? $firstUserId : '' ?>";
    
    // Biến kiểm soát âm thanh
    let soundEnabled = true;
    
    // Kết nối WebSocket
    function connectWebSocket() {
        socket = new WebSocket('ws://localhost:8080');
        
        socket.onopen = function(e) {
            console.log("WebSocket kết nối thành công");
            connectionStatus.textContent = "Đã kết nối";
            connectionStatus.classList.remove('badge-secondary', 'badge-danger');
            connectionStatus.classList.add('badge-success');
            isConnected = true;
            
            // Xác thực là admin
            socket.send(JSON.stringify({
                type: 'admin_auth',
                adminId: adminId
            }));
            
            // Lấy danh sách người dùng đang online
            setTimeout(() => {
                socket.send(JSON.stringify({
                    type: 'get_online_users'
                }));
            }, 1000);
            
            // Tải tin nhắn nếu đã có người dùng được chọn
            if (currentChatUser) {
                loadMessages(currentChatUser);
            }
        };
        
        socket.onmessage = function(event) {
            const data = JSON.parse(event.data);
            console.log("Nhận dữ liệu:", data);
            
            switch (data.type) {
                case 'new_message':
                    // Nếu tin nhắn là từ người gửi hiện tại hoặc đến người gửi hiện tại, hiển thị ngay
                    if ((data.from == currentChatUser || data.to == currentChatUser) || 
                        (data.customer_id && data.customer_id == currentChatUser)) {
                        displayMessage(data);
                    }
                    
                    // Nếu tin nhắn đến từ một người dùng khác, cập nhật số lượng tin chưa đọc
                    if (!data.from_me && data.from != currentChatUser) {
                        updateUnreadCount(data.from);
                    }
                    
                    // Phát âm thanh thông báo nếu không phải tin nhắn của mình
                    if (!data.from_me && document.hidden) {
                        playNotificationSound();
                    }
                    break;
                    
                case 'auth_success':
                    console.log("Xác thực thành công:", data);
                    adminId = data.userId;
                    connectionStatus.textContent = 'Đã kết nối';
                    connectionStatus.className = 'badge badge-success';
                    isConnected = true;
                    
                    // Yêu cầu danh sách người dùng đang online
                    socket.send(JSON.stringify({
                        type: 'get_online_users'
                    }));
                    break;
                    
                case 'online_users':
                    console.log("Danh sách người dùng đang online:", data);
                    updateOnlineUsers(data.users);
                    break;
                    
                case 'user_online':
                    updateUserStatus(data.user_id, 'online');
                    break;
                    
                case 'user_offline':
                    updateUserStatus(data.user_id, 'offline');
                    break;
                    
                case 'error':
                    console.error("Lỗi từ máy chủ:", data.message);
                    alert("Lỗi từ máy chủ: " + data.message);
                    break;
            }
        };
        
        socket.onclose = function(event) {
            console.log("WebSocket đã đóng");
            connectionStatus.textContent = "Mất kết nối";
            connectionStatus.classList.remove('badge-success', 'badge-secondary');
            connectionStatus.classList.add('badge-danger');
            isConnected = false;
            
            // Thử kết nối lại sau 3 giây
            setTimeout(connectWebSocket, 3000);
        };
        
        socket.onerror = function(error) {
            console.error("Lỗi WebSocket:", error);
            connectionStatus.textContent = "Lỗi kết nối";
            connectionStatus.classList.remove('badge-success', 'badge-secondary');
            connectionStatus.classList.add('badge-danger');
        };
    }
    
    // Cập nhật số tin nhắn chưa đọc
    function updateUnreadCount(userId) {
        const unreadBadge = document.getElementById('unread-' + userId);
        
        if (unreadBadge) {
            let count = parseInt(unreadBadge.textContent) || 0;
            count++;
            unreadBadge.textContent = count;
            unreadBadge.style.display = 'inline-block';
        } else {
            // Tạo badge mới nếu chưa có
            const userItem = document.querySelector(`[data-user-id="${userId}"]`);
            if (userItem) {
                const badge = document.createElement('span');
                badge.id = 'unread-' + userId;
                badge.className = 'badge badge-danger badge-pill';
                badge.textContent = '1';
                userItem.querySelector('.d-flex.w-100').appendChild(badge);
            }
        }
    }
    
    // Đánh dấu tin nhắn là đã đọc
    function markAsRead(userId) {
        const unreadBadge = document.getElementById('unread-' + userId);
        if (unreadBadge) {
            unreadBadge.style.display = 'none';
            unreadBadge.textContent = '0';
        }
        
        // Cập nhật trạng thái trong CSDL qua AJAX
        fetch('page_ad/ajax/mark_messages_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `user_id=${userId}`
        });
    }
    
    // Hiển thị tin nhắn
    function displayMessage(data) {
        const isSent = data.from === adminId;
        const messageClass = isSent ? 'sent' : 'received';
        const time = data.time || new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        const senderName = data.sender_name || 'Người dùng';
        
        const messageHtml = `
            <div class="message ${messageClass}">
                <div class="message-content">
                    ${!isSent ? `<div class="message-sender">${senderName}</div>` : ''}
                    ${data.message}
                </div>
                <div class="message-meta text-muted">
                    ${time}
                </div>
            </div>
        `;
        
        chatMessages.insertAdjacentHTML('beforeend', messageHtml);
        scrollToBottom();
    }
    
    // Cập nhật trạng thái người dùng
    function updateUserStatus(userId, status) {
        const statusDot = document.getElementById('status-' + userId);
        if (statusDot) {
            if (status === 'online') {
                statusDot.classList.remove('bg-danger');
                statusDot.classList.add('bg-success');
            } else {
                statusDot.classList.remove('bg-success');
                statusDot.classList.add('bg-danger');
            }
        }
    }
    
    // Cập nhật danh sách người dùng đang online
    function updateOnlineUsers(users) {
        console.log("Người dùng đang online:", users);
        users.forEach(user => {
            updateUserStatus(user.user_id, 'online');
        });
    }
    
    // Chọn người dùng để chat
    window.selectChat = function(userId, userName) {
        currentChatUser = userId;
        recipientInput.value = userId;
        
        // Cập nhật tiêu đề
        document.getElementById('chat-title').textContent = 'Chat với ' + userName;
        
        // Cập nhật lớp active
        document.querySelectorAll('#user-list a').forEach(item => {
            item.classList.remove('active');
        });
        document.querySelector(`#user-list [data-user-id="${userId}"]`).classList.add('active');
        
        // Đánh dấu tin nhắn đã đọc
        markAsRead(userId);
        
        // Tải tin nhắn
        loadMessages(userId);
    };
    
    // Tải tin nhắn
    function loadMessages(userId = currentChatUser) {
        chatMessages.innerHTML = '<div class="text-center p-3"><div class="spinner-border text-primary" role="status"><span class="sr-only">Đang tải...</span></div></div>';
        
        fetch('page_ad/chat/get-chat.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `user_id=${userId}`
        })
        .then(response => response.text())
        .then(html => {
            chatMessages.innerHTML = html;
            scrollToBottom();
        })
        .catch(error => {
            console.error("Lỗi khi tải tin nhắn:", error);
            chatMessages.innerHTML = `<div class="alert alert-danger">Lỗi khi tải tin nhắn: ${error.message}</div>`;
        });
    }

    
    // Làm mới chat
    window.refreshChat = function() {
        loadMessages();
    };
    
    // Cuộn xuống dưới
    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Phát âm thanh thông báo
    function playNotificationSound() {
        if (!soundEnabled) return;
        
        try {
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioCtx.createOscillator();
            const gainNode = audioCtx.createGain();
            
            oscillator.type = 'sine';
            oscillator.frequency.value = 800;
            gainNode.gain.value = 0.1;
            
            oscillator.connect(gainNode);
            gainNode.connect(audioCtx.destination);
            
            oscillator.start();
            setTimeout(() => {
                oscillator.stop();
            }, 200);
        } catch (e) {
            console.error("Không thể phát âm thanh thông báo:", e);
        }
    }
    
    // Xử lý gửi tin nhắn
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        sendMessage();
    });
    
    // Hàm gửi tin nhắn
    function sendMessage() {
        if (!isConnected) {
            alert("Không có kết nối tới máy chủ. Đang thử kết nối lại...");
            connectWebSocket();
            return;
        }
        
        const message = messageInput.value.trim();
        const recipient = recipientInput.value;
        
        if (message !== '') {
            // Xác định xem có phải tin nhắn riêng tư không
            const isPrivate = recipient !== '-1' && recipient !== '';
            
            socket.send(JSON.stringify({
                type: 'message',
                message: message,
                to: recipient,
                private: isPrivate
            }));
            
            messageInput.value = '';
        } else {
            alert("Vui lòng nhập tin nhắn trước khi gửi");
        }
    }
    
    // Khởi tạo kết nối WebSocket
    connectWebSocket();
});
</script> 