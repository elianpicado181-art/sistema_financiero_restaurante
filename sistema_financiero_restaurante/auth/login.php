
<?php
session_start();

if (isset($_SESSION["id_usuario"])) {
    header("Location: ../index.php");
    exit;
}

$error = $_GET["error"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Sistema Financiero</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container d-flex justify-content-center align-items-center min-vh-100">
    <div class="card shadow p-4" style="width: 100%; max-width: 400px;">

        <div class="text-center mb-4">
            <h3 class="fw-bold">Sistema Financiero</h3>
            <p class="text-muted">Restaurante Monster Dogs</p>
        </div>

        <?php if ($error === "credenciales"): ?>
            <div class="alert alert-danger">
                Usuario o contraseña incorrectos.
            </div>
        <?php elseif ($error === "inactivo"): ?>
            <div class="alert alert-warning">
                Esta cuenta se encuentra inactiva.
            </div>
        <?php endif; ?>

        <form action="validar_login.php" method="POST">

            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input type="text" name="usuario" class="form-control"
                       required autocomplete="username">
            </div>

            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" name="contrasena" class="form-control"
                       required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Iniciar sesión
            </button>

        </form>

    </div>
</div>

</body>
</html>
