<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import { 
    MessageSquare, 
    QrCode, 
    RefreshCcw, 
    LogOut, 
    CheckCircle2, 
    AlertCircle,
    Loader2 
} from 'lucide-vue-next';

const status = ref('disconnected'); // disconnected, qr, connected
const qrCode = ref('');
const isLoading = ref(true);
let statusInterval = null;

const checkStatus = async (silent = false) => {
    if (!silent) isLoading.value = true;
    try {
        const response = await axios.get(route('whatsapp.status'));
        status.value = response.data.status;
        
        // If we have a QR code in the status check, show it
        if (response.data.qr) {
            qrCode.value = response.data.qr;
            status.value = 'qr';
            // Speed up polling if we just got a QR
            startPolling(3000);
        }

        // If connected, clear any QR intent
        if (status.value === 'connected') {
            qrCode.value = '';
            startPolling(10000); // Slow down polling when connected
        }
    } catch (error) {
        console.error('Status check error:', error);
        status.value = 'error';
    } finally {
        if (!silent) isLoading.value = false;
    }
};

const connect = async () => {
    isLoading.value = true;
    status.value = 'disconnected'; // Reset status while connecting
    try {
        const response = await axios.post(route('whatsapp.connect'));
        if (response.data.status === 'qr') {
            qrCode.value = response.data.qr;
            status.value = 'qr';
            
            // Start polling status more frequently when showing QR
            startPolling(3000);
        }
    } catch (error) {
        console.error('Connection error:', error);
    } finally {
        isLoading.value = false;
    }
};

const disconnect = async () => {
    if (!confirm('Apakah Anda yakin ingin memutuskan koneksi?')) return;
    isLoading.value = true;
    try {
        await axios.post(route('whatsapp.disconnect'));
        status.value = 'disconnected';
        qrCode.value = '';
    } catch (error) {
        console.error('Disconnect error:', error);
    } finally {
        isLoading.value = false;
    }
};

const startPolling = (ms = 10000) => {
    if (statusInterval) clearInterval(statusInterval);
    statusInterval = setInterval(() => checkStatus(true), ms);
};

onMounted(() => {
    checkStatus();
    startPolling();
});

onUnmounted(() => {
    if (statusInterval) clearInterval(statusInterval);
});
</script>

