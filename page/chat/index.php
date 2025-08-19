<?php
// Session đã được khởi tạo ở index.php chính
if (!isset($_SESSION['login'])) {
    echo '<div class="alert alert-danger">Bạn cần đăng nhập để sử dụng chức năng chat</div>';
    exit();
}

// Kết nối database
$conn = mysqli_connect("localhost", "nhomcnm", "nhomcnm", "sport");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

$current_user_id = $_SESSION['login'];
$sql = "SELECT nguoidung.*, 
        (SELECT COUNT(*) FROM messages WHERE incoming_msg_id = '$current_user_id' AND status = 'unread') as unread_count 
        FROM nguoidung WHERE maNguoiDung = '$current_user_id'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo '<div class="alert alert-danger">Không tìm thấy thông tin người dùng</div>';
    exit();
}

$current_user = mysqli_fetch_assoc($result);

// Lấy danh sách admin nếu cần
$admins = [];
$admin_query = "SELECT maNguoiDung, ten FROM nguoidung";
$admin_result = mysqli_query($conn, $admin_query);
if ($admin_result) {
    while($row = mysqli_fetch_assoc($admin_result)) {
        $admins[] = $row;
    }
}
?>

<!-- Debug session -->
<script>
    console.log("User ID: <?= $current_user_id ?>");
    console.log("User info:", <?= json_encode($current_user) ?>);
</script>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-4 col-md-5 d-none">
            <!-- Ẩn danh sách liên hệ, chỉ giữ lại cho tương thích với mã JS -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>Liên hệ</h5>
                    <span id="connection-status" class="badge badge-secondary">Đang kết nối...</span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush" id="contact-list">
                        <li class="list-group-item active" data-user-id="-1" onclick="selectChat('-1', 'Hỗ trợ viên')">
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle">
                                    <img src="uploads/admin_avatar.png" alt="Hỗ trợ viên" class="rounded-circle">
                                    <span class="status-indicator offline" id="status-admin"></span>
                                </div>
                                <div class="ml-3">
                                    <h6 class="mb-0">Hỗ trợ viên</h6>
                                    <small class="text-muted">Chat với nhân viên hỗ trợ</small>
                                </div>
                                <span class="badge badge-pill badge-danger ml-auto" id="unread-count-admin" style="display: none;">0</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-lg-12 col-md-12">
            <!-- Hộp chat -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 id="chat-recipient">Chat với hỗ trợ viên</h5>
                        <small id="typing-status" class="text-muted"></small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span id="connection-status" class="badge badge-secondary mr-2">Đang kết nối...</span>
                        <button class="btn btn-sm btn-outline-secondary" onclick="refreshChat()">
                            <i class="fa fa-refresh"></i> Làm mới
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chat-area">
                        <div class="chat-box" id="chat-box"></div>
                        <form action="#" class="typing-area" id="chat-form">
                            <input type="hidden" id="recipient-id" value="-1">
                            <input type="text" name="message" class="input-field" id="message-input" placeholder="Nhập tin nhắn...">
                            <button type="button" id="send-btn"><i class="fa fa-paper-plane"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.chat-area {
    display: flex;
    flex-direction: column;
    height: 500px;
}

.chat-box {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f9f9f9;
    margin-bottom: 10px;
    border-radius: 5px;
    border: 1px solid #eee;
}

.typing-area {
    display: flex;
    padding: 10px 0;
}

.typing-area input {
    flex: 1;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 10px;
}

.typing-area button {
    margin-left: 10px;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 3px;
    padding: 0 15px;
    cursor: pointer;
}

.chat {
    margin-bottom: 15px;
}

.outgoing {
    display: flex;
    justify-content: flex-end;
}

.outgoing .details {
    max-width: 70%;
    margin-left: auto;
}

.outgoing .details p {
    background: #007bff;
    color: white;
    padding: 10px;
    border-radius: 10px 10px 0 10px;
    word-wrap: break-word;
    margin-bottom: 2px;
}

.outgoing .details small {
    display: block;
    text-align: right;
    font-size: 0.7em;
    margin-right: 5px;
}

.incoming {
    display: flex;
}

.incoming .details {
    max-width: 70%;
}

.incoming .details p {
    background: white;
    color: #333;
    padding: 10px;
    border-radius: 10px 10px 10px 0;
    word-wrap: break-word;
    border: 1px solid #eee;
    margin-bottom: 2px;
}

.incoming .details small {
    display: block;
    font-size: 0.7em;
    margin-left: 5px;
}

.incoming .details .sender {
    font-weight: bold;
    font-size: 0.8em;
    color: #007bff;
    margin-bottom: 3px;
}

