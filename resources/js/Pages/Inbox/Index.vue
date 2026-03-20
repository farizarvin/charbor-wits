<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue';
import axios from 'axios';
import {
    MessageCircle,
    Send,
    Loader2,
    Bot,
    User,
    RefreshCcw,
    Inbox,
} from 'lucide-vue-next';

const props = defineProps({
    conversationsTelegram: { type: Array, default: () => [] },
    conversationsWebchat: { type: Array, default: () => [] },
});

const selectedPlatform  = ref('telegram');

const conversationsTelegram = ref(props.conversationsTelegram);
const conversationsWebchat  = ref(props.conversationsWebchat);

const activeConversations = computed(() => {
    return selectedPlatform.value === 'telegram' 
        ? conversationsTelegram.value 
        : conversationsWebchat.value;
});

const activeConversation = ref(null);
const messages          = ref([]);
const replyText         = ref('');
const isSending         = ref(false);
const isLoadingMessages = ref(false);
const messagesContainer = ref(null);
let pollInterval        = null;

const selectConversation = async (conv) => {
    activeConversation.value = conv;
    isLoadingMessages.value  = true;
    try {
        const res = await axios.get(route('inbox.show', conv.id));
        messages.value = res.data.messages;
        // update unread in list
        const list = selectedPlatform.value === 'telegram' ? conversationsTelegram.value : conversationsWebchat.value;
        const idx = list.findIndex(c => c.id === conv.id);
        if (idx !== -1) list[idx].unread_count = 0;
        scrollToBottom();
    } finally {
        isLoadingMessages.value = false;
    }
};

const sendReply = async () => {
    if (!replyText.value.trim() || !activeConversation.value) return;
    isSending.value = true;
    try {
        const res = await axios.post(route('inbox.reply', activeConversation.value.id), {
            body: replyText.value,
        });
        messages.value.push(res.data.message);
        replyText.value = '';
        scrollToBottom();
    } catch (e) {
        alert(e.response?.data?.error || 'Gagal mengirim pesan.');
    } finally {
        isSending.value = false;
    }
};

const pollMessages = async () => {
    // Poll conversation list for new messages
    try {
        const res = await axios.get(route('inbox.poll'));
        conversationsTelegram.value = res.data.filter(c => c.platform === 'telegram');
        conversationsWebchat.value  = res.data.filter(c => c.platform === 'webchat');
    } catch {}

    // Poll active conversation messages
    if (activeConversation.value) {
        try {
            const res  = await axios.get(route('inbox.show', activeConversation.value.id));
            const prev = messages.value.length;
            messages.value = res.data.messages;
            if (messages.value.length > prev) scrollToBottom();
        } catch {}
    }
};

const scrollToBottom = () => {
    nextTick(() => {
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
        }
    });
};

const timeAgo = (dateStr) => {
    if (!dateStr) return '';
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60) return 'baru saja';
    if (diff < 3600) return Math.floor(diff / 60) + ' menit lalu';
    if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu';
    return Math.floor(diff / 86400) + ' hari lalu';
};

const formatTime = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

const totalUnread = () => {
    return [...conversationsTelegram.value, ...conversationsWebchat.value]
        .reduce((sum, c) => sum + (c.unread_count || 0), 0);
};

onMounted(() => {
    pollInterval = setInterval(pollMessages, 5000);
});
onUnmounted(() => clearInterval(pollInterval));
</script>

