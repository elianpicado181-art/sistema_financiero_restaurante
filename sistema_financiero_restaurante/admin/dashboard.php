
<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    ($_SESSION["rol"] ?? "") !== "administrador"
) {
    header("Location: ../auth/login.php");
    exit;
}

$nombre = htmlspecialchars(
    $_SESSION["nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel de Administración | Sistema Financiero</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- CSS externo -->
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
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

        <a href="usuarios.php">
            <i class="bi bi-people"></i>
            <span class="menu-text">Usuarios</span>
        </a>

        <a href="../empleado/caja.php">
            <i class="bi bi-cash-stack"></i>
            <span class="menu-text">Caja operativa</span>
        </a>

        <a href="../empleado/cierre_caja.php">
            <i class="bi bi-cash-coin"></i>
            <span class="menu-text">Cierre de caja</span>
        </a>

        <a href="../empleado/ventas.php">
            <i class="bi bi-cart"></i>
            <span class="menu-text">Ventas</span>
        </a>

        <a href="../empleado/gastos.php">
            <i class="bi bi-receipt"></i>
            <span class="menu-text">Gastos</span>
        </a>

        <a href="saldos.php">
            <i class="bi bi-wallet2"></i>
            <span class="menu-text">Saldos financieros</span>
        </a>

        <a href="depositos.php">
            <i class="bi bi-bank"></i>
            <span class="menu-text">Depósitos datáfono</span>
        </a>

        <a href="historial.php">
            <i class="bi bi-clock-history"></i>
            <span class="menu-text">Historial financiero</span>
        </a>

        <a href="reportes.php">
            <i class="bi bi-bar-chart"></i>
            <span class="menu-text">Reportes</span>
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

    <!-- ENCABEZADO -->
    <header class="topbar d-flex justify-content-between align-items-center">

        <div>
            <h5 class="mb-1">Panel de Administración</h5>
            <small class="text-muted">
                Sistema Financiero Restaurante
            </small>
        </div>

        <div class="text-end">
            <strong><?php echo $nombre; ?></strong>

            <div>
                <small class="text-muted">Administrador</small>
            </div>
        </div>

    </header>


    <!-- BIENVENIDA -->
    <section class="mb-4">

        <h3>Bienvenido, <?php echo $nombre; ?></h3>

        <p>
            Administra y consulta las operaciones financieras de Monster Dogs.
        </p>

    </section>


    <!-- MODULOS -->
    <div class="row g-4">

        <!-- USUARIOS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-people module-icon"></i>

                <h5 class="mt-3">Gestión de usuarios</h5>

                <p class="text-muted">
                    Administra las cuentas y permisos del sistema.
                </p>

                <a href="usuarios.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- CAJA -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-cash-stack module-icon"></i>

                <h5 class="mt-3">Caja operativa</h5>

                <p class="text-muted">
                    Controla las aperturas y operaciones de caja.
                </p>

                <a href="../empleado/caja.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- CIERRE DE CAJA -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-cash-coin module-icon"></i>

                <h5 class="mt-3">Cierre de caja</h5>

                <p class="text-muted">
                    Consulta las cajas abiertas y realiza los cierres de los empleados.
                </p>

                <a href="../empleado/cierre_caja.php"
                   class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- VENTAS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-cart module-icon"></i>

                <h5 class="mt-3">Ventas</h5>

                <p class="text-muted">
                    Registra las ventas por método de pago.
                </p>

                <a href="../empleado/ventas.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- GASTOS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-receipt module-icon"></i>

                <h5 class="mt-3">Gastos</h5>

                <p class="text-muted">
                    Registra y clasifica los gastos del restaurante.
                </p>

                <a href="../empleado/gastos.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- DEPOSITOS DATÁFONO -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-bank module-icon"></i>

                <h5 class="mt-3">Depósitos de datáfono</h5>

                <p class="text-muted">
                    Controla las comisiones y depósitos pendientes.
                </p>

                <a href="depositos.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- SALDOS FINANCIEROS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-wallet2 module-icon"></i>

                <h5 class="mt-3">Saldos financieros</h5>

                <p class="text-muted">
                    Consulta el efectivo acumulado, saldo bancario,
                    datáfono pendiente y realiza ajustes financieros.
                </p>

                <a href="saldos.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- HISTORIAL FINANCIERO -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-clock-history module-icon"></i>

                <h5 class="mt-3">Historial financiero</h5>

                <p class="text-muted">
                    Consulta el historial de cierres de caja, gastos,
                    depósitos de datáfono y ajustes de saldos.
                </p>

                <a href="historial.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>


        <!-- REPORTES FINANCIEROS -->
        <div class="col-md-6 col-xl-4">
            <div class="card module-card p-4 h-100">

                <i class="bi bi-bar-chart module-icon"></i>

                <h5 class="mt-3">Reportes financieros</h5>

                <p class="text-muted">
                    Consulta ventas, gastos, comisiones y resultados
                    financieros por período.
                </p>

                <a href="reportes.php" class="btn btn-outline-primary mt-auto">
                    Acceder
                </a>

            </div>
        </div>

    </div>

</main>

</body>
</html>
