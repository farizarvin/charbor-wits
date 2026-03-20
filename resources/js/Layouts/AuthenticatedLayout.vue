<script setup>
import { ref, onMounted, computed } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link } from '@inertiajs/vue3';
import { 
    Bot,
    LayoutDashboard, 
    Settings,
    ChevronRight,
    Menu,
    X,
    LogOut,
    User,
    Sun,
    Moon,
    Inbox,
    FileText,
} from 'lucide-vue-next';

const isExpanded = ref(false);
const isSidebarActive = computed(() => isExpanded.value || true); // Always active on desktop

const showingNavigationDropdown = ref(false);

const navigation = [
    { name: 'Dashboard', icon: LayoutDashboard, href: route('dashboard'), active: route().current('dashboard') },
    { name: 'Knowledge Base', icon: FileText, href: route('knowledge-base.index'), active: route().current('knowledge-base.*') },
    { name: 'Platform', icon: Bot, href: route('telegram.index'), active: route().current('telegram.*') },
    { name: 'Inbox', icon: Inbox, href: route('inbox.index'), active: route().current('inbox.*') },
];

const isDark = ref(false);

const toggleTheme = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.theme = 'dark';
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.theme = 'light';
    }
};

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-950 flex">
        <!-- Mobile Overlay -->
        <div 
            v-if="isExpanded" 
            @click="isExpanded = false" 
            class="fixed inset-0 bg-gray-900/50 z-40 lg:hidden backdrop-blur-sm transition-opacity"
        ></div>

        <!-- Sidebar -->
        <aside 
            :class="[
                isExpanded ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                'fixed inset-y-0 left-0 z-50 flex flex-col w-64 transition-all duration-300 bg-gradient-to-b from-[#1288FF] via-[#4f6af5] to-[#6366F1] dark:from-gray-900 dark:via-gray-900 dark:to-gray-900 border-r border-white/10 dark:border-gray-800 shadow-2xl shadow-indigo-500/20 dark:shadow-none'
            ]"
        >
            <!-- Sidebar Header -->
            <div class="flex items-center h-16 border-b border-white/10 dark:border-gray-800 overflow-hidden px-4 justify-start">
                <Link :href="route('dashboard')" class="flex items-center gap-3 overflow-hidden">
                    <div class="p-1.5 bg-white/20 rounded-lg backdrop-blur-md border border-white/30">
                        <ApplicationLogo class="block h-6 w-auto fill-current text-white shrink-0" />
                    </div>
                    <span class="font-black text-lg tracking-tight text-white dark:text-white truncate">WITS AI Assisten</span>
                </Link>
            </div>

            <!-- Sidebar Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-1.5 custom-scrollbar">
                <div v-for="item in navigation" :key="item.name">
                    <Link
                        :href="item.href"
                        :class="[
                            item.active 
                                ? 'bg-white/20 text-white dark:bg-sky-900/50 dark:text-sky-300 shadow-sm border border-white/20 dark:border-transparent backdrop-blur-md' 
                                : 'text-blue-50/70 hover:bg-white/10 hover:text-white dark:text-gray-400 dark:hover:bg-gray-800/50 dark:hover:text-white',
                            'group flex items-center px-3 py-2.5 text-sm font-bold rounded-xl transition-all duration-200'
                        ]"
                    >
                        <component 
                            :is="item.icon" 
                            :class="[
                                item.active ? 'text-white' : 'text-blue-100/50 group-hover:text-white dark:text-gray-500 dark:group-hover:text-gray-300',
                                'shrink-0 w-5 h-5 transition-colors'
                            ]"
                        />
                        <span class="ms-3 flex-1 whitespace-nowrap">{{ item.name }}</span>
                        <ChevronRight v-if="item.active" class="w-4 h-4 opacity-50" />
                    </Link>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-white/10 dark:border-gray-800 overflow-hidden mt-auto">
                <div class="mb-4">
                    <div class="flex items-center px-3 py-2.5 mb-2 bg-black/10 dark:bg-transparent rounded-2xl border border-white/10 dark:border-transparent backdrop-blur-sm">
                        <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-white font-black text-sm shrink-0 border border-white/30">
                            {{ $page.props.auth.user.name.charAt(0) }}
                        </div>
                        <div class="ms-3 overflow-hidden text-left">
                            <p class="text-xs font-black text-white truncate">{{ $page.props.auth.user.name }}</p>
                            <p class="text-[10px] text-blue-100/60 dark:text-gray-400 truncate font-medium">{{ $page.props.auth.user.email }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex flex-col space-y-1">
                    <Link :href="route('profile.edit')" class="flex items-center px-3 py-2 text-xs font-bold text-blue-50/70 hover:bg-white/10 hover:text-white rounded-xl transition-all dark:text-gray-400 dark:hover:bg-gray-800">
                        <User class="w-4 h-4 shrink-0 opacity-70" />
                        <span class="ms-3 whitespace-nowrap">Profile Settings</span>
                    </Link>
                    <Link :href="route('logout')" method="post" as="button" class="flex w-full items-center px-3 py-2 text-xs font-bold text-red-200/90 hover:bg-red-500/20 hover:text-white rounded-xl transition-all dark:text-red-400 dark:hover:bg-red-900/20">
                        <LogOut class="w-4 h-4 shrink-0" />
                        <span class="ms-3 text-left whitespace-nowrap">Sign Out</span>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div 
            @click="isExpanded = false"
            class="flex-1 flex flex-col min-w-0 transition-all duration-300 lg:pl-64"
        >
            <!-- Top Header (Mobile View & Breadcrumbs) -->
            <header class="h-16 flex items-center px-4 bg-white/70 dark:bg-gray-900/70 backdrop-blur-xl border-b border-gray-100 dark:border-gray-800 sticky top-0 z-30 lg:px-8">
                <div class="flex items-center gap-3 lg:hidden">
                    <button 
                        @click.stop="isExpanded = !isExpanded"
                        class="p-2 -ms-2 rounded-lg text-gray-500"
                    >
                        <Menu class="w-6 h-6" />
                    </button>
                    <!-- Logo di-hide sesuai request pengguna yang hanya ingin ada di Sidebar -->
                </div>
                
                <div class="flex-1 px-4 lg:px-0">
                    <slot name="header" />
                </div>

                <div class="hidden sm:flex sm:items-center">
                    <!-- Theme Toggle -->
                    <div class="flex items-center gap-2">
                        <button
                            @click="toggleTheme"
                            class="p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors border border-gray-100 dark:border-gray-800"
                            title="Toggle Theme"
                        >
                            <Sun v-if="isDark" class="w-5 h-5" />
                            <Moon v-else class="w-5 h-5" />
                        </button>
                        <button class="p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors border border-gray-100 dark:border-gray-800">
                            <Settings class="w-5 h-5" />
                        </button>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(156, 163, 175, 0.2);
    border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(156, 163, 175, 0.4);
}
</style>
