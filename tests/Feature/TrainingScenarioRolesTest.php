<?php
namespace Tests\Feature;

use App\Models\{Admin, TrainingSession, User};
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrainingScenarioRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_each_input_kind_only_selects_the_working_role_and_wraps_within_it(): void {
        foreach (['sms', 'glonass', 'call'] as $kind) {
            $ids = [];
            foreach (['cov_112', 'op_01', 'edds', 'gas'] as $role) {
                $ids[$role] = DB::table('training_scenarios')->insertGetId(['kind' => $kind, 'name' => $role, 'content' => 'Test', 'target_role' => $role]);
            }
            foreach (['op_01', 'edds', 'gas'] as $role) {
                $user = User::factory()->create(); $user->assignRole($role); $this->actingAs($user);
                foreach (range(1, 3) as $_) {
                    $this->post('/training/accept', ['kind' => $kind, 'request_key' => (string) Str::uuid(), 'target_role' => 'cov_112'])->assertSessionHasNoErrors()->assertRedirect();
                    $this->assertSame($ids[$role], TrainingSession::latest('id')->firstOrFail()->scenario_id);
                }
            }
            $cov = User::factory()->create(); $cov->assignRole('cov_112'); $this->actingAs($cov);
            $seen = [];
            foreach (range(1, 4) as $_) {
                $this->post('/training/accept', ['kind' => $kind, 'request_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
                $seen[] = TrainingSession::latest('id')->firstOrFail()->scenario_id;
            }
            $this->assertEqualsCanonicalizing(array_values($ids), $seen);
        }
    }

    public function test_no_foreign_fallback_and_no_replay_after_role_change(): void {
        $user = User::factory()->create(); $user->assignRole('cov_112'); $this->actingAs($user);
        foreach (['sms', 'glonass', 'call'] as $kind) {
            DB::table('training_scenarios')->insert(['kind' => $kind, 'name' => 'ЦОВ', 'content' => 'Test', 'target_role' => 'cov_112']);
        }
        $key = (string) Str::uuid();
        $this->post('/training/accept', ['kind' => 'sms', 'request_key' => $key])->assertSessionHasNoErrors();
        $user->syncRoles(['op_01']);
        $this->post('/training/accept', ['kind' => 'sms', 'request_key' => $key])->assertForbidden();
        foreach (['sms', 'glonass', 'call'] as $kind) {
            $this->post('/training/accept', ['kind' => $kind, 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('training');
        }
        $this->assertSame(1, TrainingSession::count());
    }

    public function test_admin_saves_validates_and_preserves_role_for_all_kinds(): void {
        Admin::create(['login' => 'roles-admin', 'password' => 'password']);
        $this->post('/admin/login', ['login' => 'roles-admin', 'password' => 'password']);
        foreach (['sms', 'glonass', 'call'] as $kind) {
            $id = DB::table('training_scenarios')->insertGetId(['kind' => $kind, 'name' => 'Test', 'content' => $kind === 'glonass' ? '{"Поле":"Значение"}' : 'Test']);
            $url = '/admin/'.($kind === 'call' ? 'calls' : $kind).'/'.$id;
            $payload = ['name' => 'Test', 'messages' => ['Test'], 'fields' => [['label' => 'Поле', 'value' => 'Значение']]];
            $this->put($url, [...$payload, 'target_role' => 'admin'])->assertSessionHasErrors('target_role');
            $this->put($url, [...$payload, 'target_role' => 'op_01'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('training_scenarios', ['id' => $id, 'target_role' => 'op_01']);
            $this->get($url.'/edit')->assertInertia(fn ($page) => $page->where('scenario.target_role', 'op_01'));
            $this->put($url, $payload)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('training_scenarios', ['id' => $id, 'target_role' => 'op_01']);
        }
    }
}
