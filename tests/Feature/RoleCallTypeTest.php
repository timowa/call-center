<?php

namespace Tests\Feature;

use App\Models\{Incident, User};
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleCallTypeTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Support\RequiredCardFields;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_default_comes_from_role_and_ignores_legacy_user_column(): void
    {
        foreach (['cov_112' => null, 'op_01' => 4, 'edds' => 8, 'gas' => 7] as $role => $expected) {
            $user = User::factory()->create();
            DB::table('users')->where('id', $user->id)->update(['call_type_id' => 1]);
            $user->assignRole($role);
            $this->actingAs($user->fresh());
            $this->get(route('incidents.create-instant'))->assertInertia(fn (Assert $p) => $p
                ->where('auth.user.default_call_type_id', $expected)
                ->missing('auth.user.call_type_id'));
        }
    }

    public function test_role_priority_is_stable_and_role_changes_update_default(): void
    {
        $user = User::factory()->create();
        $user->assignRole(['gas', 'edds', 'op_01']);
        $this->assertSame(4, $user->defaultCallType()?->value);
        $user->assignRole('cov_112');
        $this->assertNull($user->defaultCallType());
        $user->syncRoles(['gas']);
        $this->assertSame(7, $user->defaultCallType()?->value);
    }

    public function test_server_rejects_foreign_type_on_creation_and_allows_own_type(): void
    {
        foreach (['op_01' => 4, 'edds' => 8, 'gas' => 7] as $role => $type) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $this->actingAs($user);
            $payload = [...$this->requiredCardFields(), 'incoming_number' => '7000'];
            $before = Incident::count();
            $this->post(route('incidents.store'), [...$payload, 'call_type_id' => 5])->assertSessionHasErrors('call_type_id');
            $this->assertSame($before, Incident::count());
            $this->post(route('incidents.store'), [...$payload, 'call_type_id' => $type])->assertSessionHasNoErrors();
            $this->assertSame($type, Incident::latest('id')->firstOrFail()->call_type_id->value);
        }
    }

    public function test_existing_card_keeps_its_type_and_quick_call_actions_remain_available(): void
    {
        $user = User::factory()->create();
        $user->assignRole('cov_112');
        $this->actingAs($user);
        $payload = [...$this->requiredCardFields(), 'incoming_number' => '7000'];
        $this->post(route('incidents.store'), [...$payload, 'call_type_id' => 7, 'services' => [1, 6]])->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        $user->syncRoles(['op_01']);
        $this->get(route('incidents.edit', $card))->assertInertia(fn (Assert $p) => $p
            ->where('auth.user.default_call_type_id', 4)->where('incident.call_type_id', 7));
        $this->put(route('incidents.update', $card), ['id' => $card->id, 'call_type_id' => 7])->assertSessionHasNoErrors();
        $this->assertSame(7, $card->fresh()->call_type_id->value);
        $this->post(route('incidents.store'), [...$payload, 'call_type_id' => 1, 'source_id' => 2, 'actionType' => 'false'])->assertSessionHasNoErrors();
    }
}
