<script setup>
import {computed} from 'vue';
import {usePage} from '@inertiajs/vue3';
const props = defineProps(['incident']);
const page = usePage();
const createdAt = computed(() => {
    const local = props.incident.created_at_dt;
    if (local?.date && local?.time) return `${local.date} ${local.time}`;
    const value = props.incident.created_at;
    if (!value) return 'После сохранения';
    // Values without an offset already represent the application's local time.
    if (!/(Z|[+-]\d{2}:?\d{2})$/.test(value)) return value.replace('T', ' ').slice(0, 19);
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
        timeZone: page.props.timezone, year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    }).formatToParts(new Date(value)).map(part => [part.type, part.value]));
    return `${parts.year}-${parts.month}-${parts.day} ${parts.hour}:${parts.minute}:${parts.second}`;
});
</script>
<template>
    <section class="text-sm">
        <h3 class="font-semibold mb-4">История изменений</h3>
        <p class="text-xs text-gray-500 mb-5">Демонстрационная история</p>
        <ol class="border-l-2 border-blue-300 pl-5 space-y-6">
            <li><div class="flex justify-between gap-3 text-gray-500"><span>{{ incident.user?.name || 'Оператор 112' }}</span><time>{{ createdAt }}</time></div><p>Создание карточки</p></li>
            <li class="text-gray-500"><p>Статус · Подключение службы</p><p class="text-xs mt-1">Пример записи об изменении карточки</p></li>
        </ol>
    </section>
</template>
