<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ArkanaApi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Staff accounts the admin creates: marketing, and management (pimpinan)
 * who can see every page but change nothing.
 */
class MarketingController extends Controller
{
    public function __construct(private ArkanaApi $api) {}

    public function index()
    {
        return view('pages.admin.marketing', [
            'accounts' => $this->api->get('admin/marketing'),
            'managementAccounts' => $this->api->get('admin/management'),
        ]);
    }

    /**
     * Creates the account for the chosen role. The API validates it; its
     * 422 errors (taken username, short password) come back as form errors.
     */
    public function store(Request $request)
    {
        $request->validate([
            'role' => ['nullable', Rule::in(['marketing', 'management'])],
            'username' => 'required|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        $management = $request->input('role') === 'management';

        $akun = $this->api->post($management ? 'admin/management' : 'admin/marketing', [
            'username' => $request->input('username'),
            'password' => $request->input('password'),
            'nama' => $request->input('nama'),
            'no_telp' => $request->input('no_telp'),
        ]);

        return redirect()->route('admin.marketing')->with('success', $management
            ? "Akun management {$akun['username']} berhasil dibuat. Akun ini hanya dapat melihat data (monitoring)."
            : "Akun marketing {$akun['username']} berhasil dibuat. Berikan username dan password ke yang bersangkutan.");
    }
}
