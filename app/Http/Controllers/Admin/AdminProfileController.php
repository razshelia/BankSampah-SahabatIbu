<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Support\CariTabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    /**
     * Tampilkan profil admin dan log aktivitas (F-44).
     */
    public function show(Request $request): View
    {
        $admin = Auth::user();

        $search = CariTabel::kata($request);

        $query = LogAktivitas::with('user')->latest();

        CariTabel::terapkan(
            $query,
            ['aksi', 'objek_tipe', 'ip_address'],
            $search,
            ['user' => ['users.name']]
        );

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.profile.show', compact('admin', 'logs', 'search'));
    }
}
