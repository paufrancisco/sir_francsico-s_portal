<!-- resources/js/Pages/Admin/Dashboard.vue -->
<template>
    <AdminLayout>
        <main class="max-w-5xl mx-auto px-6 lg:px-10 py-8 space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <div class="text-lg font-semibold text-slate-800">Overview</div>
                    <div class="text-xs text-slate-400 mt-0.5">Summary of your sections</div>
                </div>
                <button
                    @click="openAddModal"
                    class="bg-[var(--navy)] text-white text-sm font-medium px-4 py-2 rounded-lg hover:opacity-90 transition"
                >
                    + Add Announcement
                </button>
            </div>

            <div v-if="$page.props.flash?.success" class="bg-[var(--teal-bg)] text-[var(--teal)] text-sm rounded-lg px-4 py-2">
                {{ $page.props.flash.success }}
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                    <div class="text-xs text-slate-400">Total sections</div>
                    <div class="text-2xl font-semibold text-[var(--navy)] mt-1">{{ sections.length }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                    <div class="text-xs text-slate-400">Total students</div>
                    <div class="text-2xl font-semibold text-[var(--navy)] mt-1">{{ totalStudents }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                    <div class="text-xs text-slate-400">Grades computed</div>
                    <div class="text-2xl font-semibold text-[var(--navy)] mt-1">{{ computedCount }} / {{ sections.length }}</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="text-sm font-semibold text-slate-700 mb-3">Grading progress per period</div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div v-for="p in periodProgress" :key="p.key" class="border border-slate-200 rounded-lg p-3">
                        <div class="text-xs text-slate-400">{{ p.label }}</div>
                        <div class="text-xl font-semibold text-[var(--navy)] mt-1">{{ p.done }} / {{ p.total }}</div>
                        <div class="h-1.5 rounded-full bg-slate-500/15 mt-2 overflow-hidden">
                            <div class="h-full rounded-full bg-[var(--navy)]" :style="{ width: (p.total ? Math.round((p.done / p.total) * 100) : 0) + '%' }"></div>
                        </div>
                        <div class="text-[11px] text-slate-400 mt-1">sections with grades</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                    <div class="text-sm font-semibold text-slate-700 mb-3">Recent activity</div>
                    <div class="flex flex-wrap gap-1.5 mb-3">
                        <button
                            v-for="t in confirmationTabs"
                            :key="t.key"
                            type="button"
                            @click="activityTab = t.key"
                            class="text-xs font-medium px-3 py-1 rounded-full border transition"
                            :class="activityTab === t.key ? 'bg-[var(--navy)] text-white border-[var(--navy)]' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'"
                        >
                            {{ t.label }}
                        </button>
                    </div>
                    <p v-if="shownActivity.length === 0" class="text-xs text-slate-400">No activity yet.</p>
                    <div v-for="a in shownActivity" :key="a.id" class="py-2 border-b border-slate-500/20 last:border-0">
                        <div class="text-sm text-slate-800">{{ a.name }}</div>
                        <div class="text-xs text-slate-500">{{ a.summary }}</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">{{ a.section || 'No section' }} · {{ formatDate(a.created_at) }}</div>
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                    <div class="text-sm font-semibold text-slate-700 mb-3">Recent logins</div>
                    <p v-if="recentLogins.length === 0" class="text-xs text-slate-400">No logins yet.</p>
                    <div v-for="l in recentLogins" :key="l.id" class="flex items-start justify-between gap-3 py-2 border-b border-slate-500/20 last:border-0">
                        <div class="min-w-0">
                            <div class="text-sm text-slate-800 truncate">{{ l.name }}</div>
                            <div class="text-[11px] text-slate-400">{{ l.section || 'No section' }} · {{ l.source }} · {{ formatDate(l.created_at) }}</div>
                        </div>
                        <span
                            class="text-[11px] font-medium px-2 py-0.5 rounded-full shrink-0"
                            :class="l.success ? 'bg-[var(--teal-bg)] text-[var(--teal)]' : 'bg-red-50 text-red-600'"
                        >
                            {{ l.success ? 'Success' : 'Failed' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="text-sm font-semibold text-slate-700 mb-3">Grade confirmations per section</div>
                <div class="flex flex-wrap gap-1.5 mb-3">
                    <button
                        v-for="t in confirmationTabs"
                        :key="t.key"
                        type="button"
                        @click="activeTab = t.key"
                        class="text-xs font-medium px-3 py-1 rounded-full border transition"
                        :class="activeTab === t.key ? 'bg-[var(--navy)] text-white border-[var(--navy)]' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'"
                    >
                        {{ t.label }}
                    </button>
                </div>
                <p v-if="confirmations.length === 0" class="text-xs text-slate-400">No sections yet.</p>
                <div v-for="c in shownConfirmations" :key="c.id" class="py-2 border-b border-slate-500/20 last:border-0">
                    <div class="flex items-center justify-between gap-3">
                        <div class="text-sm text-slate-800">{{ c.name }}</div>
                        <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-semibold">
                            <span v-if="activeTab !== 'final'" title="Confirmed" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[var(--teal-bg)] text-[var(--teal)]">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                {{ c.confirmed }}
                            </span>
                            <span v-if="activeTab !== 'final'" title="Pending" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-500">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                {{ c.pending }}
                            </span>
                            <span v-if="activeTab !== 'final'" title="Rejected" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-red-500/15 text-red-500">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                {{ c.rejected }}
                            </span>
                            <button
                                type="button"
                                title="Failed students"
                                @click="toggleFail(c.id)"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-600 hover:bg-rose-500/25 transition"
                                :class="openFail[c.id] ? 'ring-1 ring-rose-400' : ''"
                            >
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg>
                                {{ failTotal(c.id) }}
                            </button>
                            <span class="text-slate-500 font-medium">/ {{ c.total }}</span>
                        </div>
                    </div>
                    <div class="h-1.5 rounded-full bg-slate-500/15 mt-1.5 overflow-hidden">
                        <div class="h-full rounded-full bg-[var(--teal)]" :style="{ width: (c.total ? Math.round((c.confirmed / c.total) * 100) : 0) + '%' }"></div>
                    </div>
                    <div v-if="openFail[c.id]" class="mt-2">
                        <div class="flex flex-wrap gap-1.5 mb-2">
                            <button
                                v-for="t in failTabs"
                                :key="t.key"
                                type="button"
                                @click="failTab[c.id] = t.key"
                                class="text-[11px] font-medium px-2.5 py-0.5 rounded-full border transition"
                                :class="currentFailTab(c.id) === t.key ? 'bg-red-500 text-white border-red-500' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'"
                            >
                                {{ t.label }} ({{ failures[c.id]?.[t.key]?.length ?? 0 }})
                            </button>
                        </div>
                        <button
                            v-if="failList(c.id).length > 0"
                            type="button"
                            @click="copyFailList(c)"
                            class="mb-2 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition"
                        >
                            {{ copiedId === c.id ? 'Copied!' : 'Copy list for Excel' }}
                        </button>
                        <p v-if="failList(c.id).length === 0" class="text-xs text-slate-400">No failed students.</p>
                        <div v-for="f in failList(c.id)" :key="f.name" class="flex items-center justify-between text-xs py-1 border-b border-slate-500/10 last:border-0">
                            <span class="text-slate-700">{{ f.name }}</span>
                            <span class="font-semibold text-red-500">{{ f.grade }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="text-sm font-semibold text-slate-700 px-5 pt-5 mb-3">Recent announcements</div>
                <p v-if="announcements.length === 0" class="text-xs text-slate-400 px-5 pb-5">No announcements yet.</p>
                <table v-else class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs text-slate-500">
                            <th class="px-5 py-2">Target</th>
                            <th class="px-5 py-2">Title</th>
                            <th class="px-5 py-2">Body</th>
                            <th class="px-5 py-2">Date</th>
                            <th class="px-5 py-2 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in announcements" :key="a.id" class="border-t border-slate-100 align-top">
                            <td class="px-5 py-3">
                                <span class="inline-block text-[11px] font-medium px-2 py-0.5 rounded-full bg-[var(--chip-bg)] text-[var(--navy)] whitespace-nowrap">
                                    {{ a.target }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-800 font-medium">{{ a.title }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ a.body }}</td>
                            <td class="px-5 py-3 text-slate-400 text-xs whitespace-nowrap">{{ formatDate(a.created_at) }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        @click="openEditModal(a)"
                                        title="Edit"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </button>
                                    <button
                                        @click="destroy(a)"
                                        title="Delete"
                                        class="p-1.5 rounded-lg text-red-500 hover:text-red-700 hover:bg-red-50 transition"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"/>
                                            <path d="M10 11v6M14 11v6"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>

        <!-- Add/Edit Announcement Modal -->
        <div v-if="showModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 px-4" @click.self="closeModal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-sm font-semibold text-slate-800">
                        {{ editingId ? 'Edit Announcement' : 'Add Announcement' }}
                    </div>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-3">
                    <div>
                        <input v-model="form.title" type="text" placeholder="Title" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2" />
                        <p v-if="form.errors.title" class="text-xs text-red-500 mt-1">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <textarea v-model="form.body" placeholder="Announcement details" rows="3" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2"></textarea>
                        <p v-if="form.errors.body" class="text-xs text-red-500 mt-1">{{ form.errors.body }}</p>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="radio" :value="true" v-model="form.is_global" />
                            All sections
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="radio" :value="false" v-model="form.is_global" />
                            Specific section
                        </label>

                        <div v-if="!form.is_global" class="pl-6 space-y-1 max-h-32 overflow-y-auto">
                            <label v-for="s in allSections" :key="s.id" class="flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" :value="s.id" v-model="form.section_ids" />
                                {{ s.subject ? `${s.subject} - ${s.name}` : s.name }}
                            </label>
                        </div>
                        <p v-if="form.errors.section_ids" class="text-xs text-red-500">{{ form.errors.section_ids }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeModal" class="text-sm text-slate-500 px-4 py-2">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="bg-[var(--navy)] text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50">
                            {{ editingId ? 'Save changes' : 'Post' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    sections: { type: Array, default: () => [] },
    announcements: { type: Array, default: () => [] },
    allSections: { type: Array, default: () => [] },
    periodProgress: { type: Array, default: () => [] },
    recentLogins: { type: Array, default: () => [] },
    recentActivity: { type: Array, default: () => [] },
    confirmations: { type: Array, default: () => [] },
    failures: { type: Object, default: () => ({}) },
});

const totalStudents = computed(() =>
    props.sections.reduce((sum, s) => sum + (s.students_count ?? 0), 0)
);

const computedCount = computed(() =>
    props.sections.filter((s) => s.grades_computed).length
);

const confirmationTabs = [
    { key: 'all', label: 'All' },
    { key: 'prelim', label: 'Prelim' },
    { key: 'midterm', label: 'Midterm' },
    { key: 'prefinal', label: 'Prefinals' },
    { key: 'finals', label: 'Finals' },
    { key: 'final', label: 'Final Grade' },
];

const activeTab = ref('all');

const shownConfirmations = computed(() => {
    if (activeTab.value === 'all') return props.confirmations;

    return props.confirmations.map((c) => ({
        ...c,
        ...(c.periods?.[activeTab.value] ?? { confirmed: 0, pending: 0, rejected: 0 }),
    }));
});

const failTabs = [
    { key: 'prelim', label: 'Prelim' },
    { key: 'midterm', label: 'Midterm' },
    { key: 'prefinal', label: 'Prefinals' },
    { key: 'finals', label: 'Finals' },
    { key: 'final', label: 'Final' },
];

const openFail = ref({});
const failTab = ref({});

const toggleFail = (id) => {
    openFail.value = { ...openFail.value, [id]: !openFail.value[id] };
};

const currentFailTab = (id) => failTab.value[id] ?? 'prelim';

const failList = (id) => props.failures?.[id]?.[currentFailTab(id)] ?? [];

const copiedId = ref(null);

const copyFailList = async (c) => {
    const subject = props.allSections.find((x) => x.id === c.id)?.subject ?? '';
    const section = c.name.startsWith('BS') ? c.name : `BS${c.name}`;
    const rows = failList(c.id).map((f) =>
        ['FRANCISCO, PAULO FAUSTINIEL ANGELO L.', subject, section, f.name.toUpperCase(), f.grade, 'Missing activities'].join('\t')
    );

    await navigator.clipboard.writeText(rows.join('\n'));
    copiedId.value = c.id;
    setTimeout(() => { copiedId.value = null; }, 1500);
};

const failTotal = (id) => {
    if (activeTab.value !== 'all') {
        return props.failures?.[id]?.[activeTab.value]?.length ?? 0;
    }

    const names = new Set();
    Object.values(props.failures?.[id] ?? {}).forEach((list) => list.forEach((f) => names.add(f.name)));

    return names.size;
};

const activityTab = ref('all');

const shownActivity = computed(() => {
    if (activityTab.value === 'all') return props.recentActivity.slice(0, 5);

    return props.recentActivity
        .filter((a) => a.period === activityTab.value)
        .slice(0, 5);
});

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
};

const showModal = ref(false);
const editingId = ref(null);
const form = useForm({ title: '', body: '', is_global: true, section_ids: [] });

const openAddModal = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (a) => {
    editingId.value = a.id;
    form.title = a.title;
    form.body = a.body;
    form.is_global = a.is_global;
    form.section_ids = a.section_ids;
    form.clearErrors();
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (editingId.value) {
        form.put(`/paulo/announcements/${editingId.value}`, { onSuccess: () => closeModal() });
    } else {
        form.post('/paulo/announcements', { onSuccess: () => closeModal() });
    }
};

const destroy = (a) => {
    if (!confirm(`Are you sure you want to delete the announcement "${a.title}"?`)) return;
    router.delete(`/paulo/announcements/${a.id}`);
};
</script>