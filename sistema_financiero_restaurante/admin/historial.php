<?php
session_start();

require_once "../config/conexion.php";

if (
    !isset($_SESSION["id_usuario"]) ||
    ($_SESSION["rol"] ?? "") !== "administrador"
) {
    header("Location: ../auth/login.php");
    exit;
}

function colones($monto) {
    return "₡" . number_format((float)$monto, 2, ",", ".");
}


// =====================================================
// CIERRES DE CAJA
// =====================================================

$cierres = $conexion->query("
    SELECT
        cc.*,
        c.id_usuario AS id_apertura,
        u.nombre AS nombre_cajero
    FROM cierres_caja cc
    INNER JOIN cajas c ON cc.id_caja = c.id_caja
    INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
    ORDER BY cc.fecha_cierre DESC
    LIMIT 100
");


// =====================================================
// GASTOS
// =====================================================

$gastos = $conexion->query("
    SELECT
        g.*,
        u.nombre AS nombre_usuario
    FROM gastos g
    INNER JOIN usuarios u ON g.id_usuario = u.id_usuario
    ORDER BY g.fecha_gasto DESC
    LIMIT 100
");


// =====================================================
// DEPÓSITOS DE DATÁFONO
// =====================================================

$depositos = $conexion->query("
    SELECT
        d.*,
        v.id_usuario,
        u.nombre AS nombre_usuario
    FROM depositos_datafono d
    INNER JOIN ventas v ON d.id_venta = v.id_venta
    INNER JOIN usuarios u ON v.id_usuario = u.id_usuario
    ORDER BY d.fecha_registro DESC
    LIMIT 100
");


// =====================================================
// AJUSTES MANUALES DE SALDOS
// =====================================================

$ajustes = $conexion->query("
    SELECT
        a.*,
        u.nombre AS nombre_usuario
    FROM ajustes_saldos a
    INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
    ORDER BY a.fecha_ajuste DESC
    LIMIT 100
");

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Historial financiero | Monster Dogs</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="../assets/css/historial.css">

</head>

<body>

<?php
$paginaActiva = "historial";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <!-- ENCABEZADO -->

    <div class="encabezado d-flex justify-content-between align-items-center flex-wrap gap-2">

        <div>
            <h2>Historial financiero</h2>

            <p>
                Consulta los movimientos y operaciones de Monster Dogs.
            </p>
        </div>

    </div>


    <!-- CIERRES DE CAJA -->

    <div class="panel">

        <h5>
            <i class="bi bi-cash-stack"></i>
            Historial de cierres de caja
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Caja</th>
                        <th>Empleado</th>
                        <th>Fecha cierre</th>
                        <th>Efectivo esperado</th>
                        <th>Efectivo contado</th>
                        <th>Diferencia</th>
                        <th>Retirado</th>
                        <th>Fondo reservado</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($cierres && $cierres->num_rows > 0): ?>

                    <?php while ($fila = $cierres->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?php echo (int)$fila["id_caja"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_cajero"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_cierre"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["efectivo_esperado"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["efectivo_contado"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["diferencia"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["efectivo_retirado"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["fondo_reservado"]); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center text-muted">
                            No hay cierres registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- GASTOS -->

    <div class="panel">

        <h5>
            <i class="bi bi-receipt"></i>
            Historial de gastos
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Origen del dinero</th>
                        <th>Medio de pago</th>
                        <th>Monto</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($gastos && $gastos->num_rows > 0): ?>

                    <?php while ($fila = $gastos->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_gasto"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_usuario"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["descripcion"]); ?>
                            </td>

                            <td>
                                <?php echo (int)$fila["id_categoria"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["origen_dinero"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["medio_pago"]); ?>
                            </td>

                            <td class="text-danger fw-bold">
                                <?php echo colones($fila["monto"]); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            No hay gastos registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- DEPÓSITOS -->

    <div class="panel">

        <h5>
            <i class="bi bi-bank"></i>
            Historial de depósitos de datáfono
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Depósito</th>
                        <th>Venta</th>
                        <th>Usuario</th>
                        <th>Fecha registro</th>
                        <th>Fecha recibido</th>
                        <th>Monto bruto</th>
                        <th>Comisión</th>
                        <th>Monto neto</th>
                        <th>Recibido</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($depositos && $depositos->num_rows > 0): ?>

                    <?php while ($fila = $depositos->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?php echo (int)$fila["id_deposito"]; ?>
                            </td>

                            <td>
                                #<?php echo (int)$fila["id_venta"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_usuario"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_registro"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_deposito"] ?? "Pendiente"); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_bruto"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["comision"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_neto"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_recibido"]); ?>
                            </td>

                            <td>

                                <?php if ($fila["estado"] === "Recibido"): ?>

                                    <span class="badge bg-success">
                                        Recibido
                                    </span>

                                <?php elseif ($fila["estado"] === "Parcial"): ?>

                                    <span class="badge bg-warning text-dark">
                                        Parcial
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Pendiente
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            No hay depósitos registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- AJUSTES FINANCIEROS -->

    <div class="panel">

        <h5>
            <i class="bi bi-sliders"></i>
            Historial de ajustes financieros
        </h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Tipo de saldo</th>
                        <th>Saldo anterior</th>
                        <th>Saldo nuevo</th>
                        <th>Diferencia</th>
                        <th>Justificación</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($ajustes && $ajustes->num_rows > 0): ?>

                    <?php while ($fila = $ajustes->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_ajuste"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_usuario"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["tipo_saldo"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["saldo_anterior"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["saldo_nuevo"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["diferencia"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["justificacion"]); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            No hay ajustes registrados.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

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
</main>

</body>
</html>