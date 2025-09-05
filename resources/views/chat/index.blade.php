@extends('layouts.app')

@section('styles')
<style>
/* Chat Container */
#chat-container {
    display: flex;
    height: 85vh;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0px 4px 15px rgba(0,0,0,0.1);
}

/* Users List */
#users-list {
    width: 25%;
    background: #f8f9fa;
    border-right: 1px solid #dee2e6;
    padding: 15px;
}
#users-list h5 {
    font-weight: 600;
    margin-bottom: 15px;
}
#users-list .list-group-item {
    border: none;
    border-radius: 8px;
    margin-bottom: 8px;
    transition: 0.3s;
}
#users-list .list-group-item.active,
#users-list .list-group-item:hover {
    background: #e9ecef;
}

/* Chat Box */
#chat-box {
    width: 75%;
    display: flex;
    flex-direction: column;
    background: #fff;
}

/* Messages */
#messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f1f3f6;
}
.message {
    margin-bottom: 12px;
    max-width: 70%;
    padding: 10px 15px;
    border-radius: 15px;
    font-size: 14px;
    line-height: 1.4;
    word-wrap: break-word;
    position: relative;
}
.sent {
    background: #d1f7d6;
    align-self: flex-end;
    border-bottom-right-radius: 0;
}
.received {
    background: #ffffff;
    align-self: flex-start;
    border-bottom-left-radius: 0;
}
.meta {
    font-size: 11px;
    color: #6c757d;
    margin-top: 3px;
    display: block;
    text-align: right;
}
.received .meta {
    text-align: left;
}

/* Input Box */
#input-box {
    display: flex;
    padding: 12px;
    border-top: 1px solid #dee2e6;
    background: #fff;
}
#input-box input {
    flex: 1;
    padding: 12px 15px;
    border-radius: 25px;
    border: 1px solid #ced4da;
    outline: none;
    font-size: 14px;
}
#input-box button {
    margin-left: 10px;
    padding: 10px 20px;
    border-radius: 25px;
    border: none;
    background: #0d6efd;
    color: #fff;
    font-weight: 500;
    transition: 0.3s;
}
#input-box button:hover {
    background: #0b5ed7;
}
</style>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Chat Application</h4>
    <form method="POST" action="/logout">
        @csrf
        <button type="submit" class="btn btn-danger btn-sm">Logout</button>
    </form>
</div>

<div id="chat-container">
    <!-- Users List -->
    <div id="users-list">
        <h5>Users</h5>
        <ul class="list-group">
            @foreach($users as $user)
            <li class="list-group-item d-flex justify-content-between align-items-center" data-user-id="{{ $user->id }}">
                <button class="btn btn-link p-0 text-decoration-none" onclick="startChat({{ $user->id }}, this)">
                    <i class="bi bi-person-circle me-2"></i>{{ $user->name }}
                </button>
            </li>
            @endforeach
        </ul>
    </div>

    <!-- Chat Box -->
    <div id="chat-box">
        <div id="messages"></div>
        <div id="input-box">
            <input type="text" id="message" placeholder="Type a message..." />
            <button onclick="sendMessage()"><i class="bi bi-send-fill"></i> Send</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- Bootstrap icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>

<script>
const socket = io('http://localhost:3000');
let chatId = null;
let activeUserId = null;
const msgDiv = document.getElementById('messages');

// Start chat
function startChat(userId, btn) {
    activeUserId = userId;
    document.querySelectorAll('#users-list .list-group-item').forEach(li => {
        li.classList.remove('active');
        if (parseInt(li.getAttribute('data-user-id')) === userId) {
            li.classList.add('active');
        }
    });

    localStorage.setItem('activeUserId', userId);

    fetch('/chat/start', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({user_id:userId})
    })
    .then(res=>res.json())
    .then(data=>{
        chatId = data.id;
        socket.emit('joinChat', chatId);

        fetch(`/chat/messages/${chatId}`)
        .then(res=>res.json())
        .then(messages=>{
            msgDiv.innerHTML='';
            messages.forEach(m=>{
                appendMessage({
                    sender: m.sender.name,
                    sender_id: m.sender_id,
                    message: m.message,
                    created_at: m.created_at
                }, m.sender_id == {{ auth()->id() }});
            });
        });
    });
}

// Send message
function sendMessage() {
    const msgInput = document.getElementById('message');
    const msg = msgInput.value.trim();
    if(!msg || !chatId) return;

    const now = new Date();
    const formattedTime = now.getHours().toString().padStart(2,'0') + ":" + now.getMinutes().toString().padStart(2,'0');

    const data = {
        chatId: chatId,
        sender: '{{ auth()->user()->name }}',
        sender_id: {{ auth()->id() }},
        message: msg,
        created_at: formattedTime
    };

    // Save to DB
    fetch('/chat/messages', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({chat_id:chatId,message:msg})
    });

    // Append locally
    appendMessage(data, true);

    // Emit to socket
    socket.emit('sendMessage', data);

    msgInput.value='';
}

// Append message bubble
function appendMessage(data, isOwn = false) {
    const div = document.createElement('div');
    div.classList.add('message');
    div.classList.add(isOwn || data.sender_id == {{ auth()->id() }} ? 'sent' : 'received');

    div.innerHTML = `
        <div>${data.message}</div>
        <span class="meta">${data.sender} • ${formatTime(data.created_at)}</span>
    `;
    msgDiv.appendChild(div);
    msgDiv.scrollTop = msgDiv.scrollHeight;
}

// Format time
function formatTime(datetime) {
    try {
        let date = new Date(datetime);
        if (!isNaN(date)) {
            return date.getHours().toString().padStart(2,'0') + ":" +
                   date.getMinutes().toString().padStart(2,'0');
        }
    } catch {}
    return datetime; // fallback
}

// Socket receive
socket.on('receiveMessage', data=>{
    if (data.sender_id != {{ auth()->id() }}) {
        appendMessage(data);
    }
});

// Auto load last chat
window.onload = function() {
    const savedUser = localStorage.getItem('activeUserId');
    if(savedUser){
        startChat(parseInt(savedUser));
    }
}
</script>
@endsection
