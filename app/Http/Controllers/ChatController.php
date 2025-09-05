<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Chat;
use App\Models\Message;
class ChatController extends Controller
{
    public function index() {
        $users = User::where('id', '!=', auth()->id())->get();
         $activeUserId = null; 
        return view('chat.index', compact('users', 'activeUserId'));
    }

    public function getMessages($chatId) {
        $messages = Message::with('sender')->where('chat_id', $chatId)->get();
        return response()->json($messages);
    }

  public function startChat(Request $request) {
    $userId = auth()->id();
    $otherUserId = $request->user_id;

    $chat = Chat::where(function($q) use ($userId, $otherUserId) {
        $q->where('user1_id', $userId)->where('user2_id', $otherUserId);
    })->orWhere(function($q) use ($userId, $otherUserId) {
        $q->where('user1_id', $otherUserId)->where('user2_id', $userId);
    })->first();

    if (!$chat) {
        $chat = Chat::create([
            'user1_id' => $userId,
            'user2_id' => $otherUserId
        ]);
    }

    return response()->json($chat);
}

    public function storeMessage(Request $request) {
    $message = Message::create([
        'chat_id' => $request->chat_id,
        'sender_id' => auth()->id(),
        'message' => $request->message
    ]);
    return response()->json($message);
}

}
