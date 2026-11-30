<script setup>
import {Head, Link} from '@inertiajs/vue3';
import AdminSmsLayout from '@/Layouts/AdminSmsLayout.vue';
defineProps({adminLogin: String, users: Array});
</script>
<template>
    <Head title="Пользователи — администрирование" />
    <AdminSmsLayout :admin-login="adminLogin" section="users">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold">Пользователи</h2>
            <Link :href="route('admin.users.create')" class="bg-primary text-white px-4 py-2 rounded">Добавить пользователя</Link>
        </div>
        <table class="w-full bg-white border border-gray-300 text-left">
            <thead><tr class="border-b"><th class="p-3">Роль</th><th class="p-3">Имя пользователя</th><th class="p-3">Логин</th><th class="p-3"></th></tr></thead>
            <tbody>
                <tr v-for="user in users" :key="user.id" class="border-b hover:bg-gray-50">
                    <td class="p-3">{{ user.roles.join(', ') }}</td><td class="p-3">{{ user.name }}</td><td class="p-3">{{ user.uid }}</td>
                    <td class="p-3"><Link :href="route('admin.users.edit', user.id)" class="text-primary underline">Редактировать</Link></td>
                </tr>
                <tr v-if="!users.length"><td colspan="4" class="p-3 text-gray-500">Пользователей пока нет.</td></tr>
            </tbody>
        </table>
    </AdminSmsLayout>
</template>
