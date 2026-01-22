<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Panchayat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PanchayatController extends Controller
{
    public function index()
    {
        $panchayats = Panchayat::with(['admin', 'students'])->latest('created_at')->get();
        return view('admin.panchayats.index', compact('panchayats'));
    }

    public function create()
    {
        return view('admin.panchayats.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        Panchayat::create([
            'name' => $validated['name'],
            'admin_id' => Auth::id(),
        ]);

        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat created successfully.');
    }

    public function show(Panchayat $panchayat)
    {
        $panchayat->load(['admin', 'students']);
        return view('admin.panchayats.show', compact('panchayat'));
    }

    public function edit(Panchayat $panchayat)
    {
        return view('admin.panchayats.edit', compact('panchayat'));
    }

    public function update(Request $request, Panchayat $panchayat)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $panchayat->update($validated);

        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat updated successfully.');
    }

    public function destroy(Panchayat $panchayat)
    {
        $panchayat->delete();
        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat deleted successfully.');
    }
}
