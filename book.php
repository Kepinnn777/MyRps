<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';
require 'includes/date.php';

// Booking slots from the school timetable, as start => end. Each slot is a block of lessons between the breaks.
// Tuesday, Wednesday and Thursday have the same hours.
$tuesday_to_thursday = [
    '06:30' => '08:00',
    '08:00' => '09:30',
    '09:50' => '12:05',
    '12:35' => '14:50',
];

// The slots for each day. The numbers are the same as date('N'): 1 = Monday ... 5 = Friday
$schedule = [
    // Monday starts after the flag ceremony (upacara) and ends later, so the afternoon has 2 slots
    1 => [
        '07:30' => '09:30',
        '09:50' => '11:50',
        '12:20' => '14:20',
        '14:20' => '15:40',
    ],
    2 => $tuesday_to_thursday,
    3 => $tuesday_to_thursday,
    4 => $tuesday_to_thursday,
    5 => [
        '07:10' => '09:10',
        '09:30' => '11:30',
        '12:30' => '14:30',
    ],
];

// Find the room, go back to the dashboard if it doesn't exist
$room_id = (int) ($_GET['room_id'] ?? 0);
$stmt = mysqli_prepare($conn, 'SELECT * FROM rooms WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $room_id);
mysqli_stmt_execute($stmt);
$room = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$room) {
    header('Location: dashboard.php');
    exit;
}

// Today and the next 6 days, without Saturday and Sunday
$today = date('Y-m-d');
$dates = [];
for ($i = 0; $i < 7; $i++) {
    $day = strtotime("+$i day");
    // date('N') gives 1 for Monday up to 7 for Sunday, so 6 and 7 are the weekend
    if (date('N', $day) < 6) {
        $dates[] = date('Y-m-d', $day);
    }
}

// Save a booking
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? '';
    $slot = $_POST['slot'] ?? '';

    // The hours of the chosen day (none if the day isn't in the date list)
    $slots = [];
    if (in_array($date, $dates)) {
        $slots = $schedule[date('N', strtotime($date))];
    }

    if (!isset($slots[$slot]) || ($date === $today && $slot <= date('H:i'))) {
        $error = 'Jadwal ini tidak tersedia.';
    } else {
        $end = $slots[$slot];
        $stmt = mysqli_prepare($conn, 'INSERT INTO bookings (user_id, room_id, booking_date, start_time, end_time) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iisss', $_SESSION['user_id'], $room_id, $date, $slot, $end);
        try {
            mysqli_stmt_execute($stmt);
            header("Location: book.php?room_id=$room_id&date=$date&booked=$slot");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = 'Maaf, jadwal ini baru saja dipesan orang lain.';
        }
    }
}

// The selected day, the first day in the list if none or an invalid one was picked
$date = $_GET['date'] ?? $dates[0];
if (!in_array($date, $dates)) {
    $date = $dates[0];
}
$slots = $schedule[date('N', strtotime($date))];

// The slot that was just booked (from the redirect above), shown in the success modal
$booked_slot = $_GET['booked'] ?? '';
$booked_time = in_array($booked_slot, array_keys($slots), true) ? "$booked_slot – $slots[$booked_slot]" : '';

// Which slots are already booked on the selected day, and by who
$stmt = mysqli_prepare($conn, "SELECT TIME_FORMAT(start_time, '%H:%i') AS start_time, user_id FROM bookings WHERE room_id = ? AND booking_date = ?");
mysqli_stmt_bind_param($stmt, 'is', $room_id, $date);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booked = [];
while ($row = mysqli_fetch_assoc($result)) {
    $booked[$row['start_time']] = $row['user_id'];
}

// Room details shown in the room card, as label => [icon, value]
$details = [
    'Kapasitas' => ['people', $room['capacity'] . ' orang'],
    'Penanggung jawab' => ['person-badge', $room['person_in_charge']],
    'Fasilitas' => ['list-check', $room['facilities']],
    'Lokasi' => ['geo-alt', $room['location']],
];

