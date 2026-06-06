<?php
// includes/middleware.php

require_once __DIR__ . '/auth.php';

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        // Jika bukan admin, tendang ke halaman depan
        header("Location: /index.php");
        exit;
    }
}

function requireUser() {
    requireLogin();
    if (!isUser()) {
        if (isAdmin()) {
            header("Location: /admin/index.php");
        } elseif (isKasir()) {
            header("Location: /kasir/index.php");
        } else {
            header("Location: /index.php");
        }
        exit;
    }
}

function requireKasir() {
    requireLogin();
    if (!isKasir()) {
        if (isAdmin()) {
            header("Location: /admin/index.php");
        } else {
            header("Location: /index.php");
        }
        exit;
    }
}

// Admin atau Kasir boleh akses (misal: lihat produk)
function requireAdminOrKasir() {
    requireLogin();
    if (!isAdmin() && !isKasir()) {
        header("Location: /index.php");
        exit;
    }
}
?>
