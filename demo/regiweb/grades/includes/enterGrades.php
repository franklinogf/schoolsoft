<?php

require_once __DIR__ . '/../../../app.php';

use App\Models\Teacher;
use App\Services\SchoolService;
use App\Services\SemesterGradeService;
use Classes\Server;
use Classes\Session;
use Illuminate\Database\Capsule\Manager as DB;
use App\Enums\TrimesterEnum;
use App\Enums\GradePageEnum;
use App\Models\Value;
use Classes\Util;

Server::is_post();
$teacher = Teacher::find(Session::id());
$year = SchoolService::getCurrentYear();

if (isset($_POST['changeValue'])) {
    $name = $_POST['changeValue'];
    $value = $_POST['value'];
    $id = $_POST['id'];
    Value::query()
        ->find($id)
        ->update([$name => $value]);
    echo json_encode(['status' => 'success', 'message' => "$name updated successfully."]);
} elseif (isset($_POST['changeNoteType'])) {
    $type = $_POST['changeNoteType'];
    $value = $_POST['value'];
    $subjectCode = $_POST['subjectCode'];
    DB::table('padres')->where([
        ['curso', $subjectCode],
        ['year', $year],
    ])->update([$type => $value]);
    echo json_encode(['status' => 'success', 'message' => "$type updated successfully."]);
} elseif (isset($_POST['changeOption'])) {
    $type = $_POST['changeOption'];
    $value = $_POST['value'];
    $subjectCode = $_POST['subjectCode'];
    DB::table('padres')->where([
        ['curso', $subjectCode],
        ['year', $year],
    ])->update([$type => $value === 'true' ? 'ON' : '']);
    echo json_encode(['status' => 'success', 'message' => "$type updated successfully."]);
} elseif (isset($_POST['submitForm'])) {
    // dd($_POST);

    $report = GradePageEnum::from($_POST['report']);
    $trimester = TrimesterEnum::from($_POST['trimester']);
    $table = $report->getTableName();
    $sumTrimester = empty($_POST['sumTrimester']) ? false : true;
    $subjectCode = $_POST['subject'];
    $students = $_POST['students'] ?? [];

    // Tope de cada nota: el "Valor" asignado a esa columna en la sección de Valores
    $maxGrades = [];
    if ($report !== GradePageEnum::CONDUCT_ATTENDANCE) {
        $assigned = Value::findOrCreateFor($subjectCode, $trimester, $report, (string) $year);
        if ($report === GradePageEnum::FINAL_EXAM) {
            $maxGrades['ex' . $trimester->getNumber()] = $assigned->val1;
        } else {
            foreach ($trimester->getGradesNumbersColumn($report) as $position => $number) {
                $maxGrades["not{$number}"] = $assigned->{'val' . ($position + 1)};
            }
        }
        $maxGrades = array_filter($maxGrades, fn($max) => is_numeric($max) && $max > 0);
    }
    // Ajustar al máximo cualquier nota numérica que lo supere
    foreach ($students as $ss => $data) {
        foreach ($maxGrades as $column => $max) {
            if (isset($data[$column]) && is_numeric($data[$column]) && $data[$column] > $max) {
                $students[$ss][$column] = $max;
            }
        }
    }


    $oldStudentData = DB::table($table)
        ->where([
            ['curso', $subjectCode],
            ['year', $year],
        ])
        ->whereIn('ss', array_keys($students))
        ->get();
    try {

        DB::connection()->transaction(function () use ($students, $oldStudentData, $table, $subjectCode, $year, $teacher, $trimester, $report, $sumTrimester) {
            foreach ($students as $ss => $data) {
                $studentData = $oldStudentData->firstWhere('ss', $ss);
                $newGrades = collect($data)
                    ->mapWithKeys(function ($grade, $key) use ($studentData) {

                        if (
                            preg_match('/^not\d+$/', $key)
                            && $studentData->{$key} !== $grade
                            && ($studentData->{$key} !== '' && $studentData->{$key} !== null)
                        ) {
                            $gradeNumber = (int) filter_var($key, FILTER_SANITIZE_NUMBER_INT);
                            return [
                                $gradeNumber => [
                                    'new' => $grade,
                                    'old' => $studentData->{$key},
                                ]
                            ];
                        }
                        return [];
                    })->toArray();

                DB::table($table)
                    ->where([
                        ['ss', $ss],
                        ['curso', $subjectCode],
                        ['year', $year],
                    ])->update($data);

                foreach ($newGrades as $gradeNumber => $grades) {
                    DB::table('tarjeta_cambios')->insert([
                        'id' => $teacher->id,
                        'fecha' => date('Y-m-d'),
                        'hora' => date('H:i:s'),
                        'ip' => Util::getIp(),
                        'curso' => $subjectCode,
                        'nt1' => $grades['new'],
                        'nt2' => $grades['old'],
                        'cual' => $gradeNumber,
                        'ss' => $ss,
                        'year' => $year,
                        'tri' => $trimester->value,
                        'pag' => $report->value
                    ]);
                }


                if ($report === GradePageEnum::SHORT_TESTS || $report === GradePageEnum::DAILY_WORKS || $report === GradePageEnum::NOTEBOOK_WORKS) {

                    DB::table('padres')
                        ->where([
                            ['ss', $ss],
                            ['curso', $subjectCode],
                            ['year', $year],
                        ])->update([
                            $report->getShortColumn($trimester) => $data['nota' . $trimester->getNumber()]
                        ]);
                }

                // Guardar sem1/sem2 y la nota final al guardar las notas
                if ($report === GradePageEnum::GRADES) {
                    SemesterGradeService::recalculate($ss, $subjectCode, $year, $trimester, $sumTrimester);
                }
            }
        });

        echo json_encode(['status' => 'success', 'message' => 'Grades updated successfully.']);
    } catch (\Throwable $th) {
        echo json_encode(['status' => 'error', 'message' => 'There was an error.']);
    }
}
