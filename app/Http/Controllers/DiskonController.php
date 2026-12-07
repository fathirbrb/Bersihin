<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiskonController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);
        $data = $request->validate([
            'kode' => ['required', 'alpha_dash', 'max:30', Rule::unique('diskon', 'kode')->ignore($request->route('diskon'))],
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:0|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_berakhir' => 'required|date|after_or_equal:tanggal_mulai',
            'paket_layanan_id' => 'nullable|exists:paket_layanan,id',
        ]);

        Diskon::create($data + ['aktif' => $request->boolean('aktif')]);

        return redirect()->route('admin.paket.index')->with('success', 'Kode promo dibuat.');
    }

    public function update(Request $request, Diskon $diskon): RedirectResponse
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);
        $data = $request->validate([
            'kode' => ['required', 'alpha_dash', 'max:30', Rule::unique('diskon', 'kode')->ignore($request->route('diskon'))],
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:0|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_berakhir' => 'required|date|after_or_equal:tanggal_mulai',
            'paket_layanan_id' => 'nullable|exists:paket_layanan,id',
        ]);

        $diskon->update($data + ['aktif' => $request->boolean('aktif')]);

        return redirect()->route('admin.paket.index')->with('success', 'Kode promo diubah.');
    }

    public function destroy(Diskon $diskon): RedirectResponse
    {
        $diskon->delete();

        return redirect()->route('admin.paket.index')->with('success', 'Kode promo dihapus.');
    }
}