<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Inertia\Inertia;

class CallController extends Controller
{
    public function index() {
        return Inertia::render('Admin/Calls', ['adminLogin' => Auth::guard('admin')->user()->login,
            'scenarios' => DB::table('training_scenarios')->where('kind', 'call')->where('active', true)->orderBy('id')->get()]);
    }
    public function create() { return $this->form(); }
    public function edit(int $id) { return $this->form($this->find($id)); }
    private function form($scenario = null) {
        return Inertia::render('Admin/CallEdit', ['adminLogin' => Auth::guard('admin')->user()->login, 'scenario' => $scenario]);
    }
    public function store(Request $request) {
        DB::table('training_scenarios')->insert($this->validated($request, true) + ['kind' => 'call', 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('admin.calls.index');
    }
    public function update(Request $request, int $id) {
        $this->find($id);
        // Old recordings remain available to existing training sessions.
        DB::table('training_scenarios')->where('id', $id)->update($this->validated($request, false) + ['updated_at' => now()]);
        return redirect()->route('admin.calls.index');
    }
    public function destroy(int $id) {
        $this->find($id);
        DB::table('training_scenarios')->where('id', $id)->update(['active' => false, 'updated_at' => now()]);
        return redirect()->route('admin.calls.index');
    }
    private function find(int $id) {
        return DB::table('training_scenarios')->where('kind', 'call')->where('active', true)->where('id', $id)->firstOrFail();
    }
    private function validated(Request $request, bool $required): array {
        $data = $request->validate(['name' => 'required|string|max:255',
            'target_role' => 'sometimes|required|in:cov_112,op_01,edds,gas',
            'file' => [ $required ? 'required' : 'nullable', 'file', 'mimes:mp3,wav,ogg,oga,m4a,aac,flac,webm', 'max:15360']],
            ['name.required' => 'Укажите тему обращения.', 'file.required' => 'Загрузите аудиозапись.',
             'file.mimes' => 'Выберите аудиофайл.', 'file.max' => 'Размер файла не должен превышать 15 МБ.']);
        $result = ['name' => $data['name']];
        if (isset($data['target_role'])) $result['target_role'] = $data['target_role'];
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('training-recordings', 'local');
            abort_unless($path, 500);
            $result['content'] = '/training-recordings/'.basename($path);
        }
        return $result;
    }
}
