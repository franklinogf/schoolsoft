<?php

require_once __DIR__ . '/../../../app.php';

use App\Queries\DebtorsQuery;
use App\Services\SchoolService;
use Classes\PDF;
use Classes\Session;

Session::is_logged();

$year = SchoolService::getCurrentYear();
$date = date('Y-m-d');

$months = DebtorsQuery::MONTHS;
$selectedMonths = DebtorsQuery::selectedMonths($_POST['months'] ?? []);
$code = $_POST['desc'] ?? 'Todos';
$showMonths = ($_POST['cct'] ?? '') == 1;
$orientation = $_POST['pag'] ?? 'P';
$pageSize = $_POST['pag1'] ?? 'Letter';

class nPDF extends PDF
{
    public function Header()
    {
        parent::Header();
        $this->Ln(12);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 5, __('INFORME DE DEUDORES POR FAMILIA') . ' ' . SchoolService::getCurrentYear(), 0, 0, 'C');
        $this->Ln(12);
    }
}

/* ------------------------------- Datos ------------------------------- */

// Estudiantes activos agrupados por cuenta de familia (columna `id` de `year`).
// Se usa el valor crudo porque el accessor `id` devuelve `mt` en algunos tenants.
$studentsByFamily = DebtorsQuery::students()
    ->groupBy(fn ($student) => (string) $student->getRawOriginal('id'))
    ->sortKeys(SORT_NATURAL);

// Misma deuda por estudiante que el informe por grado, así los totales coinciden.
$debts = DebtorsQuery::debtsByStudent($selectedMonths, $code, $date);

/* ------------------------------- PDF ------------------------------- */

$pdf = new nPDF($orientation, 'mm', $pageSize);
$pdf->SetTitle(__('INFORME DE DEUDORES POR FAMILIA') . ' ' . $year);
$pdf->Fill();
$pdf->AliasNbPages();
$pdf->AddPage();

$money = fn (float $amount): string => $amount > 0 ? number_format($amount, 2) : '';

// Encabezado
$pdf->SetFont('Times', '', 11);
$pdf->Cell(0, 5, __('FECHA') . ': ' . date('d-m-Y'), 0, 1, 'R');
$pdf->Cell(95, 5, __('FAMILIA'), 1, 0, 'C', true);
if ($showMonths) {
    foreach ($selectedMonths as $month) {
        $pdf->Cell(16, 5, strtoupper($months[$month]), 1, 0, 'C', true);
    }
}
$pdf->Cell(16, 5, __('TOTAL'), 1, 1, 'C', true);

// Filas: una por familia con deuda (suma de la deuda de sus estudiantes)
$monthTotals = array_fill_keys($selectedMonths, 0.0);

foreach ($studentsByFamily as $familyId => $members) {
    $familyDebts = array_fill_keys($selectedMonths, 0.0);
    foreach ($members as $student) {
        foreach ($debts[$student->ss] ?? [] as $month => $amount) {
            $familyDebts[$month] += $amount;
        }
    }

    $familyTotal = array_sum($familyDebts);
    if ($familyTotal <= 0) {
        continue;
    }

    $familyName = $members->sortBy([['apellidos', 'asc'], ['nombre', 'asc']])->first()->apellidos;

    $pdf->Cell(15, 5, $familyId, 1, 0, 'C');
    $pdf->Cell(80, 5, $familyName, 1);
    foreach ($familyDebts as $month => $amount) {
        $monthTotals[$month] += $amount;
        if ($showMonths) {
            $pdf->Cell(16, 5, $money($amount), 1, 0, 'R');
        }
    }
    $pdf->Cell(16, 5, $money($familyTotal), 1, 1, 'R');
}

/* -------------------------- Resumen por mes -------------------------- */

$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);
foreach ($selectedMonths as $month) {
    $pdf->Cell(15, 5, strtoupper($months[$month]), 1, 0, 'C', true);
}
$pdf->Cell(18, 5, __('TOTAL'), 1, 1, 'C', true);

$pdf->SetFont('Arial', 'B', 8);
foreach ($monthTotals as $amount) {
    $pdf->Cell(15, 5, number_format($amount, 2), 1, 0, 'R');
}
$pdf->Cell(18, 5, number_format(array_sum($monthTotals), 2), 1, 1, 'R');

$pdf->Output();
