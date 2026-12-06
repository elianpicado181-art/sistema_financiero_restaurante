
<?php
// Página activa para resaltar la opción del menú
$paginaActiva = $paginaActiva ?? "";

// Obtener el rol del usuario
$rol = $_SESSION["rol"] ?? "";

$esAdministrador = ($rol === "administrador");
?>

<aside class="sidebar">

    <!-- LOGO Y NOMBRE -->
    <div class="brand">
        <i class="bi bi-wallet2"></i>
        <span class="brand-text">Monster Dogs</span>
    </div>

    <!-- MENÚ DE NAVEGACIÓN -->
    <nav class="mt-3">

        <!-- PANEL PRINCIPAL -->
        <a href="../admin/dashboard.php"
           class="<?= $paginaActiva === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid"></i>
            <span class="menu-text">Panel principal</span>
        </a>

        <?php if ($esAdministrador): ?>

            <!-- OPCIONES EXCLUSIVAS DEL ADMINISTRADOR -->
            <a href="../admin/usuarios.php"
               class="<?= $paginaActiva === 'usuarios' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span class="menu-text">Usuarios</span>
            </a>

        <?php endif; ?>

        <!-- OPCIONES PARA ADMINISTRADOR Y EMPLEADO -->
        <a href="../empleado/caja.php"
           class="<?= $paginaActiva === 'caja' ? 'active' : '' ?>">
            <i class="bi bi-cash-stack"></i>
            <span class="menu-text">Caja operativa</span>
        </a>

        <a href="../empleado/cierre_caja.php"
           class="<?= $paginaActiva === 'cierre' ? 'active' : '' ?>">
            <i class="bi bi-cash-coin"></i>
            <span class="menu-text">Cierre de caja</span>
        </a>

        <a href="../empleado/ventas.php"
           class="<?= $paginaActiva === 'ventas' ? 'active' : '' ?>">
            <i class="bi bi-cart"></i>
            <span class="menu-text">Ventas</span>
        </a>

        <a href="../empleado/gastos.php"
           class="<?= $paginaActiva === 'gastos' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i>
            <span class="menu-text">Gastos</span>
        </a>

        <?php if ($esAdministrador): ?>

            <!-- OPCIONES EXCLUSIVAS DEL ADMINISTRADOR -->
            <a href="../admin/saldos.php"
               class="<?= $paginaActiva === 'saldos' ? 'active' : '' ?>">
                <i class="bi bi-wallet2"></i>
                <span class="menu-text">Saldos financieros</span>
            </a>

            <a href="../admin/depositos.php"
               class="<?= $paginaActiva === 'depositos' ? 'active' : '' ?>">
                <i class="bi bi-bank"></i>
                <span class="menu-text">Depósitos datáfono</span>
            </a>

            <a href="../admin/historial.php"
               class="<?= $paginaActiva === 'historial' ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i>
                <span class="menu-text">Historial financiero</span>
            </a>

            <a href="../admin/reportes.php"
               class="<?= $paginaActiva === 'reportes' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart"></i>
                <span class="menu-text">Reportes</span>
            </a>

        <?php endif; ?>

    </nav>

    <!-- CERRAR SESIÓN -->
    <div class="logout">
        <a href="../auth/logout.php">
            <i class="bi bi-box-arrow-left"></i>
            <span class="menu-text">Cerrar sesión</span>
        </a>
    </div>

</aside>
