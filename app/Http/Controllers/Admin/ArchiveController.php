<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\Section;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ArchiveController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Archives/Index', [
            'archives' => Archive::with(['sections' => fn ($q) => $q->withCount('students')->orderBy('name')])
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'section_ids' => 'required|array|min:1',
            'section_ids.*' => 'integer|exists:sections,id',
        ]);

        $archive = Archive::create(['title' => $validated['title']]);

        Section::whereIn('id', $validated['section_ids'])->update(['archive_id' => $archive->id]);

        return back()->with('success', 'Sections archived.');
    }

    public function restore(Section $section)
    {
        $archiveId = $section->archive_id;

        $section->update(['archive_id' => null]);

        if ($archiveId && Section::where('archive_id', $archiveId)->doesntExist()) {
            Archive::whereKey($archiveId)->delete();
        }

        return back()->with('success', 'Section restored.');
    }
}
