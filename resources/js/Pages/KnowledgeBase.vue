<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { 
    Bot, 
    Plus,
    Trash2,
    Save,
    FileText,
    Link as LinkIcon,
    AlertCircle,
    CheckCircle2,
    Loader2,
    Upload,
    FileUp
} from 'lucide-vue-next';

const systemPrompt = ref('');
const knowledgeBase = ref([]);
const isSavingSettings = ref(false);
const isAddingKnowledge = ref(false);
const newKB = ref({ title: '', content: '', type: 'text' });
const statusMessage = ref({ type: '', text: '' });

// PDF Upload
const pdfFile = ref(null);
const pdfTitle = ref('');
const isUploadingPdf = ref(false);
const isDragging = ref(false);

const onPdfDrop = (e) => {
    isDragging.value = false;
    const file = e.dataTransfer?.files[0] || e.target.files[0];
    if (file && file.type === 'application/pdf') {
        pdfFile.value = file;
        if (!pdfTitle.value) pdfTitle.value = file.name.replace('.pdf', '');
    } else {
        showStatus('error', 'Hanya file PDF yang diizinkan.');
    }
};

const uploadPdf = async () => {
    if (!pdfFile.value) return;
    isUploadingPdf.value = true;
    try {
        const formData = new FormData();
        formData.append('pdf', pdfFile.value);
        formData.append('title', pdfTitle.value);
        const res = await axios.post(route('knowledge-base.upload-pdf'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        showStatus('success', res.data.message);
        pdfFile.value = null;
        pdfTitle.value = '';
        await fetchKnowledgeBase();
    } catch (e) {
        const msg = e.response?.data?.error || 'Gagal upload PDF.';
        showStatus('error', msg);
    } finally {
        isUploadingPdf.value = false;
    }
};

const fetchSettings = async () => {
    try {
        const response = await axios.get(route('bot-settings.index'));
        systemPrompt.value = response.data.system_prompt || '';
    } catch (error) {
        console.error('Error fetching settings:', error);
    }
};

const fetchKnowledgeBase = async () => {
    try {
        const response = await axios.get(route('knowledge-base.data'));
        knowledgeBase.value = response.data;
    } catch (error) {
        console.error('Error fetching knowledge base:', error);
    }
};

const saveSettings = async () => {
    isSavingSettings.value = true;
    try {
        await axios.post(route('bot-settings.store'), {
            settings: { 
                system_prompt: systemPrompt.value,
            }
        });
        showStatus('success', 'Settings saved successfully!');
    } catch (error) {
        showStatus('error', 'Failed to save settings.');
    } finally {
        isSavingSettings.value = false;
    }
};

const addKnowledge = async () => {
    isAddingKnowledge.value = true;
    try {
        const response = await axios.post(route('knowledge-base.store'), newKB.value);
        knowledgeBase.value.unshift(response.data);
        newKB.value = { title: '', content: '', type: 'text' };
        showStatus('success', 'Data added to Knowledge Base!');
    } catch (error) {
        showStatus('error', 'Failed to add data.');
    } finally {
        isAddingKnowledge.value = false;
    }
};

const deleteKnowledge = async (id) => {
    if (!confirm('Are you sure you want to delete this item?')) return;
    try {
        await axios.delete(route('knowledge-base.destroy', id));
        knowledgeBase.value = knowledgeBase.value.filter(item => item.id !== id);
        showStatus('success', 'Item deleted.');
    } catch (error) {
        showStatus('error', 'Failed to delete item.');
    }
};

const showStatus = (type, text) => {
    statusMessage.value = { type, text };
    setTimeout(() => statusMessage.value = { type: '', text: '' }, 3000);
};

onMounted(() => {
    fetchSettings();
    fetchKnowledgeBase();
});
</script>

<template>
    <Head title="Bot Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Chatbot Configuration
            </h2>
        </template>

        <div class="space-y-8 pb-20">
            <!-- Status Toast -->
            <Transition
                enter-active-class="transform ease-out duration-300 transition"
                enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
                enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="statusMessage.text" class="fixed top-5 right-5 z-50">
                    <div :class="[statusMessage.type === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200', 'flex items-center gap-3 p-4 rounded-xl border shadow-lg']">
                        <CheckCircle2 v-if="statusMessage.type === 'success'" class="w-5 h-5 text-green-500" />
                        <AlertCircle v-else class="w-5 h-5 text-red-500" />
                        <span class="font-medium">{{ statusMessage.text }}</span>
                    </div>
                </div>
            </Transition>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- System Prompt Configuration -->
                <div class="lg:col-span-2 space-y-8">
                    <section class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm shadow-gray-200/50">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl flex items-center justify-center">
                                    <Bot class="w-6 h-6 text-indigo-600 dark:text-indigo-400" />
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">System Prompt</h3>
                                    <p class="text-sm text-gray-500">Define your AI's personality and rules.</p>
                                </div>
                            </div>
                            <button 
                                @click="saveSettings" 
                                :disabled="isSavingSettings"
                                class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-bold transition-all shadow-lg shadow-indigo-200 dark:shadow-none disabled:opacity-50"
                            >
                                <Loader2 v-if="isSavingSettings" class="w-4 h-4 animate-spin" />
                                <Save v-else class="w-4 h-4" />
                                Save Changes
                            </button>
                        </div>
                        <textarea
                            v-model="systemPrompt"
                            class="w-full h-64 p-4 bg-gray-50/50 dark:bg-gray-800 border-none rounded-2xl focus:ring-2 focus:ring-indigo-500 dark:text-white resize-none text-base leading-relaxed placeholder-gray-400"
                            placeholder="Contoh: Kamu adalah asisten penjualan yang ramah. Jawab pertanyaan berdasarkan data pengetahuan yang diberikan..."
                        ></textarea>
                    </section>



                    <!-- Knowledge Base List -->
                    <section class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm shadow-gray-200/50">
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-6">Knowledge Base (RAG Data)</h3>
                        <div v-if="knowledgeBase.length === 0" class="text-center py-12">
                            <div class="w-16 h-16 bg-gray-50 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
                                <FileText class="w-8 h-8 text-gray-300 dark:text-gray-500" />
                            </div>
                            <p class="text-gray-500">No data in your knowledge base yet.</p>
                        </div>
                        <div class="space-y-4">
                            <div 
                                v-for="item in knowledgeBase" 
                                :key="item.id"
                                class="flex items-start justify-between p-4 bg-gray-50/50 dark:bg-gray-800/50 border border-transparent hover:border-gray-200 dark:hover:border-gray-700 rounded-2xl group transition-all"
                            >
                                <div class="flex gap-4">
                                    <div class="w-10 h-10 bg-white dark:bg-gray-700 rounded-lg flex items-center justify-center shrink-0 shadow-sm">
                                        <FileText v-if="item.type === 'text'" class="w-5 h-5 text-blue-500" />
                                        <LinkIcon v-else class="w-5 h-5 text-green-500" />
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-gray-900 dark:text-white">{{ item.title }}</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mt-1">{{ item.content }}</p>
                                    </div>
                                </div>
                                <button @click="deleteKnowledge(item.id)" class="p-2 text-gray-400 hover:text-red-500 transition-colors">
                                    <Trash2 class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Right Sidebar: Add Data -->
                <div class="space-y-8">
                    <section class="bg-white dark:bg-indigo-600 rounded-3xl p-8 border border-gray-200/50 dark:border-none shadow-sm shadow-gray-200/50 dark:shadow-xl dark:shadow-indigo-200">
                        <h3 class="text-xl font-bold mb-4 text-gray-900 dark:text-white">Add to Knowledge Base</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-indigo-100/70 mb-1">Title</label>
                                <input 
                                    v-model="newKB.title"
                                    type="text" 
                                    class="w-full bg-gray-50 dark:bg-indigo-500/50 border-none rounded-xl text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-indigo-200 focus:ring-2 focus:ring-indigo-500 dark:focus:ring-white transition-all"
                                    placeholder="e.g. Price List 2024"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-indigo-100/70 mb-1">Content</label>
                                <textarea 
                                    v-model="newKB.content"
                                    rows="6"
                                    class="w-full bg-gray-50 dark:bg-indigo-500/50 border-none rounded-xl text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-indigo-200 focus:ring-2 focus:ring-indigo-500 dark:focus:ring-white transition-all"
                                    placeholder="Paste your text or data here..."
                                ></textarea>
                            </div>
                            <button 
                                @click="addKnowledge"
                                :disabled="isAddingKnowledge || !newKB.title || !newKB.content"
                                class="w-full bg-indigo-600 dark:bg-white text-white dark:text-indigo-700 py-3 rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-indigo-700 dark:hover:bg-indigo-50 transition-all shadow-lg shadow-indigo-100 dark:shadow-none disabled:opacity-50"
                            >
                                <Loader2 v-if="isAddingKnowledge" class="w-4 h-4 animate-spin" />
                                <Plus v-else class="w-4 h-4" />
                                Add Record
                            </button>
                        </div>
                    </section>

                    <!-- Upload PDF -->
                    <section class="bg-white dark:bg-gray-900 rounded-3xl p-8 border border-gray-200/50 dark:border-gray-800 shadow-sm">
                        <div class="flex items-center gap-3 mb-5">
                            <div class="w-10 h-10 bg-red-50 dark:bg-red-900/20 rounded-xl flex items-center justify-center">
                                <FileUp class="w-5 h-5 text-red-500" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Upload PDF</h3>
                                <p class="text-xs text-gray-500">Ekstrak teks dari PDF ke Knowledge Base</p>
                            </div>
                        </div>

                        <!-- Drop Zone -->
                        <div
                            class="border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition-all"
                            :class="isDragging
                                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'
                                : pdfFile
                                    ? 'border-green-400 bg-green-50 dark:bg-green-900/20'
                                    : 'border-gray-200 dark:border-gray-700 hover:border-indigo-400'"
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="onPdfDrop"
                            @click="$refs.pdfInput.click()"
                        >
                            <input ref="pdfInput" type="file" accept=".pdf" class="hidden" @change="onPdfDrop" />
                            <div v-if="pdfFile" class="flex items-center justify-center gap-2 text-green-600 dark:text-green-400">
                                <FileText class="w-6 h-6 shrink-0" />
                                <span class="font-semibold text-sm truncate max-w-[160px]">{{ pdfFile.name }}</span>
                            </div>
                            <div v-else>
                                <Upload class="w-8 h-8 text-gray-300 dark:text-gray-600 mx-auto mb-2" />
                                <p class="text-sm text-gray-500">Drag & drop PDF di sini</p>
                                <p class="text-xs text-gray-400 mt-1">atau klik untuk pilih file (maks 10MB)</p>
                            </div>
                        </div>

                        <!-- Title override -->
                        <div v-if="pdfFile" class="mt-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Judul (opsional)</label>
                            <input
                                v-model="pdfTitle"
                                type="text"
                                class="w-full bg-gray-50 dark:bg-gray-800 border-none rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500"
                                placeholder="Nama dokumen..."
                            />
                        </div>

                        <button
                            v-if="pdfFile"
                            @click="uploadPdf"
                            :disabled="isUploadingPdf"
                            class="mt-4 w-full bg-red-500 hover:bg-red-600 text-white py-3 rounded-xl font-bold flex items-center justify-center gap-2 transition-all disabled:opacity-50"
                        >
                            <Loader2 v-if="isUploadingPdf" class="w-4 h-4 animate-spin" />
                            <Upload v-else class="w-4 h-4" />
                            {{ isUploadingPdf ? 'Memproses PDF...' : 'Upload & Proses' }}
                        </button>
                    </section>

                    <!-- n8n Workflow: RAG API -->
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
