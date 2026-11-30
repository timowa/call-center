<?php
namespace Tests\Feature;

use App\Models\{Admin, User, TrainingSession, Incident};
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class CallsTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Support\RequiredCardFields;

    protected function setUp(): void {
        parent::setUp(); $this->withoutVite(); $this->seed(RolesAndPermissionsSeeder::class);
    }
    public function test_admin_crud_and_upload_limit(): void {
        Storage::fake('local');
        $this->get('/admin/calls')->assertRedirect('/admin/login');
        $admin = Admin::create(['login' => 'calls-admin', 'password' => 'password']);
        $this->post('/admin/login', ['login' => 'calls-admin', 'password' => 'password'])->assertRedirect('/admin');
        $this->post('/admin/calls', ['name' => 'Test', 'file' => UploadedFile::fake()->create('call.wav', 15361, 'audio/wav')])->assertSessionHasErrors('file');
        $this->post('/admin/calls', ['name' => 'Test', 'file' => UploadedFile::fake()->create('call.wav', 10, 'audio/wav')])->assertSessionHasNoErrors();
        $row = DB::table('training_scenarios')->where('kind', 'call')->first();
        $this->assertNotNull($row);
        Storage::disk('local')->assertExists('training-recordings/'.basename($row->content));
        $this->get($row->content)->assertOk();
        $this->put('/admin/calls/'.$row->id, ['name' => 'Changed'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('training_scenarios', ['id' => $row->id, 'name' => 'Changed', 'content' => $row->content]);
        $this->delete('/admin/calls/'.$row->id)->assertRedirect('/admin/calls');
        $this->assertDatabaseHas('training_scenarios', ['id' => $row->id, 'active' => false]);
        Storage::disk('local')->assertExists('training-recordings/'.basename($row->content));
    }
    public function test_selection_hangup_and_save_guard(): void {
        $user = User::factory()->create(); $user->assignRole('cov_112'); $this->actingAs($user);
        $ids = [];
        foreach (range(1, 3) as $n) $ids[] = DB::table('training_scenarios')->insertGetId(['kind' => 'call', 'name' => 'Call '.$n, 'content' => '/training/demo-1.wav', 'active' => true]);
        $key = (string) Str::uuid();
        $this->post('/training/accept', ['kind' => 'call', 'request_key' => $key])->assertSessionHasNoErrors();
        $session = TrainingSession::firstOrFail();
        $this->assertContains($session->scenario_id, $ids);
        $this->assertSame($session->scenario_id, session('call_previous_template_id'));
        $this->post('/training/accept', ['kind' => 'call', 'request_key' => $key]);
        $this->assertSame(1, TrainingSession::count());
        $this->withSession(['call_previous_template_id' => $ids[0]])->post('/training/accept', ['kind' => 'call', 'request_key' => (string) Str::uuid()]);
        $this->assertSame($ids[1], TrainingSession::latest('id')->first()->scenario_id);
        $this->withSession(['call_previous_template_id' => $ids[2]])->post('/training/accept', ['kind' => 'call', 'request_key' => (string) Str::uuid()]);
        $this->assertSame($ids[0], TrainingSession::latest('id')->first()->scenario_id);
        $payload = [...$this->requiredCardFields(), 'call_type_id' => 1, 'source_id' => 2, 'incoming_number' => '7000', 'training_session_id' => $session->id];
        $this->post('/incidents/store', $payload)->assertSessionHasErrors('training_session_id');
        $this->assertSame(0, Incident::count());
        $other = User::factory()->create(); $other->assignRole('cov_112');
        $this->actingAs($other)->post('/training/'.$session->id.'/hangup')->assertForbidden();
        $this->actingAs($user)->post('/training/'.$session->id.'/hangup')->assertOk();
        $this->assertTrue($session->fresh()->hung_up);
        $this->post('/incidents/store', $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, Incident::count());
    }
    public function test_transfer_allows_active_call_but_later_saving_requires_hangup(): void {
        $user = User::factory()->create(); $user->assignRole('cov_112'); $this->actingAs($user);
        $scenario = DB::table('training_scenarios')->insertGetId(['kind' => 'call', 'name' => 'Call', 'content' => '/training/demo-1.wav', 'active' => true]);
        $session = TrainingSession::create(['user_id' => $user->id, 'scenario_id' => $scenario, 'request_key' => (string) Str::uuid(), 'kind' => 'call', 'name' => 'Call', 'content' => '/training/demo-1.wav', 'messages' => []]);
        $payload = [...$this->requiredCardFields(), 'call_type_id' => 4, 'source_id' => 2, 'incoming_number' => '7000', 'training_session_id' => $session->id, 'actionType' => 'transfer'];
        $this->post('/incidents/store', $payload)->assertSessionHasNoErrors();
        $card = Incident::firstOrFail();
        $this->assertSame($card->id, $session->fresh()->incident_id);
        $this->put('/incidents/update/'.$card->id, ['id' => $card->id, 'call_type_id' => 4])->assertSessionHasErrors('training_session_id');
        $this->post('/training/'.$session->id.'/hangup')->assertOk();
        $this->put('/incidents/update/'.$card->id, ['id' => $card->id, 'call_type_id' => 4])->assertSessionHasNoErrors();
    }

}
