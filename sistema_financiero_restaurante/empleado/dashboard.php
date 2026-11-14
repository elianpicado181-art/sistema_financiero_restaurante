
<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "empleado"
) {
    header("Location: ../auth/login.php");
    exit;
}

$nombre = htmlspecialchars($_SESSION["nombre"], ENT_QUOTES, "UTF-8");
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel de Empleado | Sistema Financiero</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!-- MENU LATERAL -->
<aside class="sidebar">

    <div class="brand">
        <i class="bi bi-wallet2"></i>
        <span class="brand-text">Monster Dogs</span>
    </div>

    <nav class="mt-3">

        <a href="dashboard.php" class="active">
            <i class="bi bi-grid"></i>
            <span class="menu-text">Panel principal</span>
        </a>

        <a href="caja.php">
            <i class="bi bi-cash-stack"></i>
            <span class="menu-text">Caja operativa</span>
        </a>

        <a href="ventas.php">
            <i class="bi bi-cart"></i>
            <span class="menu-text">Ventas</span>
        </a>

        <a href="gastos.php">
            <i class="bi bi-receipt"></i>
            <span class="menu-text">Gastos</span>
        </a>

        <a href="#">
            <i class="bi bi-person-circle"></i>
            <span class="menu-text">Mi perfil</span>
        </a>

    </nav>

    <div class="logout">
        <a href="../auth/logout.php">
            <i class="bi bi-box-arrow-left"></i>
            <span class="menu-text">Cerrar sesión</span>
        </a>
    </div>

</aside>

<!-- CONTENIDO PRINCIPAL -->
<main class="main-content">

    <header class="topbar d-flex justify-content-between align-items-center">

        <div>
            <h5 class="mb-1">Panel de Empleado</h5>
            <small class="text-muted">Sistema Financiero Restaurante</small>
        </div>

        <div class="text-end">
            <strong><?php echo $nombre; ?></strong>
            <div>
                <small class="text-muted">Empleado</small>
            </div>
        </div>

    </header>

    <section class="welcome">

        <h3>Bienvenido, <?php echo $nombre; ?></h3>

        <p>
            Desde aquí puedes registrar y consultar tus operaciones de caja.
        </p>

    </section>

    <div class="row g-4">

        <!-- CAJA -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-cash-stack module-icon icon-caja"></i>

                <h5 class="mt-3">Caja operativa</h5>

                <a href="cierre_caja.php">
    <i class="bi bi-lock"></i>
    <span class="menu-text">Cierre de caja</span>
</a>

                <p class="text-muted">
                    Abre y cierra la caja registrando el efectivo correspondiente.
                </p>

                <a href="caja.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>

        <!-- VENTAS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-cart module-icon icon-ventas"></i>

                <h5 class="mt-3">Ventas</h5>

                <p class="text-muted">
                    Registra las ventas según su método de pago.
                </p>

                <a href="ventas.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>

        <!-- GASTOS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-receipt module-icon icon-gastos"></i>

                <h5 class="mt-3">Gastos</h5>

                <p class="text-muted">
                    Registra los gastos realizados durante la operación.
                </p>

                <a href="gastos.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>

        <!-- PERFIL -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-person-circle module-icon icon-perfil"></i>

                <h5 class="mt-3">Mi perfil</h5>

                <p class="text-muted">
                    Consulta tu información de usuario.
                </p>

                <a href="#" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>

    </div>

</main>

</body>
</html>
