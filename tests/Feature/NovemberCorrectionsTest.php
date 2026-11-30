<?php

namespace Tests\Feature;

use App\Condition;
use App\Models\{Incident, User};
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NovemberCorrectionsTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Support\RequiredCardFields;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('cov_112');
        $this->actingAs($user);
    }

    private function payload(): array
    {
        return [...$this->requiredCardFields(), 'call_type_id' => 4, 'incoming_number' => '7000', 'services' => [1, 4, 6]];
    }

    public function test_quick_call_actions_allow_missing_card_type_and_address_for_territorial_roles(): void
    {
        $fields = $this->requiredCardFields();
        $area = \App\Models\District::findOrFail($fields['district_id'])->area_id;
        foreach (['cov_112', 'op_01', 'edds', 'gas'] as $role) {
            $user = User::factory()->create(['area_id' => $area]);
            $user->assignRole($role);
            $this->actingAs($user);
            foreach (['help' => 3, 'false' => 1, 'child' => 2] as $action => $type) {
                $this->post(route('incidents.store'), [
                    'incoming_number' => '7000', 'source_id' => 2, 'call_type_id' => $type, 'actionType' => $action,
                    'incident_type_id' => null, 'district_id' => null,
                ])->assertSessionHasNoErrors();
                $card = Incident::latest('id')->firstOrFail();
                $this->assertNull($card->incident_type_id);
                $this->assertNull($card->district_id);
                $this->assertSame($type, $card->call_type_id->value);
                $this->assertSame(Condition::DONE, $card->condition);
            }
        }
    }

    public function test_quick_action_exception_does_not_bypass_normal_validation_or_invalid_selected_values(): void
    {
        $base = ['incoming_number' => '7000', 'source_id' => 2, 'call_type_id' => 3];
        foreach ([[], ['actionType' => 'help', 'source_id' => 1], ['actionType' => 'help', 'call_type_id' => 4]] as $overrides) {
            $this->post(route('incidents.store'), [...$base, ...$overrides])->assertSessionHasErrors(['incident_type_id', 'district_id']);
        }
        $this->post(route('incidents.store'), [...$base, 'actionType' => 'help', 'district_id' => 999999, 'incident_type_id' => 999999])
            ->assertSessionHasErrors(['incident_type_id', 'district_id']);
        $this->assertSame(0, Incident::count());
        $this->post(route('incidents.store'), [...$base, 'actionType' => 'help'])->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        $this->put(route('incidents.update', $card), [...$base, 'actionType' => 'help', 'incident_type_id' => null, 'district_id' => null])
            ->assertSessionHasErrors(['incident_type_id', 'district_id']);
    }

    public function test_dashboard_supplies_saved_preview_fields_for_each_service_role(): void
    {
        $payload = [...$this->payload(),
            'source_id' => 2, 'street' => 'Мира', 'district_of_city' => 'Центральный',
            'description' => "Описание происшествия\nВторая строка",
            'applicant_info' => ['lastname' => 'Иванов', 'phone' => '71234567890', 'birthday' => '1990-01-02'],
        ];
        $creator = auth()->user()->name;
        $this->post(route('incidents.store'), $payload)->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        foreach (['cov_112', 'op_01', 'edds', 'gas'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $this->actingAs($user);
            $this->get(route('incidents.dashboard'))->assertInertia(fn (Assert $p) => $p
                ->has('incidents', 1)
                ->where('incidents.0.id', $card->id)
                ->where('incidents.0.datetime', $card->created_at->toDateTimeString())
                ->where('incidents.0.creator', $creator)
                ->where('incidents.0.operator', $creator)
                ->where('incidents.0.source', 'Телефон')
                ->where('incidents.0.area_name', $card->district->area->name)
                ->where('incidents.0.district_name', $card->district->name)
                ->where('incidents.0.street', $payload['street'])
                ->where('incidents.0.district_of_city', $payload['district_of_city'])
                ->where('incidents.0.description', $payload['description'])
                ->where('incidents.0.applicant_info', $payload['applicant_info']));
        }
    }

    public function test_required_fields_and_numeric_apartment_are_checked_on_server(): void
    {
        $payload = $this->payload();
        foreach (['incident_type_id', 'district_id'] as $field) {
            $invalid = $payload;
            unset($invalid[$field]);
            $this->post(route('incidents.store'), $invalid)->assertSessionHasErrors($field);
        }
        foreach (['12a', '-1', '1.5', '1e2'] as $invalid) {
            $this->post(route('incidents.store'), [...$payload, 'apartment_number' => $invalid])->assertSessionHasErrors('apartment_number');
        }
        $this->assertSame(0, Incident::count());
        $this->post(route('incidents.store'), [...$payload, 'apartment_number' => '12'])->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        $this->put(route('incidents.update', $card), ['call_type_id' => 4, 'district_id' => null])->assertSessionHasErrors('district_id');
        $this->put(route('incidents.update', $card), ['call_type_id' => 4, 'incident_type_id' => null])->assertSessionHasErrors('incident_type_id');
        $this->assertEquals(12, $card->fresh()->apartment_number);
    }

    public function test_control_datetime_round_trips_and_rejects_invalid_values(): void
    {
        $this->post(route('incidents.store'), [...$this->payload(), 'eddsReport' => ['elimination_datetime' => '2026-11-30 15:31:09']])->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        $this->get(route('incidents.edit', $card))->assertInertia(fn (Assert $p) => $p->where('incident.edds_report.elimination_datetime', '2026-11-30 15:31:09'));
        $this->put(route('incidents.update', $card), ['call_type_id' => 4, 'eddsReport' => ['elimination_datetime' => '2026-02-30 25:00:00']])->assertSessionHasErrors('eddsReport.elimination_datetime');
        $this->put(route('incidents.update', $card), ['call_type_id' => 4, 'eddsReport' => ['elimination_datetime' => null]])->assertSessionHasNoErrors();
        $this->assertNull($card->fresh()->eddsReport->elimination_datetime);
    }

    public function test_slowest_service_controls_stored_status_preview_and_filter(): void
    {
        $this->post(route('incidents.store'), $this->payload())->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        foreach (['fireReport', 'eddsReport'] as $relation) {
            $report = $card->$relation;
            $report->condition = Condition::DONE;
            $report->save();
        }
        foreach ([Condition::CONNECTING, Condition::WATCHING, Condition::RESPONSE, Condition::AT_WORK, Condition::DONE] as $condition) {
            $report = $card->gasReport;
            $report->condition = $condition;
            $report->save();
            $this->put(route('incidents.update', $card), ['call_type_id' => 4])->assertSessionHasNoErrors();
            $this->assertSame($condition, $card->fresh()->condition);
            $this->get(route('incidents.dashboard', ['conditions' => [$condition->value]]))->assertInertia(fn (Assert $p) => $p->has('incidents', 1)->where('incidents.0.condition', $condition->value));
        }
        $report = $card->gasReport;
        $report->condition = Condition::CONNECTING;
        $report->save();
        $this->artisan('incidents:recalculate-conditions')->assertSuccessful();
        $this->assertSame(Condition::DONE, $card->fresh()->condition);
        $this->artisan('incidents:recalculate-conditions --apply')->assertSuccessful();
        $this->assertSame(Condition::CONNECTING, $card->fresh()->condition);
        $this->get(route('incidents.dashboard', ['conditions' => [5]]))->assertInertia(fn (Assert $p) => $p->has('incidents', 0));
    }

    public function test_suggested_number_does_not_reserve_or_set_primary_key(): void
    {
        $this->get(route('incidents.create-instant'))->assertInertia(fn (Assert $p) => $p->where('suggestedNumber', 1));
        $this->assertSame(0, Incident::count());
        $this->post(route('incidents.store'), [...$this->payload(), 'id' => 999])->assertSessionHasNoErrors();
        $this->assertSame(1, Incident::firstOrFail()->id);
        $this->get(route('incidents.create-from-call'))->assertInertia(fn (Assert $p) => $p->where('suggestedNumber', 2));
    }
}
