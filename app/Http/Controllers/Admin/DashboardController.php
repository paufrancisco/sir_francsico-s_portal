<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Grade;
use App\Models\GradeCorrection;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\StudentLoginLog;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $sections = Section::active()->withCount('students')->get()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'subject' => $s->subject,
            'schedule' => $s->schedule,
            'students_count' => $s->students_count,
            'grades_computed' => ! is_null($s->grades_computed_at),
        ]);

        $announcements = Announcement::with('sections')->latest()->take(5)->get()->map(fn ($a) => [
            'id' => $a->id,
            'title' => $a->title,
            'body' => $a->body,
            'is_global' => $a->is_global,
            'section_ids' => $a->sections->pluck('id'),
            'target' => $a->is_global ? 'All sections' : $a->sections->pluck('name')->implode(', '),
            'created_at' => $a->created_at,
        ]);

        $periodLabels = ['prelim' => 'Prelim', 'midterm' => 'Midterm', 'prefinal' => 'Prefinals', 'finals' => 'Finals'];
        $sectionsWithGrades = Grade::query()
            ->whereNotNull('period')
            ->select('period', 'section_id')
            ->distinct()
            ->get()
            ->groupBy('period');

        // A period counts as done for a section once it has at least one grade
        $periodProgress = collect($periodLabels)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'done' => $sectionsWithGrades->get($key, collect())->count(),
            'total' => $sections->count(),
        ])->values();

        // Same rule as the section page: the latest record per student decides the status.
        $statusOf = function ($r) {
            if ($r->type === 'confirmed') {
                return 'confirmed';
            }
            if ($r->status === 'pending') {
                return 'pending';
            }
            if ($r->decision === 'rejected') {
                return 'rejected';
            }

            return null; // approved rechecks are not counted
        };

        $statusByPeriod = GradeCorrection::whereNotNull('period')
            ->where('archived', false)
            ->latest()->latest('id')
            ->get()
            ->groupBy('period')
            ->map(fn ($rows) => $rows->unique('student_id')->map($statusOf)->filter()->countBy());

        $periodProgress = $periodProgress->map(function ($p) use ($statusByPeriod) {
            $counts = $statusByPeriod->get($p['key'], collect());

            return $p + [
                'confirmed' => $counts->get('confirmed', 0),
                'pending' => $counts->get('pending', 0),
                'rejected' => $counts->get('rejected', 0),
            ];
        })->values();

        $recentLogins = StudentLoginLog::with('student.section')
            ->latest('created_at')->latest('id')->take(5)->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'name' => $l->student?->full_name ?? $l->student_number,
                'section' => $l->student?->section?->name,
                'source' => $l->source,
                'success' => $l->success,
                'created_at' => $l->created_at,
            ]);

        $recentActivity = StudentActivity::with('student.section')
            ->latest('created_at')->latest('id')->take(50)->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->student?->full_name ?? 'Unknown student',
                'section' => $a->student?->section?->name,
                'type' => $a->type,
                'period' => $a->meta['period'] ?? null,
                'summary' => $a->summary,
                'created_at' => $a->created_at,
            ]);

        // Latest record per student (any period) decides the status.
        $statusBySection = GradeCorrection::whereNotNull('section_id')
            ->where('archived', false)
            ->latest()->latest('id')
            ->get()
            ->groupBy('section_id')
            ->map(fn ($rows) => $rows->unique('student_id')->map($statusOf)->filter()->countBy());

        $statusBySectionPeriod = GradeCorrection::whereNotNull('section_id')
            ->whereNotNull('period')
            ->where('archived', false)
            ->latest()->latest('id')
            ->get()
            ->groupBy('section_id')
            ->map(fn ($rows) => $rows->groupBy('period')->map(
                fn ($periodRows) => $periodRows->unique('student_id')->map($statusOf)->filter()->countBy()
            ));

        $confirmations = $sections->map(function ($s) use ($statusBySection, $statusBySectionPeriod, $periodLabels) {
            $counts = $statusBySection->get($s['id'], collect());
            $periodCounts = $statusBySectionPeriod->get($s['id'], collect());
            $periods = collect($periodLabels)->map(function ($label, $key) use ($periodCounts) {
                $pc = $periodCounts->get($key, collect());

                return [
                    'confirmed' => $pc->get('confirmed', 0),
                    'pending' => $pc->get('pending', 0),
                    'rejected' => $pc->get('rejected', 0),
                ];
            });

            return [
                'id' => $s['id'],
                'name' => $s['name'],
                'confirmed' => $counts->get('confirmed', 0),
                'pending' => $counts->get('pending', 0),
                'rejected' => $counts->get('rejected', 0),
                'total' => $s['students_count'],
                'periods' => $periods,
            ];
        })->values();

        $periodWeights = ['prelim' => 0.20, 'midterm' => 0.20, 'prefinal' => 0.20, 'finals' => 0.40];
        $categoryWeights = ['long_quiz' => 0.20, 'tp' => 0.30, 'exam' => 0.50];
        $passingMark = 59.5;

        $gradesBySectionPeriod = Grade::whereNotNull('period')->get()->groupBy(['section_id', 'period']);
        $studentsBySection = Student::orderBy('full_name')->get(['id', 'section_id', 'full_name'])->groupBy('section_id');

        $failures = $sections->mapWithKeys(function ($s) use ($periodWeights, $categoryWeights, $passingMark, $gradesBySectionPeriod, $studentsBySection) {
            $periodTotals = [];

            foreach (array_keys($periodWeights) as $period) {
                $periodGrades = $gradesBySectionPeriod->get($s['id'], collect())->get($period, collect());
                $items = $periodGrades->unique(fn ($g) => $g->category . '|' . $g->title);

                foreach ($periodGrades->groupBy('student_id') as $studentId => $studentGrades) {
                    $weighted = 0;

                    foreach ($categoryWeights as $category => $weight) {
                        $catItems = $items->where('category', $category);

                        if ($catItems->isEmpty()) {
                            continue;
                        }

                        $avg = $catItems->map(function ($item) use ($studentGrades) {
                            $g = $studentGrades->first(fn ($x) => $x->category === $item->category && $x->title === $item->title);

                            return $g && $g->max_score > 0 ? ($g->score / $g->max_score) * 100 : 0;
                        })->avg();

                        $weighted += $avg * $weight;
                    }

                    $periodTotals[$period][$studentId] = round($weighted, 2);
                }
            }

            $result = ['prelim' => [], 'midterm' => [], 'prefinal' => [], 'finals' => [], 'final' => []];

            foreach ($studentsBySection->get($s['id'], collect()) as $student) {
                $finalSum = 0;
                $complete = true;

                foreach ($periodWeights as $period => $weight) {
                    $total = $periodTotals[$period][$student->id] ?? null;

                    if ($total === null) {
                        $complete = false;
                        continue;
                    }

                    if ($total < $passingMark) {
                        $result[$period][] = ['name' => $student->full_name, 'grade' => $total];
                    }

                    $finalSum += $total * $weight;
                }

                if ($complete && round($finalSum, 2) < $passingMark) {
                    $result['final'][] = ['name' => $student->full_name, 'grade' => round($finalSum, 2)];
                }
            }

            foreach ($result as $key => $list) {
                $result[$key] = collect($list)->sortBy('grade')->values();
            }

            return [$s['id'] => $result];
        });

        return Inertia::render('Admin/Dashboard', [
            'sections' => $sections,
            'announcements' => $announcements,
            'allSections' => Section::active()->orderBy('name')->get(['id', 'name', 'subject']),
            'periodProgress' => $periodProgress,
            'confirmations' => $confirmations,
            'failures' => $failures,
            'recentLogins' => $recentLogins,
            'recentActivity' => $recentActivity,
        ]);
    }
}