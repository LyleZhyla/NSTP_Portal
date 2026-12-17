<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../include/user-permissions.php';
require_once __DIR__ . '/../include/college-courses.php';
require_once __DIR__ . '/../include/rotc-grade-report.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

const SAMPLE_REPORT_LABEL = 'DEMO DATA - FOR PRESENTATION ONLY';

$outputDirectory = __DIR__ . '/../deliverables/sample-reports';
if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    throw new RuntimeException('Unable to create the sample report directory.');
}

$students = [
    ['student_number' => '2026-0001', 'student_name' => 'Abad, Andrea M.', 'course' => 'BSIT', 'section' => 'BSIT 1A', 'component' => 'CWTS', 'shirt_size' => 'Small'],
    ['student_number' => '2026-0002', 'student_name' => 'Bautista, Carlo R.', 'course' => 'BSIT', 'section' => 'BSIT 1A', 'component' => 'CWTS', 'shirt_size' => 'Medium'],
    ['student_number' => '2026-0003', 'student_name' => 'Cruz, Daniela S.', 'course' => 'BSIT', 'section' => 'BSIT 1A', 'component' => 'CWTS', 'shirt_size' => 'Small'],
    ['student_number' => '2026-0004', 'student_name' => 'Dizon, Emilio T.', 'course' => 'BSBA', 'section' => 'BSBA 1B', 'component' => 'CWTS', 'shirt_size' => 'Large'],
    ['student_number' => '2026-0005', 'student_name' => 'Evangelista, Fatima L.', 'course' => 'BSBA', 'section' => 'BSBA 1B', 'component' => 'CWTS', 'shirt_size' => 'Medium'],
    ['student_number' => '2026-0006', 'student_name' => 'Flores, Gabriel P.', 'course' => 'BSA', 'section' => 'BSA 1A', 'component' => 'CWTS', 'shirt_size' => 'Large'],
    ['student_number' => '2026-0007', 'student_name' => 'Garcia, Hannah C.', 'course' => 'BSA', 'section' => 'BSA 1A', 'component' => 'CWTS', 'shirt_size' => 'Small'],
    ['student_number' => '2026-0008', 'student_name' => 'Hernandez, Ivan D.', 'course' => 'BSIT', 'section' => 'BSIT 1B', 'component' => 'CWTS', 'shirt_size' => 'Extra Large'],
    ['student_number' => '2026-0009', 'student_name' => 'Ignacio, Julia A.', 'course' => 'BSIT', 'section' => 'BSIT 1B', 'component' => 'CWTS', 'shirt_size' => 'Medium'],
    ['student_number' => '2026-0010', 'student_name' => 'Jimenez, Kyle B.', 'course' => 'BSIT', 'section' => 'BSIT 1B', 'component' => 'CWTS', 'shirt_size' => 'Large'],
];

$attendanceDates = ['2026-08-08', '2026-08-15', '2026-08-22', '2026-08-29', '2026-09-05', '2026-09-12'];
$attendancePatterns = [
    ['Present', 'Present', 'Present', 'Present', 'Present', 'Present'],
    ['Present', 'Late', 'Present', 'Present', 'Present', 'Present'],
    ['Present', 'Present', 'Absent', 'Present', 'Late', 'Present'],
    ['Late', 'Present', 'Present', 'Absent', 'Present', 'Present'],
    ['Present', 'Present', 'Present', 'Present', 'Present', 'Late'],
    ['Present', 'Absent', 'Present', 'Late', 'Present', 'Present'],
    ['Present', 'Present', 'Present', 'Present', 'Absent', 'Present'],
    ['Absent', 'Late', 'Present', 'Present', 'Present', 'Present'],
    ['Present', 'Present', 'Late', 'Present', 'Present', 'Absent'],
    ['Late', 'Absent', 'Present', 'Present', 'Late', 'Present'],
];

