<!DOCTYPE html>
<html>

<head>
    <title><?= htmlspecialchars($title) ?> - RPS Booking</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
    <link rel="stylesheet" href="css/global.css">
    <?php if (isset($css)): ?>
        <link rel="stylesheet" href="css/<?= $css ?>.css"><?php endif; ?>
</head>

<body>
    <?php if (isset($current_user)): // set by includes/auth.php 
    ?>
        <nav class="navbar fixed-top bg-white border-bottom">
            <div class="container-lg px-3 px-lg-0"><!-- px matches body padding so the brand lines up with page content -->
                <a class="navbar-brand fw-semibold text-primary" href="dashboard.php">MyRPS</a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm rounded-pill d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if ($current_user['avatar']): ?>
                            <img src="<?= htmlspecialchars($current_user['avatar']) ?>" class="rounded-circle object-fit-cover" width="28" height="28" alt="">
                        <?php else: ?>
                            <i class="bi bi-person-circle fs-5"></i>
                        <?php endif; ?>
                        <span class="text-truncate" style="max-width: 140px"><?= htmlspecialchars($current_user['name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>