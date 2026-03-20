<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import axios from 'axios';
import {
    Bot,
    Webhook,
    CheckCircle2,
    AlertCircle,
    Link,
    RefreshCcw,
    Loader2,
    ExternalLink,
    KeyRound,
    Save,
    Copy,
} from 'lucide-vue-next';

// Props dari server (via Inertia)
const props = defineProps({
    savedToken:  { type: String, default: '' },
    botInfo:     { type: Object, default: null },
    webhookInfo: { type: Object, default: null },
    webhookUrl:  { type: String, default: '' },
    webchatToken:{ type: String, default: '' },
});

// State
const tokenInput  = ref(props.savedToken || '');
const botInfo     = ref(props.botInfo);
const webhookInfo = ref(props.webhookInfo);
const isSaving    = ref(false);
const isSetting   = ref(false);
const isRefreshing = ref(false);
const setResult   = ref(null);
const saveError   = ref('');
const copied      = ref(false);
const selectedPlatform = ref('telegram'); // Default ke telegram

const currentOrigin = window.location.origin;

const webchatToken = ref(props.webchatToken || '');
const isGeneratingWebchat = ref(false);

const saveToken = async () => {
    isSaving.value  = true;
    saveError.value = '';
    setResult.value = null;
    try {
        const res = await axios.post(route('telegram.save-token'), { token: tokenInput.value });
        botInfo.value  = res.data.bot;
        // Re-fetch webhook info
        await refreshStatus();
    } catch (e) {
        saveError.value = e.response?.data?.error || 'Gagal menyimpan token.';
    } finally {
        isSaving.value = false;
    }
};

const setWebhook = async () => {
    isSetting.value = true;
    setResult.value = null;
    try {
        const res = await axios.post(route('telegram.set-webhook'));
        setResult.value = res.data;
        await refreshStatus();
    } catch (e) {
        setResult.value = { success: false };
    } finally {
        isSetting.value = false;
    }
};

const refreshStatus = async () => {
    isRefreshing.value = true;
    try {
        const res     = await axios.get(route('telegram.status'));
        botInfo.value     = res.data.bot;
        webhookInfo.value = res.data.webhook;
    } finally {
        isRefreshing.value = false;
    }
};

