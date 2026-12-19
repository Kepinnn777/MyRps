<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';

$rooms = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, name, thumbnail FROM rooms ORDER BY id'), MYSQLI_ASSOC);

$title = 'Dashboard';
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <p class="text-body-secondary mb-1">Selamat datang kembali,</p>
    <h1 class="h4 fw-semibold mb-1"><?= htmlspecialchars($current_user['name']) ?></h1>
    <p class="text-body-secondary mb-4">Pilih ruangan yang ingin dipesan.</p>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
        <?php foreach ($rooms as $room): ?>
            <div class="col">
                <div class="card room-card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="overflow-hidden">
                        <img src="<?= htmlspecialchars($room['thumbnail']) ?>" class="card-img-top object-fit-cover" style="height: 180px" alt="<?= htmlspecialchars($room['name']) ?>">
                    </div>
                    <div class="card-body d-flex flex-column p-3">
                        <h2 class="h6 fw-semibold mb-3"><?= htmlspecialchars($room['name']) ?></h2>
                        <a href="book.php?room_id=<?= $room['id'] ?>" class="btn btn-primary w-100 py-2 fw-medium mt-auto stretched-link">Pesan sekarang</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>