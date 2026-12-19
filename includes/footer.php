    <?php if (isset($_SESSION['user_id'])):
        $page = basename($_SERVER['SCRIPT_NAME']);
        // Kelola links to users.php but is also active on the other admin pages
        if ($page === 'rooms.php') {
            $page = 'users.php';
        }
    ?>
        <?php
        // Bottom menu, admins also get Kelola (users and rooms management)
        $menu = ['dashboard.php' => ['Beranda', 'house'], 'history.php' => ['Riwayat', 'clock']];
        if (!empty($is_admin)) {
            $menu['users.php'] = ['Kelola', 'gear'];
        }
        $menu['profile.php'] = ['Profil', 'person'];
        ?>
        <nav class="nav nav-fill fixed-bottom bg-white border-top py-1">
            <?php foreach ($menu as $href => [$label, $icon]): $active = $page === $href; ?>
                <a class="nav-link py-2 small <?= $active ? 'text-primary fw-medium' : 'text-body-secondary' ?>" href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $icon ?><?= $active ? '-fill' : '' ?> fs-5 lh-1 d-block mb-1"></i><?= $label ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    </body>

    </html>