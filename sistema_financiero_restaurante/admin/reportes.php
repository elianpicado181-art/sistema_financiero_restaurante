<?php
session_start();
require_once "../config/conexion.php";

// SEGURIDAD
if (
    !isset($_SESSION["id_usuario"]) ||
    ($_SESSION["rol"] ?? "") !== "administrador"
) {
    header("Location: ../auth/login.php");
    exit;
}

// FECHAS DEL REPORTE
$desde = $_GET["desde"] ?? date("Y-m-01");
$hasta = $_GET["hasta"] ?? date("Y-m-d");

$fechaValida = function ($fecha) {
    $d = DateTime::createFromFormat("!Y-m-d", $fecha);
    return $d && $d->format("Y-m-d") === $fecha;
};

if (
    !$fechaValida($desde) ||
    !$fechaValida($hasta) ||
    $desde > $hasta
) {
    $desde = date("Y-m-01");
    $hasta = date("Y-m-d");
}

function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function colones($monto) {
    return "₡" . number_format((float)$monto, 2, ",", ".");
}

// FUNCIÓN PARA CONSULTAS CON RANGO DE FECHAS
function consultarRango($conexion, $sql, $desde, $hasta) {
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ss", $desde, $hasta);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $datos = $resultado->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $datos;
}

// RESUMEN DE VENTAS
$consultaVentas = consultarRango(
    $conexion,
    "
    SELECT
        COALESCE(SUM(efectivo), 0) AS efectivo,
        COALESCE(SUM(sinpe_movil), 0) AS sinpe,
        COALESCE(SUM(datafono), 0) AS datafono,
        COALESCE(
            SUM(datafono - ROUND(datafono * 0.03, 2)),
            0
        ) AS datafono_neto,
        COALESCE(
            SUM(ROUND(datafono * 0.03, 2)),
            0
        ) AS comision
    FROM ventas
    WHERE DATE(fecha_venta) BETWEEN ? AND ?
    ",
    $desde,
    $hasta
);

$ventas = $consultaVentas[0];

$totalEfectivo = (float)$ventas["efectivo"];
$totalSinpe = (float)$ventas["sinpe"];
$totalDatafono = (float)$ventas["datafono"];
$totalComision = (float)$ventas["comision"];
$totalDatafonoNeto = (float)$ventas["datafono_neto"];

$totalVentas = $totalEfectivo + $totalSinpe + $totalDatafono;

// RESUMEN DE GASTOS
$consultaGastos = consultarRango(
    $conexion,
    "
    SELECT
        COALESCE(SUM(monto), 0) AS total_gastos,
        COUNT(*) AS cantidad_gastos
    FROM gastos
    WHERE DATE(fecha_gasto) BETWEEN ? AND ?
    ",
    $desde,
    $hasta
);

$totalGastos = (float)$consultaGastos[0]["total_gastos"];
$cantidadGastos = (int)$consultaGastos[0]["cantidad_gastos"];

// Resultado después de gastos y comisión del datáfono
$resultadoFinanciero = $totalVentas - $totalGastos - $totalComision;

// GASTOS POR CATEGORÍA
$gastosCategoria = consultarRango(
    $conexion,
    "
    SELECT
        id_categoria,
        COUNT(*) AS cantidad,
        SUM(monto) AS total
    FROM gastos
    WHERE DATE(fecha_gasto) BETWEEN ? AND ?
    GROUP BY id_categoria
    ORDER BY total DESC
    ",
    $desde,
    $hasta
);

// GASTOS POR ORIGEN DEL DINERO
$gastosOrigen = consultarRango(
    $conexion,
    "
    SELECT
        origen_dinero,
        COUNT(*) AS cantidad,
        SUM(monto) AS total
    FROM gastos
    WHERE DATE(fecha_gasto) BETWEEN ? AND ?
    GROUP BY origen_dinero
    ORDER BY total DESC
    ",
    $desde,
    $hasta
);

// VENTAS POR DÍA
$ventasDiarias = consultarRango(
    $conexion,
    "
    SELECT
        DATE(fecha_venta) AS fecha,
        SUM(efectivo) AS efectivo,
        SUM(sinpe_movil) AS sinpe,
        SUM(datafono) AS datafono,
        SUM(efectivo + sinpe_movil + datafono) AS total
    FROM ventas
    WHERE DATE(fecha_venta) BETWEEN ? AND ?
    GROUP BY DATE(fecha_venta)
    ORDER BY fecha DESC
    ",
    $desde,
    $hasta
);

