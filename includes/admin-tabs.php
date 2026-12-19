<?php
// Switcher between the admin (Kelola) pages. Add a page here to add a tab.
$admin_tabs = ['users.php' => ['Pengguna', 'people'], 'rooms.php' => ['Ruangan', 'door-open']];
?>
<nav class="d-inline-flex bg-body-secondary rounded-3 p-1" aria-label="Menu kelola">
    <?php foreach ($admin_tabs as $href => [$label, $icon]): $active = basename($_SERVER['SCRIPT_NAME']) === $href; ?>
        <a href="<?= $href ?>" class="btn border-0 rounded-2 px-3 py-1 <?= $active ? 'bg-body shadow-sm fw-medium' : 'text-body-secondary' ?>" <?= $active ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-<?= $icon ?> me-1"></i><?= $label ?>
        </a>
    <?php endforeach; ?>
</nav>