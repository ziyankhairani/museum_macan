<?php
/**
 * service/visitor_auth.php - session guard for VISITOR pages (Book a Visit).
 * Separate from service/auth.php, which protects the staff pages.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["id_pengunjung"])) {
    header("Location: visitor_login.php");
    exit;
}

// CSRF token used by the visitor forms and the Cancel button
if (empty($_SESSION["csrf_pengunjung"])) {
    $_SESSION["csrf_pengunjung"] = bin2hex(random_bytes(32));
}
