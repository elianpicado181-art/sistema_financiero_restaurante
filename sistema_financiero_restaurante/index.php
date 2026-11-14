
<?php
session_start();

if (isset($_SESSION["id_usuario"])) {
    if ($_SESSION["rol"] === "administrador") {
        header("Location: admin/dashboard.php");
        exit;
    }

    if ($_SESSION["rol"] === "empleado") {
        header("Location: empleado/dashboard.php");
        exit;
    }
}

header("Location: auth/login.php");
exit;
?>
