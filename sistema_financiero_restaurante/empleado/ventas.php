<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["rol"]) ||
    !in_array($_SESSION["rol"], ["administrador", "empleado"], true)
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$rol = $_SESSION["rol"];
$nombre = $_SESSION["nombre"] ?? "Usuario";

$paginaActiva = "ventas";

if (empty($_SESSION["csrf_ventas"])) {
    $_SESSION["csrf_ventas"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipo_mensaje = "danger";

// Buscar la caja abierta del usuario.
$stmt = $conexion->prepare("
    SELECT id_caja, monto_inicial
    FROM cajas
    WHERE id_usuario = ?
      AND estado = 'Abierta'
    LIMIT 1
");

$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$caja = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Registrar venta.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $caja) {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_ventas"], $token)) {
        $mensaje = "La solicitud no es válida. Recarga la página.";
    } else {

        $efectivo_texto = trim($_POST["efectivo"] ?? "0");
        $sinpe_texto = trim($_POST["sinpe_movil"] ?? "0");
        $datafono_texto = trim($_POST["datafono"] ?? "0");

        $montos = [
            $efectivo_texto,
            $sinpe_texto,
            $datafono_texto
        ];

        $validos = true;

        foreach ($montos as $monto) {
            if (
                !is_numeric($monto) ||
                !is_finite((float) $monto) ||
                (float) $monto < 0
            ) {
                $validos = false;
                break;
            }
        }

        if (!$validos) {
            $mensaje = "Verifica que los montos sean números válidos y no negativos.";
        } else {

            $efectivo = (float) $efectivo_texto;
            $sinpe = (float) $sinpe_texto;
            $datafono = (float) $datafono_texto;

            $total = $efectivo + $sinpe + $datafono;

            if ($total <= 0) {
                $mensaje = "Debes registrar un monto mayor que cero.";
            } else {

                $id_caja = (int) $caja["id_caja"];

                $insertar = $conexion->prepare("
                    INSERT INTO ventas (
                        id_caja,
                        id_usuario,
                        fecha_venta,
                        efectivo,
                        sinpe_movil,
                        datafono
                    )
                    VALUES (?, ?, NOW(), ?, ?, ?)
                ");

                $insertar->bind_param(
                    "iiddd",
                    $id_caja,
                    $id_usuario,
                    $efectivo,
                    $sinpe,
                    $datafono
                );

                if ($insertar->execute()) {

                    $insertar->close();

                    $_SESSION["csrf_ventas"] = bin2hex(random_bytes(32));
                    $_SESSION["venta_exitosa"] = "Venta registrada correctamente.";

                    header("Location: ventas.php");
                    exit;

                } else {

                    $mensaje = "No se pudo registrar la venta. Inténtalo nuevamente.";
                    $insertar->close();
                }
            }
        }
    }
}

// Mensaje después de registrar.
if (isset($_SESSION["venta_exitosa"])) {
    $mensaje = $_SESSION["venta_exitosa"];
    $tipo_mensaje = "success";

    unset($_SESSION["venta_exitosa"]);
}

// Consultar ventas recientes de la caja abierta.
$ventas = [];

if ($caja) {

    $id_caja = (int) $caja["id_caja"];

    $consulta = $conexion->prepare("
        SELECT
            fecha_venta,
            efectivo,
            sinpe_movil,
            datafono,
            (efectivo + sinpe_movil + datafono) AS total
        FROM ventas
        WHERE id_caja = ?
        ORDER BY fecha_venta DESC
        LIMIT 20
    ");

    $consulta->bind_param("i", $id_caja);
    $consulta->execute();

    $resultado = $consulta->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $ventas[] = $fila;
    }

    $consulta->close();
}

// Panel al que regresar según el rol.
$volver = ($rol === "administrador")
    ? "../admin/dashboard.php"
    : "dashboard.php";

// Formato de moneda.
function colones($monto) {
    return "₡" . number_format((float) $monto, 2, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro de ventas | Monster Dogs</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">

    <style>
        .ventas-page {
            max-width: 1500px;
            margin: 0 auto;
        }

        .ventas-header {
            background: linear-gradient(135deg, #101c35, #1d3c70);
            color: white;
            padding: 28px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .ventas-panel {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .06);
            margin-bottom: 25px;
        }

        .ventas-panel h4,
        .ventas-panel h5 {
            color: #172b4d;
            font-weight: 600;
        }

        .ventas-page .form-control {
            padding: 11px 13px;
            border-radius: 9px;
        }

        .ventas-page .form-label {
            font-weight: 500;
            color: #344054;
        }

        .ventas-total {
            background: #eaf2ff;
            border: 1px solid #d6e5ff;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
        }

        .ventas-total h2 {
            color: #164a91;
            font-weight: 700;
            margin-bottom: 0;
        }

        .btn-registrar {
            background: #1769d2;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 9px;
            font-weight: 600;
        }

        .btn-registrar:hover {
            background: #1053a9;
            color: white;
        }

        .ventas-tabla {
            overflow-x: auto;
        }

        .ventas-tabla table {
            min-width: 650px;
            vertical-align: middle;
        }

        .ventas-tabla th {
            white-space: nowrap;
        }

        /* Botón de regreso abajo y alineado a la izquierda */
        .ventas-footer {
            display: flex;
            justify-content: flex-start;
            margin-top: 10px;
            padding: 18px 0 8px;
        }

        .btn-volver {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 9px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .ventas-header {
                padding: 20px;
            }

            .ventas-panel {
                padding: 18px;
            }

            .ventas-footer {
                justify-content: flex-start;
            }

            .btn-volver {
                width: auto;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar.php"; ?>

<main class="main-content">

    <div class="container-fluid py-4 ventas-page">

        <!-- ENCABEZADO -->
        <section class="ventas-header">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>
                    <h2 class="mb-2">
                        <i class="bi bi-cart-check me-2"></i>
                        Registro de ventas
                    </h2>

                    <p class="mb-0">
                        Monster Dogs | Sistema financiero
                    </p>
                </div>

                <div class="text-end">
                    <small class="d-block opacity-75">Usuario</small>

                    <strong>
                        <?php echo htmlspecialchars($nombre, ENT_QUOTES, "UTF-8"); ?>
                    </strong>
                </div>

            </div>

        </section>

        <!-- MENSAJES -->
        <?php if ($mensaje !== ""): ?>

            <div class="alert alert-<?php echo htmlspecialchars($tipo_mensaje, ENT_QUOTES, "UTF-8"); ?> alert-dismissible fade show">

                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Cerrar"
                ></button>

            </div>

        <?php endif; ?>

        <!-- SIN CAJA ABIERTA -->
        <?php if (!$caja): ?>

            <section class="ventas-panel text-center py-5">

                <i class="bi bi-cash-stack text-muted" style="font-size: 3rem;"></i>

                <h4 class="mt-3">
                    No tienes una caja abierta
                </h4>

                <p class="text-muted">
                    Para registrar ventas primero debes abrir
                    una caja operativa.
                </p>

                <a href="caja.php" class="btn btn-primary">
                    <i class="bi bi-unlock me-2"></i>
                    Abrir caja
                </a>

            </section>

        <?php else: ?>

            <!-- INFORMACIÓN DE CAJA -->
            <section class="ventas-panel">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                    <div>
                        <h5 class="mb-3">
                            <i class="bi bi-cash-stack me-2"></i>
                            Información de la caja
                        </h5>

                        <p class="mb-1">
                            Usuario:
                            <strong>
                                <?php echo htmlspecialchars($nombre, ENT_QUOTES, "UTF-8"); ?>
                            </strong>
                        </p>

                        <p class="mb-0">
                            Monto inicial:
                            <strong>
                                <?php echo colones($caja["monto_inicial"]); ?>
                            </strong>
                        </p>
                    </div>

                    <span class="badge bg-success fs-6">
                        <i class="bi bi-check-circle me-1"></i>
                        Caja abierta
                    </span>

                </div>

            </section>

            <!-- FORMULARIO DE VENTA -->
            <section class="ventas-panel">

                <h4 class="mb-4">
                    <i class="bi bi-plus-circle me-2"></i>
                    Registrar nueva venta
                </h4>

                <form method="POST" id="formVenta">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_ventas"], ENT_QUOTES, "UTF-8"); ?>"
                    >

                    <div class="row g-3">

                        <!-- EFECTIVO -->
                        <div class="col-md-4">

                            <label for="efectivo" class="form-label">
                                Efectivo (₡)
                            </label>

                            <input
                                type="number"
                                name="efectivo"
                                id="efectivo"
                                class="form-control"
                                min="0"
                                step="0.01"
                                value="0"
                                required
                            >

                        </div>

                        <!-- SINPE -->
                        <div class="col-md-4">

                            <label for="sinpe" class="form-label">
                                SINPE Móvil (₡)
                            </label>

                            <input
                                type="number"
                                name="sinpe_movil"
                                id="sinpe"
                                class="form-control"
                                min="0"
                                step="0.01"
                                value="0"
                                required
                            >

                        </div>

                        <!-- DATÁFONO -->
                        <div class="col-md-4">

                            <label for="datafono" class="form-label">
                                Datáfono (₡)
                            </label>

                            <input
                                type="number"
                                name="datafono"
                                id="datafono"
                                class="form-control"
                                min="0"
                                step="0.01"
                                value="0"
                                required
                            >

                        </div>

                        <!-- TOTAL -->
                        <div class="col-12">

                            <div class="ventas-total">

                                <p class="mb-2">
                                    Total de la venta
                                </p>

                                <h2 id="totalVenta">₡0,00</h2>

                            </div>

                        </div>

                        <!-- BOTÓN REGISTRAR -->
                        <div class="col-12">

                            <button type="submit" class="btn-registrar">
                                <i class="bi bi-check-circle me-2"></i>
                                Registrar venta
                            </button>

                        </div>

                    </div>

                </form>

            </section>

            <!-- HISTORIAL -->
            <section class="ventas-panel">

                <h4 class="mb-4">
                    <i class="bi bi-clock-history me-2"></i>
                    Ventas recientes de esta caja
                </h4>

                <div class="ventas-tabla">

                    <table class="table table-striped table-hover">

                        <thead class="table-dark">
                            <tr>
                                <th>Fecha</th>
                                <th>Efectivo</th>
                                <th>SINPE</th>
                                <th>Datáfono</th>
                                <th>Total</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($ventas) > 0): ?>

                                <?php foreach ($ventas as $venta): ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars($venta["fecha_venta"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo colones($venta["efectivo"]); ?>
                                        </td>

                                        <td>
                                            <?php echo colones($venta["sinpe_movil"]); ?>
                                        </td>

                                        <td>
                                            <?php echo colones($venta["datafono"]); ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?php echo colones($venta["total"]); ?>
                                            </strong>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        Todavía no hay ventas registradas en esta caja.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

        <!-- BOTÓN VOLVER AL PANEL AL FINAL -->
        <div class="ventas-footer">

            <a
                href="<?php echo htmlspecialchars($volver, ENT_QUOTES, "UTF-8"); ?>"
                class="btn btn-outline-secondary btn-volver"
            >
                <i class="bi bi-arrow-left"></i>
                Volver al panel
            </a>

        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const campos = [
    document.getElementById("efectivo"),
    document.getElementById("sinpe"),
    document.getElementById("datafono")
];

const totalVenta = document.getElementById("totalVenta");

function calcularTotal() {
    if (!totalVenta) return;

    let total = 0;

    campos.forEach(campo => {
        if (campo) {
            total += Math.max(0, Number(campo.value) || 0);
        }
    });

    totalVenta.textContent = "₡" + total.toLocaleString("es-CR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

campos.forEach(campo => {
    if (campo) {
        campo.addEventListener("input", calcularTotal);
    }
});

calcularTotal();
</script>

</body>
</html>