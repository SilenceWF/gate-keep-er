<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RegisterImport;
use App\Support\SystemCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Admin → Import: upload the Excel, look at what it would do, then apply. The file is removed afterwards. */
class ImportController extends Controller
{
    public function show(RegisterImport $import)
    {
        return view('admin.import', ['report' => null, 'token' => null, 'config' => $import->config()]);
    }

    public function upload(Request $request, RegisterImport $import, SystemCheck $system)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx|max:10240']);
        if ($missing = [...$system->missingFor('zip'), ...$system->missingFor('excel')]) {
            return back()->withErrors(['file' => __('admin.system.missing', ['ext' => implode(', ', $missing)])]);
        }
        // A preview that crashed or was never applied leaves its file behind.
        Storage::disk('local')->deleteDirectory('imports');
        $token = Str::random(40);
        $request->file('file')->storeAs('imports', $token.'.xlsx', 'local');

        try {
            $report = $import->preview($this->path($token), $request->user());
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete("imports/$token.xlsx");

            return back()->withErrors(['file' => __('admin.import.unreadable', ['error' => mb_substr($e->getMessage(), 0, 200)])]);
        }
        $request->session()->put('import_token', $token);

        return view('admin.import', ['report' => $report, 'token' => $token, 'config' => $import->config()]);
    }

    public function apply(Request $request, RegisterImport $import)
    {
        $token = (string) $request->session()->pull('import_token');
        abort_unless($token !== '' && hash_equals($token, (string) $request->input('token')) && is_file($this->path($token)), 419);
        $report = $import->apply($this->path($token), $request->user());
        Storage::disk('local')->delete("imports/$token.xlsx");

        return redirect()->route('register.index')->with('status', __('admin.import.done', ['new' => $report['people_new'], 'updated' => $report['people_updated'], 'grants' => $report['grants']]));
    }

    private function path(string $token): string
    {
        return Storage::disk('local')->path("imports/$token.xlsx");
    }
}
