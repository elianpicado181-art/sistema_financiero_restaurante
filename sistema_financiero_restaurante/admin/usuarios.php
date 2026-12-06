<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    $_SESSION["rol"] !== "administrador"
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

// Token de seguridad
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$error = "";

// Mensajes después de redireccionar
if (isset($_GET["resultado"])) {
    $mensajes = [
        "crear" => "Usuario registrado correctamente.",
        "actualizar" => "Usuario actualizado correctamente.",
        "estado" => "Estado del usuario actualizado."
    ];

    $claveResultado = $_GET["resultado"];

    if (isset($mensajes[$claveResultado])) {
        $mensaje = $mensajes[$claveResultado];
    }
}

// Procesar formularios
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Solicitud no válida.");
    }

    $accion = $_POST["accion"] ?? "";

    // REGISTRAR USUARIO
    if ($accion === "crear") {

        $nombre = trim($_POST["nombre"] ?? "");
        $usuario = trim($_POST["usuario"] ?? "");
        $contrasena = $_POST["contrasena"] ?? "";
        $rol = $_POST["rol"] ?? "";

        if (
            $nombre === "" ||
            $usuario === "" ||
            $contrasena === "" ||
            !in_array($rol, ["administrador", "empleado"], true)
        ) {
            $error = "Complete todos los campos correctamente.";

        } elseif (strlen($contrasena) < 8) {

            $error = "La contraseña debe tener al menos 8 caracteres.";

        } else {

            $hash = password_hash(
                $contrasena,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO usuarios
                    (nombre, usuario, contrasena_hash, rol, estado)
                    VALUES (?, ?, ?, ?, 'Activo')";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "ssss",
                $nombre,
                $usuario,
                $hash,
                $rol
            );

            if ($stmt->execute()) {

                $mensaje = "Usuario registrado correctamente.";

            } else {

                $error = $stmt->errno === 1062
                    ? "El nombre de usuario ya existe."
                    : "No se pudo registrar el usuario.";
            }

            $stmt->close();
        }
    }

    // ACTUALIZAR USUARIO
    if ($accion === "actualizar") {

        $id = (int)($_POST["id_usuario"] ?? 0);
        $nombre = trim($_POST["nombre"] ?? "");
        $usuario = trim($_POST["usuario"] ?? "");
        $rol = $_POST["rol"] ?? "";
        $contrasena = $_POST["contrasena"] ?? "";

        if (
            $id <= 0 ||
            $nombre === "" ||
            $usuario === "" ||
            !in_array($rol, ["administrador", "empleado"], true)
        ) {

            $error = "Verifique los datos del usuario.";

        } elseif (
            $contrasena !== "" &&
            strlen($contrasena) < 8
        ) {

            $error = "La contraseña debe tener al menos 8 caracteres.";

        } else {

            if ($contrasena !== "") {

                $hash = password_hash(
                    $contrasena,
                    PASSWORD_DEFAULT
                );

                $sql = "UPDATE usuarios
                        SET nombre = ?,
                            usuario = ?,
                            rol = ?,
                            contrasena_hash = ?
                        WHERE id_usuario = ?";

                $stmt = $conexion->prepare($sql);

                $stmt->bind_param(
                    "ssssi",
                    $nombre,
                    $usuario,
                    $rol,
                    $hash,
                    $id
                );

            } else {

                $sql = "UPDATE usuarios
                        SET nombre = ?,
                            usuario = ?,
                            rol = ?
                        WHERE id_usuario = ?";

                $stmt = $conexion->prepare($sql);

                $stmt->bind_param(
                    "sssi",
                    $nombre,
                    $usuario,
                    $rol,
                    $id
                );
            }

            if ($stmt->execute()) {

                $mensaje = "Usuario actualizado correctamente.";

            } else {

                $error = $stmt->errno === 1062
                    ? "El nombre de usuario ya está registrado."
                    : "No se pudo actualizar el usuario.";
            }

            $stmt->close();
        }
    }

    // ACTIVAR O DESACTIVAR USUARIO
    if ($accion === "estado") {

        $id = (int)($_POST["id_usuario"] ?? 0);
        $nuevo_estado = $_POST["nuevo_estado"] ?? "";

        if ($id === (int)$_SESSION["id_usuario"]) {

            $error = "No puede desactivar su propia cuenta.";

        } elseif (
            $id <= 0 ||
            !in_array($nuevo_estado, ["Activo", "Inactivo"], true)
        ) {

            $error = "Solicitud no válida.";

        } else {

            $sql = "UPDATE usuarios
                    SET estado = ?
                    WHERE id_usuario = ?";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "si",
                $nuevo_estado,
                $id
            );

            if ($stmt->execute()) {

                $mensaje = "Estado del usuario actualizado.";

            } else {

                $error = "No se pudo actualizar el estado.";
            }

            $stmt->close();
        }
    }

    // REDIRECCIONAR SI LA OPERACIÓN FUE EXITOSA
    // Esto limpia el formulario y evita reenviar los datos.
    if ($mensaje !== "") {

        $accionExitosa = $_POST["accion"] ?? "";

        header(
            "Location: usuarios.php?resultado=" .
            urlencode($accionExitosa)
        );

        exit;
    }
}

