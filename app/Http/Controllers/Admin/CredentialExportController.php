<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CredentialExportController extends Controller
{
    public function show()
    {
        return view('admin.credentials', ['sections' => null]);
    }

    public function export(Request $request)
    {
        $request->validate(['password' => 'required|string']);

        if (! Hash::check($request->password, $request->user()->password)) {
            return back()->withErrors(['password' => 'Incorrect password.']);
        }

        $sections = Section::active()
            ->with(['students' => fn ($q) => $q->orderBy('full_name')])
            ->orderBy('name')
            ->get();

        return response()
            ->view('admin.credentials', ['sections' => $sections])
            ->header('Cache-Control', 'no-store');
    }
}