<template>
    <Head title="Inbox" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white flex items-center gap-3">
                <Inbox class="w-8 h-8 text-[#1288FF]" />
                Inbox
                <span v-if="totalUnread() > 0"
                    class="text-sm bg-red-500 text-white px-2.5 py-0.5 rounded-full font-bold">
                    {{ totalUnread() }}
                </span>
            </h2>
        </template>

        <div class="max-w-[1400px] mx-auto py-8 px-4 sm:px-6">
            <div class="flex flex-col lg:flex-row gap-6 items-start h-[calc(100vh-10rem)]">
                
                <!-- 1. LEFT SIDEBAR: Platform Selection -->
                <div class="w-full lg:w-64 shrink-0 flex flex-col gap-3">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Platform</h3>
                    
                    <!-- Telegram (Active) -->
                    <button 
                        @click="selectedPlatform = 'telegram'"
                        :class="[
                            'flex items-center gap-4 p-4 rounded-2xl border-2 transition-all w-full text-left',
                            selectedPlatform === 'telegram' 
                                ? 'border-sky-500 bg-sky-50 dark:border-sky-500 dark:bg-sky-900/20 shadow-sm' 
                                : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-sky-300 dark:hover:border-sky-700 hover:bg-sky-50/50 dark:hover:bg-gray-800/80 cursor-pointer'
                        ]">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-[#229ED9]/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#229ED9]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.896-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.892-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Telegram</h4>
                            <span v-if="selectedPlatform === 'telegram'" class="text-[10px] text-sky-600 dark:text-sky-400 font-semibold uppercase tracking-wider">Aktif</span>
                        </div>
                    </button>

                    <!-- WhatsApp (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-[#25D366]/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">WhatsApp</h4>
                    </div>

                    <!-- Instagram (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-gradient-to-tr from-[#f09433] via-[#e6683c] to-[#bc1888] opacity-20 flex items-center justify-center relative"></div>
                        <div class="absolute left-6 w-5 h-5 text-[#e1306c]">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm3.98-10.98a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Instagram</h4>
                    </div>

                    <!-- TikTok (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-black/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-gray-900 dark:text-white" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.9-.32-1.98-.23-2.81.3a2.95 2.95 0 0 0-1.2 3.1c.32 1.28 1.56 2.12 2.84 2.11 1.54-.02 2.84-1.21 3.01-2.73.06-2.58.02-5.15.02-7.73l.03-8.82z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">TikTok</h4>
                    </div>

                    <!-- Facebook (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-[#1877F2]/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#1877F2]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Facebook</h4>
                    </div>

                    <!-- Shopee (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-[#EE4D2D]/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#EE4D2D]" viewBox="0 0 48 48" fill="currentColor">
                                <path d="M24 2C18.5 2 14 6.5 14 12h2.5c0-4.1 3.4-7.5 7.5-7.5s7.5 3.4 7.5 7.5H34c0-5.5-4.5-10-10-10zM8 14l-2 32h36l-2-32H8zm6 6c0 1.7-1.3 3-3 3s-3-1.3-3-3h2c0 .6.4 1 1 1s1-.4 1-1h2zm22 0c0 1.7-1.3 3-3 3s-3-1.3-3-3h2c0 .6.4 1 1 1s1-.4 1-1h2z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Shopee</h4>
                    </div>

                    <!-- Tokopedia (Coming Soon) -->
                    <div class="flex items-center gap-4 p-4 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/50 opacity-60 relative overflow-hidden w-full">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-[#42B549]/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-[#42B549]" viewBox="0 0 48 48" fill="currentColor">
                                <path d="M24 4c-7.7 0-14 6.3-14 14v2H6v24h36V20h-4v-2c0-7.7-6.3-14-14-14zm0 4c5.5 0 10 4.5 10 10v2H14v-2c0-5.5 4.5-10 10-10zm0 16a4 4 0 1 1 0 8 4 4 0 0 1 0-8z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Tokopedia</h4>
                    </div>

                    <!-- Web Chat -->
                    <button 
                        @click="selectedPlatform = 'webchat'; activeConversation = null;"
                        :class="[
                            'flex items-center gap-4 p-4 rounded-2xl border-2 transition-all w-full text-left',
                            selectedPlatform === 'webchat' 
                                ? 'border-sky-500 bg-sky-50 dark:border-sky-500 dark:bg-sky-900/20 shadow-sm' 
                                : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-sky-300 dark:hover:border-sky-700 hover:bg-sky-50/50 dark:hover:bg-gray-800/80 cursor-pointer'
                        ]">
                        <div class="w-10 h-10 shrink-0 rounded-full bg-slate-500/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Web Chat</h4>
                            <span v-if="selectedPlatform === 'webchat'" class="text-[10px] text-sky-600 dark:text-sky-400 font-semibold uppercase tracking-wider">Aktif</span>
                        </div>
                    </button>
                </div>

                <!-- 2. MIDDLE SIDEBAR: Conversation List -->
                <div class="w-full lg:w-80 shrink-0 flex flex-col bg-white dark:bg-gray-900 rounded-3xl border border-gray-200/50 dark:border-gray-800 shadow-sm overflow-hidden h-full">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Percakapan</h3>
                            <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-xs font-bold px-2 py-0.5 rounded-full">{{ activeConversations.length }}</span>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto w-full pb-4">
                        <div v-if="activeConversations.length === 0" class="p-8 text-center text-gray-400">
                            <MessageCircle class="w-10 h-10 mx-auto mb-3 opacity-30 cursor-default" />
                            <p class="text-sm">Belum ada pesan masuk</p>
                        </div>

                        <button
                            v-for="conv in activeConversations"
                            :key="conv.id"
                            @click="selectConversation(conv)"
                            :class="[
                                'w-full text-left p-4 flex items-center gap-4 transition-all border-b last:border-0 border-gray-50 dark:border-gray-800/50 relative',
                                activeConversation?.id === conv.id
                                    ? 'bg-indigo-50 dark:bg-indigo-900/10'
                                    : 'hover:bg-gray-50 dark:hover:bg-gray-800/30'
                            ]"
                        >
                            <!-- Active indicator line -->
                            <div v-if="activeConversation?.id === conv.id" class="absolute left-0 top-0 bottom-0 w-1 bg-indigo-500 rounded-r-full"></div>

                            <!-- Avatar -->
                            <div class="w-12 h-12 shrink-0 rounded-full bg-gradient-to-br from-[#1288FF] to-[#6366F1] flex items-center justify-center text-white font-bold text-base shadow-sm">
                                {{ conv.contact_name?.charAt(0)?.toUpperCase() || '?' }}
                            </div>

                            <div class="flex-1 min-w-0 pr-2">
                                <div class="flex items-center justify-between mb-1">
                                    <p class="font-bold text-sm text-gray-900 dark:text-white truncate">{{ conv.contact_name }}</p>
                                    <span class="text-[10px] text-gray-400 shrink-0 font-medium">{{ timeAgo(conv.last_message_at) }}</span>
                                </div>
                                <p :class="['text-xs truncate leading-relaxed', conv.unread_count > 0 ? 'text-gray-900 dark:text-white font-semibold' : 'text-gray-500']">
                                    {{ conv.latest_message?.body || '—' }}
                                </p>
                            </div>

                            <div v-if="conv.unread_count > 0"
                                class="w-5 h-5 shrink-0 bg-red-500 rounded-full text-white text-[10px] flex items-center justify-center font-bold shadow-sm shadow-red-500/20">
                                {{ conv.unread_count > 9 ? '9+' : conv.unread_count }}
                            </div>
                        </button>
                    </div>
                </div>

                <!-- 3. RIGHT CONTENT: Chat Area (Main Content) -->
                <div v-if="selectedPlatform === 'telegram'" class="flex-1 w-full bg-white dark:bg-gray-900 rounded-3xl border border-gray-200/50 dark:border-gray-800 shadow-sm shadow-indigo-100/10 dark:shadow-none flex flex-col overflow-hidden h-full relative">

                <!-- Empty state -->
                <div v-if="!activeConversation" class="flex-1 flex items-center justify-center text-gray-400">
                    <div class="text-center">
                        <MessageCircle class="w-16 h-16 mx-auto mb-4 opacity-20" />
                        <p class="font-semibold">Pilih percakapan</p>
                        <p class="text-sm text-gray-400 mt-1">Klik salah satu kontak di sebelah kiri</p>
                    </div>
                </div>

                <template v-else>
                    <!-- Chat Header -->
                    <div class="h-[72px] px-6 flex items-center gap-4 border-b border-gray-100 dark:border-gray-800 shrink-0 bg-gray-50/50 dark:bg-gray-800/20">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#1288FF] to-[#6366F1] flex items-center justify-center text-white font-bold text-sm shadow-sm opacity-90">
                            {{ activeConversation.contact_name?.charAt(0)?.toUpperCase() }}
                        </div>
                        <div>
                            <p class="font-bold text-gray-900 dark:text-white">{{ activeConversation.contact_name }}</p>
                            <p class="text-xs text-indigo-600 dark:text-indigo-400 font-medium tracking-wide">
                                {{ activeConversation.contact_username ? '@' + activeConversation.contact_username : 'Obrolan Terenkripsi' }}
                            </p>
                        </div>
                    </div>

                    <!-- Messages -->
                    <div ref="messagesContainer" class="flex-1 overflow-y-auto w-full p-6 space-y-5 bg-gray-50/30 dark:bg-gray-900/10">
                        <div v-if="isLoadingMessages" class="flex items-center justify-center py-12 text-gray-400">
                            <Loader2 class="w-6 h-6 animate-spin" />
                        </div>

                        <template v-else>
                            <div v-for="msg in messages" :key="msg.id"
                                :class="['flex gap-3', msg.direction === 'out' ? 'flex-row-reverse' : '']">

                                <!-- Avatar -->
                                <div class="w-8 h-8 shrink-0 rounded-full flex items-center justify-center text-white text-xs font-bold"
                                    :class="msg.direction === 'out'
                                        ? (msg.sender === 'admin' ? 'bg-indigo-500' : 'bg-purple-500')
                                        : 'bg-gradient-to-br from-[#1288FF] to-[#6366F1]'">
                                    <User v-if="msg.sender === 'admin'" class="w-4 h-4" />
                                    <Bot v-else-if="msg.sender === 'bot'" class="w-4 h-4" />
                                    <span v-else>{{ activeConversation.contact_name?.charAt(0)?.toUpperCase() }}</span>
                                </div>

                                <!-- Bubble -->
                                <div :class="['max-w-[70%]', msg.direction === 'out' ? 'items-end' : 'items-start', 'flex flex-col gap-1']">
                                    <p class="text-[10px] font-semibold text-gray-400">
                                        {{ msg.sender === 'admin' ? 'Admin' : msg.sender === 'bot' ? 'Bot AI' : activeConversation.contact_name }}
                                    </p>
                                    <div :class="[
                                        'px-4 py-2.5 rounded-2xl text-sm leading-relaxed whitespace-pre-wrap',
                                        msg.direction === 'out'
                                            ? 'bg-indigo-600 text-white rounded-tr-none'
                                            : 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white rounded-tl-none'
                                    ]">{{ msg.body }}</div>
                                    <p class="text-[10px] text-gray-400">{{ formatTime(msg.created_at) }}</p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Reply Input -->
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 shrink-0">
                        <div class="flex gap-3">
                            <textarea
                                v-model="replyText"
                                @keydown.enter.exact.prevent="sendReply"
                                rows="1"
                                placeholder="Tulis balasan... (Enter untuk kirim)"
                                class="flex-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-4 py-3 text-sm text-gray-900 dark:text-white resize-none focus:ring-2 focus:ring-indigo-500 outline-none transition"
                            ></textarea>
                            <button
                                @click="sendReply"
                                :disabled="isSending || !replyText.trim()"
                                class="w-12 h-12 flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl transition-all disabled:opacity-50 shadow-lg shadow-indigo-200 dark:shadow-none self-end"
                            >
                                <Loader2 v-if="isSending" class="w-4 h-4 animate-spin" />
                                <Send v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p class="text-[10px] text-gray-400 mt-2 ml-1">💡 Balasan manual dari Admin tidak akan ditimpa oleh bot AI</p>
                    </div>
                </template>
            </div>
            
            </div> <!-- End of flex row -->
        </div> <!-- End of max-w-6xl container -->
        
    </AuthenticatedLayout>
</template>