<template>
    <Head title="WhatsApp Connection" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                WhatsApp Connection
            </h2>
        </template>

        <div class="max-w-4xl mx-auto py-12 px-4 sm:px-6">
            <div class="bg-white dark:bg-gray-900 rounded-3xl p-6 sm:p-10 border border-gray-200/50 dark:border-gray-800 shadow-sm relative overflow-hidden">
                <!-- Loading Overlay for Initial Load -->
                <div v-if="isLoading && status === 'disconnected'" class="absolute inset-0 bg-white/50 dark:bg-gray-900/50 backdrop-blur-sm z-10 flex items-center justify-center">
                    <Loader2 class="w-10 h-10 text-indigo-600 animate-spin" />
                </div>

                <div class="flex flex-col items-center text-center space-y-6">
                    <div :class="[
                        'w-20 h-20 rounded-2xl flex items-center justify-center transition-colors shadow-inner',
                        status === 'connected' ? 'bg-green-50 dark:bg-green-900/20' : 'bg-gray-50 dark:bg-gray-800'
                    ]">
                        <MessageSquare :class="[
                            'w-10 h-10',
                            status === 'connected' ? 'text-green-600' : 'text-gray-400'
                        ]" />
                    </div>

                    <div class="space-y-2">
                        <h3 class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ status === 'connected' ? 'WhatsApp Terhubung' : (status === 'qr' ? 'Scan Kode QR' : 'Hubungkan WhatsApp Anda') }}
                        </h3>
                        <p class="text-gray-500 max-w-sm mx-auto text-sm sm:text-base">
                            {{ status === 'connected' 
                                ? 'Perangkat Anda saat ini tertaut dan siap untuk memproses pesan.' 
                                : (status === 'error' ? 'Gagal menghubungi engine WhatsApp. Pastikan Docker sudah dijalankan.' : 'Scan kode QR dengan aplikasi WhatsApp di HP Anda untuk mulai menggunakan chatbot.')
                            }}
                        </p>
                    </div>

                    <!-- Error Alert -->
                    <div v-if="status === 'error'" class="flex items-center gap-2 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 px-4 py-2 rounded-xl text-xs font-bold border border-red-100 dark:border-red-900/50">
                        <AlertCircle class="w-4 h-4" />
                        Engine Offline: Jalankan `docker-compose up -d`
                    </div>

                    <!-- QR Code Section -->
                    <div v-if="status === 'qr'" class="relative p-6 bg-white rounded-3xl border-4 border-indigo-50 dark:border-indigo-900/50 shadow-2xl">
                        <img v-if="qrCode && qrCode.startsWith('data:image')" :src="qrCode" alt="QR Code" class="w-64 h-64 mx-auto" />
                        <div v-else class="w-64 h-64 flex items-center justify-center bg-gray-50 rounded-xl">
                            <!-- Placeholder if QR is not base64 but raw code (needs client side rendering) -->
                            <p class="text-xs text-gray-400">Menyiapkan kode QR...</p>
                        </div>
                        
                        <div v-if="isLoading" class="absolute inset-0 bg-white/80 dark:bg-gray-900/80 flex items-center justify-center rounded-2xl">
                            <Loader2 class="w-10 h-10 text-indigo-600 animate-spin" />
                        </div>
                        
                        <div class="mt-4 p-2 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl">
                            <p class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-widest">Berlaku selama 60 detik</p>
                        </div>
                    </div>

                    <!-- Connection Status Badge -->
                    <div v-if="status === 'connected'" class="flex items-center gap-2 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-5 py-2.5 rounded-full font-bold text-sm shadow-sm">
                        <CheckCircle2 class="w-4 h-4" />
                        Koneksi Aktif
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-wrap justify-center gap-4 pt-6">
                        <button 
                            v-if="status === 'disconnected' || status === 'error'"
                            @click="connect"
                            :disabled="isLoading"
                            class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3.5 rounded-2xl font-bold transition-all shadow-lg shadow-indigo-200 dark:shadow-none disabled:opacity-50"
                        >
                            <QrCode class="w-5 h-5" />
                            Hubungkan Sekarang
                        </button>

                        <button 
                            v-if="status === 'qr'"
                            @click="connect"
                            :disabled="isLoading"
                            class="flex items-center gap-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-6 py-3.5 rounded-2xl font-bold hover:bg-gray-200 dark:hover:bg-gray-700 transition-all border border-gray-200 dark:border-gray-700"
                        >
                            <RefreshCcw :class="['w-5 h-5', isLoading ? 'animate-spin' : '']" />
                            Perbarui QR
                        </button>

                        <button 
                            v-if="status === 'connected' || status === 'qr'"
                            @click="disconnect"
                            :disabled="isLoading"
                            class="flex items-center gap-2 text-red-600 hover:text-red-700 font-bold px-6 py-3.5 rounded-2xl transition-colors hover:bg-red-50 dark:hover:bg-red-900/20"
                        >
                            <LogOut class="w-5 h-5" />
                            Putuskan Koneksi
                        </button>
                    </div>
                </div>

                <div class="mt-12 pt-8 border-t border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2 mb-4">
                        <AlertCircle class="w-4 h-4 text-gray-400" />
                        <h4 class="text-xs font-bold uppercase tracking-widest text-gray-400">Cara Menghubungkan:</h4>
                    </div>
                    <ul class="text-sm text-gray-500 dark:text-gray-400 space-y-4">
                        <li class="flex gap-4">
                            <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 shrink-0 border border-gray-200 dark:border-gray-700">1</span>
                            Buka WhatsApp di HP Anda
                        </li>
                        <li class="flex gap-4">
                            <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 shrink-0 border border-gray-200 dark:border-gray-700">2</span>
                            Masuk ke Pengaturan > Perangkat Tertaut / Linked Devices
                        </li>
                        <li class="flex gap-4">
                            <span class="w-6 h-6 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 shrink-0 border border-gray-200 dark:border-gray-700">3</span>
                            Ketuk "Tautkan Perangkat" dan scan kode QR di atas
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
