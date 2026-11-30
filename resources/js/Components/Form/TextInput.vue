    <script setup>
import {computed, inject, onMounted, ref, useAttrs} from 'vue';

const model = defineModel({
    type: [String, Number, null],
    required: true,
});
const viewMode = inject('viewMode', ref(false));

const input = ref(null);
const props = defineProps({
    placeholder: String,
    readonly: Boolean,
    digitsOnly: Boolean,
});
const onInput = (event) => {
    const target = event.target;
    const value = props.digitsOnly ? target.value.replace(/[^0-9]/g, '') : target.value;
    if (target.value !== value) {
        const cursor = target.selectionStart;
        const position = cursor === null ? value.length : target.value.slice(0, cursor).replace(/[^0-9]/g, '').length;
        target.value = value;
        target.setSelectionRange(position, position);
    }
    model.value = value;
};
const hasNotPermissionToEdit = inject('hasNotPermissionToEdit', false)
onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});
const classes = computed(() => ({
    'bg-gray-200 cursor-not-allowed opacity-70': props.readonly
}));

const disabled = computed(() => {
    if (props.readonly === true) {
        return true;
    }
    if (viewMode !== undefined && viewMode.value === true) {
        return true;
    }

    return false;
})
defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="px-2 py-1 text-sm rounded-md border-gray-300 bg-grey-150 shadow-sm focus:outline-none focus:shadow-none focus:ring-0 focus-visible:ring-0 focus:inset-shadow-none focus:inset-ring-0 focus:border-gray-300 focus:border-b-4 disabled:bg-grey-220 disabled:cursor-not-allowed"
        :class="classes"
        :value="model"
        :inputmode="digitsOnly ? 'numeric' : undefined"
        :pattern="digitsOnly ? '[0-9]*' : undefined"
        @input="onInput"
        :placeholder="placeholder"
        :disabled="disabled"
        ref="input"
    />
</template>
