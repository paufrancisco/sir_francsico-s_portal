<template>
    <AdminLayout>
        <main class="max-w-3xl mx-auto px-6 lg:px-10 py-8 space-y-6">

            <div v-if="$page.props.flash?.success" class="bg-[#EAF3DE] text-[#3B6D11] text-sm rounded-lg px-4 py-2">
                {{ $page.props.flash.success }}
            </div>

            <div class="text-lg font-semibold text-slate-800">Archive</div>

            <p v-if="archives.length === 0" class="text-sm text-slate-400">
                No archived sections yet. Archive sections from the Sections page.
            </p>

            <div
                v-for="archive in archives"
                :key="archive.id"
                class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm"
            >
                <div class="flex items-center justify-between mb-3">
                    <div class="text-sm font-semibold text-slate-700">{{ archive.title }}</div>
                    <div class="text-xs text-slate-400">{{ archive.sections.length }} section(s)</div>
                </div>

                <table class="w-full text-sm">
                    <tbody>
                        <tr
                            v-for="section in archive.sections"
                            :key="section.id"
                            class="border-t border-slate-100 hover:bg-slate-50 transition"
                        >
                            <td class="py-2.5 pr-4">
                                <Link :href="`/paulo/sections/${section.id}`" class="font-medium text-slate-800 hover:underline">
                                    {{ section.name }}
                                </Link>
                            </td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ section.subject }}</td>
                            <td class="py-2.5 pr-4 text-slate-500">{{ section.students_count }} students</td>
                            <td class="py-2.5 text-right">
                                <button
                                    @click="restore(section)"
                                    class="text-xs font-medium text-[#003399] hover:underline"
                                >
                                    Restore
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>
    </AdminLayout>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    archives: { type: Array, default: () => [] },
});

const restore = (section) => {
    if (!confirm(`Restore ${section.name}?`)) return;
    router.post(`/paulo/sections/${section.id}/restore`, {}, { preserveScroll: true });
};
</script>
