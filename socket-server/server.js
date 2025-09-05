const express = require('express');
const http = require('http');
const { Server } = require("socket.io");
const cors = require('cors');

const app = express();
app.use(cors());

const server = http.createServer(app);

const io = new Server(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

io.on('connection', (socket) => {
    console.log('New user connected', socket.id);

    socket.on('joinChat', (chatId) => {
        socket.join(chatId);
        console.log(`User joined chat ${chatId}`);
    });

    socket.on('sendMessage', (data) => {
        io.to(data.chatId).emit('receiveMessage', data);
    });

    socket.on('disconnect', () => {
        console.log('User disconnected', socket.id);
    });
});

server.listen(3000, () => console.log('Socket server running on port 3000'));
