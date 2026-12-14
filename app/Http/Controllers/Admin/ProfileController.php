<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WarehouseItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $showOutsideStock = $user->canManageWarehouseVisibility() ? WarehouseItem::showsOutsideStock() : null;

        return view('profile.index', compact('user', 'showOutsideStock'));
    }

    /**
     * Update user theme preference
     */
    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|string|in:theme-default,theme-matcha,theme-cyber,theme-monochrome,theme-twilight,theme-ocean,theme-sunset,theme-pine,theme-sakura',
        ]);

        $user = auth()->user();
        $user->theme = $request->theme;
        $user->save();

        return redirect()->back()->with('success', 'Tema tampilan berhasil diperbarui.');
    }
}
