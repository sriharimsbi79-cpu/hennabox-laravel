<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Stock;
use App\Models\StockMove;
use App\Models\Store;
use App\Support\AdminScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Owner: add, edit, close and delete stores. */
class StoreController extends Controller
{
    public function index(): View
    {
        return view('admin.stores', ['stores' => Store::query()->where('archived', false)->orderBy('sort')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $id = Str::slug($data['name']);
        $id = substr($id, 0, 40);
        if (strlen($id) < 2) {
            return back()->withInput()->with('error', 'Use letters in the store name.')->with('editing', 'new');
        }
        if ($same = Store::query()->find($id)) {
            return back()->withInput()->with('editing', 'new')->with('error', $same->archived
                ? 'A deleted store used this name. Please use a different name.'
                : 'A store with this name already exists.');
        }

        Store::create($data + ['id' => $id, 'archived' => false, 'sort' => (int) Store::max('sort') + 1]);

        return redirect()->route('admin.stores')->with('status', "{$data['name']} added.");
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        abort_if($store->archived, 404);
        $data = $this->validated($request, $store);
        $store->update($data);

        return redirect()->route('admin.stores')->with('status', "{$data['name']} saved.");
    }

    /**
     * Delete a store. A store with past orders or stock is archived instead,
     * so old orders keep its name. Either way its staff lose admin access.
     */
    public function destroy(Request $request, Store $store): RedirectResponse
    {
        $used = Order::query()->where('store_id', $store->id)->exists()
            || Stock::query()->where('location', $store->id)->exists()
            || StockMove::query()->where('from_location', $store->id)->orWhere('to_location', $store->id)->exists();

        DB::transaction(function () use ($store, $used) {
            Admin::query()->where('store_id', $store->id)->delete();
            $used ? $store->update(['archived' => true, 'active' => false]) : $store->delete();
        });

        if ($request->session()->get(AdminScope::SESSION_KEY) === $store->id) {
            $request->session()->put(AdminScope::SESSION_KEY, 'all');
        }

        return redirect()->route('admin.stores')->with('status', "{$store->name} deleted.");
    }

    private function validated(Request $request, ?Store $store = null): array
    {
        $request->merge(['maps_url' => trim((string) $request->input('maps_url')) ?: null]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'unique:stores,name'.($store ? ','.$store->id.',id' : '')],
            'address' => ['required', 'string', 'min:2', 'max:80'],
            'town' => ['required', 'string', 'max:40'],
            'pincode' => ['required', 'regex:/^\d{6}$/'],
            'maps_url' => ['nullable', 'string', 'max:500', 'starts_with:https://'],
        ], [
            'name.required' => 'Enter the store name.',
            'name.min' => 'Enter the store name.',
            'name.unique' => 'A store with this name already exists.',
            'address.*' => 'Enter a short address.',
            'town.required' => 'Enter the town.',
            'pincode.*' => 'Pincode must be 6 digits.',
            'maps_url.*' => 'Paste the full Google Maps link (starting with https://).',
        ]);

        return array_map(fn ($v) => is_string($v) ? trim($v) : $v, $data) + ['active' => $request->boolean('active')];
    }
}