#connection-status {
    float: right;
}

.badge-success {
    background-color: #28a745;
}

.badge-danger {
    background-color: #dc3545;
    color: white;
}

.badge-secondary {
    background-color: #6c757d;
    color: white;
}

.avatar-circle {
    position: relative;
    width: 40px;
    height: 40px;
}

.avatar-circle img {
    width: 40px;
    height: 40px;
    object-fit: cover;
}

.status-indicator {
    position: absolute;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    bottom: 0;
    right: 0;
    border: 2px solid white;
}

.status-indicator.online {
    background-color: #28a745;
}

.status-indicator.offline {
    background-color: #dc3545;
}

.list-group-item {
    cursor: pointer;
}

.list-group-item.active {
    background-color: #007bff;
    border-color: #007bff;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatBox = document.querySelector('#chat-box');
    const chatForm = document.querySelector('#chat-form');
    const messageInput = document.querySelector('#message-input');
    const sendButton = document.querySelector('#send-btn');
    const connectionStatus = document.querySelector('#connection-status');
    const recipientInput = document.querySelector('#recipient-id');
    
    let socket;
    let isConnected = false;
    let currentChatPartner = '-1'; // Mặc định là admin
    const userId = "<?= $current_user_id ?>";
    const userName = "<?= $current_user['ten'] ?>";
    
    // Tạo biến kiểm soát âm thanh
    let soundEnabled = true;
    
    // Kết nối WebSocket
    function connectWebSocket() {
        // Địa chỉ WebSocket server
        socket = new WebSocket('ws://localhost:8080');
        
        // Khi kết nối được mở
        socket.onopen = function(e) {
            console.log("WebSocket kết nối thành công");
            connectionStatus.textContent = "Đã kết nối";
            connectionStatus.classList.remove('badge-secondary', 'badge-danger');
            connectionStatus.classList.add('badge-success');
            isConnected = true;
            
            // Xác thực người dùng
            socket.send(JSON.stringify({
                type: 'auth',
                userId: userId
            }));
            
            // Hiển thị lịch sử chat
            getChats();
        };
        
        // Khi nhận tin nhắn từ server
        socket.onmessage = function(event) {
            console.log("Tin nhắn từ server: ", event.data);
            const data = JSON.parse(event.data);
            
            switch(data.type) {
                case 'auth_success':
                    console.log("Xác thực thành công cho người dùng:", data.userId);
                    break;
                    
                case 'new_message':
                    // Hiển thị tin nhắn mới
                    handleNewMessage(data);
                    break;
                    
                case 'user_status':
                    // Cập nhật trạng thái người dùng
                    updateUserStatus(data.user_id, data.status);
                    break;
                    
                case 'error':
                    console.error("Lỗi:", data.message);
                    alert("Lỗi: " + data.message);
                    break;
            }
        };
        
        // Khi kết nối bị đóng
        socket.onclose = function(event) {
            if (event.wasClean) {
                console.log(`Kết nối đóng sạch, code=${event.code} reason=${event.reason}`);
            } else {
                console.error('Kết nối bị mất');
            }
            
            connectionStatus.textContent = "Mất kết nối";
            connectionStatus.classList.remove('badge-success', 'badge-secondary');
            connectionStatus.classList.add('badge-danger');
            isConnected = false;
            
            // Thử kết nối lại sau 3 giây
            setTimeout(connectWebSocket, 3000);
        };
        
        // Khi có lỗi
        socket.onerror = function(error) {
            console.error(`Lỗi WebSocket: ${error.message}`);
            connectionStatus.textContent = "Lỗi kết nối";
            connectionStatus.classList.remove('badge-success', 'badge-secondary');
            connectionStatus.classList.add('badge-danger');
        };
    }
    
    // Xử lý tin nhắn mới
    function handleNewMessage(messageData) {
        // Nếu tin nhắn không phải từ hoặc đến người dùng hiện tại, bỏ qua
        if (messageData.from != userId && messageData.to != userId) {
            return;
        }
        
        // Xác định xem có hiển thị tin nhắn này không
        const showInCurrentChat = messageData.from == currentChatPartner || 
                                 messageData.to == currentChatPartner ||
                                 currentChatPartner == '-1';
        
        if (showInCurrentChat) {
            displayNewMessage(messageData);
            
            // Thông báo khi có tin nhắn mới (nếu không phải từ chính mình)
            if (messageData.from != userId && soundEnabled) {
                // Sử dụng API Web Audio để tạo âm thanh đơn giản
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
        } else {
            // Cập nhật số lượng tin nhắn chưa đọc
            updateUnreadCount(messageData.from);
        }
    }
    
    // Hiển thị tin nhắn mới
    function displayNewMessage(messageData) {
        const isOutgoing = messageData.from == userId;
        let messageHtml = '';
        
        if (isOutgoing) {
            messageHtml = `
                <div class="chat outgoing">
                    <div class="details">
                        <p>${escapeHtml(messageData.message)}</p>
                        <small class="text-muted">${messageData.time}</small>
                    </div>
                </div>
            `;
        } else {
            const senderName = messageData.sender_name || 'Người dùng';
            messageHtml = `
                <div class="chat incoming">
                    <div class="details">
                        <div class="sender">${senderName}</div>
                        <p>${escapeHtml(messageData.message)}</p>
                        <small class="text-muted">${messageData.time}</small>
                    </div>
                </div>
            `;
        }
        
        chatBox.insertAdjacentHTML('beforeend', messageHtml);
        scrollToBottom();
    }
    
    // Cập nhật trạng thái người dùng
    function updateUserStatus(userId, status) {
        const statusIndicator = document.getElementById('status-' + userId);
        if (statusIndicator) {
            if (status === 'online') {
                statusIndicator.classList.remove('offline');
                statusIndicator.classList.add('online');
            } else {
                statusIndicator.classList.remove('online');
                statusIndicator.classList.add('offline');
            }
        }
    }
    
    // Cập nhật số lượng tin nhắn chưa đọc
    function updateUnreadCount(fromUserId) {
        const unreadBadge = document.getElementById('unread-count-' + fromUserId);
        if (unreadBadge) {
            let count = parseInt(unreadBadge.textContent) || 0;
            count++;
            unreadBadge.textContent = count;
            unreadBadge.style.display = 'inline-block';
        }
    }
    
    // Chọn chat với người dùng khác
    window.selectChat = function(userId, userName) {
        currentChatPartner = userId;
        recipientInput.value = userId;
        
        // Cập nhật UI
        document.getElementById('chat-recipient').textContent = 'Chat với ' + userName;
        
        // Đánh dấu item đang chọn
        document.querySelectorAll('#contact-list .list-group-item').forEach(item => {
            item.classList.remove('active');
        });
        document.querySelector(`#contact-list [data-user-id="${userId}"]`).classList.add('active');
        
        // Ẩn badge số tin nhắn chưa đọc
        const unreadBadge = document.getElementById('unread-count-' + userId);
        if (unreadBadge) {
            unreadBadge.style.display = 'none';
            unreadBadge.textContent = '0';
        }
        
        // Tải tin nhắn cho người dùng này
        getChatsForUser(userId);
    }
    
    // Tải lại tin nhắn
    window.refreshChat = function() {
        getChatsForUser(currentChatPartner);
    }
    
    // Hàm bảo vệ XSS
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
    
    // Bắt sự kiện nhấn nút Enter
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            sendMessage();
        }
    });

    // Bắt sự kiện submit form
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        sendMessage();
    });

    // Bắt sự kiện click nút gửi
    sendButton.addEventListener('click', function() {
        sendMessage();
    });
    
    // Hàm gửi tin nhắn qua WebSocket
    function sendMessage() {
        if (!isConnected) {
            alert("Không có kết nối tới máy chủ. Đang thử kết nối lại...");
            connectWebSocket();
            return;
        }
        
        const message = messageInput.value.trim();
        const recipient = recipientInput.value;
        
        if (message !== '') {
            console.log(`Đang gửi tin nhắn "${message}" tới người dùng ${recipient}`);
            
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
    
    // Hiển thị lịch sử chat khi trang tải xong
    function getChats() {
        getChatsForUser(currentChatPartner);
    }
    
    // Lấy tin nhắn theo người dùng
    function getChatsForUser(userId) {
        console.log("Đang lấy tin nhắn với người dùng:", userId);
        
        // Sử dụng đường dẫn tuyệt đối bắt đầu từ gốc domain
        const baseUrl = window.location.href.split('?')[0]; // Lấy URL gốc không có tham số
        const chatUrl = baseUrl.substring(0, baseUrl.lastIndexOf('/') + 1) + 'page/ajax/get-chat.php';
        
        fetch(chatUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `user_id=${userId}`,
            credentials: 'same-origin'
        })
        .then(response => response.text())
        .then(html => {
            chatBox.innerHTML = html;
            scrollToBottom();
        })
        .catch(error => {
            console.error("Lỗi khi tải tin nhắn:", error);
        });
    }
    
    // Auto scroll to bottom
    function scrollToBottom() {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
    
    // Khởi tạo kết nối WebSocket
    connectWebSocket();
});
</script> 