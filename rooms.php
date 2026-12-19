<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';

// Only admins can manage rooms
if (!$is_admin) {
    header('Location: dashboard.php');
    exit;
}

// Room photos we uploaded live in uploads/. The sample rooms use outside URLs, those are never deleted.
function delete_room_photo($path)
{
    if ($path && str_starts_with($path, 'uploads/') && is_file($path)) {
        unlink($path);
    }
}

$error = '';      // shown above the table
$form = null;     // set when saving a room failed, reopens the room modal with what was typed
$form_error = ''; // shown inside the room modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST) {
    // PHP drops the whole form when the upload is bigger than post_max_size
    $error = 'Foto maksimal 2MB.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    // The room being edited or deleted (null when adding, or if it doesn't exist)
    $old = null;
    if ($id) {
        $stmt = mysqli_prepare($conn, 'SELECT thumbnail FROM rooms WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $old = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    }

    if (($_POST['action'] ?? '') === 'delete') {
        // Delete a room. Its bookings are deleted too (ON DELETE CASCADE in schema.sql)
        $stmt = mysqli_prepare($conn, 'DELETE FROM rooms WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        delete_room_photo($old['thumbnail'] ?? null);
        header('Location: rooms.php?deleted=1');
        exit;
    }

    // Add a room (id 0) or edit one
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $capacity = (int) ($_POST['capacity'] ?? 0);
    $facilities = trim($_POST['facilities'] ?? '');
    $person_in_charge = trim($_POST['person_in_charge'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $file = $_FILES['thumbnail'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0];

    // Detect the image type from the file contents, never trust the uploaded file name
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $ext = $file['error'] === UPLOAD_ERR_OK ? ($exts[mime_content_type($file['tmp_name'])] ?? null) : null;
    $new_thumbnail = $ext ? 'uploads/' . bin2hex(random_bytes(8)) . ".$ext" : null;
    $short_fields = [$name, $facilities, $person_in_charge, $location]; // VARCHAR(255) columns

    if ($id && !$old) {
        $form_error = 'Ruangan tidak ditemukan.';
    } elseif (in_array('', [...$short_fields, $description], true) || max(array_map('strlen', $short_fields)) > 255 || $capacity < 1) {
        $form_error = 'Lengkapi semua kolom. Kapasitas minimal 1 orang.';
    } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > 2 * 1024 * 1024) {
        $form_error = 'Foto maksimal 2MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE && !$ext) {
        $form_error = 'Foto harus berupa gambar JPG, PNG, GIF, atau WEBP.';
    } elseif (!$new_thumbnail && !$old) {
        // A new room needs a photo. When editing, no photo means "keep the current one".
        $form_error = 'Pilih foto ruangan.';
    } elseif ($new_thumbnail && !move_uploaded_file($file['tmp_name'], $new_thumbnail)) {
        $form_error = 'Foto gagal disimpan, silakan coba lagi.';
    } else {
        $thumbnail = $new_thumbnail ?? $old['thumbnail'];
        try {
            if (!$id) {
                $stmt = mysqli_prepare($conn, 'INSERT INTO rooms (name, description, thumbnail, capacity, facilities, person_in_charge, location) VALUES (?, ?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'sssisss', $name, $description, $thumbnail, $capacity, $facilities, $person_in_charge, $location);
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE rooms SET name = ?, description = ?, thumbnail = ?, capacity = ?, facilities = ?, person_in_charge = ?, location = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'sssisssi', $name, $description, $thumbnail, $capacity, $facilities, $person_in_charge, $location, $id);
            }
            mysqli_stmt_execute($stmt);

            // The old photo was replaced
            if ($new_thumbnail) {
                delete_room_photo($old['thumbnail'] ?? null);
            }
            header('Location: rooms.php?saved=' . ($id ? 'updated' : 'added'));
            exit;
        } catch (mysqli_sql_exception $e) {
            // Room names are UNIQUE. Remove the photo we just saved, it isn't used.
            delete_room_photo($new_thumbnail);
            $form_error = 'Nama ruangan sudah dipakai.';
        }
    }

    if ($form_error) {
        $form = [
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'capacity' => $capacity ?: '',
            'facilities' => $facilities,
            'person_in_charge' => $person_in_charge,
            'location' => $location,
            'thumbnail' => $old['thumbnail'] ?? '',
        ];
    }
}

$rooms = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, name, description, thumbnail, capacity, facilities, person_in_charge, location FROM rooms ORDER BY name'), MYSQLI_ASSOC);
$new_room = ['id' => 0, 'name' => '', 'description' => '', 'capacity' => '', 'facilities' => '', 'person_in_charge' => '', 'location' => '', 'thumbnail' => ''];

// Success modal after a redirect from above: title, message and the query parameter that triggered it
$success = match (true) {
    ($_GET['saved'] ?? '') === 'added' => ['Ruangan ditambahkan!', 'Ruangan baru berhasil dibuat.', 'saved'],
    ($_GET['saved'] ?? '') === 'updated' => ['Perubahan disimpan!', 'Data ruangan berhasil diperbarui.', 'saved'],
    isset($_GET['deleted']) => ['Ruangan dihapus!', 'Ruangan dan semua pemesanannya berhasil dihapus.', 'deleted'],
    default => null,
};

$title = 'Rooms';
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <h1 class="h4 fw-semibold mb-1">Kelola</h1>
    <p class="text-body-secondary mb-4">Tambah, ubah, dan hapus pengguna dan ruangan.</p>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <?php require 'includes/admin-tabs.php'; ?>
        <button type="button" class="btn btn-primary fw-medium" data-bs-toggle="modal" data-bs-target="#roomModal" data-room="<?= htmlspecialchars(json_encode($new_room)) ?>">
            <i class="bi bi-plus-lg"></i> Tambah ruangan
        </button>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="small">
                        <th class="fw-medium text-body-secondary">No</th>
                        <th class="fw-medium text-body-secondary">Ruangan</th>
                        <th class="fw-medium text-body-secondary">Kapasitas</th>
                        <th class="fw-medium text-body-secondary">Penanggung jawab</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $i => $room): ?>
                        <tr>
                            <td class="text-body-secondary"><?= $i + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= htmlspecialchars($room['thumbnail']) ?>" class="rounded-3 object-fit-cover flex-shrink-0" width="56" height="40" alt="">
                                    <div>
                                        <div class="fw-medium text-nowrap"><?= htmlspecialchars($room['name']) ?></div>
                                        <small class="text-body-secondary text-nowrap"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($room['location']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= $room['capacity'] ?> orang</td>
                            <td class="text-nowrap"><?= htmlspecialchars($room['person_in_charge']) ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm border" data-bs-toggle="modal" data-bs-target="#roomModal"
                                    data-room="<?= htmlspecialchars(json_encode(['id' => (int) $room['id'], 'capacity' => (int) $room['capacity']] + $room)) ?>"
                                    aria-label="Edit <?= htmlspecialchars($room['name']) ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                                <button type="button" class="btn btn-sm border text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                    data-id="<?= $room['id'] ?>" data-name="<?= htmlspecialchars($room['name']) ?>"
                                    aria-label="Hapus <?= htmlspecialchars($room['name']) ?>" title="Hapus"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rooms): ?>
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary py-5 border-0">
                                <i class="bi bi-door-closed fs-2 d-block mb-2"></i>
                                Belum ada ruangan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / edit room, filled by the script below from the clicked button's data-room -->
<div class="modal fade" id="roomModal" tabindex="-1" aria-labelledby="roomModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="post" enctype="multipart/form-data" class="modal-content border-0 rounded-4">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h2 class="modal-title h5 fw-semibold" id="roomModalTitle">Tambah ruangan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4">
                <?php if ($form_error): ?><div class="alert alert-danger" id="roomFormError"><?= $form_error ?></div><?php endif; ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="roomId" value="0">
                <div class="mb-3">
                    <label for="roomThumbnail" class="form-label fw-medium">Foto</label>
                    <!-- Shown/hidden with d-none, the hidden attribute loses to display utilities like d-flex -->
                    <img id="roomPreview" class="w-100 rounded-3 object-fit-cover mb-2 d-none" style="height: 160px" alt="">
                    <label for="roomThumbnail" id="roomPlaceholder" class="d-flex flex-column align-items-center justify-content-center gap-1 border border-2 rounded-3 bg-body-tertiary text-body-secondary mb-2" style="height: 160px; --bs-border-style: dashed; cursor: pointer">
                        <i class="bi bi-image fs-2 lh-1"></i>
                        <span class="small fw-medium">Belum ada foto</span>
                        <span class="small">Klik untuk memilih foto</span>
                    </label>
                    <input type="file" id="roomThumbnail" name="thumbnail" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="invalid-feedback">Pilih foto ruangan terlebih dahulu.</div>
                    <div class="form-text" id="roomThumbnailHint">JPG, PNG, GIF, atau WEBP, maksimal 2MB.</div>
                </div>
                <div class="mb-3">
                    <label for="roomName" class="form-label fw-medium">Nama ruangan</label>
                    <input type="text" id="roomName" name="name" class="form-control" placeholder="Misalnya: Ruang Rapat A" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label for="roomDescription" class="form-label fw-medium">Deskripsi</label>
                    <textarea id="roomDescription" name="description" class="form-control" rows="3" placeholder="Jelaskan ruangan ini secara singkat" required></textarea>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <label for="roomCapacity" class="form-label fw-medium">Kapasitas</label>
                        <input type="number" id="roomCapacity" name="capacity" class="form-control" min="1" placeholder="Orang" required>
                    </div>
                    <div class="col-8">
                        <label for="roomLocation" class="form-label fw-medium">Lokasi</label>
                        <input type="text" id="roomLocation" name="location" class="form-control" placeholder="Misalnya: Gedung Utama - Lantai 1" maxlength="255" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="roomFacilities" class="form-label fw-medium">Fasilitas</label>
                    <input type="text" id="roomFacilities" name="facilities" class="form-control" placeholder="Misalnya: Proyektor, AC, Wi-Fi" maxlength="255" required>
                    <div class="form-text">Pisahkan dengan koma.</div>
                </div>
                <div>
                    <label for="roomPic" class="form-label fw-medium">Penanggung jawab</label>
                    <input type="text" id="roomPic" name="person_in_charge" class="form-control" placeholder="Nama penanggung jawab" maxlength="255" required>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 fw-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php
$delete_title = 'Hapus ruangan?';
$delete_note = 'dan semua pemesanannya akan dihapus. Tindakan ini tidak dapat dibatalkan.';
require 'includes/delete-modal.php';
?>

<script>
    // Show the room photo, or the "no photo" placeholder when there's none
    function showRoomPhoto(src) {
        const preview = document.getElementById('roomPreview');
        preview.src = src;
        preview.classList.toggle('d-none', !src);
        document.getElementById('roomPlaceholder').classList.toggle('d-none', !!src);
    }

    // Mark the photo as missing (red placeholder + message under the file input)
    function setRoomPhotoInvalid(invalid) {
        const placeholder = document.getElementById('roomPlaceholder');
        document.getElementById('roomThumbnail').classList.toggle('is-invalid', invalid);
        placeholder.classList.toggle('border-danger', invalid);
        placeholder.classList.toggle('text-danger', invalid);
        placeholder.classList.toggle('text-body-secondary', !invalid);
    }

    // Put a room in the add / edit modal. id 0 means a new room.
    function fillRoomForm(room) {
        const isNew = room.id == 0;
        const thumbnail = document.getElementById('roomThumbnail');
        document.getElementById('roomModalTitle').textContent = isNew ? 'Tambah ruangan' : 'Edit ruangan';
        document.getElementById('roomId').value = room.id;
        document.getElementById('roomName').value = room.name;
        document.getElementById('roomDescription').value = room.description;
        document.getElementById('roomCapacity').value = room.capacity;
        document.getElementById('roomLocation').value = room.location;
        document.getElementById('roomFacilities').value = room.facilities;
        document.getElementById('roomPic').value = room.person_in_charge;
        thumbnail.value = '';
        thumbnail.required = !room.thumbnail;
        showRoomPhoto(room.thumbnail);
        setRoomPhotoInvalid(false);
        document.getElementById('roomThumbnailHint').textContent = room.thumbnail ?
            'Kosongkan jika tidak ingin mengganti foto. Maksimal 2MB.' :
            'JPG, PNG, GIF, atau WEBP, maksimal 2MB.';
    }

    document.getElementById('roomModal').addEventListener('show.bs.modal', e => {
        // Opened by a button (not reopened after a failed save): fill it and drop the old error
        if (e.relatedTarget) {
            fillRoomForm(JSON.parse(e.relatedTarget.dataset.room));
            document.getElementById('roomFormError')?.remove();
        }
    });

    // Show the picked photo before saving
    document.getElementById('roomThumbnail').addEventListener('change', e => {
        if (e.target.files[0]) {
            showRoomPhoto(URL.createObjectURL(e.target.files[0]));
            setRoomPhotoInvalid(false);
        }
    });

    // Saved without a photo (the input is required for new rooms): show our message instead of the browser's
    document.getElementById('roomThumbnail').addEventListener('invalid', e => {
        e.preventDefault();
        setRoomPhotoInvalid(true);
        document.getElementById('roomPlaceholder').scrollIntoView({
            block: 'nearest'
        });
    });

    <?php if ($form): ?>
        // Saving failed: reopen the modal with what was typed (after Bootstrap's script in the footer has loaded)
        document.addEventListener('DOMContentLoaded', () => {
            fillRoomForm(<?= json_encode($form, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            bootstrap.Modal.getOrCreateInstance('#roomModal').show();
        });
    <?php endif; ?>
</script>
<?php if ($success) {
    [$success_title, $success_message, $success_param] = $success;
    require 'includes/success-modal.php';
} ?>
<?php require 'includes/footer.php'; ?>