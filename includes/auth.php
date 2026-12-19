<?php
// Include on pages that require login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Look up the logged in user. If an admin deleted this account, log them out.
$stmt = mysqli_prepare($conn, 'SELECT name, role, avatar FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$current_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$current_user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Pages can use this to show or hide admin features
$is_admin = $current_user['role'] === 'admin';
