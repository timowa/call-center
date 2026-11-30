<script setup>

import FormField from "@/Components/Form/FormField.vue";
import FormGroup from "@/Components/Form/FormGroup.vue";
import InputLabel from "@/Components/Form/InputLabel.vue";
import TextInput from "@/Components/Form/TextInput.vue";
import {computed, inject, provide, ref, watch} from "vue";
import Block from "@/Components/Block.vue";
import {addressSearch} from "@/Composables/addressSearch.js";
import {fetchCoordinates} from "@/Composables/getCoordinates.js";
import {userHasPermissionTo} from "@/Utils/permissions.js";
import {usePage} from "@inertiajs/vue3";
import {FireReportDirectories} from "@/Utils/FireReportDirectories.js";
const props = defineProps(['form', 'createMode']);
const page = usePage();
const viewMode = inject('ukioView', inject('viewMode', ref(false)));
provide('viewMode', viewMode);
const protectedFields = computed(() => viewMode.value || !userHasPermissionTo(props.createMode ? 'ukio.create' : 'ukio.edit'));
const descriptionReadonly = computed(() => viewMode.value || (!props.createMode && !userHasPermissionTo('ukio.edit') && !userHasPermissionTo('ukio.edit-description')));
const {callTypes, incidentTypes, areas, districts, services, sources, urban_objects, emergency_types} = inject('directories');
const checkedCallTypeServiceId = computed(() => {
    const type = callTypes.find(type => type.id === props.form.call_type_id);
    return type?.has_service ? type.service_id : null;
});
watch(() => props.form.services.includes(page.props.constants.services.FIREFIGHTERS), (connected) => {
    if (connected) FireReportDirectories.fetchFireDirectories();
}, {immediate: true});

const filteredDistricts = computed(() => {
    if (!props.form.area_id) {
        return districts;
    }
    return districts.filter(district => district.area_id === props.form.area_id);
});

watch(() => props.form.area_id, () => {
    props.form.district_id = null;
});

const streets = addressSearch();
watch(() => props.form.district_id, (newVal) => {
    props.form.street = null;
    if (newVal) {
        streets.loadInitial(props.form.area_id, props.form.district_id);
    }
});
const coordsService = fetchCoordinates();
const {mapCoordinates, setCoordinates} = inject('mapCoordinates');
watch(
    () => [props.form.area_id, props.form.district_id, props.form.street, props.form.house_number, props.form.corpus_number],
    async ([area, district, street, house, corpus]) => {
        await coordsService.fetch(area, district, street, house, corpus);
    }
);

watch(() => coordsService.coordinates.value, (newCoords) => {
    if (newCoords) {
        props.form.coordinates = `${newCoords.latitude}, ${newCoords.longitude}`;
        setCoordinates({longitude: newCoords.longitude, latitude: newCoords.latitude})
    } else {
        props.form.coordinates = '';
    }
});


</script>

