<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    LayoutDashboard, 
    MessageCircle, 
    FileText, 
    Inbox,
    ArrowRight,
    Users,
    Activity
} from 'lucide-vue-next';

const props = defineProps({
    metrics: {
        type: Object,
        required: true,
    },
    recent_chats: {
        type: Array,
        default: () => [],
    }
});

const timeAgo = (dateStr) => {
    if (!dateStr) return '';
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60) return 'baru saja';
    if (diff < 3600) return Math.floor(diff / 60) + ' mnt lalu';
    if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu';
    return Math.floor(diff / 86400) + ' hr lalu';
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white flex items-center gap-2 sm:gap-3 whitespace-nowrap">
                <LayoutDashboard class="w-6 h-6 sm:w-8 sm:h-8 text-[#1288FF] shrink-0" />
                Dashboard Overview
            </h2>
        </template>

        <div class="max-w-7xl mx-auto pb-12 space-y-8">
            
            <!-- Welcome Banner -->
            <div class="bg-gradient-to-r from-[#1288FF] via-[#4f6af5] to-[#6366F1] rounded-3xl p-8 text-white shadow-lg shadow-blue-200 dark:shadow-none relative overflow-hidden">
                <div class="relative z-10">
                    <h2 class="text-3xl font-bold mb-2">Selamat Datang di WITS AI Assisten! 👋</h2>
                    <p class="text-blue-100 max-w-2xl text-lg">
                        Pantau aktivitas chatbot Telegram kamu, kelola knowledge base (RAG), dan balas pesan pelanggan langsung dari satu tempat.
                    </p>
                </div>
                <!-- Decorative background shapes -->
                <div class="absolute top-0 right-0 -translate-y-12 translate-x-1/3 w-96 h-96 bg-white opacity-10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute bottom-0 right-1/4 translate-y-1/2 w-64 h-64 bg-indigo-400 opacity-20 rounded-full blur-2xl pointer-events-none"></div>
            </div>

            <!-- Metrics Grid -->
            <div class="grid grid-cols-3 gap-3 sm:gap-6">
                
                <!-- Metric 1: Total Percakapan -->
                <div class="bg-white dark:bg-gray-900 rounded-[20px] sm:rounded-3xl p-4 sm:p-6 border border-gray-200/50 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-start gap-2 sm:gap-4 transition hover:shadow-md">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center shrink-0">
                        <Users class="w-7 h-7 text-blue-500" />
                    </div>
                    <div>
                        <p class="text-[10px] sm:text-sm font-bold uppercase tracking-widest text-gray-400 mb-0.5 sm:mb-1 truncate max-w-full">Total Interaksi</p>
                        <h3 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ metrics.total_conversations }}</h3>
                    </div>
                </div>

                <!-- Metric 2: Unread Messages -->
                <Link :href="route('inbox.index')" class="bg-white dark:bg-gray-900 rounded-[20px] sm:rounded-3xl p-4 sm:p-6 border border-gray-200/50 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-start gap-2 sm:gap-4 transition hover:shadow-md group">
                    <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-xl sm:rounded-2xl bg-red-50 dark:bg-red-900/20 flex items-center justify-center shrink-0 group-hover:bg-red-100 dark:group-hover:bg-red-900/40 transition">
                        <Inbox class="w-5 h-5 sm:w-7 sm:h-7 text-red-500" />
                    </div>
                    <div class="flex-1 w-full overflow-hidden">
                        <div class="flex justify-between items-start">
                            <p class="text-[10px] sm:text-sm font-bold uppercase tracking-widest text-gray-400 mb-0.5 sm:mb-1 truncate pr-2">Belum Dibaca</p>
                            <ArrowRight class="hidden sm:block w-4 h-4 text-gray-300 group-hover:text-red-500 transition -translate-x-2 opacity-0 group-hover:opacity-100 group-hover:translate-x-0 shrink-0" />
                        </div>
                        <h3 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ metrics.unread_messages }}</h3>
                    </div>
                </Link>

                <!-- Metric 3: Data Knowledge Base -->
                <Link :href="route('knowledge-base.index')" class="bg-white dark:bg-gray-900 rounded-[20px] sm:rounded-3xl p-4 sm:p-6 border border-gray-200/50 dark:border-gray-800 shadow-sm flex flex-col sm:flex-row items-start gap-2 sm:gap-4 transition hover:shadow-md group">
                    <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-xl sm:rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center shrink-0 group-hover:bg-emerald-100 dark:group-hover:bg-emerald-900/40 transition">
                        <FileText class="w-5 h-5 sm:w-7 sm:h-7 text-emerald-500" />
                    </div>
                    <div class="flex-1 w-full overflow-hidden">
                        <div class="flex justify-between items-start">
                            <p class="text-[10px] sm:text-sm font-bold uppercase tracking-widest text-gray-400 mb-0.5 sm:mb-1 truncate pr-2">Knowledge Base</p>
                            <ArrowRight class="hidden sm:block w-4 h-4 text-gray-300 group-hover:text-emerald-500 transition -translate-x-2 opacity-0 group-hover:opacity-100 group-hover:translate-x-0 shrink-0" />
                        </div>
                        <h3 class="text-2xl sm:text-4xl font-extrabold text-gray-900 dark:text-white">{{ metrics.total_knowledge }}</h3>
                    </div>
                </Link>

            </div>

            <!-- Recent Activity Area -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- Left Span: Recent Chats -->
                <div class="lg:col-span-2">
                    <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm h-full">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center">
                                    <MessageCircle class="w-5 h-5 text-[#1288FF]" />
                                </div>
                                <h3 class="text-xl font-bold text-gray-900 dark:text-white">Percakapan Terbaru</h3>
                            </div>
                            <Link :href="route('inbox.index')" class="text-sm font-bold text-[#1288FF] hover:text-[#0b6dd3] dark:text-blue-400 dark:hover:text-blue-300">
                                Lihat Semua
                            </Link>
                        </div>

                        <div v-if="recent_chats.length === 0" class="text-center py-12">
                            <MessageCircle class="w-12 h-12 mx-auto text-gray-200 dark:text-gray-700 mb-3" />
                            <p class="text-gray-500">Belum ada percakapan masuk dari Telegram.</p>
                        </div>
                        
                        <div v-else class="space-y-4">
                            <Link 
                                v-for="chat in recent_chats" 
                                :key="chat.id" 
                                :href="route('inbox.index')"
                                class="flex items-center gap-4 p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/50 hover:bg-blue-50 dark:hover:bg-blue-900/20 border border-transparent hover:border-blue-100 dark:hover:border-blue-800 transition group"
                            >
                                <div class="w-12 h-12 shrink-0 rounded-full bg-gradient-to-br from-[#1288FF] to-[#6366F1] flex items-center justify-center text-white font-bold text-lg">
                                    {{ chat.contact_name?.charAt(0)?.toUpperCase() || '?' }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-center mb-1">
                                        <h4 class="font-bold text-gray-900 dark:text-white truncate pr-4">{{ chat.contact_name }}</h4>
                                        <span class="text-xs font-semibold text-gray-400 shrink-0">{{ timeAgo(chat.last_message_at) }}</span>
                                    </div>
                                    <p class="text-sm text-gray-500 truncate">
                                        {{ chat.latest_message?.body || '—' }}
                                    </p>
                                </div>
                                <div v-if="chat.unread_count > 0" class="w-6 h-6 shrink-0 bg-red-500 rounded-full text-white text-xs flex items-center justify-center font-bold">
                                    {{ chat.unread_count > 9 ? '9+' : chat.unread_count }}
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Right Span: Quick Actions / Setup Status -->
                <div class="space-y-6">
                    <div class="bg-gradient-to-br from-[#1288FF] to-[#6366F1] dark:from-indigo-950 dark:to-gray-900 rounded-3xl p-8 shadow-xl shadow-blue-200/50 dark:shadow-none text-white">
                        <div class="flex items-center gap-3 mb-6">
                            <Activity class="w-6 h-6 text-blue-100" />
                            <h3 class="text-lg font-bold">Aksi Cepat</h3>
                        </div>
                        <div class="space-y-3">
                            <Link :href="route('telegram.index')" class="flex items-center justify-between p-4 bg-white/10 hover:bg-white/20 rounded-2xl transition border border-white/5">
                                <span class="font-semibold">Konfigurasi Bot</span>
                                <ArrowRight class="w-4 h-4 opacity-70" />
                            </Link>
                            <Link :href="route('knowledge-base.index')" class="flex items-center justify-between p-4 bg-white/10 hover:bg-white/20 rounded-2xl transition border border-white/5">
                                <span class="font-semibold">Upload PDF Data</span>
                                <ArrowRight class="w-4 h-4 opacity-70" />
                            </Link>
                            <Link :href="route('inbox.index')" class="flex items-center justify-between p-4 bg-white/10 hover:bg-white/20 rounded-2xl transition border border-white/5">
                                <span class="font-semibold">Balas Pesan User</span>
                                <ArrowRight class="w-4 h-4 opacity-70" />
                            </Link>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
