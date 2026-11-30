import {computed, watch} from 'vue';

export function useIncidentServices(form, callTypes, canEdit, createMode) {
    const primaryService = computed(() => {
        const type = callTypes().find(type => type.id === form.call_type_id);
        return type?.has_service ? type.service_id : null;
    });
    let initialized = false;
    let previousService = null;
    let selectionChanged = false;
    watch([primaryService, () => form.services.slice(), canEdit], ([service]) => {
        if (!canEdit()) return;
        const changed = initialized && previousService !== service;
        const oldService = previousService;
        previousService = service;
        initialized = true;
        if (changed) {
            selectionChanged = true;
            if (oldService !== null) {
                form.services = form.services.filter(id => id !== oldService);
            }
        }
        // Existing cards keep their saved reports until the user changes type.
        // New cards always retain the primary service, including after a form restore.
        if ((createMode() || selectionChanged) && service !== null && !form.services.includes(service)) {
            form.services.push(service);
        }
    }, {immediate: true, flush: 'sync'});
    return primaryService;
}
