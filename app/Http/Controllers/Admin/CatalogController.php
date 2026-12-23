<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Services\Audit;
use App\Services\Register;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin → Lists: what can be given to people. Entries are switched off, not deleted, once used. */
class CatalogController extends Controller
{
    public function index(Register $register)
    {
        return view('admin.lists', [
            'categories' => $register->categories(),
            'items' => CatalogItem::orderBy('sort_order')->orderBy('name')->get()->groupBy('category'),
        ]);
    }

    public function storeList(Request $request, Register $register, Settings $settings)
    {
        $data = $request->validate(['name_el' => 'required_without:name_en|nullable|string|max:80', 'name_en' => 'required_without:name_el|nullable|string|max:80']);
        $name = array_filter(['el' => $data['name_el'] ?? null, 'en' => $data['name_en'] ?? null]);
        $lists = $register->categories();
        $base = Str::slug($name['en'] ?? $name['el'], '_') ?: 'list';
        for ($key = Str::limit($base, 30, ''), $n = 2; in_array($key, array_column($lists, 'key'), true); $n++) {
            $key = Str::limit($base, 30, '').'_'.$n;
        }
        $settings->set('catalog', [...$lists, ['key' => $key, 'name' => $name]]);
        Audit::log('list.created', null, ['list' => $key]);

        return back()->with('status', __('ui.saved'));
    }

    /** One or several entries, one per line. */
    public function store(Request $request, Register $register)
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_column($register->categories(), 'key'))],
            'names' => 'required|string|max:5000',
        ]);
        $added = [];
        foreach (array_filter(array_map('trim', preg_split('/\R/u', $data['names']))) as $name) {
            $item = CatalogItem::firstOrCreate(['category' => $data['category'], 'name' => mb_substr($name, 0, 190)]);
            if ($item->wasRecentlyCreated) {
                $added[] = $item->name;
            }
        }
        if ($added) {
            Audit::log('list.entries_added', null, ['list' => $data['category'], 'entries' => $added]);
        }

        return redirect()->to(route('admin.lists.index').'#'.$data['category'])->with('status', __('ui.saved'));
    }

    public function update(Request $request, CatalogItem $item)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190', Rule::unique('catalog_items', 'name')->where('category', $item->category)->ignore($item->id)],
            'description' => 'nullable|string|max:500',
        ]);
        $before = $item->only(['name', 'is_active']);
        $item->update($data + ['is_active' => $request->boolean('is_active')]);
        Audit::log('list.entry_changed', null, ['list' => $item->category, 'id' => $item->id, 'before' => $before, 'after' => $item->only(['name', 'is_active'])]);

        return redirect()->to(route('admin.lists.index').'#'.$item->category)->with('status', __('ui.saved'));
    }
}
