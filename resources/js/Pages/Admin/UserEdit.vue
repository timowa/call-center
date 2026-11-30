<script setup>
import {Head, Link, useForm} from '@inertiajs/vue3';
import AdminSmsLayout from '@/Layouts/AdminSmsLayout.vue';
const props = defineProps({adminLogin: String, managedUser: Object, roles: Array, areas: Array});
const form = useForm({role: props.managedUser?.role ?? '', name: props.managedUser?.name ?? '', uid: props.managedUser?.uid ?? '', password: '', area_id: props.managedUser?.area_id ?? null});
const deletion = useForm({});
function selectRole() {
    form.name = props.roles.find(role => role.value === form.role)?.default_name ?? '';
}
function generatePassword() {
    let password = '';
    const bytes = new Uint8Array(16);
    while (password.length < 8) {
        crypto.getRandomValues(bytes);
        for (const byte of bytes) {
            if (byte < 250 && password.length < 8) password += String(byte % 10);
        }
    }
    form.password = password;
}
function save() {
    const options = {onSuccess: () => form.reset('password')};
    if (props.managedUser) form.put(route('admin.users.update', props.managedUser.id), options);
    else form.post(route('admin.users.store'), options);
}
function remove() {
    if (window.confirm(`Удалить пользователя «${props.managedUser.name}»?`)) {
        deletion.delete(route('admin.users.destroy', props.managedUser.id));
    }
}
</script>
<template>
    <Head :title="`${managedUser ? 'Редактирование пользователя' : 'Новый пользователь'} — администрирование`" />
    <AdminSmsLayout :admin-login="adminLogin" section="users">
        <Link :href="route('admin.users.index')" class="text-primary underline">К списку пользователей</Link>
        <h2 class="text-xl font-semibold my-4">{{ managedUser ? 'Редактирование пользователя' : 'Новый пользователь' }}</h2>
        <form @submit.prevent="save" class="bg-white border border-gray-300 p-4 max-w-xl space-y-4">
            <fieldset :disabled="form.processing || deletion.processing" class="space-y-4">
                <div>
                    <label for="user-role" class="block mb-1">Роль</label>
                    <select id="user-role" v-model="form.role" @change="selectRole" required class="w-full rounded border-gray-300 text-sm">
                        <option disabled value="">Выберите роль</option><option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </select>
                    <p v-if="form.errors.role" class="text-red-700">{{ form.errors.role }}</p>
                </div>
                <div>
                    <label for="user-area" class="block mb-1">Район</label>
                    <select id="user-area" v-model="form.area_id" :required="form.role !== 'cov_112'" :aria-invalid="!!form.errors.area_id || undefined" class="w-full rounded border-gray-300 text-sm">
                        <option :value="null">Не выбран</option>
                        <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.name }}</option>
                    </select>
                    <p v-if="form.role === 'cov_112'" class="text-gray-500 text-xs mt-1">Для ЦОВ район необязателен.</p>
                    <p v-if="form.errors.area_id" class="text-red-700">{{ form.errors.area_id }}</p>
                </div>
                <div>
                    <label for="user-name" class="block mb-1">Имя пользователя</label>
                    <input id="user-name" v-model="form.name" type="text" required maxlength="255" class="w-full rounded border-gray-300 text-sm" />
                    <p v-if="form.errors.name" class="text-red-700">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label for="user-login" class="block mb-1">Логин</label>
                    <input id="user-login" v-model="form.uid" type="text" required maxlength="255" autocomplete="off" class="w-full rounded border-gray-300 text-sm" />
                    <p v-if="form.errors.uid" class="text-red-700">{{ form.errors.uid }}</p>
                </div>
                <div>
                    <label for="user-password" class="block mb-1">Пароль</label>
                    <div class="flex">
                        <input id="user-password" v-model="form.password" type="text" :required="!managedUser" maxlength="255" autocomplete="new-password" class="flex-1 min-w-0 rounded-l border-gray-300 text-sm" />
                        <button type="button" @click="generatePassword" title="Сгенерировать пароль" aria-label="Сгенерировать пароль" class="border border-l-0 border-gray-300 rounded-r px-3 bg-gray-100 hover:bg-gray-200">
                            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5"><circle cx="8" cy="8" r="5"/><path d="m11.5 11.5 9 9M17 17l3-3m-6 0 3-3"/></svg>
                        </button>
                    </div>
                    <p v-if="managedUser" class="text-gray-500 text-xs mt-1">Оставьте пустым, чтобы сохранить текущий пароль.</p>
                    <p v-if="form.errors.password" class="text-red-700">{{ form.errors.password }}</p>
                </div>
                <p v-if="deletion.errors.delete" class="text-red-700" role="alert">{{ deletion.errors.delete }}</p>
                <div class="flex gap-3">
                    <button class="bg-primary text-white rounded px-4 py-2">Сохранить</button>
                    <button v-if="managedUser" type="button" @click="remove" class="text-red-700 px-4 py-2">Удалить пользователя</button>
                </div>
            </fieldset>
        </form>
    </AdminSmsLayout>
</template>
