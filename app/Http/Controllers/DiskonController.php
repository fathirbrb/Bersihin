<?php

namespace App\Http\Controllers;

use App\Models\Diskon;
use App\Models\PaketLayanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiskonController extends Controller
{
    public function index(): View
    {
        $diskon = Diskon::with('paket')->latest()->get();

        return view('admin.diskon.index', compact('diskon'));
    }

    public function create(): View
    {
        $pakets = PaketLayanan::orderBy('nama')->get();

        return view('admin.diskon.create', compact('pakets'));
    }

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

        return redirect()->route('admin.diskon.index')->with('success', 'Diskon dibuat.');
    }

    public function edit(Diskon $diskon): View
    {
        $pakets = PaketLayanan::orderBy('nama')->get();

        return view('admin.diskon.edit', compact('diskon', 'pakets'));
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

        return redirect()->route('admin.diskon.index')->with('success', 'Diskon diubah.');
    }

    public function destroy(Diskon $diskon): RedirectResponse
    {
        $diskon->delete();

        return redirect()->route('admin.diskon.index')->with('success', 'Diskon dihapus.');
    }
}