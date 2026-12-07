<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiskonController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:0|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_berakhir' => 'required|date|after_or_equal:tanggal_mulai',
            'paket_layanan_id' => 'nullable|exists:paket_layanan,id',
        ]);

        Diskon::create($data + ['aktif' => $request->boolean('aktif', true)]);

        return redirect()->route('admin.paket.index')->with('success', 'Diskon dibuat.');
    }

    public function update(Request $request, Diskon $diskon): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'persen' => 'required|integer|min:0|max:100',
            'tanggal_mulai' => 'required|date',
            'tanggal_berakhir' => 'required|date|after_or_equal:tanggal_mulai',
            'paket_layanan_id' => 'nullable|exists:paket_layanan,id',
        ]);

        $diskon->update($data + ['aktif' => $request->boolean('aktif')]);

        return redirect()->route('admin.paket.index')->with('success', 'Diskon diubah.');
    }

    public function destroy(Diskon $diskon): RedirectResponse
    {
        $diskon->delete();

        return redirect()->route('admin.paket.index')->with('success', 'Diskon dihapus.');
    }
}