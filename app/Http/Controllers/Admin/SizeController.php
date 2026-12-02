<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BoxSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Owner: box sizes and prices. The name cannot change later because orders use it. */
class SizeController extends Controller
{
    public function index(): View
    {
        return view('admin.sizes', ['sizes' => BoxSize::query()->orderBy('sort')->orderBy('grams')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['id' => preg_replace('/\s+/', ' ', trim((string) $request->input('id')))]);
        $data = $request->validate(['id' => ['required', 'string', 'min:2', 'max:30']] + $this->rules(), $this->messages() + ['id.*' => 'Enter the size name.']);

        if (BoxSize::query()->whereRaw('lower(id) = ?', [mb_strtolower($data['id'])])->exists()) {
            return back()->withInput()->with('editing', 'new')->with('error', 'This size already exists.');
        }

        BoxSize::create($this->clean($data, $request) + ['id' => $data['id'], 'sort' => (int) BoxSize::max('sort') + 1]);

        return redirect()->route('admin.sizes')->with('status', "{$data['id']} added.");
    }

    public function update(Request $request, BoxSize $size): RedirectResponse
    {
        $size->update($this->clean($request->validate($this->rules(), $this->messages()), $request));

        return redirect()->route('admin.sizes')->with('status', "{$size->id} saved.");
    }

    private function rules(): array
    {
        return [
            'grams' => ['required', 'integer', 'min:1', 'max:5000'],
            'price' => ['required', 'integer', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:160'],
        ];
    }

    private function messages(): array
    {
        return ['grams.*' => 'Enter the grams (a whole number).', 'price.*' => 'Enter the price in rupees (a whole number).'];
    }

    private function clean(array $data, Request $request): array
    {
        return [
            'grams' => (int) $data['grams'], 'price' => (int) $data['price'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'active' => $request->boolean('active'),
        ];
    }
}
