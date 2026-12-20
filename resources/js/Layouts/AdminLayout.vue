<template>
    <div class="min-h-screen flex admin-root">
        <aside
            class="bg-white/70 backdrop-blur-xl border-r border-white/60 transition-all duration-200 flex flex-col sticky top-0 h-screen"
            :class="collapsed ? 'w-16' : 'w-56'"
        >
            <div class="flex items-center justify-between px-4 py-4 border-b border-white/60">
                <div v-if="!collapsed">
                    <div class="text-sm font-semibold text-[var(--navy)]">Sir Francisco</div>
                    <div class="text-xs text-slate-400">Admin panel</div>
                </div>
                <button @click="toggle" class="text-slate-400 hover:text-[var(--navy)] p-1 shrink-0">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path v-if="collapsed" d="M9 18l6-6-6-6" />
                        <path v-else d="M15 18l-6-6 6-6" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 py-3 space-y-1 px-2">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="relative flex items-center gap-3 px-3 py-2 rounded-lg text-sm transition"
                    :class="isActive(item.href) ? 'bg-[var(--chip-bg)] text-[var(--navy)] font-medium' : 'text-slate-500 hover:bg-white/70'"
                    :title="collapsed ? item.label : ''"
                >
                    <span class="shrink-0 w-4 h-4" v-html="item.icon"></span>
                    <span v-if="!collapsed" class="flex-1">{{ item.label }}</span>
                    <span
                        v-if="item.href === '/paulo/grade-corrections' && page.props.pendingCorrections > 0"
                        class="inline-flex items-center justify-center rounded-full bg-red-500 text-white font-semibold px-1.5"
                        :class="collapsed ? 'absolute top-0.5 right-0.5 min-w-[16px] h-4 text-[10px]' : 'min-w-[20px] h-5 text-[11px]'"
                    >{{ page.props.pendingCorrections > 99 ? '99+' : page.props.pendingCorrections }}</span>
                </Link>
            </nav>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-white/70 backdrop-blur-xl border-b border-white/60 sticky top-0 z-20">
                <div class="flex items-center justify-end gap-3 px-6 py-3">
                    <NotificationBell />
                    <button @click="toggleDark" title="Toggle dark mode" class="w-9 h-9 rounded-full flex items-center justify-center text-slate-500 hover:text-[var(--navy)] hover:bg-white/70 transition"><svg v-if="isDark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg><svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></button>
                    <div class="relative">
                        <button
                            @click="profileOpen = !profileOpen"
                            class="flex items-center gap-2 text-sm text-slate-600 hover:text-[var(--navy)] transition"
                        >
                            <span class="w-9 h-9 rounded-full bg-[var(--chip-bg)] text-[var(--navy)] flex items-center justify-center text-xs font-semibold overflow-hidden border border-slate-200">
                                {{ userInitials }}
                            </span>
                            <span class="font-medium">{{ userName }}</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                        </button>

                        <div
                            v-if="profileOpen"
                            class="absolute right-0 mt-2 w-44 bg-white border border-slate-200 rounded-lg shadow-lg py-1 z-30"
                        >
                            <Link href="/profile" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                                Profile
                            </Link>
                            <button
                                @click="logout"
                                class="w-full text-left px-4 py-2 text-sm text-red-500 hover:bg-slate-50"
                            >
                                Logout
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div class="flex-1 min-w-0">
                <slot />
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useAdminTheme } from '@/composables/useAdminTheme';
import NotificationBell from '@/Components/NotificationBell.vue';

const collapsed = ref(false);
const profileOpen = ref(false);
const { isDark, toggleDark } = useAdminTheme();

onMounted(() => {
    const saved = localStorage.getItem('admin_sidebar_collapsed');
    if (saved !== null) collapsed.value = saved === 'true';
});

const toggle = () => {
    collapsed.value = !collapsed.value;
    localStorage.setItem('admin_sidebar_collapsed', collapsed.value);
};

const page = usePage();
const isActive = (href) => {
    if (href === '/paulo') return page.url === '/paulo';
    const onGrades = page.url.includes('tab=grades');
    if (href.includes('tab=grades')) return onGrades && page.url.startsWith('/paulo/sections');
    if (href === '/paulo/sections') return page.url.startsWith(href) && !onGrades;
    return page.url.startsWith(href);
};

const userName = ref(page.props.auth?.user?.name ?? 'Admin');
const userInitials = ref(
    (page.props.auth?.user?.name ?? 'A')
        .split(' ')
        .map((w) => w.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase()
);

const logout = () => {
    router.post('/logout');
};

const closeOnOutsideClick = (e) => {
    if (!e.target.closest('.relative')) profileOpen.value = false;
};
onMounted(() => document.addEventListener('click', closeOnOutsideClick));
onUnmounted(() => document.removeEventListener('click', closeOnOutsideClick));

const navItems = [
    { href: '/paulo', label: 'Dashboard', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>' },
    { href: '/paulo/sections', label: 'Sections', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>' },
    {
        // Goes straight to the Grades tab of the last opened section
        get href() {
            try {
                const id = localStorage.getItem('lastSectionId');
                return id ? `/paulo/sections/${id}?tab=grades` : '/paulo/sections?tab=grades';
            } catch (e) {
                return '/paulo/sections?tab=grades';
            }
        },
        label: 'Grades',
        icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>',
    },
    { href: '/paulo/grade-corrections', label: 'Grade Correction', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>' },
    { href: '/paulo/availability', label: 'Appointments', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4"/><path d="M12 14v4M10 16h4"/></svg>' },
    { href: '/paulo/seating', label: 'Seating Arrangement', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>' },
    { href: '/paulo/faqs', label: 'FAQ', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>' },
    { href: '/paulo/logs', label: 'Logs', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8M8 9h2"/></svg>' },
    { href: '/paulo/archives', label: 'Archive', icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>' },
];
</script>