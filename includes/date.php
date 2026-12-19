<?php
// Dates in this app are Jakarta time and shown in Indonesian
date_default_timezone_set('Asia/Jakarta');

// Indonesian names for date('N') days and date('n') months
const DAY_NAMES = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const MONTH_NAMES = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// A date in Indonesian, e.g. "Senin, 28 September" (or "Senin, 28 September 2026" with the year)
function indo_date($date, $with_year = false)
{
    $time = strtotime($date);
    return DAY_NAMES[date('N', $time)] . ', ' . date('j', $time) . ' ' . MONTH_NAMES[date('n', $time)] . ($with_year ? date(' Y', $time) : '');
}
