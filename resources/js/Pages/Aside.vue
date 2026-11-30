<script setup>
import {inject, ref, computed} from "vue";
import {usePage} from "@inertiajs/vue3";
import TextInput from "@/Components/Form/TextInput.vue";

defineProps({hideHangup: Boolean});
const emit = defineEmits(['hangup']);
const page = usePage();
const phone = ref('');
const training = inject('trainingCall', ref(null));
const ringing = inject('ringingCall', null);
const accepted = inject('acceptedCall', ref(false));
const activeCall = computed(() => ringing?.value || accepted.value);
const buttons = [
    {file: 'b1', title: 'Справка'}, {file: 'b2', title: 'Добавить участника'},
    {file: 'b3', title: 'Перевод'}, {file: 'b4', title: 'Подтвердить'},
    {file: 'b5', title: 'Отбить'}, {file: 'b6', title: 'Микрофон'}, {file: 'b7', title: 'Клавиатура'},
];

const {getActiveMode} = inject('workMode');
</script>

<template>
<aside class="w-1/10 bg-white pb-20 flex flex-col">
<div class="bg-primary rounded-t-lg py-2 px-6">
    <span class="text-md text-white">Управление активностями</span>
</div>
    <div class="text-xl text-center py-4">
        <span>{{ getActiveMode().activityTitle }}</span>
    </div>
    <div class="px-2">
        <TextInput :placeholder="'Введите номер'" class="w-full" v-model="phone"></TextInput>
    </div>
    <div class="mt-auto px-2 pt-6 max-w-[240px] mx-auto">
        <div v-if="activeCall && !hideHangup" class="grid grid-cols-8 justify-items-center gap-2">
            <button v-for="(item, index) in buttons" :key="item.file" type="button"
                    :title="item.title" :aria-label="item.title"
                    class="col-span-2 w-12 h-12" :class="index === 4 ? 'col-start-2' : ''"
                    @click="item.file === 'b5' && emit('hangup')">
                <img :src="`/images/call/${item.file}.svg`" alt="" class="w-full h-full" />
            </button>
        </div>
        <button v-else type="button" title="Учебная имитация вызова" aria-label="Вызов" class="w-14 h-14">
            <img src="/images/call/call.svg" alt="" class="w-full h-full" />
        </button>
    </div>
</aside>
</template>

<style scoped>

</style>
