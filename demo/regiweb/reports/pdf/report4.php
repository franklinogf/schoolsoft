<?php
require_once __DIR__ . '/../../../app.php';

use App\Models\Admin;
use App\Models\Classes;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\SchoolService;

use Classes\PDF;
use Classes\Session;
use Illuminate\Database\Capsule\Manager as DB;
use Classes\Util;

Session::is_logged();
global $_class;
global $_trimester;
global $_report;
global $_title;
global $_table;
$summer = ($_report === 'V-Nota') ? '2' : false;
$schoolInfo = Admin::primaryAdmin();
$year = SchoolService::getCurrentYear();
$teacher = Teacher::find(Session::id());
$data = DB::table($_table)->where([
    ['curso', $_class],
    ['year', $year],
    ['id', Session::id()],
    ['verano', $summer]
])->orderBy('apellidos')->first();

$students = Classes::query()->table($_table)->ofClass($_class)->get();

$columns = [
    // [0] sutri "NO" (trimestres acumulativos), [1] el resto; sem1/sem2 se guardan en enterGrades
    "Semestre-1" => [
        ["nota1", "con1", "nota2", "con2", "ex1", "nota2"],
        ["nota1", "con1", "nota2", "con2", "ex1", "sem1"]
    ],
    "Semestre-2" => [
        ["nota3", "con3", "nota4", "con4", "ex2", "nota4"],
        ["nota3", "con3", "nota4", "con4", "ex2", "sem2"]
    ],
    "V-Nota" => ['not1', 'not2', 'not3', 'not4', 'not5', 'not6', 'not9', 'not10', 'tpa1', 'por1', 'nota1', 'con1', 'aus1', 'tar1', 'com1']
];

$titles = [
    "Semestre-1" => ["T-1", "C-1", "T-2", "C-2", 'Exa', 'Nota'],
    "Semestre-2" => ["T-3", "C-3", "T-4", "C-4", 'Exa', 'Nota'],
    "V-Nota" => [
        'es' => ['N1', 'N2', 'N3', 'N4', 'N5', 'N6', 'N7', 'Bn', 'TPA', '%', 'Nta', 'Con', 'Au', 'Ta', 'Com'],
        'en' => ['G1', 'G2', 'G3', 'G4', 'G5', 'G6', 'G7', 'Bn', 'TPA', '%', 'GRD', 'Con', 'Au', 'Ta', 'Com'],
    ]
];



$pdf = new PDF();
$pdf->footer = false;
$pdf->SetLeftMargin(5);
$pdf->AddPage();
$pdf->SetTitle($lang->translation($_title));
$pdf->Fill();

$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 5, $lang->translation($_title), 0, 1, 'C');
$pdf->Ln(3);
$pdf->Cell(50, 5, $lang->translation("Profesor"), 1, 0, 'C', true);
$pdf->Cell(18, 5, $lang->translation("Curso"), 1, 0, 'C', true);
$pdf->Cell(40, 5, $lang->translation("Descripción"), 1, 0, 'C', true);
$pdf->Cell(20, 5, $lang->translation("Creditos"), 1, 0, 'C', true);
$pdf->Cell(20, 5, $lang->translation("Total Est."), 1, 0, 'C', true);
$pdf->Cell(25, 5, $lang->translation("Trimestre"), 1, 0, 'C', true);
$pdf->Cell(25, 5, $lang->translation("Fecha"), 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 7);
$pdf->Cell(50, 5, $teacher->fullName, 1, 0, 'C');
$pdf->Cell(18, 5, $data->curso, 1, 0, 'C');
$pdf->Cell(40, 5, $data->descripcion, 1, 0, 'C');
$pdf->Cell(20, 5, number_format(0, 2), 1, 0, 'C');
$pdf->Cell(20, 5, $students->count(), 1, 0, 'C');
$pdf->Cell(25, 5, $lang->trimesterTranslation($_trimester), 1, 0, 'C');
$pdf->Cell(25, 5, Util::formatDate(Util::date()), 1, 1, 'C');

$pdf->Ln(3);

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(50, 5, $lang->translation("Apellidos"), 1, 0, 'C', true);
$pdf->Cell(40, 5, $lang->translation("Nombre"), 1, 0, 'C', true);
$_titles = $_report === 'V-Nota' ? $titles[$_report][__LANG] : $titles[$_report];
foreach ($_titles as $index => $title) {
    if (count($_titles) === ($index + 1)) {
        $pdf->Cell(10, 5, $title, 1, 1, 'C', true);
    } else {
        $pdf->Cell(7, 5, $title, 1, 0, 'C', true);
    }
}

$pdf->SetFont('Arial', '', 7);
foreach ($students as $student) {
    $pdf->Cell(50, 5, $student->apellidos, 1);
    $pdf->Cell(40, 5, $student->nombre, 1);
    if ($_report === 'V-Nota') {
        foreach ($columns[$_report] as $index => $column) {
            if (count($columns[$_report]) === ($index + 1)) {
                $pdf->Cell(10, 5, $student->{$column}, 1, 1, 'C');
            } else {
                $pdf->Cell(7, 5, $student->{$column}, 1, 0, 'C');
            }
        }
    } else {
        $number = $schoolInfo->sutri === "NO" ? 0 : 1;
        foreach ($columns[$_report][$number] as $index => $column) {
            if (count($columns[$_report][$number]) === ($index + 1)) {
                $pdf->Cell(10, 5, $student->{$column}, 1, 1, 'C');
            } else {
                $pdf->Cell(7, 5, $student->{$column}, 1, 0, 'C');
            }
        }
    }
}

$pdf->SetY(-45);
$value = DB::table('valores')->where([
    ['curso', $_class],
    ['trimestre', $_trimester],
    ['nivel', $_report],
    ['year', $year]
])->first();



if ($value) {
    $pdf->Ln(3);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(20, 4, $lang->translation("Fecha"), 1, 0, 'C', true);
    $pdf->Cell(70, 4, $lang->translation("Tema"), 1, 0, 'C', true);
    $pdf->Cell(10, 4, $lang->translation("Valor"), 1, 0, 'C', true);
    $pdf->Cell(20, 4, $lang->translation("Fecha"), 1, 0, 'C', true);
    $pdf->Cell(70, 4, $lang->translation("Tema"), 1, 0, 'C', true);
    $pdf->Cell(10, 4, $lang->translation("Valor"), 1, 1, 'C', true);
    $pdf->SetFont('Arial', '', 7);
    for ($i = 1; $i <= 5; $i++) {
        $first = $i * 1;
        if ($value->{"val$first"}) {
            $pdf->Cell(20, 4, Util::formatDate($value->{"fec$first"}), 1, 0, 'C');
            $pdf->Cell(70, 4, $value->{"tema$first"}, 1, 0);
            $pdf->Cell(10, 4, $value->{"val$first"}, 1, 0, 'C');
        } else {
            $pdf->Cell(20, 4, '', 1, 0);
            $pdf->Cell(70, 4, '', 1, 0);
            $pdf->Cell(10, 4, '', 1, 0);
        }
        $second = $i * 2;
        if ($value->{"val$second"}) {
            $pdf->Cell(20, 4, Util::formatDate($value->{"fec$second"}), 1, 0, 'C');
            $pdf->Cell(70, 4, $value->{"tema$second"}, 1, 0);
            $pdf->Cell(10, 4, $value->{"val$second"}, 1, 1, 'C');
        } else {
            $pdf->Cell(20, 4, '', 1, 0);
            $pdf->Cell(70, 4, '', 1, 0);
            $pdf->Cell(10, 4, '', 1, 1);
        }
    }
}

$pdf->Output();
