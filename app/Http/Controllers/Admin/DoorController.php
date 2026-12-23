<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Models\DoorGroup;
use App\Models\Site;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Doors: the three lists (sites, doors, door groups). Switched off, not deleted. */
class DoorController extends Controller
{
    public function index()
    {
        return view('admin.doors', [
            'sites' => Site::orderBy('name')->with('doors')->get(),
            'groups' => DoorGroup::orderBy('name')->with('doors')->get(),
        ]);
    }

    public function storeSite(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120|unique:sites,name']);
        $site = Site::create($data);
        Audit::log('doors.site_added', null, ['id' => $site->id, 'name' => $site->name]);

        return back()->with('status', __('ui.saved'));
    }

    public function updateSite(Request $request, Site $site)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('sites', 'name')->ignore($site->id)]]);
        $site->update($data + ['is_active' => $request->boolean('is_active')]);
        Audit::log('doors.site_changed', null, ['id' => $site->id, 'name' => $site->name, 'active' => $site->is_active]);

        return back()->with('status', __('ui.saved'));
    }

    /** One or several doors, one per line. */
    public function storeDoor(Request $request)
    {
        $data = $request->validate(['site_id' => 'required|exists:sites,id', 'names' => 'required|string|max:5000']);
        $added = [];
        foreach (array_filter(array_map('trim', preg_split('/\R/u', $data['names']))) as $name) {
            $door = Door::firstOrCreate(['site_id' => $data['site_id'], 'name' => mb_substr($name, 0, 120)]);
            if ($door->wasRecentlyCreated) {
                $added[] = $door->name;
            }
        }
        if ($added) {
            Audit::log('doors.doors_added', null, ['site' => (int) $data['site_id'], 'doors' => $added]);
        }

        return back()->with('status', __('ui.saved'));
    }

    public function updateDoor(Request $request, Door $door)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('doors', 'name')->where('site_id', $door->site_id)->ignore($door->id)]]);
        $door->update($data + ['is_active' => $request->boolean('is_active')]);
        Audit::log('doors.door_changed', null, ['id' => $door->id, 'name' => $door->name, 'active' => $door->is_active]);

        return back()->with('status', __('ui.saved'));
    }

    public function storeGroup(Request $request)
    {
        $group = new DoorGroup;

        return $this->saveGroup($request, $group);
    }

    public function updateGroup(Request $request, DoorGroup $group)
    {
        return $this->saveGroup($request, $group);
    }

    private function saveGroup(Request $request, DoorGroup $group)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('door_groups', 'name')->ignore($group->id)],
            'doors' => 'array',
            'doors.*' => 'exists:doors,id',
        ]);
        $new = ! $group->exists;
        $before = $new ? [] : $group->doors()->pluck('doors.id')->all();
        $group->fill(['name' => $data['name'], 'is_active' => $new || $request->boolean('is_active')])->save();
        $group->doors()->sync($data['doors'] ?? []);
        // Changing a group changes what its holders can open: keep what it was.
        Audit::log($new ? 'doors.group_added' : 'doors.group_changed', null, ['id' => $group->id, 'name' => $group->name,
            'doors_before' => $before, 'doors_after' => array_map('intval', $data['doors'] ?? []), 'active' => $group->is_active]);

        return back()->with('status', __('ui.saved'));
    }
}
