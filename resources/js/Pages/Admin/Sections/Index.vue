<template>
    <AdminLayout>
        <main class="max-w-3xl mx-auto px-6 lg:px-10 py-8 space-y-6">

            <div v-if="$page.props.flash?.success" class="bg-[#EAF3DE] text-[#3B6D11] text-sm rounded-lg px-4 py-2">
                {{ $page.props.flash.success }}
            </div>

            <div class="flex items-center justify-between">
                <div class="text-lg font-semibold text-slate-800">Sections</div>
                <div class="flex items-center gap-2">
                    <a :href="route('admin.credentials.show')" target="_blank" class="text-sm font-medium px-4 py-2 rounded-lg border border-[#003399] text-[#003399]">Export Passwords</a>
                    <button
                        @click="openArchiveModal"
                        class="border border-slate-200 text-slate-600 text-sm font-medium px-4 py-2 rounded-lg hover:bg-slate-50 transition"
                    >
                        Archive sections
                    </button>
                    <button
                    @click="openAddModal"
                    class="bg-[#003399] text-white text-sm font-medium px-4 py-2 rounded-lg hover:opacity-90 transition"
                >
                    + Add section
                </button>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm overflow-x-auto">
                <div class="text-sm font-semibold text-slate-700 mb-3">All sections</div>
                <p v-if="sections.length === 0" class="text-xs text-slate-400">No sections yet. Add one using the button above.</p>

                <table v-else class="w-full text-sm">
    <thead>
        <tr class="text-left text-xs text-slate-400 border-b border-slate-100">
            <th class="py-2 pr-4 font-medium">Section</th>
            <th class="py-2 pr-4 font-medium">Subject</th>
            <th class="py-2 pr-4 font-medium">Schedule</th>
            <th class="py-2 pr-4 font-medium">Students</th>
            <th class="py-2 font-medium w-6"></th>
        </tr>
    </thead>
    <tbody>
        <tr
            v-for="item in sections"
            :key="item.id"
            @click="router.visit(`/paulo/sections/${item.id}`)"
            class="border-b border-slate-50 last:border-0 hover:bg-slate-50 cursor-pointer transition"
        >
            <td class="py-2.5 pr-4 font-medium text-slate-800">{{ item.name }}</td>
            <td class="py-2.5 pr-4 text-slate-500">{{ item.subject || '—' }}</td>
            <td class="py-2.5 pr-4 text-slate-500">{{ item.schedule || '—' }}</td>
            <td class="py-2.5 pr-4 text-slate-500">{{ item.students_count }}</td>
            <td class="py-2.5 text-right">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-slate-300 inline-block">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </td>
        </tr>
    </tbody>
                </table>
            </div>
        </main>

        <!-- Modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 px-4"
            @click.self="closeModal"
        >
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-sm font-semibold text-slate-800">
                        {{ editingId ? 'Edit section' : 'Add new section' }}
                    </div>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-3">
                    <div>
                        <input v-model="form.name" type="text" placeholder="Section name (e.g. Section 1)" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2" />
                        <p v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <input v-model="form.subject" type="text" placeholder="Subject (e.g. Databases)" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2" />
                    </div>
                    <div>
                        <input v-model="form.schedule" type="text" placeholder="Schedule (optional)" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeModal" class="text-sm text-slate-500 px-4 py-2">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="bg-[#003399] text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50">
                            {{ editingId ? 'Save changes' : 'Add section' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="showArchive"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 px-4"
            @click.self="closeArchiveModal"
        >
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-sm font-semibold text-slate-800">Archive sections</div>
                    <button @click="closeArchiveModal" class="text-slate-400 hover:text-slate-600">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitArchive" class="space-y-3">
                    <div>
                        <input v-model="archiveForm.title" type="text" placeholder="Archive title (e.g. 1st Sem 2026-2027)" class="w-full text-sm border border-slate-200 rounded-lg px-3 py-2" />
                        <p v-if="archiveForm.errors.title" class="text-xs text-red-500 mt-1">{{ archiveForm.errors.title }}</p>
                    </div>

                    <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                        <label
                            v-for="item in sections"
                            :key="item.id"
                            class="flex items-center gap-3 px-3 py-2 text-sm text-slate-700 cursor-pointer hover:bg-slate-50"
                        >
                            <input type="checkbox" :value="item.id" v-model="archiveForm.section_ids" />
                            <span class="font-medium">{{ item.name }}</span>
                            <span class="text-slate-400">{{ item.subject }}</span>
                        </label>
                    </div>
                    <p v-if="archiveForm.errors.section_ids" class="text-xs text-red-500">{{ archiveForm.errors.section_ids }}</p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="closeArchiveModal" class="text-sm text-slate-500 px-4 py-2">Cancel</button>
                        <button type="submit" :disabled="archiveForm.processing" class="bg-[#003399] text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50">
                            Archive
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ sections: Array });

const showArchive = ref(false);
const archiveForm = useForm({ title: '', section_ids: [] });

const openArchiveModal = () => {
    archiveForm.reset();
    archiveForm.clearErrors();
    showArchive.value = true;
};

const closeArchiveModal = () => {
    showArchive.value = false;
    archiveForm.reset();
    archiveForm.clearErrors();
};

const submitArchive = () => {
    archiveForm.post('/paulo/archives', { onSuccess: () => closeArchiveModal() });
};

const showModal = ref(false);
const editingId = ref(null);
const form = useForm({ name: '', subject: '', schedule: '' });

const openAddModal = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (section) => {
    editingId.value = section.id;
    form.name = section.name;
    form.subject = section.subject;
    form.schedule = section.schedule;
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
        form.put(`/paulo/sections/${editingId.value}`, { onSuccess: () => closeModal() });
    } else {
        form.post('/paulo/sections', { onSuccess: () => closeModal() });
    }
};

const destroy = (section) => {
    if (!confirm(`Are you sure you want to delete "${section.name}"?`)) return;
    router.delete(`/paulo/sections/${section.id}`);
};
</script>