// DATOS DE LA PÁGINA
$nombre = h($_SESSION["nombre"] ?? "Administrador");
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reportes financieros | Monster Dogs</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- CSS GENERAL DEL SISTEMA -->
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">

    <!-- CSS ESPECÍFICO DE REPORTES -->
    <link rel="stylesheet" href="../assets/css/reportes.css">

    <!-- ESTILO MODERNO DEL RESUMEN -->
    <style>
        .resumen-reportes {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
        }

        .resumen-reportes .titulo-seccion {
            color: #172b4d;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .resumen-reportes .tarjeta-reporte {
            background: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            padding: 22px;
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .resumen-reportes .tarjeta-reporte:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.09);
        }

        .resumen-reportes .tarjeta-reporte small {
            color: #64748b;
            display: block;
            margin: 12px 0 8px;
        }

        .resumen-reportes .tarjeta-reporte h4 {
            color: #172b4d;
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 0;
        }

        .resumen-reportes .icono-reporte {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .resumen-reportes .icono-reporte.azul {
            background: #e8f0ff;
            color: #315fba;
        }

        .resumen-reportes .icono-reporte.rojo {
            background: #fff0f0;
            color: #c74747;
        }

        .resumen-reportes .icono-reporte.naranja {
            background: #fff3e6;
            color: #bd762a;
        }

        .resumen-reportes .icono-reporte.verde {
            background: #e8f7ef;
            color: #278458;
        }

        .resumen-reportes .texto-positivo {
            color: #218653 !important;
        }

        .resumen-reportes .texto-negativo {
            color: #c63e3e !important;
        }

        @media (max-width: 768px) {
            .resumen-reportes {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

<?php
$paginaActiva = "reportes";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <!-- ENCABEZADO -->
    <header class="encabezado-reportes">
        <div>
            <h2>Reportes financieros</h2>
            <p>Consulta el comportamiento financiero de Monster Dogs.</p>
        </div>
    </header>

    <!-- FILTRO DE FECHAS -->
    <section class="panel-reportes">

        <h5 class="titulo-seccion">
            <i class="bi bi-calendar-range"></i>
            Período del reporte
        </h5>

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">
                <label class="form-label">Desde</label>

                <input
                    type="date"
                    name="desde"
                    class="form-control"
                    value="<?php echo h($desde); ?>"
                    required
                >
            </div>

            <div class="col-md-4">
                <label class="form-label">Hasta</label>

                <input
                    type="date"
                    name="hasta"
                    class="form-control"
                    value="<?php echo h($hasta); ?>"
                    required
                >
            </div>

            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i>
                    Generar reporte
                </button>
            </div>

        </form>

    </section>

    <!-- RESUMEN GENERAL -->
    <section class="resumen-reportes mb-4">

        <h5 class="titulo-seccion">Resumen general</h5>

        <div class="row g-3">

            <div class="col-md-6 col-xl-3">
                <div class="tarjeta-reporte">
                    <div class="icono-reporte azul">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                    <small>Total de ventas</small>
                    <h4><?php echo colones($totalVentas); ?></h4>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="tarjeta-reporte">
                    <div class="icono-reporte rojo">
                        <i class="bi bi-receipt"></i>
                    </div>

                    <small>Total de gastos</small>
                    <h4><?php echo colones($totalGastos); ?></h4>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="tarjeta-reporte">
                    <div class="icono-reporte naranja">
                        <i class="bi bi-credit-card"></i>
                    </div>

                    <small>Comisiones datáfono</small>
                    <h4><?php echo colones($totalComision); ?></h4>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="tarjeta-reporte">
                    <div class="icono-reporte verde">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>

                    <small>Resultado financiero</small>

                    <h4 class="<?php echo $resultadoFinanciero >= 0 ? 'texto-positivo' : 'texto-negativo'; ?>">
                        <?php echo colones($resultadoFinanciero); ?>
                    </h4>
                </div>
            </div>

        </div>

    </section>

    <!-- VENTAS POR MÉTODO DE PAGO -->
    <section class="panel-reportes">

        <h5 class="titulo-seccion">
            <i class="bi bi-wallet2"></i>
            Ventas por método de pago
        </h5>

        <div class="table-responsive">
            <table class="table tabla-reportes">

                <thead>
                    <tr>
                        <th>Método de pago</th>
                        <th>Total bruto</th>
                        <th>Comisión</th>
                        <th>Total neto</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>Efectivo</td>
                        <td><?php echo colones($totalEfectivo); ?></td>
                        <td>—</td>
                        <td><?php echo colones($totalEfectivo); ?></td>
                    </tr>

                    <tr>
                        <td>SINPE Móvil</td>
                        <td><?php echo colones($totalSinpe); ?></td>
                        <td>—</td>
                        <td><?php echo colones($totalSinpe); ?></td>
                    </tr>

                    <tr>
                        <td>Datáfono</td>
                        <td><?php echo colones($totalDatafono); ?></td>
                        <td><?php echo colones($totalComision); ?></td>
                        <td><?php echo colones($totalDatafonoNeto); ?></td>
                    </tr>

                    <tr class="fila-total">
                        <td>Total</td>
                        <td><?php echo colones($totalVentas); ?></td>
                        <td><?php echo colones($totalComision); ?></td>
                        <td><?php echo colones($totalVentas - $totalComision); ?></td>
                    </tr>
                </tbody>

            </table>
        </div>

    </section>

    <!-- GASTOS POR CATEGORÍA -->
    <section class="panel-reportes">

        <h5 class="titulo-seccion">
            <i class="bi bi-tags"></i>
            Gastos por categoría
        </h5>

        <?php if (count($gastosCategoria) > 0): ?>

            <div class="table-responsive">
                <table class="table tabla-reportes">

                    <thead>
                        <tr>
                            <th>Categoría (ID)</th>
                            <th>Cantidad de gastos</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($gastosCategoria as $gasto): ?>
                            <tr>
                                <td><?php echo h($gasto["id_categoria"]); ?></td>
                                <td><?php echo (int)$gasto["cantidad"]; ?></td>
                                <td><?php echo colones($gasto["total"]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <p class="text-muted mb-0">
                No hay gastos registrados en este período.
            </p>

        <?php endif; ?>

    </section>

    <!-- GASTOS POR ORIGEN -->
    <section class="panel-reportes">

        <h5 class="titulo-seccion">
            <i class="bi bi-bank"></i>
            Gastos por origen del dinero
        </h5>

        <?php if (count($gastosOrigen) > 0): ?>

            <div class="table-responsive">
                <table class="table tabla-reportes">

                    <thead>
                        <tr>
                            <th>Origen del dinero</th>
                            <th>Cantidad</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($gastosOrigen as $gasto): ?>
                            <tr>
                                <td><?php echo h($gasto["origen_dinero"]); ?></td>
                                <td><?php echo (int)$gasto["cantidad"]; ?></td>
                                <td><?php echo colones($gasto["total"]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <p class="text-muted mb-0">
                No hay gastos registrados en este período.
            </p>

        <?php endif; ?>

    </section>

    <!-- VENTAS DIARIAS -->
    <section class="panel-reportes">

        <h5 class="titulo-seccion">
            <i class="bi bi-calendar-check"></i>
            Ventas por día
        </h5>

        <?php if (count($ventasDiarias) > 0): ?>

            <div class="table-responsive">
                <table class="table tabla-reportes">

                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Efectivo</th>
                            <th>SINPE</th>
                            <th>Datáfono</th>
                            <th>Total vendido</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($ventasDiarias as $dia): ?>
                            <tr>
                                <td><?php echo h($dia["fecha"]); ?></td>
                                <td><?php echo colones($dia["efectivo"]); ?></td>
                                <td><?php echo colones($dia["sinpe"]); ?></td>
                                <td><?php echo colones($dia["datafono"]); ?></td>
                                <td>
                                    <strong>
                                        <?php echo colones($dia["total"]); ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <p class="text-muted mb-0">
                No hay ventas registradas en este período.
            </p>

        <?php endif; ?>

    </section>

    <!-- INFORMACIÓN ADICIONAL -->
    <div class="resumen-final">

        <div>
            <strong>Período consultado:</strong>
            <?php echo h($desde); ?> al <?php echo h($hasta); ?>
        </div>

        <div>
            <strong>Cantidad de gastos:</strong>
            <?php echo $cantidadGastos; ?>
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