// CONSULTAR USUARIO PARA EDITAR
$usuario_editar = null;

if (isset($_GET["editar"])) {

    $id_editar = (int)$_GET["editar"];

    $sql = "SELECT id_usuario, nombre, usuario, rol
            FROM usuarios
            WHERE id_usuario = ?";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "i",
        $id_editar
    );

    $stmt->execute();

    $usuario_editar = $stmt
        ->get_result()
        ->fetch_assoc();

    $stmt->close();
}

// CONSULTAR TODOS LOS USUARIOS
$sql = "SELECT id_usuario, nombre, usuario, rol, estado
        FROM usuarios
        ORDER BY id_usuario DESC";

$resultado = $conexion->query($sql);

// FUNCIÓN PARA PROTEGER LA SALIDA HTML
function e($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Gestión de usuarios | Monster Dogs</title>

    <!-- BOOTSTRAP -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- BOOTSTRAP ICONS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- CSS GENERAL DEL PANEL -->
    <link
        rel="stylesheet"
        href="../assets/css/admin-dashboard.css"
    >

    <style>

        body {
            background: #f3f6fc;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .encabezado {
            background: linear-gradient(
                120deg,
                #2457c5,
                #477ff5
            );
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(31,55,100,.06);
        }

        .card-header {
            background: white;
            border-bottom: 1px solid #edf0f5;
            padding: 18px;
            font-weight: 600;
        }

        .form-control,
        .form-select {
            padding: 11px;
            border-radius: 9px;
        }

        .btn {
            border-radius: 8px;
        }

        .table th {
            background: #f5f7fb;
            color: #475569;
            font-size: 13px;
        }

        .table td {
            vertical-align: middle;
        }

    </style>

</head>

<body>

<?php
$paginaActiva = "usuarios";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="container-fluid px-4 py-4">

        <!-- ENCABEZADO -->
        <div class="encabezado">

            <h3>
                <i class="bi bi-people"></i>
                Gestión de usuarios
            </h3>

            <p class="mb-0">
                Administración de cuentas y permisos del sistema.
            </p>

        </div>

        <!-- MENSAJES -->
        <?php if ($mensaje !== ""): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle"></i>

                <?php echo e($mensaje); ?>

            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle"></i>

                <?php echo e($error); ?>

            </div>

        <?php endif; ?>

        <!-- FORMULARIO -->
        <div class="card mb-4">

            <div class="card-header">

                <i class="bi bi-person-plus"></i>

                <?php
                echo $usuario_editar
                    ? "Editar usuario"
                    : "Registrar nuevo usuario";
                ?>

            </div>

            <div class="card-body">

                <form
                    method="POST"
                    action="usuarios.php"
                    autocomplete="off"
                >

                    <!-- TOKEN DE SEGURIDAD -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo e($_SESSION["csrf_token"]); ?>"
                    >

                    <!-- ACCIÓN -->
                    <input
                        type="hidden"
                        name="accion"
                        value="<?php
                            echo $usuario_editar
                                ? "actualizar"
                                : "crear";
                        ?>"
                    >

                    <!-- ID PARA EDITAR -->
                    <?php if ($usuario_editar): ?>

                        <input
                            type="hidden"
                            name="id_usuario"
                            value="<?php
                                echo e($usuario_editar["id_usuario"]);
                            ?>"
                        >

                    <?php endif; ?>

                    <div class="row g-3">

                        <!-- NOMBRE -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Nombre completo
                            </label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="100"
                                required
                                value="<?php
                                    echo e(
                                        $usuario_editar["nombre"] ?? ""
                                    );
                                ?>"
                            >

                        </div>

                        <!-- USUARIO -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Nombre de usuario
                            </label>

                            <input
                                type="text"
                                name="usuario"
                                class="form-control"
                                maxlength="50"
                                required
                                autocomplete="off"
                                value="<?php
                                    echo e(
                                        $usuario_editar["usuario"] ?? ""
                                    );
                                ?>"
                            >

                        </div>

                        <!-- CONTRASEÑA -->
                        <div class="col-md-6">

                            <label class="form-label">

                                Contraseña

                                <?php if ($usuario_editar): ?>

                                    <small class="text-muted">
                                        (Dejar vacía para conservarla)
                                    </small>

                                <?php endif; ?>

                            </label>

                            <input
                                type="password"
                                name="contrasena"
                                class="form-control"
                                minlength="8"
                                autocomplete="new-password"
                                <?php
                                    echo $usuario_editar
                                        ? ""
                                        : "required";
                                ?>
                            >

                        </div>

                        <!-- ROL -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Rol del usuario
                            </label>

                            <select
                                name="rol"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    Seleccione un rol
                                </option>

                                <option
                                    value="administrador"
                                    <?php
                                        echo (
                                            $usuario_editar["rol"] ?? ""
                                        ) === "administrador"
                                            ? "selected"
                                            : "";
                                    ?>
                                >
                                    Administrador
                                </option>

                                <option
                                    value="empleado"
                                    <?php
                                        echo (
                                            $usuario_editar["rol"] ?? ""
                                        ) === "empleado"
                                            ? "selected"
                                            : "";
                                    ?>
                                >
                                    Empleado
                                </option>

                            </select>

                        </div>

                    </div>

                    <!-- BOTONES DEL FORMULARIO -->
                    <div class="mt-4">

                        <button
                            type="submit"
                            class="btn btn-primary px-4"
                        >

                            <i class="bi bi-save"></i>

                            <?php
                                echo $usuario_editar
                                    ? "Guardar cambios"
                                    : "Registrar usuario";
                            ?>

                        </button>

                        <?php if ($usuario_editar): ?>

                            <a
                                href="usuarios.php"
                                class="btn btn-secondary"
                            >
                                Cancelar
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            </div>

        </div>

        <!-- LISTADO DE USUARIOS -->
        <div class="card">

            <div class="card-header">

                <i class="bi bi-list-ul"></i>

                Usuarios registrados

            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($resultado->num_rows > 0): ?>

                            <?php while ($fila = $resultado->fetch_assoc()): ?>

                                <tr>

                                    <!-- ID -->
                                    <td>
                                        <?php
                                            echo e($fila["id_usuario"]);
                                        ?>
                                    </td>

                                    <!-- NOMBRE -->
                                    <td>
                                        <?php
                                            echo e($fila["nombre"]);
                                        ?>
                                    </td>

                                    <!-- USUARIO -->
                                    <td>
                                        <?php
                                            echo e($fila["usuario"]);
                                        ?>
                                    </td>

                                    <!-- ROL -->
                                    <td>

                                        <?php if (
                                            $fila["rol"] === "administrador"
                                        ): ?>

                                            <span class="badge bg-primary">
                                                Administrador
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-info text-dark">
                                                Empleado
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- ESTADO -->
                                    <td>

                                        <?php if (
                                            $fila["estado"] === "Activo"
                                        ): ?>

                                            <span class="badge bg-success">
                                                Activo
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Inactivo
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- ACCIONES -->
                                    <td>

                                        <div class="d-flex gap-2">

                                            <!-- EDITAR -->
                                            <a
                                                href="usuarios.php?editar=<?php
                                                    echo e(
                                                        $fila["id_usuario"]
                                                    );
                                                ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Editar"
                                            >

                                                <i class="bi bi-pencil"></i>

                                            </a>

                                            <!-- ACTIVAR / DESACTIVAR -->
                                            <?php if (
                                                (int)$fila["id_usuario"]
                                                !==
                                                (int)$_SESSION["id_usuario"]
                                            ): ?>

                                                <form
                                                    method="POST"
                                                    action="usuarios.php"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php
                                                            echo e(
                                                                $_SESSION[
                                                                    "csrf_token"
                                                                ]
                                                            );
                                                        ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="accion"
                                                        value="estado"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="id_usuario"
                                                        value="<?php
                                                            echo e(
                                                                $fila[
                                                                    "id_usuario"
                                                                ]
                                                            );
                                                        ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="nuevo_estado"
                                                        value="<?php
                                                            echo
                                                            $fila["estado"]
                                                            === "Activo"
                                                                ? "Inactivo"
                                                                : "Activo";
                                                        ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm <?php
                                                            echo
                                                            $fila["estado"]
                                                            === "Activo"
                                                                ? "btn-outline-danger"
                                                                : "btn-outline-success";
                                                        ?>"
                                                        title="<?php
                                                            echo
                                                            $fila["estado"]
                                                            === "Activo"
                                                                ? "Desactivar"
                                                                : "Activar";
                                                        ?>"
                                                    >

                                                        <i class="bi <?php
                                                            echo
                                                            $fila["estado"]
                                                            === "Activo"
                                                                ? "bi-person-x"
                                                                : "bi-person-check";
                                                        ?>"></i>

                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center text-muted"
                                >
                                    No hay usuarios registrados.
                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <!-- BOTÓN VOLVER AL PANEL -->
        <div class="mt-4 mb-3">

            <a
                href="dashboard.php"
                class="btn btn-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Volver al panel

            </a>

        </div>

    </div>

</main>

</body>
</html>

<?php
$conexion->close();
?>