<?php
session_start();

// Only the visitor session is cleared (a staff login in the same browser stays untouched)
unset($_SESSION["id_pengunjung"], $_SESSION["nama_pengunjung"], $_SESSION["csrf_pengunjung"]);
session_regenerate_id(true);

header("Location: visitor_login.php");
exit;
