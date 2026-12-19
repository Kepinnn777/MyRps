<?php
session_start();
require 'config/database.php';
require 'config/google.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, 'SELECT id, password FROM users WHERE email = ?');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Email atau kata sandi salah.';
}

$title = 'Login';
$css = 'auth';
require 'includes/header.php';
?>
<div class="card border-0 shadow-sm rounded-4 m-auto">
    <div class="card-body p-4">
        <h1 class="h4 fw-semibold mb-1">MyRPS</h1>
        <p class="text-body-secondary mb-4">Masuk ke akun Anda untuk melanjutkan.</p>
        <?php if (isset($_GET['registered'])): ?><div class="alert alert-success">Akun berhasil dibuat, silakan masuk.</div><?php endif; ?>
        <?php if (isset($_GET['google_error'])): ?>
            <div class="alert alert-danger">
                <?= $_GET['google_error'] === 'not_registered'
                    ? 'Akun Google ini belum terdaftar. Silakan daftar terlebih dahulu.'
                    : 'Login dengan Google gagal, silakan coba lagi.' ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <form method="post">
            <div class="mb-3">
                <label for="email" class="form-label fw-medium">Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="nama@contoh.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-medium">Kata Sandi</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi Anda" autocomplete="current-password" required>
                    <button type="button" class="btn border text-body-secondary" aria-label="Tampilkan kata sandi"
                        onclick="const i = document.getElementById('password'), show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye'; this.ariaLabel = show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">Masuk</button>
        </form>
        <p class="text-center small text-body-secondary mt-3 mb-0">Belum punya akun? <a href="register.php" class="fw-medium text-decoration-none">Daftar</a></p>
        <?php if ($google_client_id): ?>
            <div class="d-flex align-items-center gap-3 my-4 small text-body-secondary">
                <hr class="flex-grow-1 m-0"><span>atau</span>
                <hr class="flex-grow-1 m-0">
            </div>
            <div id="g_id_onload" data-client_id="<?= $google_client_id ?>" data-login_uri="<?= $google_login_uri ?>" data-auto_prompt="false"></div>
            <div class="d-flex justify-content-center">
                <div class="g_id_signin" data-type="standard" data-locale="id"></div>
            </div>
            <script>
                // Google's button only takes a pixel width (200–400), so size it to the card before the GSI script renders it
                const gBtn = document.querySelector('.g_id_signin');
                gBtn.dataset.width = Math.min(400, gBtn.parentElement.offsetWidth);
            </script>
            <script src="https://accounts.google.com/gsi/client" async></script>
        <?php endif; ?>
    </div>
</div>
<?php require 'includes/footer.php'; ?>