function applyDemoBanner(Worksheet $sheet, string $lastColumn): void
{
    $sheet->mergeCells("A3:{$lastColumn}3");
    $sheet->setCellValue('A3', SAMPLE_REPORT_LABEL);
    $sheet->getStyle("A3:{$lastColumn}3")->applyFromArray([
        'font' => ['bold' => true, 'italic' => true, 'color' => ['rgb' => '9C0006']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC7CE']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);
}

function saveWorkbook(Spreadsheet $spreadsheet, string $path): void
{
    $spreadsheet->getProperties()
        ->setCreator('QR Code Attendance System')
        ->setTitle('Sample Report')
        ->setDescription(SAMPLE_REPORT_LABEL);
    (new Xlsx($spreadsheet))->save($path);
    $spreadsheet->disconnectWorksheets();
}

function createAttendanceSample(array $students, array $dates, array $patterns, string $path): void
{
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Attendance');
    $lastColumn = Coordinate::stringFromColumnIndex(count($dates) + 4);

    $sheet->mergeCells("A1:{$lastColumn}1");
    $sheet->setCellValue('A1', 'ATTENDANCE MATRIX REPORT');
    $sheet->mergeCells("A2:{$lastColumn}2");
    $sheet->setCellValue('A2', '1st Semester, AY 2026-2027 | CWTS Demo Section | Prepared for: Presentation');
    applyDemoBanner($sheet, $lastColumn);

    $headers = ['Student No.', 'Name', 'Course / Section'];
    foreach ($headers as $index => $header) {
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1) . '4', $header);
    }
    foreach ($dates as $index => $date) {
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 4) . '4', date('M d, Y', strtotime($date)));
    }
    $sheet->setCellValue($lastColumn . '4', 'Attendance Rate');

    foreach ($students as $studentIndex => $student) {
        $row = $studentIndex + 5;
        $sheet->setCellValueExplicit("A{$row}", $student['student_number'], DataType::TYPE_STRING);
        $sheet->setCellValue("B{$row}", $student['student_name']);
        $sheet->setCellValue("C{$row}", $student['course'] . ' / ' . $student['section']);
        $attended = 0;

        foreach ($dates as $dateIndex => $date) {
            $column = Coordinate::stringFromColumnIndex($dateIndex + 4);
            $status = $patterns[$studentIndex][$dateIndex];
            $time = $status === 'Late' ? '08:24 AM' : ($status === 'Present' ? '07:52 AM' : '');
            $value = $status === 'Absent' ? 'Absent' : $status . "\nIn - {$time}\nOut - 12:02 PM";
            $attended += $status === 'Absent' ? 0 : 1;
            $fill = ['Present' => 'C6EFCE', 'Late' => 'FFEB9C', 'Absent' => 'FFC7CE'][$status];
            $sheet->setCellValue("{$column}{$row}", $value);
            $sheet->getStyle("{$column}{$row}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }

        $sheet->setCellValue($lastColumn . $row, $attended / count($dates));
        $sheet->getStyle($lastColumn . $row)->getNumberFormat()->setFormatCode('0%');
        $sheet->getRowDimension($row)->setRowHeight(46);
    }

    $lastRow = count($students) + 4;
    $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
        'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '198754']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);
    $sheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray([
        'font' => ['bold' => true],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    ]);
    $sheet->getStyle("A4:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle("A5:C{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getColumnDimension('A')->setWidth(16);
    $sheet->getColumnDimension('B')->setWidth(27);
    $sheet->getColumnDimension('C')->setWidth(20);
    foreach (range(4, count($dates) + 3) as $columnIndex) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setWidth(16);
    }
    $sheet->getColumnDimension($lastColumn)->setWidth(16);
    $sheet->freezePane('D5');
    $sheet->setAutoFilter("A4:{$lastColumn}{$lastRow}");
    $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
    $sheet->getHeaderFooter()->setOddFooter('&L' . SAMPLE_REPORT_LABEL . '&RPage &P of &N');
    saveWorkbook($spreadsheet, $path);
}

function createMasterlistSample(array $students, string $path): void
{
    $spreadsheet = new Spreadsheet();
    $groups = [];
    foreach ($students as $student) {
        $groups[$student['section']][] = $student;
    }

    $sheetIndex = 0;
    foreach ($groups as $section => $sectionStudents) {
        $sheet = $sheetIndex === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
        $sheet->setTitle(substr($section, 0, 31));
        $lastColumn = 'G';
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'STUDENT MASTERLIST');
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', "{$section} | CWTS Demo Section | Facilitator: Demo Facilitator");
        applyDemoBanner($sheet, $lastColumn);

        $headers = ['No.', 'Student No.', 'Student Name', 'Course', 'Year & Section', 'Component', 'Shirt Size'];
        foreach ($headers as $index => $header) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1) . '5', $header);
        }
        foreach ($sectionStudents as $index => $student) {
            $row = $index + 6;
            $sheet->fromArray([
                $index + 1,
                $student['student_number'],
                $student['student_name'],
                $student['course'],
                $student['section'],
                $student['component'],
                $student['shirt_size'],
            ], null, "A{$row}");
            $sheet->setCellValueExplicit("B{$row}", $student['student_number'], DataType::TYPE_STRING);
        }
        $lastRow = count($sectionStudents) + 5;
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A2:{$lastColumn}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A5:{$lastColumn}5")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A5:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (['A' => 7, 'B' => 16, 'C' => 27, 'D' => 12, 'E' => 18, 'F' => 14, 'G' => 14] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A6');
        $sheet->setAutoFilter("A5:{$lastColumn}{$lastRow}");
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getHeaderFooter()->setOddFooter('&L' . SAMPLE_REPORT_LABEL . '&RPage &P of &N');
        $sheetIndex++;
    }

    $spreadsheet->setActiveSheetIndex(0);
    saveWorkbook($spreadsheet, $path);
}