<template>
    <Block>
        <fieldset :disabled="protectedFields">
        <FormGroup title="Информация" :cols="6">
            <FormField label="№ карточки" :model-value="createMode ? form.suggested_number : form.id" :readonly="true" />
            <FormField label="Время обработки" v-model="form.processing_time" :readonly="true"  :text-align="'right'"/>
            <FormField label="Входящий номер" v-model="form.incoming_number" :readonly="true"  :text-align="'right'" />
            <FormField label="Дата обращения" v-model="form.created_at.date" :readonly="true"  />
            <FormField label="Время регистрации" v-model="form.created_at.time" :readonly="true"  :text-align="'right'" />
            <FormField label="Создатель" v-model="form.creator" :readonly="true"  :text-align="'right'" />
            <FormField :readonly="protectedFields" :auto-select="createMode" label="Тип происшествия" :error="form.errors.incident_type_id" type="select" v-model="form.incident_type_id" :col-span="4" :grid-col="4" :options="incidentTypes"/>
            <FormField :auto-select="createMode" label="Источник" v-model="form.source_id" type="select" :options="sources"  :text-align="'right'" :readonly="true"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" label="Тип вызова" :class="!form.call_type_id ? 'call-type-required' : ''"
                       type="select"
                       v-model="form.call_type_id"
                       :options="callTypes"
                       :error="form.errors.call_type_id"
            />
            <div class="col-span-4 flex gap-6">
                <FormField label="Учебная" type="checkbox" v-model:checked="form.is_training"/>
                <FormField label="Важная" type="checkbox" v-model:checked="form.is_important"/>
            </div>
            <div class="col-span-full grid align-center text-13 grid-cols-6">
                <InputLabel label="Службы"/>
                <div class="col-span-5 flex gap-6">
                    <FormField v-for="type in services"
                               :key="type.id"
                               :value="type.id"
                               :label="type.name"
                               type="checkbox"
                               v-model:checked="form.services"
                               v-show="checkedCallTypeServiceId !== type.id"
                    />
                </div>
            </div>
        </FormGroup>
        <FormGroup title="Место происшествия" :cols="6">
            <FormField :readonly="protectedFields" :auto-select="createMode" type="select" v-model="form.area_id" :error="!form.area_id ? form.errors.district_id : undefined" label="Район" :options="areas"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" type="select"
                       v-model="form.district_id"
                       label="Округ" :error="form.errors.district_id"
                       :text-align="'right'"
                       :options="filteredDistricts"
            />
            <FormField :readonly="protectedFields" :auto-select="createMode"
                v-model="form.street"
                type="select"
                :options="streets.options.value"
                :filterable="false"
                @search="(query) => streets.onSearch(query, props.form.area_id, props.form.district_id)"
                label="Улица"
                :text-align="'right'"/>
            <InputLabel label="Дом"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.house_number" digits-only class="col-span-2"/>
                <FormField v-model="form.corpus_number" digits-only label="Корп." :col-span="3" :text-align="'right'"/>
            </div>
            <InputLabel label="Квартира" :text-align="'right'"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.apartment_number" digits-only class="col-span-2"/>
                <FormField v-model="form.entrance_number" digits-only label="Под." :col-span="3" :text-align="'right'"/>
            </div>
            <InputLabel label="Код" :text-align="'right'"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.entrance_code" digits-only class="col-span-1" :text-align="'right'"/>
                <FormField v-model="form.floor" digits-only label="Этаж" :col-span="2" :text-align="'right'"/>
                <FormField v-model="form.number_of_floors" digits-only label="Этажность" :col-span="2" :text-align="'right'"/>
            </div>
            <FormField v-model="form.ownership" label="Владение"/>
            <FormField v-model="form.building" label="Строение" :text-align="'right'"/>
            <FormField v-model="form.additional_street" label="Доп. улица" :text-align="'right'"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" v-model="form.district_of_city" type="select" label="Район города" :disabled="true"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" v-model="form.object" type="select" label="Объект" :text-align="'right'" :options="urban_objects"/>
            <FormField v-model="form.coordinates" label="Координаты" :text-align="'right'" :readonly="true"/>
            <FormField v-model="form.road" type="text" label="Дорога" />
            <InputLabel label="Метр" text-align="right"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.metre" class="col-span-2"/>
                <FormField v-model="form.km" label="Км/м" :col-span="3" :text-align="'right'"/>
            </div>
            <FormField v-model:checked="form.is_nearby" label="Рядом" type="checkbox" :col-span="2"/>
            <FormField label="Адресный участок" v-model="form.address_section" :col-span="6" :grid-col="6"/>
            <FormField label="Доп. инфо" v-model="form.additional_info" :col-span="6" :grid-col="6" type="textarea"
                       :can-edit="userHasPermissionTo('ukio.edit-description')"/>
        </FormGroup>

        </fieldset>
        <FormGroup label="Описание происшествия" :cols="6">
            <fieldset :disabled="protectedFields" class="contents">
            <div class="col-span-2 grid grid-cols-2">
                <FormField v-model:checked="form.emergency_threat" label="Угроза ЧС" type="checkbox"/>
                <FormField v-model:checked="form.threat_to_people" label="Угроза людям" type="checkbox"/>
            </div>
            <FormField v-model="form.number_of_victims" label="Пострадавших" :text-align="'right'"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" v-model="form.emergency_type_id" label="Тип ЧС" type="select"  :text-align="'right'" :options="emergency_types"/>
            </fieldset>
            <FormField :readonly="descriptionReadonly" label="Описание" :rows="4" v-model="form.description" :col-span="6" :grid-col="6" type="textarea" />

        </FormGroup>
        <fieldset :disabled="protectedFields">
        <FormGroup title="Информация о заявителе" :cols="6">
            <FormField label="Фамилия" v-model="form.applicant_info.lastname"/>
            <FormField label="Имя" v-model="form.applicant_info.firstname" :text-align="'right'"/>
            <FormField label="Отчество" v-model="form.applicant_info.surname" :text-align="'right'"/>
            <FormField label="Телефон" v-model="form.applicant_info.phone"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" label="Статус" v-model="form.applicant_info.status" :text-align="'right'" type="select"
                       :options="page.props.dictionaries.applicantStatuses"/>
            <InputLabel label="Дата рождения" :text-align="'right'"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.applicant_info.birthday" class="col-span-2"/>
                <FormField v-model="form.applicant_info.age" label="Возраст" :col-span="3" :text-align="'right'"/>
            </div>
            <FormField :readonly="protectedFields" :auto-select="createMode" type="select" v-model="form.applicant_info.district" label="Район" :options="areas"/>
            <FormField :readonly="protectedFields" :auto-select="createMode" type="select" v-model="form.applicant_info.area" label="Округ" :text-align="'right'" :options="filteredDistricts"/>
            <FormField :readonly="protectedFields" :auto-select="createMode"
                v-model="form.applicant_info.street"
                type="select"
                :options="streets.options.value"
                :filterable="false"
                @search="(query) => streets.onSearch(query, props.form.applicant_info.area, props.form.applicant_info.district)"
                label="Улица"
                :text-align="'right'"/>
            <InputLabel label="Дом"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.applicant_info.house" digits-only class="col-span-2"/>
                <FormField v-model="form.applicant_info.corpus" digits-only label="Корп." :col-span="3" :text-align="'right'"/>
            </div>
            <InputLabel label="Квартира" :text-align="'right'"/>
            <div class="grid grid-cols-5 gap-2">
                <TextInput v-model="form.applicant_info.apartment" digits-only class="col-span-2"/>
            </div>
            <FormField v-model="form.applicant_info.coordinates" label="Координаты" :text-align="'right'"/>
            <FormField label="Доп. инфо" v-model="form.applicant_info.additional_info" :col-span="6" :grid-col="6" type="textarea"/>
            <FormField label="Язык общения" v-model="form.applicant_info.language"/>
        </FormGroup>
        </fieldset>
        <slot />
    </Block>

</template>

<style scoped>

</style>

<style scoped>
.call-type-required :deep(.vs__dropdown-toggle) { border-color: #dc2626; background: #fee2e2; }
</style>
