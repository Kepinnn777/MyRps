<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';
require 'includes/date.php';

// Admins see everyone's bookings, normal users only their own.
// In the queries below "? = 0 OR user_id = ?" means: 0 shows all users, any other id shows only that user.
$user_id = $is_admin ? 0 : $_SESSION['user_id'];

// The filters: the search matches the user's name or the room name, the dates limit the booking date (empty = no limit)
$search = trim($_GET['search'] ?? '');
$like = '%' . $search . '%';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
// Ignore dates that aren't in the Y-m-d format the date inputs send
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = '';
}
$is_filtered = $search !== '' || $from !== '' || $to !== '';
$export_query = http_build_query(array_filter(
    ['search' => $search, 'from' => $from, 'to' => $to],
    fn($value) => $value !== ''
));
// Link to a page of the history, keeping the filters
$page_url = fn($n) => htmlspecialchars('history.php?' . http_build_query(array_filter(['search' => $search, 'from' => $from, 'to' => $to]) + ['page' => $n]));

// The same filters are used to count the bookings and to get one page of them
$filters = "FROM bookings
    JOIN rooms ON rooms.id = bookings.room_id
    JOIN users ON users.id = bookings.user_id
    WHERE (? = 0 OR bookings.user_id = ?)
    AND (users.name LIKE ? OR rooms.name LIKE ?)
    AND (? = '' OR bookings.booking_date >= ?)
    AND (? = '' OR bookings.booking_date <= ?)";

// How many bookings match the filters
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total $filters");
mysqli_stmt_bind_param($stmt, 'iissssss', $user_id, $user_id, $like, $like, $from, $from, $to, $to);
mysqli_stmt_execute($stmt);
$total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// 10 bookings per page. A page number past the last page shows the last page.
$per_page = 10;
$pages = max(1, (int) ceil($total / $per_page));
$current_page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($current_page - 1) * $per_page;

// The bookings on this page, newest first
$stmt = mysqli_prepare($conn, "SELECT users.name AS user_name, rooms.name AS room_name, bookings.booking_date, TIME_FORMAT(bookings.start_time, '%H:%i') AS start_time, TIME_FORMAT(bookings.end_time, '%H:%i') AS end_time
    $filters
    ORDER BY bookings.booking_date DESC, bookings.start_time DESC
    LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, 'iissssssii', $user_id, $user_id, $like, $like, $from, $from, $to, $to, $per_page, $offset);
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$title = 'History';
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <h1 class="h4 fw-semibold mb-1">Riwayat Pemesanan</h1>
    <p class="text-body-secondary mb-4"><?= $is_admin ? 'Semua pemesanan ruangan dari semua pengguna.' : 'Semua pemesanan ruangan Anda.' ?></p>

    <form method="get" class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3">
                    <label for="search" class="form-label small fw-medium">Cari</label>
                    <div class="input-group">
                        <span class="input-group-text bg-body text-body-secondary"><i class="bi bi-search"></i></span>
                        <input type="text" id="search" name="search" class="form-control" placeholder="<?= $is_admin ? 'Nama atau ruangan' : 'Nama ruangan' ?>" value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="from" class="form-label small fw-medium">Tanggal Pemesanan</label>
                    <input type="date" id="from" name="from" class="form-control" value="<?= $from ?>">
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary flex-fill fw-medium">Terapkan</button>
                    <a href="history-export.php?format=pdf<?= $export_query !== '' ? '&amp;' . htmlspecialchars($export_query) : '' ?>" class="btn btn-outline-danger fw-medium" title="Unduh semua hasil filter sebagai PDF">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                    <a href="history-export.php?format=excel<?= $export_query !== '' ? '&amp;' . htmlspecialchars($export_query) : '' ?>" class="btn btn-outline-success fw-medium" title="Unduh semua hasil filter sebagai Excel">
                        <i class="bi bi-file-earmark-excel me-1"></i>Excel
                    </a>
                    <?php if ($is_filtered): ?>
                        <a href="history.php" class="btn border" aria-label="Reset filter" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <p class="small text-body-secondary mb-3"><?php if ($bookings): ?>Menampilkan <span class="fw-semibold text-body"><?= $offset + 1 ?>–<?= $offset + count($bookings) ?></span> dari <?= $total ?> pemesanan<?php else: ?>0 pemesanan<?php endif; ?></p>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="small text-body-secondary">
                            <th class="fw-medium text-body-secondary">No</th>
                            <?php if ($is_admin): ?>
                                <th class="fw-medium text-body-secondary">Nama</th>
                            <?php endif; ?>
                            <th class="fw-medium text-body-secondary">Ruangan</th>
                            <th class="fw-medium text-body-secondary">Tanggal</th>
                            <th class="fw-medium text-body-secondary">Waktu</th>
                            <th class="fw-medium text-body-secondary">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $i => $booking): ?>
                            <tr>
                                <td class="text-body-secondary"><?= $offset + $i + 1 ?></td>
                                <?php if ($is_admin): ?>
                                    <td><?= htmlspecialchars($booking['user_name']) ?></td>
                                <?php endif; ?>
                                <td class="fw-medium text-nowrap"><?= htmlspecialchars($booking['room_name']) ?></td>
                                <td class="text-nowrap"><?= indo_date($booking['booking_date'], true) ?></td>
                                <td class="text-nowrap"><?= $booking['start_time'] ?> – <?= $booking['end_time'] ?></td>
                                <td>
                                    <?php if ("{$booking['booking_date']} {$booking['end_time']}" > date('Y-m-d H:i')): ?>
                                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis fw-medium">Akan datang</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-body-secondary text-body-secondary fw-medium">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$bookings): ?>
                            <tr>
                                <td colspan="<?= $is_admin ? 6 : 5 ?>" class="text-center text-body-secondary py-5 border-0">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                    <?= $is_filtered ? 'Tidak ada pemesanan yang cocok dengan filter.' : 'Belum ada pemesanan.' ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" aria-label="Halaman riwayat">
                    <small class="text-body-secondary">Halaman <?= $current_page ?> dari <?= $pages ?></small>
                    <ul class="list-unstyled d-flex gap-1 mb-0">
                        <li>
                            <a class="btn btn-sm border <?= $current_page === 1 ? 'disabled' : '' ?>" href="<?= $page_url($current_page - 1) ?>" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        <?php
                        // Show the first, the last and the pages next to the current one, with "…" for the gaps
                        $shown = 0;
                        for ($n = 1; $n <= $pages; $n++):
                            if ($n !== 1 && $n !== $pages && abs($n - $current_page) > 1) {
                                continue;
                            }
                        ?>
                            <?php if ($n - $shown > 1): ?><li><span class="btn btn-sm border-0 disabled">…</span></li><?php endif; ?>
                            <li>
                                <a class="btn btn-sm <?= $n === $current_page ? 'btn-primary' : 'border' ?>" href="<?= $page_url($n) ?>" <?= $n === $current_page ? 'aria-current="page"' : '' ?>><?= $n ?></a>
                            </li>
                        <?php $shown = $n;
                        endfor; ?>
                        <li>
                            <a class="btn btn-sm border <?= $current_page === $pages ? 'disabled' : '' ?>" href="<?= $page_url($current_page + 1) ?>" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>