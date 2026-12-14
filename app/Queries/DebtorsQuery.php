<?php

namespace App\Queries;

use App\Models\Payment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * Datos compartidos por los informes de deudores (por grado y por familia),
 * para que ambos informes calculen exactamente los mismos totales.
 */
class DebtorsQuery
{
    /** Meses del año escolar en orden (agosto → julio). */
    public const array MONTHS = [
        '08' => 'ago',
        '09' => 'sep',
        '10' => 'oct',
        '11' => 'nov',
        '12' => 'dic',
        '01' => 'ene',
        '02' => 'feb',
        '03' => 'mar',
        '04' => 'abr',
        '05' => 'may',
        '06' => 'jun',
        '07' => 'jul',
    ];

    /** Código de pago excluido cuando se piden "Todos" los conceptos. */
    private const int EXCLUDED_CODE = 711;

    /**
     * Filtra los meses recibidos del formulario: solo valores válidos, en orden escolar.
     *
     * @return list<string>
     */
    public static function selectedMonths(mixed $input): array
    {
        return array_values(array_intersect(array_keys(self::MONTHS), (array) $input));
    }

    /**
     * Estudiantes activos del año actual (activo != 'B'), ordenados por grado, apellidos y nombre.
     *
     * @return Collection<int, Student>
     */
    public static function students(): Collection
    {
        return Student::withUnerolled()
            ->withoutGlobalScope('lastName')
            ->where('activo', '!=', 'B')
            ->orderBy('grado')
            ->orderBy('apellidos')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Deuda pendiente por estudiante y mes. Los saldos se suman por estudiante y mes,
     * y solo se devuelven los positivos (un saldo a favor no resta de otro mes).
     *
     * @param list<string> $months
     * @return array<string, array<string, float>> [ss => [mes => monto]]
     */
    public static function debtsByStudent(array $months, string $code, string $untilDate): array
    {
        if ($months === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($months), '?'));

        $balances = Payment::query()
            ->selectRaw("ss, DATE_FORMAT(fecha_d, '%m') AS month, SUM(deuda - pago) AS balance")
            ->where('baja', '')
            ->where('fecha_d', '<=', $untilDate)
            ->when(
                $code === 'Todos',
                fn($query) => $query->where('codigo', '!=', self::EXCLUDED_CODE),
                fn($query) => $query->where('codigo', $code),
            )
            ->whereRaw("DATE_FORMAT(fecha_d, '%m') IN ($placeholders)", $months)
            ->groupBy('ss', 'month')
            ->get();

        $debts = [];
        foreach ($balances as $balance) {
            if ($balance->balance > 0) {
                $debts[$balance->ss][$balance->month] = (float) $balance->balance;
            }
        }

        return $debts;
    }
}
