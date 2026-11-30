import test from 'node:test';
import assert from 'node:assert/strict';
import {effectScope, reactive} from 'vue';
import {useIncidentServices} from '../../resources/js/Composables/useIncidentServices.js';

const types = [
    {id: 4, has_service: true, service_id: 1},
    {id: 7, has_service: true, service_id: 6},
    {id: 1, has_service: false},
];
function setup(create = true, services = []) {
    const form = reactive({call_type_id: 4, services, fireReport: {message: 'Введённые данные 01'}, errors: {}});
    const scope = effectScope();
    scope.run(() => useIncidentServices(form, () => types, () => true, () => create));
    return {form, scope};
}

test('01 remains connected after validation errors and restoring service selection', () => {
    const {form, scope} = setup();
    assert.deepEqual([...form.services], [1]);
    form.errors = {district_id: 'Обязательное поле'};
    form.services = [];
    assert.deepEqual([...form.services], [1]);
    assert.equal(form.fireReport.message, 'Введённые данные 01');
    form.errors = {};
    assert.deepEqual([...form.services], [1]);
    scope.stop();
});

test('changing primary type keeps additional services without duplicate primary entries', () => {
    const {form, scope} = setup(true, [1, 4]);
    form.call_type_id = 7;
    assert.deepEqual([...form.services], [4, 6]);
    form.services = [...form.services];
    assert.deepEqual([...form.services], [4, 6]);
    form.call_type_id = 1;
    assert.deepEqual([...form.services], [4]);
    scope.stop();
});

test('opening an existing card does not connect a missing report automatically', () => {
    const {form, scope} = setup(false, [4]);
    assert.deepEqual([...form.services], [4]);
    form.errors = {district_id: 'Обязательное поле'};
    assert.deepEqual([...form.services], [4]);
    form.call_type_id = 7;
    assert.deepEqual([...form.services], [4, 6]);
    scope.stop();
});
