<?php
session_start();
require 'config/database.php';
require 'includes/auth.php';

// Only admins can manage users
if (!$is_admin) {
    header('Location: dashboard.php');
    exit;
}

$error = '';      // shown above the table
$form = null;     // set when saving a user failed, reopens the user modal with what was typed
$form_error = ''; // shown inside the user modal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $is_self = $id == $_SESSION['user_id'];

    if (($_POST['action'] ?? '') === 'delete') {
        // Delete a user. Their bookings are deleted too (ON DELETE CASCADE in schema.sql)
        if ($is_self) {
            $error = 'Anda tidak dapat menghapus akun Anda sendiri.';
        } else {
            $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            header('Location: users.php?deleted=1');
            exit;
        }
    } else {
        // Add a user (id 0) or edit one.
        // Admins can't change their own role, so there's always at least one admin left.
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $is_self ? $current_user['role'] : ($_POST['role'] ?? '');

        if ($name === '' || strlen($name) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['user', 'admin'])) {
            $form_error = 'Masukkan nama, email yang valid, dan peran.';
        } elseif ((!$id || $password !== '') && strlen($password) < 6) {
            // A new user needs a password. When editing, an empty password means "keep the current one".
            $form_error = 'Kata sandi minimal 6 karakter.';
        } else {
            try {
                if (!$id) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, 'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                    mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $hash, $role);
                    mysqli_stmt_execute($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, 'UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                    mysqli_stmt_bind_param($stmt, 'sssi', $name, $email, $role, $id);
                    mysqli_stmt_execute($stmt);

                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE id = ?');
                        mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                        mysqli_stmt_execute($stmt);
                    }
                }
                header('Location: users.php?saved=' . ($id ? 'updated' : 'added'));
                exit;
            } catch (mysqli_sql_exception $e) {
                $form_error = 'Email sudah terdaftar.';
            }
        }

        if ($form_error) {
            $form = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role, 'self' => $is_self];
        }
    }
}

$users = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, name, email, role, avatar FROM users ORDER BY name'), MYSQLI_ASSOC);

