<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';

const token = ref('');
const fruit = ref('');
const manualLines = ref('');
const message = ref('');
const confirmReset = ref(false);
const state = ref({
    round: 1,
    phase: 'open',
    count: 0,
    isHost: false,
    mine: null,
    results: [],
    history: [],
});
let timer = null;

const isOpen = computed(() => state.value.phase === 'open');
const winners = computed(() => state.value.results.filter((r) => r.count === 1));

async function load() {
    try {
        const { data } = await axios.get('/game/state', { params: { token: token.value } });
        state.value = data;
    } catch (e) {
        message.value = 'Could not load the game.';
    }
}

async function post(url, payload = {}) {
    try {
        await axios.post(url, payload);
        message.value = '';
        await load();
        return true;
    } catch (e) {
        message.value = e.response?.data?.message ?? 'May error. Subukan ulit.';
        return false;
    }
}

async function send() {
    if (!fruit.value.trim()) return;
    if (await post('/game/answer', { fruit: fruit.value, token: token.value })) {
        fruit.value = '';
    }
}

async function addManual() {
    if (!manualLines.value.trim()) return;
    if (await post('/game/host/manual', { lines: manualLines.value })) {
        manualLines.value = '';
    }
}

async function reset() {
    if (!confirmReset.value) {
        confirmReset.value = true;
        setTimeout(() => (confirmReset.value = false), 3000);
        return;
    }
    confirmReset.value = false;
    await post('/game/host/reset');
}

onMounted(() => {
    token.value = localStorage.getItem('fruit_token')
        ?? (crypto.randomUUID?.() ?? Math.random().toString(36).slice(2) + Date.now().toString(36));
    localStorage.setItem('fruit_token', token.value);
    load();
    timer = setInterval(load, 3000);
});

onUnmounted(() => clearInterval(timer));
</script>

<template>
    <Head title="Unique Fruit" />
    <main class="mx-auto min-h-screen max-w-xl space-y-4 bg-slate-50 p-4 text-slate-900">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Unique Fruit</h1>
            <a href="/" class="text-sm text-blue-600 underline">Back to portal</a>
        </div>

        <section class="rounded-lg border bg-white p-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-lg font-bold">Round {{ state.round }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-0.5 text-sm">
                    {{ isOpen ? 'Answers open' : 'Revealed' }}
                </span>
                <span class="rounded-full bg-slate-100 px-3 py-0.5 text-sm">{{ state.count }} answered</span>
            </div>
            <p class="mt-2">
                Think of a fruit that <b>nobody else in the class will think of</b>. If someone picks the same one, you lose.
                Whoever has no match wins.
            </p>
        </section>

        <section class="rounded-lg border bg-white p-4">
            <h2 class="mb-2 font-semibold">Your answer</h2>
            <div class="flex gap-2">
                <input
                    v-model="fruit"
                    :disabled="!isOpen"
                    maxlength="30"
                    placeholder="One fruit only"
                    class="min-w-0 flex-1 rounded border px-3 py-2 disabled:opacity-50"
                    @keydown.enter="send"
                />
                <button
                    :disabled="!isOpen"
                    class="rounded bg-blue-600 px-4 py-2 text-white disabled:opacity-50"
                    @click="send"
                >
                    Submit
                </button>
            </div>
            <p class="mt-2 text-sm text-slate-500">
                <template v-if="state.mine">Submitted: {{ state.mine }}<span v-if="isOpen"> (you can change it)</span></template>
                <template v-else>{{ isOpen ? 'You have not answered yet.' : 'The round is closed.' }}</template>
            </p>
            <p v-if="message" class="mt-1 text-sm text-red-600">{{ message }}</p>
        </section>

        <section v-if="!isOpen" class="rounded-lg border bg-white p-4">
            <h2 class="mb-2 font-semibold">Results for this round</h2>
            <p class="text-lg font-bold">
                {{ winners.length ? winners.length + ' winner(s) (unique)' : 'No winners, everyone has a match' }}
            </p>
            <div class="mt-2 flex flex-wrap gap-2">
                <span
                    v-for="r in state.results"
                    :key="r.fruit"
                    :class="r.count === 1 ? 'bg-green-100 font-bold text-green-700' : 'bg-red-100 text-red-800'"
                    class="rounded-full px-3 py-0.5"
                >
                    {{ r.fruit }}{{ r.count > 1 ? ' ×' + r.count : ' ✔' }}
                </span>
            </div>
        </section>

        <section v-if="state.history.length" class="rounded-lg border bg-white p-4">
            <h2 class="mb-2 font-semibold">Previous rounds</h2>
            <div v-for="h in state.history" :key="h.number" class="mb-2 rounded bg-slate-100 p-2 text-sm">
                <b>Round {{ h.number }}:</b> {{ h.total }} answers · {{ h.unique.length }} unique
                <span v-if="h.unique.length">({{ h.unique.join(', ') }})</span>
                <span v-if="h.top"> · most common: {{ h.top.fruit }} ×{{ h.top.count }}</span>
            </div>
        </section>

        <section v-if="state.isHost" class="rounded-lg border bg-white p-4">
            <h2 class="mb-2 font-semibold">For the teacher</h2>
            <div class="flex flex-wrap gap-2">
                <button
                    :disabled="!isOpen"
                    class="rounded bg-blue-600 px-4 py-2 text-white disabled:opacity-50"
                    @click="post('/game/host/reveal')"
                >
                    Reveal
                </button>
                <button class="rounded border px-4 py-2" @click="post('/game/host/next')">Next round</button>
                <button class="rounded border px-4 py-2" @click="reset">
                    {{ confirmReset ? 'Are you sure? Click again' : 'Reset all' }}
                </button>
            </div>
            <textarea
                v-model="manualLines"
                rows="3"
                placeholder="Extra answers (one per line)"
                class="mt-3 w-full rounded border px-3 py-2"
            />
            <button class="mt-1 rounded border px-4 py-2" @click="addManual">Add to this round</button>
        </section>

        <section class="rounded-lg border bg-white p-4 text-sm">
            <h2 class="mb-2 font-semibold">Levels of thinking</h2>
            <p><b>Level 0:</b> whatever fruit comes to mind (mango, banana).</p>
            <p><b>Level 1:</b> "I want to be unique, so I will pick duhat or santol." But many people will think the same.</p>
            <p><b>Level 2:</b> "Many people will try to be unique, so I will just pick a common one."</p>
        </section>
    </main>
</template>
