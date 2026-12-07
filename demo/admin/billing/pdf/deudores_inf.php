<?php

if (($_POST['gru'] ?? 'A') === 'B') {
    include 'deudores_inf_2.php';
    exit;
}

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
        $this->Cell(0, 5, __('INFORME DE DEUDORES POR GRADO') . ' ' . SchoolService::getCurrentYear(), 0, 0, 'C');
        $this->Ln(12);
    }
}

/* ------------------------------- Datos ------------------------------- */

// Todos los estudiantes activos del año, agrupados por grado
$studentsByGrade = DebtorsQuery::students()->groupBy('grado');

// Deuda pendiente por estudiante y mes: $debts[ss][mes] = monto (> 0)
$debts = DebtorsQuery::debtsByStudent($selectedMonths, $code, $date);

/* ------------------------------- PDF ------------------------------- */

$pdf = new nPDF($orientation, 'mm', $pageSize);
$pdf->SetTitle(__('INFORME DE DEUDORES POR GRADO') . ' ' . $year);
$pdf->Fill();
$pdf->AliasNbPages();

$money = fn (float $amount): string => $amount > 0 ? number_format($amount, 2) : '';

// $gradeTotals[grado][mes] = total del grado en ese mes
$gradeTotals = [];

foreach ($studentsByGrade as $grade => $students) {
    $monthTotals = array_fill_keys($selectedMonths, 0.0);

    // Encabezado
    $pdf->AddPage();
    $pdf->SetFont('Times', '', 11);
    $pdf->Cell(0, 5, __('GRADO') . ": $grade");
    $pdf->Cell(0, 5, __('FECHA') . ': ' . date('d-m-Y'), 0, 1, 'R');

    $pdf->Cell(95, 5, __('NOMBRE ESTUDIANTE'), 1, 0, 'C', true);
    if ($showMonths) {
        foreach ($selectedMonths as $month) {
            $pdf->Cell(16, 5, strtoupper($months[$month]), 1, 0, 'C', true);
        }
    }
    $pdf->Cell(16, 5, __('TOTAL'), 1, 1, 'C', true);

    // Filas: solo estudiantes con deuda
    foreach ($students as $student) {
        $studentDebts = $debts[$student->ss] ?? [];
        if ($studentDebts === []) {
            continue;
        }

        $pdf->Cell(15, 5, $student->id, 1, 0, 'C');
        $pdf->Cell(80, 5, "$student->apellidos $student->nombre", 1);
        foreach ($selectedMonths as $month) {
            $amount = $studentDebts[$month] ?? 0.0;
            $monthTotals[$month] += $amount;
            if ($showMonths) {
                $pdf->Cell(16, 5, $money($amount), 1, 0, 'R');
            }
        }
        $pdf->Cell(16, 5, $money(array_sum($studentDebts)), 1, 1, 'R');
    }

    // Total del grado
    $pdf->Cell(95, 5, __('TOTAL') . ':', 1, 0, 'R');
    if ($showMonths) {
        foreach ($monthTotals as $amount) {
            $pdf->Cell(16, 5, $money($amount), 1, 0, 'R');
        }
    }
    $pdf->Cell(16, 5, number_format(array_sum($monthTotals), 2), 1, 1, 'R');

    $gradeTotals[$grade] = $monthTotals;
}

/* ------------------------- Resumen por grado ------------------------- */

$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(15, 5, __('GRADO'), 1, 0, 'C', true);
if ($showMonths) {
    foreach ($selectedMonths as $month) {
        $pdf->Cell(14, 5, strtoupper($months[$month]), 1, 0, 'C', true);
    }
}
$pdf->Cell(20, 5, __('TOTAL'), 1, 1, 'C', true);

$grandMonthTotals = array_fill_keys($selectedMonths, 0.0);
foreach ($gradeTotals as $grade => $monthTotals) {
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(15, 5, $grade, 1, 0, 'C');
    $pdf->SetFont('Arial', '', 8);
    foreach ($monthTotals as $month => $amount) {
        $grandMonthTotals[$month] += $amount;
        if ($showMonths) {
            $pdf->Cell(14, 5, number_format($amount, 2), 1, 0, 'R');
        }
    }
    $pdf->Cell(20, 5, number_format(array_sum($monthTotals), 2), 1, 1, 'R');
}

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(15, 5, __('TOTAL') . ':', 1, 0, 'R');
$pdf->SetFont('Arial', 'B', 8);
if ($showMonths) {
    foreach ($grandMonthTotals as $amount) {
        $pdf->Cell(14, 5, number_format($amount, 2), 1, 0, 'R');
    }
}
$pdf->Cell(20, 5, number_format(array_sum($grandMonthTotals), 2), 1, 1, 'R');

$pdf->Output();