// The user modal is filled from this JSON. JSON_HEX_* keeps it safe inside <script>, htmlspecialchars() when it's in an attribute.
function user_json($user)
{
    return json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
$new_user = ['id' => 0, 'name' => '', 'email' => '', 'role' => 'user', 'self' => false];

// Success modal after a redirect from above: title, message and the query parameter that triggered it
$success = match (true) {
    ($_GET['saved'] ?? '') === 'added' => ['Pengguna ditambahkan!', 'Akun pengguna baru berhasil dibuat.', 'saved'],
    ($_GET['saved'] ?? '') === 'updated' => ['Perubahan disimpan!', 'Data pengguna berhasil diperbarui.', 'saved'],
    isset($_GET['deleted']) => ['Pengguna dihapus!', 'Pengguna dan semua pemesanannya berhasil dihapus.', 'deleted'],
    default => null,
};

$title = 'Users';
require 'includes/header.php';
?>
<div class="container-lg px-0">
    <h1 class="h4 fw-semibold mb-1">Kelola</h1>
    <p class="text-body-secondary mb-4">Tambah, ubah, dan hapus pengguna dan ruangan.</p>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <?php require 'includes/admin-tabs.php'; ?>
        <button type="button" class="btn btn-primary fw-medium" data-bs-toggle="modal" data-bs-target="#userModal" data-user="<?= htmlspecialchars(user_json($new_user)) ?>">
            <i class="bi bi-plus-lg"></i> Tambah pengguna
        </button>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="small">
                        <th class="fw-medium text-body-secondary">No</th>
                        <th class="fw-medium text-body-secondary">Nama</th>
                        <th class="fw-medium text-body-secondary">Email</th>
                        <th class="fw-medium text-body-secondary">Peran</th>
                        <th><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $user): $is_self = $user['id'] == $_SESSION['user_id']; ?>
                        <tr>
                            <td class="text-body-secondary"><?= $i + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2 text-nowrap">
                                    <?php if ($user['avatar']): ?>
                                        <img src="<?= htmlspecialchars($user['avatar']) ?>" class="rounded-circle object-fit-cover" width="32" height="32" alt="">
                                    <?php else: ?>
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary-emphasis fw-semibold small" style="width: 32px; height: 32px"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <span class="fw-medium"><?= htmlspecialchars($user['name']) ?></span>
                                    <?php if ($is_self): ?><small class="text-body-secondary">(Anda)</small><?php endif; ?>
                                </div>
                            </td>
                            <td class="text-body-secondary"><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis fw-medium">Admin</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-body-secondary text-body-secondary fw-medium">Pengguna</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm border" data-bs-toggle="modal" data-bs-target="#userModal"
                                    data-user="<?= htmlspecialchars(user_json(['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'], 'self' => $is_self])) ?>"
                                    aria-label="Edit <?= htmlspecialchars($user['name']) ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                                <?php if (!$is_self): ?>
                                    <button type="button" class="btn btn-sm border text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                        data-id="<?= $user['id'] ?>" data-name="<?= htmlspecialchars($user['name']) ?>"
                                        aria-label="Hapus <?= htmlspecialchars($user['name']) ?>" title="Hapus"><i class="bi bi-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / edit user, filled by the script below from the clicked button's data-user -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content border-0 rounded-4">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h2 class="modal-title h5 fw-semibold" id="userModalTitle">Tambah pengguna</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4">
                <?php if ($form_error): ?><div class="alert alert-danger" id="userFormError"><?= $form_error ?></div><?php endif; ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" id="userId" value="0">
                <div class="mb-3">
                    <label for="userName" class="form-label fw-medium">Nama</label>
                    <input type="text" id="userName" name="name" class="form-control" placeholder="Nama lengkap" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label for="userEmail" class="form-label fw-medium">Email</label>
                    <input type="email" id="userEmail" name="email" class="form-control" placeholder="nama@contoh.com" required>
                </div>
                <div class="mb-3">
                    <label for="userPassword" class="form-label fw-medium">Kata Sandi</label>
                    <div class="input-group">
                        <input type="password" id="userPassword" name="password" class="form-control" minlength="6" autocomplete="new-password">
                        <button type="button" class="btn border text-body-secondary" id="toggleUserPassword" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div>
                    <label for="userRole" class="form-label fw-medium">Peran</label>
                    <select id="userRole" name="role" class="form-select">
                        <option value="user">Pengguna</option>
                        <option value="admin">Admin</option>
                    </select>
                    <div class="form-text" id="userRoleHint" hidden>Anda tidak dapat mengubah peran Anda sendiri.</div>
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
$delete_title = 'Hapus pengguna?';
$delete_note = 'dan semua pemesanannya akan dihapus. Tindakan ini tidak dapat dibatalkan.';
require 'includes/delete-modal.php';
?>

<script>
    // Put a user in the add / edit modal. id 0 means a new user.
    function fillUserForm(user) {
        const isNew = user.id == 0;
        const password = document.getElementById('userPassword');
        const role = document.getElementById('userRole');
        document.getElementById('userModalTitle').textContent = isNew ? 'Tambah pengguna' : 'Edit pengguna';
        document.getElementById('userId').value = user.id;
        document.getElementById('userName').value = user.name;
        document.getElementById('userEmail').value = user.email;
        password.value = '';
        password.required = isNew;
        password.placeholder = isNew ? 'Minimal 6 karakter' : 'Kosongkan jika tidak diubah';
        role.value = user.role;
        role.disabled = user.self;
        document.getElementById('userRoleHint').hidden = !user.self;
    }

    document.getElementById('userModal').addEventListener('show.bs.modal', e => {
        // Opened by a button (not reopened after a failed save): fill it and drop the old error
        if (e.relatedTarget) {
            fillUserForm(JSON.parse(e.relatedTarget.dataset.user));
            document.getElementById('userFormError')?.remove();
        }
    });

    document.getElementById('toggleUserPassword').addEventListener('click', e => {
        const input = document.getElementById('userPassword');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        e.currentTarget.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        e.currentTarget.ariaLabel = show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    });

    <?php if ($form): ?>
        // Saving failed: reopen the modal with what was typed (after Bootstrap's script in the footer has loaded)
        document.addEventListener('DOMContentLoaded', () => {
            fillUserForm(<?= user_json($form) ?>);
            bootstrap.Modal.getOrCreateInstance('#userModal').show();
        });
    <?php endif; ?>
</script>
<?php if ($success) {
    [$success_title, $success_message, $success_param] = $success;
    require 'includes/success-modal.php';
} ?>
<?php require 'includes/footer.php'; ?>