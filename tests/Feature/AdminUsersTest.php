<?php

namespace Tests\Feature;

use App\Models\{Admin, Incident, User};
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Hash};
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): void
    {
        Admin::create(['login' => 'users-admin', 'password' => 'test-password']);
        $this->post('/admin/login', ['login' => 'users-admin', 'password' => 'test-password'])->assertRedirect('/admin');
    }

    private function payload(): array
    {
        return ['area_id' => (DB::table('areas')->where('name', 'Учебный район')->value('id') ?? DB::table('areas')->insertGetId(['name' => 'Учебный район'])), 'role' => 'op_01', 'name' => 'Оператор 01', 'uid' => 'operator-test', 'password' => '12345678'];
    }

    public function test_area_is_required_for_service_roles_and_optional_for_cov_on_create_and_update(): void
    {
        $this->admin();
        $payload = $this->payload();
        foreach (['op_01', 'edds', 'gas'] as $role) {
            $this->post('/admin/users', [...$payload, 'role' => $role, 'area_id' => null])->assertSessionHasErrors('area_id');
            $missing = $payload;
            unset($missing['area_id']);
            $this->post('/admin/users', [...$missing, 'role' => $role])->assertSessionHasErrors('area_id');
        }
        $this->post('/admin/users', [...$payload, 'role' => 'cov_112', 'area_id' => null])->assertSessionHasNoErrors();
        $user = User::firstOrFail();
        $this->assertNull($user->area_id);
        foreach (['op_01', 'edds', 'gas'] as $role) {
            $this->put('/admin/users/'.$user->id, [...$payload, 'role' => $role, 'area_id' => null, 'password' => ''])->assertSessionHasErrors('area_id');
            $this->assertTrue($user->fresh()->hasRole('cov_112'));
        }
        $this->put('/admin/users/'.$user->id, [...$payload, 'area_id' => 999999])->assertSessionHasErrors('area_id');
        $this->put('/admin/users/'.$user->id, $payload)->assertSessionHasNoErrors();
        $this->assertEquals($payload['area_id'], $user->fresh()->area_id);
        $this->get('/admin/users/'.$user->id.'/edit')->assertInertia(fn (Assert $p) => $p
            ->where('managedUser.area_id', $payload['area_id'])->has('areas', 1)
            ->where('areas.0.id', $payload['area_id']));
        $other = DB::table('areas')->insertGetId(['name' => 'Другой район']);
        $this->put('/admin/users/'.$user->id, [...$payload, 'area_id' => $other])->assertSessionHasNoErrors();
        $this->assertEquals($other, $user->fresh()->area_id);
        $this->put('/admin/users/'.$user->id, [...$payload, 'role' => 'cov_112', 'area_id' => null])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->area_id);
    }

    public function test_all_endpoints_require_separate_admin_authentication(): void
    {
        foreach ([false, true] as $webLogin) {
            if ($webLogin) $this->actingAs(User::factory()->create());
            foreach (['/admin/users', '/admin/users/create', '/admin/users/1/edit'] as $url) $this->get($url)->assertRedirect('/admin/login');
            $this->post('/admin/users', $this->payload())->assertRedirect('/admin/login');
            $this->put('/admin/users/1', $this->payload())->assertRedirect('/admin/login');
            $this->delete('/admin/users/1')->assertRedirect('/admin/login');
        }
    }

    public function test_create_list_edit_and_login_with_text_login_and_no_password_disclosure(): void
    {
        $this->admin();
        $this->get('/admin/users/create')->assertInertia(fn (Assert $p) => $p
            ->component('Admin/UserEdit')->where('managedUser', null)->has('roles', 4)
            ->where('roles', fn ($roles) => collect($roles)->firstWhere('value', 'cov_112')['default_name'] === 'Оператор ЦОВ'));
        $this->post('/admin/users', $this->payload())->assertRedirect('/admin/users')->assertSessionHasNoErrors();
        $user = User::where('uid', 'operator-test')->firstOrFail();
        $this->assertTrue($user->hasRole('op_01'));
        $this->assertTrue(Hash::check('12345678', $user->password));
        $this->get('/admin/users')->assertInertia(fn (Assert $p) => $p->component('Admin/Users')
            ->has('users', 1)->where('users.0.uid', 'operator-test')->missing('users.0.password'));
        $this->get('/admin/users/'.$user->id.'/edit')->assertInertia(fn (Assert $p) => $p
            ->where('managedUser.role', 'op_01')->where('managedUser.name', 'Оператор 01')->missing('managedUser.password'));
        $this->post('/login', ['uid' => 'operator-test', 'password' => '12345678'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_edit_changes_all_fields_and_empty_or_missing_password_preserves_hash(): void
    {
        $this->admin();
        $this->post('/admin/users', $this->payload());
        $user = User::firstOrFail();
        $hash = $user->password;
        foreach (['', null] as $password) {
            $this->put('/admin/users/'.$user->id, [...$this->payload(), 'role' => 'gas', 'name' => 'Своё имя', 'uid' => 'gas-login', 'password' => $password])->assertSessionHasNoErrors();
            $this->assertSame($hash, $user->fresh()->password);
        }
        $payload = $this->payload();
        unset($payload['password']);
        $this->put('/admin/users/'.$user->id, $payload)->assertSessionHasNoErrors();
        $this->assertSame($hash, $user->fresh()->password);
        $this->put('/admin/users/'.$user->id, [...$this->payload(), 'role' => 'edds', 'uid' => 'edds-login', 'password' => '87654321'])->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertTrue(Hash::check('87654321', $user->password));
        $this->assertFalse(Hash::check('12345678', $user->password));
        $this->assertSame(['edds'], $user->getRoleNames()->all());
        $this->assertSame(8, $user->defaultCallType()?->value);
    }

    public function test_validation_unique_login_and_missing_user(): void
    {
        $this->admin();
        $this->post('/admin/users', [])->assertSessionHasErrors(['role', 'name', 'uid', 'password']);
        $this->post('/admin/users', [...$this->payload(), 'role' => 'unknown'])->assertSessionHasErrors('role');
        $this->post('/admin/users', [...$this->payload(), 'uid' => 'bad login'])->assertSessionHasErrors('uid');
        $this->post('/admin/users', $this->payload())->assertSessionHasNoErrors();
        $this->post('/admin/users', $this->payload())->assertSessionHasErrors('uid');
        $this->get('/admin/users/999/edit')->assertNotFound();
        $this->put('/admin/users/999', $this->payload())->assertNotFound();
        $this->delete('/admin/users/999')->assertNotFound();
        $this->assertSame(1, User::count());
    }

    public function test_delete_unused_user_and_preserve_user_with_incident_and_roles(): void
    {
        $this->admin();
        $this->post('/admin/users', $this->payload());
        $user = User::firstOrFail();
        $this->delete('/admin/users/'.$user->id)->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id, 'model_type' => User::class]);
        $linked = User::factory()->create();
        $linked->assignRole('cov_112');
        $incident = new Incident(['call_type_id' => 4, 'incoming_number' => '7000']);
        $incident->user_id = $linked->id;
        $incident->save();
        $this->delete('/admin/users/'.$linked->id)->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('incidents', ['id' => $incident->id, 'user_id' => $linked->id]);
        $this->assertTrue($linked->fresh()->hasRole('cov_112'));
    }
}
