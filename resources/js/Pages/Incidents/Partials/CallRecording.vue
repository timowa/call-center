<script setup>
import {computed, onMounted, ref} from 'vue';
import {usePage} from '@inertiajs/vue3';
const props = defineProps(['incident', 'session', 'autoplay']);
const page = usePage();
const player = ref();
const created = props.incident.created_at || props.session?.created_at || new Date().toLocaleString('ru-RU');
const recipient = computed(() => props.incident.user?.uid ?? page.props.auth.user.uid);
// Manual calls use the bundled training recording, never a real call recording.
const source = computed(() => props.session?.kind === 'call' ? props.session.content : '/training/demo-1.wav');
onMounted(() => { if (props.autoplay) player.value?.play().catch(() => {}); });
</script>
<template>
    <section class="text-sm">
        <h3 class="font-semibold mb-5">Записи звонков и СМС</h3>
        <div class="rounded-lg bg-gray-100 overflow-hidden">
            <div class="p-4 space-y-5">
                <div class="flex justify-between gap-2 text-gray-500"><span>ВЫЗОВ</span><span>{{ created }}</span></div>
                <div class="grid grid-cols-[1fr_auto_1fr] gap-4 items-center">
                    <div><div class="text-gray-500">От кого</div>{{ incident.incoming_number }}</div>
                    <span class="text-gray-500">→</span>
                    <div><div class="text-gray-500">Кому</div>{{ recipient }}</div>
                </div>
                <p v-if="!session" class="text-xs text-gray-500">Учебная запись</p>
            </div>
            <audio ref="player" :src="source" controls preload="metadata" class="w-full border-t" />
        </div>
    </section>
</template>
