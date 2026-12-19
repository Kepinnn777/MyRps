<?php
session_start();
require 'config/database.php';
require 'config/google.php';

// Google sends g_csrf_token as both a cookie and a POST field, they must match
if (empty($_POST['g_csrf_token']) || $_POST['g_csrf_token'] !== ($_COOKIE['g_csrf_token'] ?? '')) {
    header('Location: login.php?google_error=1');
    exit;
}

// Ask Google to verify the ID token (checks signature + expiry)
// ponytail: one HTTP call per login, fine for low traffic; verify the JWT locally with Google's public keys if traffic grows
$response = file_get_contents(
    'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($_POST['credential'] ?? ''),
    false,
    stream_context_create(['http' => ['ignore_errors' => true]])
);
$google = json_decode($response, true);

if (($google['aud'] ?? '') !== $google_client_id
    || !in_array($google['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'])
    || ($google['email_verified'] ?? '') !== 'true'
) {
    header('Location: login.php?google_error=1');
    exit;
}

$google_id = $google['sub'];
$email = $google['email'];

// Only registered users can log in with Google
$stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ?');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    header('Location: login.php?google_error=not_registered');
    exit;
}

// Remember the Google account on first Google login
$user_id = $user['id'];
$stmt = mysqli_prepare($conn, 'UPDATE users SET google_id = ? WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'si', $google_id, $user_id);
mysqli_stmt_execute($stmt);

session_regenerate_id(true);
$_SESSION['user_id'] = $user_id;
header('Location: dashboard.php');
