
<?php
session_start();

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$usuario = trim($_POST["usuario"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

$sql = "SELECT id_usuario, nombre, usuario, contrasena_hash, rol, estado
        FROM usuarios
        WHERE usuario = ?
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $usuario);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows === 1) {
    $datos = $resultado->fetch_assoc();

    if ($datos["estado"] !== "Activo") {
        header("Location: login.php?error=inactivo");
        exit;
    }

    if (password_verify($contrasena, $datos["contrasena_hash"])) {

        session_regenerate_id(true);

        $_SESSION["id_usuario"] = $datos["id_usuario"];
        $_SESSION["nombre"] = $datos["nombre"];
        $_SESSION["usuario"] = $datos["usuario"];
        $_SESSION["rol"] = $datos["rol"];

        if ($datos["rol"] === "administrador") {
            header("Location: ../admin/dashboard.php");
        } else {
            header("Location: ../empleado/dashboard.php");
        }

        exit;
    }
}

header("Location: login.php?error=credenciales");
exit;
