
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

$nombre = htmlspecialchars(
    $_SESSION["nombre"] ?? "Empleado",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "dashboard";

require_once "../includes/sidebar.php";
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel de Empleado | Monster Dogs</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>

<body>

<main class="main-content">

    <!-- ENCABEZADO -->
    <header class="topbar d-flex justify-content-between align-items-center">

        <div>
            <h5 class="mb-1">Panel de empleado</h5>
            <small class="text-muted">
                Sistema Financiero | Monster Dogs
            </small>
        </div>

        <div class="text-end">
            <strong><?= $nombre ?></strong>

            <div>
                <small class="text-muted">Empleado</small>
            </div>
        </div>

    </header>

    <!-- BIENVENIDA -->
    <section class="welcome mt-4">

        <h3>Bienvenido, <?= $nombre ?></h3>

        <p>
            Desde este panel puedes administrar tus operaciones
            diarias de caja, ventas y gastos.
        </p>

    </section>

    <!-- MÓDULOS -->
    <div class="row g-4 mt-2">

        <!-- CAJA OPERATIVA -->
        <div class="col-md-6 col-xl-4">

            <div class="card module-card p-4 h-100">

                <i class="bi bi-cash-stack module-icon icon-caja"></i>

                <h5 class="mt-3">Caja operativa</h5>

                <p class="text-muted">
                    Consulta y administra la caja asignada
                    durante tu jornada laboral.
                </p>

                <a href="caja.php" class="btn btn-outline-primary mt-auto">
                    <i class="bi bi-arrow-right-circle me-2"></i>
                    Acceder
                </a>

            </div>

        </div>

        <!-- CIERRE DE CAJA -->
        <div class="col-md-6 col-xl-4">

            <div class="card module-card p-4 h-100">

                <i class="bi bi-lock module-icon icon-caja"></i>

                <h5 class="mt-3">Cierre de caja</h5>

                <p class="text-muted">
                    Registra el efectivo contado y realiza
                    el cierre de tu caja.
                </p>

                <a href="cierre_caja.php" class="btn btn-outline-primary mt-auto">
                    <i class="bi bi-arrow-right-circle me-2"></i>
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
                    Registra y consulta las ventas realizadas
                    según su método de pago.
                </p>

                <a href="ventas.php" class="btn btn-outline-primary mt-auto">
                    <i class="bi bi-arrow-right-circle me-2"></i>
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
                    Registra los gastos realizados durante
                    la operación del restaurante.
                </p>

                <a href="gastos.php" class="btn btn-outline-primary mt-auto">
                    <i class="bi bi-arrow-right-circle me-2"></i>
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
                    Consulta la información de tu cuenta
                    de usuario.
                </p>

                <a href="#" class="btn btn-outline-primary mt-auto">
                    <i class="bi bi-arrow-right-circle me-2"></i>
                    Acceder
                </a>

            </div>

        </div>

    </div>

</main>

</body>
</html>
