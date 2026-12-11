<?php
/**
 * service/auth.php - session guard.
 * Included at the top of every page that requires login.
 */
session_start();

if (!isset($_SESSION["id_pengguna"])) {
    header("Location: login.php");
    exit;
}
