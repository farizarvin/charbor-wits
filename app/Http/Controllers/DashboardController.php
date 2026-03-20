<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\KnowledgeBase;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->id();

        // Ambil data metrik
        $totalConversations = Conversation::where('user_id', $userId)->count();
        $totalKnowledge = KnowledgeBase::where('user_id', $userId)->count();
        $unreadMessages = Conversation::where('user_id', $userId)->sum('unread_count');

        // Ambil pesan terbaru
        $recentChats = Conversation::where('user_id', $userId)
            ->with('latestMessage')
            ->orderByDesc('last_message_at')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'metrics' => [
                'total_conversations' => $totalConversations,
                'total_knowledge' => $totalKnowledge,
                'unread_messages' => $unreadMessages,
            ],
            'recent_chats' => $recentChats,
        ]);
    }
}