function createRotcSample(string $path): void
{
    $gradeColumns = [
        ['grade_column_id' => 11, 'column_key' => 'rotc_attitude'],
        ['grade_column_id' => 12, 'column_key' => 'rotc_midterm_exam'],
        ['grade_column_id' => 13, 'column_key' => 'rotc_final_exam'],
    ];
    $cadets = [
        ['Abad', 'Adrian', 'Mendoza', 'Male', 'Bachelor of Science in Information Technology', 15, 98, 48, 47],
        ['Bautista', 'Bianca', 'Reyes', 'Female', 'Bachelor of Science in Agriculture', 14, 94, 44, 45],
        ['Cruz', 'Christian', 'Santos', 'Male', 'Bachelor of Science in Information Technology', 13, 90, 41, 42],
        ['Dela Rosa', 'Denise', 'Garcia', 'Female', 'Bachelor of Science in Business Administration', 12, 88, 39, 40],
        ['Enriquez', 'Ethan', 'Lopez', 'Male', 'Bachelor of Science in Agriculture', 11, 84, 37, 36],
        ['Flores', 'Faith', 'Navarro', 'Female', 'Bachelor of Science in Information Technology', 10, 80, 34, 35],
        ['Gonzales', 'Gabriel', 'Torres', 'Male', 'Bachelor of Science in Information Technology', 9, 76, 31, 30],
        ['Hernandez', 'Hazel', 'Aquino', 'Female', 'Bachelor of Science in Agriculture', 7, 70, 25, 24],
    ];
    $rows = [];
    foreach ($cadets as $cadet) {
        [$lastName, $firstName, $middleName, $gender, $course, $attendance, $attitude, $midterm, $final] = $cadet;
        $rows[] = [
            'student' => [
                'last_name' => $lastName,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'gender' => $gender,
                'course' => $course,
                'course_section' => 'MS-1 Demo Alpha',
                'rotc_ms_level' => 'MS-1',
            ],
            'scores' => [11 => $attitude, 12 => $midterm, 13 => $final],
            'attendance_count' => $attendance,
        ];
    }
    $spreadsheet = createRotcGradeReportSpreadsheet($rows, $gradeColumns, [
        'semester' => '1st Semester - ' . SAMPLE_REPORT_LABEL,
        'school_year' => '2026-2027',
    ]);
    saveWorkbook($spreadsheet, $path);
}

$reports = [
    'attendance_matrix_sample.xlsx' => static fn(string $path) => createAttendanceSample($students, $attendanceDates, $attendancePatterns, $path),
    'student_masterlist_sample.xlsx' => static fn(string $path) => createMasterlistSample($students, $path),
    'rotc_report_of_grades_sample.xlsx' => static fn(string $path) => createRotcSample($path),
];

foreach ($reports as $fileName => $generator) {
    $path = $outputDirectory . '/' . $fileName;
    $generator($path);
    echo "Generated: {$path}" . PHP_EOL;
}

