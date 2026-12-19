<?php

namespace App\Support;

use App\Models\Grade;

class FinalGradeCalculator
{
    public const PERIOD_WEIGHTS = ['prelim' => 0.20, 'midterm' => 0.20, 'prefinal' => 0.20, 'finals' => 0.40];

    public const CATEGORY_WEIGHTS = ['long_quiz' => 0.20, 'tp' => 0.30, 'exam' => 0.50];

    public const PASSING_MARK = 59.5;

    public static function forSection(int $sectionId): array
    {
        $byPeriod = Grade::where('section_id', $sectionId)
            ->whereNotNull('period')
            ->get()
            ->groupBy('period');

        $totals = [];

        foreach (self::PERIOD_WEIGHTS as $period => $weight) {
            $grades = $byPeriod->get($period, collect());
            $items = $grades->unique(fn ($g) => $g->category . '|' . $g->title);

            foreach ($grades->groupBy('student_id') as $studentId => $studentGrades) {
                $totals[$studentId][$period] = self::periodTotal($items, $studentGrades);
            }
        }

        $result = [];

        foreach ($totals as $studentId => $periods) {
            $final = null;

            if (count($periods) === count(self::PERIOD_WEIGHTS)) {
                $sum = 0;

                foreach (self::PERIOD_WEIGHTS as $period => $weight) {
                    $sum += $periods[$period] * $weight;
                }

                $final = round($sum, 2);
            }

            $result[$studentId] = [
                'periods' => $periods,
                'final' => $final,
                'equivalent' => $final !== null ? self::transmute($final) : null,
            ];
        }

        return $result;
    }

    public static function transmute(float $grade): float
    {
        $table = [
            [97.5, 1.0],
            [94.5, 1.25],
            [91.5, 1.5],
            [86.5, 1.75],
            [81.5, 2.0],
            [76.0, 2.25],
            [70.5, 2.5],
            [65.0, 2.75],
            [59.5, 3.0],
        ];

        foreach ($table as [$min, $eq]) {
            if ($grade >= $min) {
                return $eq;
            }
        }

        return 5.0;
    }

    private static function periodTotal($items, $studentGrades): float
    {
        $weighted = 0;

        foreach (self::CATEGORY_WEIGHTS as $category => $weight) {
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

        return round($weighted, 2);
    }
}
