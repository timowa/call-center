<script setup>
defineProps({ error: String });
const model = defineModel({ type: String });
</script>
<template>
<div>
    <label for="training-role" class="block mb-1">Для роли</label>
    <select id="training-role" v-model="model" required class="w-full rounded border-gray-300 text-sm">
        <option value="cov_112">ЦОВ 112</option>
        <option value="op_01">01</option>
        <option value="edds">ЕДДС</option>
        <option value="gas">Газ</option>
    </select>
    <p v-if="error" role="alert" class="text-red-700">{{ error }}</p>
</div>
</template>