$title = $room['name'];
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <a href="dashboard.php" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-3"><i class="bi bi-arrow-left"></i> Kembali ke daftar ruangan</a>

    <div class="row g-3 g-lg-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <img src="<?= htmlspecialchars($room['thumbnail']) ?>" class="card-img-top object-fit-cover" style="height: 220px" alt="<?= htmlspecialchars($room['name']) ?>">
                <div class="card-body p-4">
                    <h1 class="h4 fw-semibold mb-1"><?= htmlspecialchars($room['name']) ?></h1>
                    <p class="text-body-secondary mb-4"><?= htmlspecialchars($room['description']) ?></p>
                    <ul class="list-unstyled d-grid gap-3 mb-0">
                        <?php foreach ($details as $label => [$icon, $value]): ?>
                            <li class="d-flex gap-3">
                                <i class="bi bi-<?= $icon ?> fs-5 lh-1 text-primary"></i>
                                <div>
                                    <small class="d-block text-body-secondary"><?= $label ?></small>
                                    <span class="fw-medium"><?= htmlspecialchars($value) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Pilih tanggal</h2>
                    <div class="d-flex gap-2 overflow-auto pb-1">
                        <?php foreach ($dates as $d): ?>
                            <a href="book.php?room_id=<?= $room_id ?>&date=<?= $d ?>" class="btn flex-fill rounded-3 py-2 <?= $d === $date ? 'btn-primary' : 'border' ?>" style="min-width: 64px" <?= $d === $date ? 'aria-current="date"' : '' ?>>
                                <small class="d-block opacity-75"><?= $d === $today ? 'Hari ini' : substr(DAY_NAMES[date('N', strtotime($d))], 0, 3) ?></small>
                                <span class="fs-5 fw-semibold"><?= date('j', strtotime($d)) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <h2 class="h6 fw-semibold mt-4 mb-1">Pilih waktu</h2>
                    <p class="small text-body-secondary mb-3"><?= indo_date($date) ?></p>
                    <div class="row row-cols-2 g-2">
                        <?php foreach ($slots as $start => $end): ?>
                            <div class="col">
                                <?php if (isset($booked[$start]) && $booked[$start] == $_SESSION['user_id']): ?>
                                    <div class="border border-success-subtle bg-success-subtle text-success-emphasis rounded-3 text-center py-2"><span class="d-block fw-semibold"><?= "$start – $end" ?></span><small><i class="bi bi-check-circle-fill"></i> Pesanan Anda</small></div>
                                <?php elseif (isset($booked[$start])): ?>
                                    <div class="border bg-body-secondary text-body-secondary rounded-3 text-center py-2"><span class="d-block fw-semibold"><?= "$start – $end" ?></span><small>Sudah dipesan</small></div>
                                <?php elseif ($date === $today && $start <= date('H:i')): ?>
                                    <div class="border bg-body-tertiary text-body-tertiary rounded-3 text-center py-2"><span class="d-block fw-semibold"><?= "$start – $end" ?></span><small>Sudah lewat</small></div>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-primary w-100 rounded-3 py-2" data-bs-toggle="modal" data-bs-target="#confirmModal" data-slot="<?= $start ?>" data-time="<?= "$start – $end" ?>"><span class="d-block fw-semibold"><?= "$start – $end" ?></span><small>Tersedia</small></button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Confirm booking, filled with the clicked slot by the script below -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content border-0 rounded-4">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h2 class="modal-title h5 fw-semibold" id="confirmModalTitle">Konfirmasi pemesanan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4">
                <p class="text-body-secondary mb-4">Periksa kembali detail pemesanan Anda.</p>
                <ul class="list-unstyled d-grid gap-3 mb-0">
                    <li class="d-flex gap-3">
                        <i class="bi bi-door-open fs-5 lh-1 text-primary"></i>
                        <div><small class="d-block text-body-secondary">Ruangan</small><span class="fw-medium"><?= htmlspecialchars($room['name']) ?></span></div>
                    </li>
                    <li class="d-flex gap-3">
                        <i class="bi bi-calendar-event fs-5 lh-1 text-primary"></i>
                        <div><small class="d-block text-body-secondary">Tanggal</small><span class="fw-medium"><?= indo_date($date, true) ?></span></div>
                    </li>
                    <li class="d-flex gap-3">
                        <i class="bi bi-clock fs-5 lh-1 text-primary"></i>
                        <div><small class="d-block text-body-secondary">Waktu</small><span class="fw-medium" id="confirmTime"></span></div>
                    </li>
                </ul>
                <input type="hidden" name="date" value="<?= $date ?>">
                <input type="hidden" name="slot" id="confirmSlot">
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 fw-medium">Pesan sekarang</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.getElementById('confirmModal').addEventListener('show.bs.modal', e => {
        document.getElementById('confirmSlot').value = e.relatedTarget.dataset.slot;
        document.getElementById('confirmTime').textContent = e.relatedTarget.dataset.time;
    });
</script>
<?php if ($booked_time) {
    $success_title = 'Pemesanan berhasil!';
    $success_message = '<span class="fw-medium text-body">' . htmlspecialchars($room['name']) . '</span> sudah dipesan untuk ' . indo_date($date, true) . ", pukul $booked_time.";
    $success_param = 'booked';
    require 'includes/success-modal.php';
} ?>
<?php require 'includes/footer.php'; ?>