const copyWebhookUrl = () => {
    navigator.clipboard.writeText(props.webhookUrl);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const copyWebchatSnippet = () => {
    const snippet = `<script 
  src="${window.location.origin}/widget.js" 
  data-token="${webchatToken.value}" 
  data-color="#4F46E5" 
  data-position="bottom-right"
  async>
<\/script>`;
    navigator.clipboard.writeText(snippet);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const generateWebchatToken = async () => {
    isGeneratingWebchat.value = true;
    try {
        const res = await axios.post(route('telegram.generate-webchat-token'));
        webchatToken.value = res.data.token;
    } catch (e) {
        alert("Gagal melakukan generate token Web Chat");
    } finally {
        isGeneratingWebchat.value = false;
    }
};
</script>

<template>
    <Head title="Platform" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white flex items-center gap-3">
                <Bot class="w-8 h-8 text-[#1288FF]" />
                Integrasi Platform
            </h2>
        </template>

        <div class="max-w-6xl mx-auto py-12 px-4 sm:px-6">
            
            <div class="flex flex-col md:flex-row gap-8 items-start">
                
                <!-- LEFT SIDEBAR: Platform Selection (Kecil) -->
                <div class="w-full md:w-64 shrink-0 flex flex-col gap-3">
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
                            <span class="text-[10px] text-sky-600 dark:text-sky-400 font-semibold uppercase tracking-wider">{{ botInfo ? 'Terkoneksi' : 'Setup' }}</span>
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
                        @click="selectedPlatform = 'webchat'"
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
                            <span class="text-[10px] text-sky-600 dark:text-sky-400 font-semibold uppercase tracking-wider">Setup Widget</span>
                        </div>
                    </button>
                </div>

                <!-- RIGHT CONTENT: PLATFORM DETAILS VIEW -->
                <div class="flex-1 w-full relative">
                    
                    <!-- KONTEN SETUP WEB CHAT -->
                    <div v-if="selectedPlatform === 'webchat'" class="space-y-6">
                        <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                            <div class="flex items-center gap-4 mb-6">
                                <div class="w-14 h-14 rounded-2xl bg-slate-50 dark:bg-slate-900/20 flex items-center justify-center shadow-inner">
                                    <svg class="w-7 h-7 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">Implementasi Web Chat</h3>
                                    <p class="text-sm text-gray-500">Pasang widget ini ke website Anda (WordPress, Toko Online, dll)</p>
                                </div>
                            </div>

                            <div v-if="!webchatToken" class="bg-gray-50 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-800 rounded-2xl p-6 text-center mb-6">
                                <h4 class="text-sm font-bold text-gray-900 dark:text-gray-100 mb-2">Token Belum Dibuat</h4>
                                <p class="text-xs text-gray-500 mb-4">Anda harus men-generate Token API publik terlebih dahulu sebelum kode widget tersedia.</p>
                                <button 
                                    @click="generateWebchatToken" 
                                    :disabled="isGeneratingWebchat"
                                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-6 rounded-xl transition text-sm flex items-center justify-center gap-2 mx-auto">
                                    <Loader2 v-if="isGeneratingWebchat" class="w-4 h-4 animate-spin" />
                                    Generate Token Web Chat
                                </button>
                            </div>
                            
                            <template v-else>
                                <p class="text-gray-700 dark:text-gray-300 mb-4 text-sm leading-relaxed">
                                    Untuk menggunakan Web Chat, salin kode <code class="bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded text-indigo-500">HTML</code> di bawah ini dan tempelkan di bagian akhir file HTML Anda, tepat sebelum tag <code class="bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">&lt;/body&gt;</code>.
                                </p>

                                <div class="relative bg-gray-900 rounded-2xl p-4 overflow-hidden shadow-inner group mb-4">
                                    <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <button 
                                            @click="copyWebchatSnippet"
                                            class="bg-gray-800 hover:bg-gray-700 text-gray-300 hover:text-white p-2 rounded-xl flex items-center gap-2 text-xs font-semibold border border-gray-700 transition">
                                            <span v-if="copied" class="text-green-400">Tersalin!</span>
                                            <span v-else class="flex items-center gap-2"><Copy class="w-3.5 h-3.5" /> Salin Kode</span>
                                        </button>
                                    </div>
                                    <pre class="text-sm text-green-400 font-mono overflow-x-auto p-2"><code>&lt;!-- Paste snippet WebChat ini ke website Anda --&gt;
&lt;script 
  src="{{ currentOrigin }}/widget.js" 
  data-token="{{ webchatToken }}" 
  data-color="#4F46E5" 
  data-position="bottom-right"
  async&gt;
&lt;/script&gt;</code></pre>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- KONTEN SETUP TELEGRAM -->
                    <div v-if="selectedPlatform === 'telegram'" class="space-y-6">
                <!-- 1. Token Input Card -->
                <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                    <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center shadow-inner">
                        <KeyRound class="w-7 h-7 text-amber-500" />
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Bot Token</h3>
                        <p class="text-sm text-gray-500">Token dari @BotFather untuk bot Telegram kamu</p>
                    </div>
                </div>

                <div class="flex gap-3">
                    <input
                        v-model="tokenInput"
                        type="password"
                        placeholder="Masukkan token bot Telegram (contoh: 123456789:ABCdef...)"
                        class="flex-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-4 py-3 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition"
                    />
                    <button
                        @click="saveToken"
                        :disabled="isSaving || !tokenInput"
                        class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-2xl font-bold transition-all disabled:opacity-50 shadow-lg shadow-indigo-200 dark:shadow-none"
                    >
                        <Loader2 v-if="isSaving" class="w-4 h-4 animate-spin" />
                        <Save v-else class="w-4 h-4" />
                        Simpan
                    </button>
                </div>

                <p v-if="saveError" class="mt-3 text-sm text-red-500 flex items-center gap-1">
                    <AlertCircle class="w-4 h-4" /> {{ saveError }}
                </p>

                <p class="mt-3 text-xs text-gray-400">
                    Buat bot baru via <a href="https://t.me/BotFather" target="_blank" class="text-indigo-500 hover:underline font-semibold">@BotFather</a> → /newbot → salin token yang diberikan.
                </p>
            </div>

            <!-- 2. Bot Info Card -->
            <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 dark:bg-indigo-900/20 flex items-center justify-center shadow-inner">
                        <Bot class="w-7 h-7 text-indigo-600 dark:text-indigo-400" />
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Informasi Bot</h3>
                        <p class="text-sm text-gray-500">Status koneksi bot kamu dengan Telegram</p>
                    </div>
                </div>

                <div v-if="!botInfo" class="flex items-center gap-3 p-4 bg-amber-50 dark:bg-amber-900/20 rounded-2xl border border-amber-100 dark:border-amber-900/50">
                    <AlertCircle class="w-5 h-5 text-amber-500 shrink-0" />
                    <p class="text-sm font-semibold text-amber-700 dark:text-amber-400">Token belum disimpan atau tidak valid. Masukkan token di atas.</p>
                </div>

                <div v-else class="space-y-4">
                    <div class="flex items-center gap-2 text-green-600 dark:text-green-400 font-semibold">
                        <CheckCircle2 class="w-5 h-5" />
                        <span>Bot Token Valid</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-2xl p-4">
                            <p class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-1">Nama Bot</p>
                            <p class="text-gray-900 dark:text-white font-semibold">{{ botInfo.first_name }}</p>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-800 rounded-2xl p-4">
                            <p class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-1">Username</p>
                            <a :href="`https://t.me/${botInfo.username}`" target="_blank"
                               class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline flex items-center gap-1">
                                @{{ botInfo.username }}
                                <ExternalLink class="w-3.5 h-3.5" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Webhook Card -->
            <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 rounded-2xl bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center shadow-inner">
                        <Webhook class="w-7 h-7 text-purple-600 dark:text-purple-400" />
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Webhook</h3>
                        <p class="text-sm text-gray-500">URL unik milik akunmu untuk menerima pesan</p>
                    </div>
                </div>

                <!-- Webhook URL display -->
                <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-2xl flex items-center justify-between gap-3 border border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-2 min-w-0">
                        <Link class="w-4 h-4 text-gray-400 shrink-0" />
                        <p class="text-xs font-mono text-indigo-600 dark:text-indigo-400 truncate">{{ webhookUrl }}</p>
                    </div>
                    <button @click="copyWebhookUrl" class="text-xs font-bold text-gray-400 hover:text-indigo-500 transition flex items-center gap-1 shrink-0">
                        <Copy class="w-3.5 h-3.5" />
                        {{ copied ? 'Tersalin!' : 'Salin' }}
                    </button>
                </div>

                <!-- Current webhook status -->
                <div v-if="webhookInfo?.url" class="mb-4 flex items-center justify-between gap-3 text-sm">
                    <span class="text-gray-500">Webhook aktif:</span>
                    <span :class="webhookInfo.last_error_message
                        ? 'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400'
                        : 'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400'"
                        class="text-xs font-bold px-2.5 py-1 rounded-full">
                        {{ webhookInfo.last_error_message ? 'Error' : 'Aktif ✓' }}
                    </span>
                </div>
                <p v-if="webhookInfo?.last_error_message" class="text-xs text-red-500 mb-4">
                    Error: {{ webhookInfo.last_error_message }}
                </p>

                <!-- Set Result -->
                <div v-if="setResult" class="mb-4 p-3 rounded-xl text-sm font-semibold flex items-center gap-2"
                    :class="setResult.success ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400'">
                    <CheckCircle2 v-if="setResult.success" class="w-4 h-4" />
                    <AlertCircle v-else class="w-4 h-4" />
                    {{ setResult.success ? 'Webhook berhasil diset!' : 'Gagal set webhook. Pastikan URL dapat diakses publik.' }}
                </div>

                <!-- Actions -->
                <div class="flex flex-wrap gap-3">
                    <button @click="setWebhook" :disabled="isSetting || !botInfo"
                        class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-2xl font-bold transition-all disabled:opacity-50 shadow-lg shadow-indigo-200 dark:shadow-none">
                        <Loader2 v-if="isSetting" class="w-4 h-4 animate-spin" />
                        <Webhook v-else class="w-4 h-4" />
                        Set Webhook Otomatis
                    </button>
                    <button @click="refreshStatus"
                        class="flex items-center gap-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-6 py-3 rounded-2xl font-bold hover:bg-gray-200 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700">
                        <RefreshCcw :class="['w-4 h-4', isRefreshing ? 'animate-spin' : '']" />
                        Refresh
                    </button>
                </div>
            </div>

            <!-- Setup Guide -->
            <div class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                <div class="flex items-center gap-2 mb-5">
                    <AlertCircle class="w-4 h-4 text-gray-400" />
                    <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400">Cara Setup Bot Telegram</h4>
                </div>
                <ul class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                    <li class="flex gap-4">
                        <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 border border-gray-200 dark:border-gray-700 shrink-0">1</span>
                        Buka Telegram → cari <a href="https://t.me/BotFather" target="_blank" class="text-indigo-600 hover:underline font-semibold">@BotFather</a> → kirim <code class="bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">/newbot</code>
                    </li>
                    <li class="flex gap-4">
                        <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 border border-gray-200 dark:border-gray-700 shrink-0">2</span>
                        Salin token yang diberikan dan tempel di field <strong>Bot Token</strong> di atas → klik <strong>Simpan</strong>
                    </li>
                    <li class="flex gap-4">
                        <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 border border-gray-200 dark:border-gray-700 shrink-0">3</span>
                        Pastikan server dapat diakses dari internet (Cloudflare Tunnel aktif) → klik <strong>Set Webhook Otomatis</strong>
                    </li>
                    <li class="flex gap-4">
                        <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 border border-gray-200 dark:border-gray-700 shrink-0">4</span>
                        Kirim pesan ke bot — chatbot akan membalas menggunakan DeepSeek + knowledge base kamu 🎉
                    </li>
                </ul>
            </div>
            
            </div> <!-- End of PLATFORM DETAILS VIEW -->
            </div> <!-- End of RIGHT CONTENT -->
            </div> <!-- End of flex row -->

        </div>
    </AuthenticatedLayout>
</template>
