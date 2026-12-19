<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';
require 'includes/date.php';

$format = $_GET['format'] ?? '';
if (!in_array($format, ['pdf', 'excel'], true)) {
    http_response_code(400);
    exit('Format ekspor tidak valid.');
}

$user_id = $is_admin ? 0 : (int) $_SESSION['user_id'];
$search = trim($_GET['search'] ?? '');
$like = '%' . $search . '%';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}

$filters = "FROM bookings
    JOIN rooms ON rooms.id = bookings.room_id
    JOIN users ON users.id = bookings.user_id
    WHERE (? = 0 OR bookings.user_id = ?)
    AND (users.name LIKE ? OR rooms.name LIKE ?)
    AND (? = '' OR bookings.booking_date >= ?)
    AND (? = '' OR bookings.booking_date <= ?)";
$stmt = mysqli_prepare($conn, "SELECT users.name AS user_name, rooms.name AS room_name, bookings.booking_date,
        TIME_FORMAT(bookings.start_time, '%H:%i') AS start_time,
        TIME_FORMAT(bookings.end_time, '%H:%i') AS end_time
    $filters
    ORDER BY bookings.booking_date DESC, bookings.start_time DESC");
mysqli_stmt_bind_param($stmt, 'iissssss', $user_id, $user_id, $like, $like, $from, $from, $to, $to);
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$headers = $is_admin
    ? ['No', 'Nama', 'Ruangan', 'Tanggal', 'Waktu', 'Status']
    : ['No', 'Ruangan', 'Tanggal', 'Waktu', 'Status'];
$rows = [];
foreach ($bookings as $index => $booking) {
    $status = "{$booking['booking_date']} {$booking['end_time']}" > date('Y-m-d H:i')
        ? 'Akan datang'
        : 'Selesai';
    $row = [(string) ($index + 1)];
    if ($is_admin) {
        $row[] = $booking['user_name'];
    }
    $row[] = $booking['room_name'];
    $row[] = indo_date($booking['booking_date'], true);
    $row[] = $booking['start_time'] . ' - ' . $booking['end_time'];
    $row[] = $status;
    $rows[] = $row;
}

$filename = 'riwayat-pemesanan-' . date('Y-m-d');

if ($format === 'excel') {
    if (!class_exists(ZipArchive::class)) {
        http_response_code(500);
        exit('Ekspor Excel tidak dapat dibuat karena ekstensi ZIP PHP tidak tersedia.');
    }

    $escape_xml = fn($value) => htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $column_name = static function (int $number): string {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }
        return $name;
    };

    $sheet_rows = [$headers, ...$rows];
    $sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
    foreach ($sheet_rows as $row_index => $row) {
        $excel_row = $row_index + 1;
        $sheet_xml .= '<row r="' . $excel_row . '">';
        foreach ($row as $column_index => $value) {
            $reference = $column_name($column_index + 1) . $excel_row;
            $sheet_xml .= '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">'
                . $escape_xml($value)
                . '</t></is></c>';
        }
        $sheet_xml .= '</row>';
    }
    $sheet_xml .= '</sheetData></worksheet>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Riwayat Pemesanan" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>';
    $package_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    $temp_file = tempnam(sys_get_temp_dir(), 'myrps-excel-');
    if ($temp_file === false) {
        http_response_code(500);
        exit('File Excel sementara tidak dapat dibuat.');
    }

    $archive = new ZipArchive();
    if ($archive->open($temp_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        unlink($temp_file);
        http_response_code(500);
        exit('File Excel tidak dapat dibuat.');
    }
    $archive_contents = [
        '[Content_Types].xml' => $content_types,
        '_rels/.rels' => $package_rels,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbook_rels,
        'xl/worksheets/sheet1.xml' => $sheet_xml,
    ];
    $archive_ok = true;
    foreach ($archive_contents as $path => $contents) {
        if (!$archive->addFromString($path, $contents)) {
            $archive_ok = false;
        }
    }
    if (!$archive->close() || !$archive_ok) {
        unlink($temp_file);
        http_response_code(500);
        exit('File Excel tidak dapat diselesaikan.');
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
    header('Content-Length: ' . filesize($temp_file));
    readfile($temp_file);
    unlink($temp_file);
    exit;
}

$pdf_escape = static function (string $value): string {
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
    if ($encoded === false) {
        http_response_code(500);
        exit('Data tidak dapat dikonversi ke format PDF.');
    }
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $encoded);
};
$draw_text = static function (string $text, float $x, float $top, int $size = 9, bool $bold = false) use ($pdf_escape): string {
    $font = $bold ? 'F2' : 'F1';
    $y = 595 - $top;
    return "BT /$font $size Tf 1 0 0 1 $x $y Tm (" . $pdf_escape($text) . ") Tj ET\n";
};
$pages_data = array_chunk($rows, 23);
if (!$pages_data) {
    $pages_data = [[]];
}

$pdf_pages = [];
$column_widths = $is_admin
    ? [38, 120, 140, 165, 120, 195]
    : [42, 190, 210, 160, 176];
$page_width = 842;
$left = 32;
$table_width = array_sum($column_widths);

foreach ($pages_data as $page_index => $page_rows) {
    $content = "0.07 0.23 0.45 rg\n";
    $content .= $draw_text('Riwayat Pemesanan MyRPS', $left, 38, 18, true);
    $filter_description = [];
    if ($search !== '') {
        $filter_description[] = 'Pencarian: ' . $search;
    }
    if ($from !== '') {
        $filter_description[] = 'Dari: ' . $from;
    }
    if ($to !== '') {
        $filter_description[] = 'Sampai: ' . $to;
    }
    $content .= "0.25 0.31 0.40 rg\n";
    $content .= $draw_text($filter_description ? implode(' | ', $filter_description) : 'Semua pemesanan', $left, 58, 9);
    $content .= $draw_text('Jumlah data: ' . count($rows), $left, 74, 9);

    $header_top = 92;
    $header_height = 24;
    $header_y = 595 - $header_top - $header_height;
    $content .= "0.07 0.23 0.45 rg\n$left $header_y $table_width $header_height re f\n";
    $content .= "1 1 1 rg\n";
    $x = $left;
    foreach ($headers as $column_index => $label) {
        $content .= $draw_text($label, $x + 6, $header_top + 16, 9, true);
        $x += $column_widths[$column_index];
    }

    $row_top = $header_top + $header_height;
    $content .= "0.84 0.87 0.91 RG 0.5 w\n";
    foreach ($page_rows as $row_index => $row) {
        $current_top = $row_top + ($row_index * 18);
        $x = $left;
        $content .= "0.12 0.16 0.21 rg\n";
        foreach ($row as $column_index => $value) {
            $max_width = max(4, (int) floor(($column_widths[$column_index] - 12) / 5));
            $value = mb_strimwidth($value, 0, $max_width, '...', 'UTF-8');
            $content .= $draw_text($value, $x + 6, $current_top + 13, 8);
            $x += $column_widths[$column_index];
        }
        $line_y = 595 - ($current_top + 18);
        $content .= "$left $line_y m " . ($left + $table_width) . " $line_y l S\n";
    }

    $bottom_top = $row_top + (count($page_rows) * 18);
    $top_y = 595 - $header_top;
    $bottom_y = 595 - $bottom_top;
    $x = $left;
    $content .= "$left $bottom_y m $left $top_y l S\n";
    foreach ($column_widths as $width) {
        $x += $width;
        $content .= "$x $bottom_y m $x $top_y l S\n";
    }
    $content .= "0.35 0.40 0.48 rg\n";
    $content .= $draw_text('Halaman ' . ($page_index + 1) . ' dari ' . count($pages_data), $left, 578, 8);
    $pdf_pages[] = $content;
}

$objects = [
    1 => '<< /Type /Catalog /Pages 2 0 R >>',
    3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
];
$page_ids = [];
foreach ($pdf_pages as $index => $content) {
    $page_id = 5 + ($index * 2);
    $stream_id = $page_id + 1;
    $page_ids[] = $page_id . ' 0 R';
    $objects[$page_id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $page_width . ' 595] '
        . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $stream_id . ' 0 R >>';
    $objects[$stream_id] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
}
$objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $page_ids) . '] /Count ' . count($page_ids) . ' >>';
ksort($objects);

$pdf = "%PDF-1.4\n";
$offsets = [0];
foreach ($objects as $object_id => $object) {
    $offsets[$object_id] = strlen($pdf);
    $pdf .= $object_id . " 0 obj\n" . $object . "\nendobj\n";
}
$xref_offset = strlen($pdf);
$object_count = max(array_keys($objects)) + 1;
$pdf .= "xref\n0 $object_count\n0000000000 65535 f \n";
for ($object_id = 1; $object_id < $object_count; $object_id++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$object_id]);
}
$pdf .= "trailer\n<< /Size $object_count /Root 1 0 R >>\nstartxref\n$xref_offset\n%%EOF";

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
