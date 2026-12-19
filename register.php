<?php
session_start();
require 'config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($name === '' || strlen($name) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Masukkan nama, email yang valid, dan kata sandi minimal 6 karakter.';
    } elseif ($password !== $_POST['password_confirm']) {
        $error = 'Kata sandi tidak cocok.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $hash);
        try {
            mysqli_stmt_execute($stmt);
            header('Location: login.php?registered=1');
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = 'Email sudah terdaftar.';
        }
    }
}

$title = 'Register';
$css = 'auth';
require 'includes/header.php';
?>
<div class="card border-0 shadow-sm rounded-4 m-auto">
    <div class="card-body p-4">
        <h1 class="h4 fw-semibold mb-1">MyRPS</h1>
        <p class="text-body-secondary mb-4">Buat akun baru untuk mulai.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <form method="post">
            <div class="mb-3">
                <label for="name" class="form-label fw-medium">Nama</label>
                <input type="text" id="name" name="name" class="form-control" placeholder="Nama lengkap Anda" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" maxlength="255" autocomplete="name" required autofocus>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label fw-medium">Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nama@contoh.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email" required>
            </div>
            <?php foreach (
                [
                    'password' => ['Kata Sandi', 'Minimal 6 karakter', 'mb-3'],
                    'password_confirm' => ['Konfirmasi Kata Sandi', 'Ulangi kata sandi Anda', 'mb-4'],
                ] as $field => [$label, $placeholder, $margin]
            ): ?>
                <div class="<?= $margin ?>">
                    <label for="<?= $field ?>" class="form-label fw-medium"><?= $label ?></label>
                    <div class="input-group">
                        <input type="password" id="<?= $field ?>" name="<?= $field ?>" class="form-control" placeholder="<?= $placeholder ?>" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="btn border text-body-secondary toggle-password" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">Daftar</button>
        </form>
        <script>
            document.querySelectorAll('.toggle-password').forEach(btn => btn.addEventListener('click', () => {
                const input = btn.previousElementSibling;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            }));
        </script>
        <p class="text-center small text-body-secondary mt-3 mb-0">Sudah punya akun? <a href="login.php" class="fw-medium text-decoration-none">Masuk</a></p>
    </div>
</div>
<?php require 'includes/footer.php'; ?>