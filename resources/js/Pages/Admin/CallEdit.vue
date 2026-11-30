<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import TrainingRoleField from '@/Components/TrainingRoleField.vue';
import AdminSmsLayout from '@/Layouts/AdminSmsLayout.vue';
const props = defineProps({ adminLogin: String, scenario: Object });
const form = useForm({ name: props.scenario?.name ?? '', target_role: props.scenario?.target_role ?? 'cov_112', file: null, _method: props.scenario ? 'put' : 'post' });
const deletion = useForm({});
function selectFile(event) {
    form.file = event.target.files[0] ?? null;
    form.clearErrors('file');
    if (form.file?.size > 15 * 1024 * 1024) form.setError('file', 'Размер файла не должен превышать 15 МБ.');
}
function save() {
    if (form.file?.size > 15 * 1024 * 1024) return;
    form.post(route(props.scenario ? 'admin.calls.update' : 'admin.calls.store', props.scenario?.id), {forceFormData: true});
}
</script>
<template>
<Head title="Звонки — администрирование" />
<AdminSmsLayout :admin-login="adminLogin" section="calls">
<Link :href="route('admin.calls.index')" class="text-primary underline">К списку заготовок</Link>
<h2 class="text-xl font-semibold my-4">{{ scenario ? `Учебный звонок №${scenario.id}` : 'Новая заготовка звонка' }}</h2>
<form @submit.prevent="save" class="bg-white border border-gray-300 p-4 max-w-4xl space-y-4">
<div><label for="call-name" class="block mb-1">Тема обращения</label><input id="call-name" v-model="form.name" required maxlength="255" class="w-full rounded border-gray-300 text-sm" /><p v-if="form.errors.name" class="text-red-700">{{ form.errors.name }}</p></div>
<TrainingRoleField v-model="form.target_role" :error="form.errors.target_role" />
<div><label for="call-file" class="block mb-1">Файл</label><input id="call-file" type="file" accept="audio/*,.m4a,.ogg,.webm" :required="!scenario" @change="selectFile" /><p class="text-gray-500">Аудиозапись до 15 МБ. При редактировании можно оставить текущий файл.</p><p v-if="form.errors.file" class="text-red-700">{{ form.errors.file }}</p></div>
<audio v-if="scenario" :src="scenario.content" controls preload="metadata" />
<div class="flex gap-3"><button :disabled="form.processing || deletion.processing" class="bg-primary text-white rounded px-4 py-2">Сохранить</button><button v-if="scenario" type="button" :disabled="form.processing || deletion.processing" @click="deletion.delete(route('admin.calls.destroy',scenario.id))" class="text-red-700 px-4 py-2">Удалить заготовку</button></div>
</form>
</AdminSmsLayout>
</template>
