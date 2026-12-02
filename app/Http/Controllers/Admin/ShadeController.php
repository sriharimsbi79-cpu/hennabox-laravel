<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Owner: shades. The name cannot change later because orders use it. */
class ShadeController extends Controller
{
    public function index(): View
    {
        return view('admin.shades', ['shades' => Shade::query()->orderBy('sort')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['id' => preg_replace('/\s+/', ' ', trim((string) $request->input('id')))]);
        $data = $request->validate([
            'id' => ['required', 'string', 'min:2', 'max:40'],
        ] + $this->rules(), $this->messages() + ['id.*' => 'Enter the shade name.']);

        if (Shade::query()->whereRaw('lower(id) = ?', [mb_strtolower($data['id'])])->exists()) {
            return back()->withInput()->with('editing', 'new')->with('error', 'This shade already exists.');
        }

        Shade::create($this->clean($data, $request) + ['id' => $data['id'], 'sort' => (int) Shade::max('sort') + 1]);

        return redirect()->route('admin.shades')->with('status', "{$data['id']} added.");
    }

    public function update(Request $request, Shade $shade): RedirectResponse
    {
        $shade->update($this->clean($request->validate($this->rules(), $this->messages()), $request));

        return redirect()->route('admin.shades')->with('status', "{$shade->id} saved.");
    }

    private function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:40'], 'hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']];
    }

    private function messages(): array
    {
        return ['hex.*' => 'Pick a colour.'];
    }

    private function clean(array $data, Request $request): array
    {
        return ['note' => trim((string) ($data['note'] ?? '')), 'hex' => strtolower($data['hex']), 'active' => $request->boolean('active')];
    }
}
