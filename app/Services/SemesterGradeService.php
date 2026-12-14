<?php

namespace App\Services;

use App\Enums\TrimesterEnum;
use Illuminate\Database\Capsule\Manager as DB;

/**
 * Recalcula y guarda la nota de semestre (sem1/sem2) y la nota final en `padres`.
 */
class SemesterGradeService
{
    public static function recalculate(
        string $ss,
        string $subjectCode,
        string|int $year,
        TrimesterEnum $trimester,
        bool $sumTrimester
    ): void {
        $semester = match ($trimester) {
            TrimesterEnum::FIRST, TrimesterEnum::SECOND => ['sem1', 'nota1', 'nota2'],
            TrimesterEnum::THIRD, TrimesterEnum::FOURTH => ['sem2', 'nota3', 'nota4'],
            default => null,
        };
        // Verano no forma parte de los semestres
        if ($semester === null) {
            return;
        }
        [$semColumn, $firstNote, $secondNote] = $semester;

        $where = [
            ['ss', $ss],
            ['curso', $subjectCode],
            ['year', $year],
        ];
        $row = DB::table('padres')->where($where)->first();
        if (!$row) {
            return;
        }

        if ($sumTrimester) {
            // Trimestres acumulativos: el semestre solo se calcula en el 2do y 4to trimestre
            if ($trimester !== TrimesterEnum::SECOND && $trimester !== TrimesterEnum::FOURTH) {
                return;
            }
            $semNote = self::filled($row->{$secondNote}) ? (string) round((float) $row->{$secondNote}) : '';
        } else {
            $semNote = self::average([$row->{$firstNote}, $row->{$secondNote}]);
        }

        // CBTM: con peso 1 no se muestra el promedio del semestre
        if (__ONLY_CBTM__ && (float) $row->peso === 1.0) {
            $semNote = '';
        }

        $sem1 = $semColumn === 'sem1' ? $semNote : $row->sem1;
        $sem2 = $semColumn === 'sem2' ? $semNote : $row->sem2;

        DB::table('padres')->where($where)->update([
            $semColumn => $semNote,
            'final' => self::average([$sem1, $sem2]),
        ]);
    }

    private static function filled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    /**
     * Promedio redondeado de los valores no vacíos; '' si no hay ninguno.
     */
    private static function average(array $values): string
    {
        $values = array_filter($values, self::filled(...));
        return $values ? (string) round(array_sum(array_map('floatval', $values)) / count($values)) : '';
    }
}
