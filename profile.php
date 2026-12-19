<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';

$stmt = mysqli_prepare($conn, 'SELECT name, email, password, avatar FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $password = $_POST['password'] ?? '';
    $file = $_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE, 'size' => 0];

    // Detect the image type from the file contents, never trust the uploaded file name
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $ext = $file['error'] === UPLOAD_ERR_OK ? ($exts[mime_content_type($file['tmp_name'])] ?? null) : null;
    $new_avatar = $ext ? 'uploads/' . bin2hex(random_bytes(8)) . ".$ext" : null;

    // Keep what was typed in the form if there's an error
    $user['name'] = $name;

    if (!$_POST) {
        // PHP drops the whole form when the upload is bigger than post_max_size
        $error = 'Ukuran foto maksimal 2MB.';
    } elseif ($name === '' || strlen($name) > 255) {
        $error = 'Masukkan nama Anda.';
    } elseif ($password !== '' && !password_verify($_POST['current_password'] ?? '', $user['password'])) {
        $error = 'Kata sandi saat ini salah.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Kata sandi baru minimal 6 karakter.';
    } elseif ($password !== ($_POST['password_confirm'] ?? '')) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } elseif ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 2MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE && !$ext) {
        $error = 'Foto harus berupa gambar JPG, PNG, GIF, atau WEBP.';
    } elseif ($new_avatar && !move_uploaded_file($file['tmp_name'], $new_avatar)) {
        $error = 'Foto gagal disimpan, silakan coba lagi.';
    } else {
        // Empty password / no photo means "keep the current one"
        $hash = $password === '' ? $user['password'] : password_hash($password, PASSWORD_DEFAULT);
        $avatar = $new_avatar ?? $user['avatar'];
        $stmt = mysqli_prepare($conn, 'UPDATE users SET name = ?, password = ?, avatar = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'sssi', $name, $hash, $avatar, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);

        if ($new_avatar && $user['avatar'] && is_file($user['avatar'])) {
            unlink($user['avatar']);
        }
        header('Location: profile.php?saved=1');
        exit;
    }
}

// Password fields: name => [label, autocomplete]
$password_fields = [
    'current_password' => ['Kata sandi saat ini', 'current-password'],
    'password' => ['Kata sandi baru', 'new-password'],
    'password_confirm' => ['Konfirmasi kata sandi baru', 'new-password'],
];

$title = 'Profile';
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <h1 class="h4 fw-semibold mb-1">Profil</h1>
    <p class="text-body-secondary mb-4">Kelola foto, nama, dan kata sandi akun Anda.</p>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="row g-3 g-lg-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <img src="<?= htmlspecialchars($current_user['avatar'] ?? '') ?>" id="avatarPreview" class="rounded-circle object-fit-cover" width="112" height="112" alt="Foto profil" <?= $current_user['avatar'] ? '' : 'hidden' ?>>
                        <?php if (!$current_user['avatar']): ?>
                            <span id="avatarInitial" class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary-emphasis fw-semibold fs-1" style="width: 112px; height: 112px"><?= htmlspecialchars(mb_strtoupper(mb_substr($current_user['name'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 border border-3 border-white d-flex align-items-center justify-content-center" style="width: 36px; height: 36px" onclick="document.getElementById('avatar').click()" aria-label="Ganti foto" title="Ganti foto"><i class="bi bi-camera"></i></button>
                    </div>
                    <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
                    <h2 class="h5 fw-semibold mb-1 text-break"><?= htmlspecialchars($current_user['name']) ?></h2>
                    <p class="text-body-secondary small mb-3 text-break"><?= htmlspecialchars($user['email']) ?></p>
                    <?php if ($is_admin): ?>
                        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis fw-medium">Admin</span>
                    <?php else: ?>
                        <span class="badge rounded-pill bg-body-secondary text-body-secondary fw-medium">Pengguna</span>
                    <?php endif; ?>
                    <p class="small text-body-secondary mt-3 mb-0" id="avatarHint">JPG, PNG, GIF, atau WEBP, maks. 2MB.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Informasi akun</h2>
                    <div class="d-grid gap-3">
                        <div>
                            <label for="name" class="form-label fw-medium">Nama</label>
                            <input type="text" id="name" name="name" class="form-control" placeholder="Nama lengkap" maxlength="255" value="<?= htmlspecialchars($user['name']) ?>" autocomplete="name" required>
                        </div>
                        <div>
                            <label for="email" class="form-label fw-medium">Email</label>
                            <input type="email" id="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                            <div class="form-text">Email tidak dapat diubah.</div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h2 class="h6 fw-semibold mb-1">Ubah kata sandi</h2>
                    <p class="small text-body-secondary mb-3">Kosongkan jika tidak ingin mengubah kata sandi.</p>
                    <div class="d-grid gap-3">
                        <?php foreach ($password_fields as $field => [$label, $autocomplete]): ?>
                            <div>
                                <label for="<?= $field ?>" class="form-label fw-medium"><?= $label ?></label>
                                <div class="input-group">
                                    <input type="password" id="<?= $field ?>" name="<?= $field ?>" class="form-control" autocomplete="<?= $autocomplete ?>" <?= $field === 'password' ? 'minlength="6" placeholder="Minimal 6 karakter"' : '' ?>>
                                    <button type="button" class="btn border text-body-secondary toggle-password" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-medium">Simpan perubahan</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<script>
    // Show the picked photo right away (it's only saved with the form)
    document.getElementById('avatar').addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) return;
        const preview = document.getElementById('avatarPreview');
        preview.src = URL.createObjectURL(file);
        preview.hidden = false;
        document.getElementById('avatarInitial')?.remove();
        document.getElementById('avatarHint').textContent = 'Foto baru dipilih, klik Simpan perubahan untuk menyimpan.';
    });

    document.querySelectorAll('.toggle-password').forEach(btn => btn.addEventListener('click', () => {
        const input = btn.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        btn.ariaLabel = show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    }));
</script>
<?php if (isset($_GET['saved'])) {
    $success_title = 'Profil disimpan!';
    $success_message = 'Perubahan profil Anda berhasil disimpan.';
    $success_param = 'saved';
    require 'includes/success-modal.php';
} ?>
<?php require 'includes/footer.php'; ?>