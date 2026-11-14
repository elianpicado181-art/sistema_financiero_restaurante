
<?php
session_start();

if (!isset($_SESSION["id_usuario"]) ||
    !in_array($_SESSION["rol"], ["administrador", "empleado"], true)) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$rol = $_SESSION["rol"];
$nombre = $_SESSION["nombre"] ?? "Usuario";

if (empty($_SESSION["csrf_ventas"])) {
    $_SESSION["csrf_ventas"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipo_mensaje = "danger";

// Buscar caja abierta del usuario
$stmt = $conexion->prepare(
    "SELECT id_caja, monto_inicial
     FROM cajas
     WHERE id_usuario = ? AND estado = 'Abierta'
     LIMIT 1"
);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$caja = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Registrar venta
if ($_SERVER["REQUEST_METHOD"] === "POST" && $caja) {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_ventas"], $token)) {
        $mensaje = "La solicitud no es válida. Recarga la página.";
    } else {
        $efectivo = trim($_POST["efectivo"] ?? "0");
        $sinpe = trim($_POST["sinpe_movil"] ?? "0");
        $datafono = trim($_POST["datafono"] ?? "0");

        $montos = [$efectivo, $sinpe, $datafono];
        $validos = true;

        foreach ($montos as $monto) {
            if (!is_numeric($monto) || !is_finite((float)$monto) || (float)$monto < 0) {
                $validos = false;
                break;
            }
        }

        if (!$validos) {
            $mensaje = "Verifica que los montos sean números válidos y no negativos.";
        } else {
            $efectivo = (float)$efectivo;
            $sinpe = (float)$sinpe;
            $datafono = (float)$datafono;

            $total = $efectivo + $sinpe + $datafono;

            if ($total <= 0) {
                $mensaje = "Debes registrar un monto mayor que cero.";
            } else {
                $id_caja = (int)$caja["id_caja"];

                $insertar = $conexion->prepare(
                    "INSERT INTO ventas
                    (id_caja, id_usuario, fecha_venta, efectivo, sinpe_movil, datafono)
                    VALUES (?, ?, NOW(), ?, ?, ?)"
                );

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

if (isset($_SESSION["venta_exitosa"])) {
    $mensaje = $_SESSION["venta_exitosa"];
    $tipo_mensaje = "success";
    unset($_SESSION["venta_exitosa"]);
}

// Consultar ventas recientes de la caja abierta
$ventas = [];

if ($caja) {
    $id_caja = (int)$caja["id_caja"];

    $consulta = $conexion->prepare(
        "SELECT fecha_venta, efectivo, sinpe_movil, datafono,
                (efectivo + sinpe_movil + datafono) AS total
         FROM ventas
         WHERE id_caja = ?
         ORDER BY fecha_venta DESC
         LIMIT 20"
    );

    $consulta->bind_param("i", $id_caja);
    $consulta->execute();
    $resultado = $consulta->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $ventas[] = $fila;
    }

    $consulta->close();
}

$volver = ($rol === "administrador")
    ? "../admin/dashboard.php"
    : "dashboard.php";

function colones($monto) {
    return "₡" . number_format((float)$monto, 2, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de ventas | Monster Dogs</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f1f4f9;
            font-family: Arial, sans-serif;
        }

        .encabezado {
            background: linear-gradient(135deg, #101c35, #1d3c70);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
            margin-bottom: 25px;
        }

        .form-control {
            padding: 12px;
        }

        .total {
            background: #eaf2ff;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .total h2 {
            color: #164a91;
            font-weight: bold;
        }

        .btn-registrar {
            background: #1769d2;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
        }

        .btn-registrar:hover {
            background: #1053a9;
            color: white;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<div class="container py-4">

    <div class="encabezado">
        <h2>Registro de ventas</h2>
        <p class="mb-0">Monster Dogs | Sistema financiero</p>
    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-<?php echo htmlspecialchars($tipo_mensaje); ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <?php if (!$caja): ?>

        <div class="panel text-center">
            <h4>No tienes una caja abierta</h4>
            <p>Para registrar ventas primero debes abrir una caja operativa.</p>
            <a href="caja.php" class="btn btn-primary">Abrir caja</a>
        </div>

    <?php else: ?>

        <div class="panel">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <h5>Información de la caja</h5>
                    <p class="mb-1">Usuario: <strong><?php echo htmlspecialchars($nombre); ?></strong></p>
                    <p class="mb-0">Monto inicial: <strong><?php echo colones($caja["monto_inicial"]); ?></strong></p>
                </div>

                <span class="badge bg-success align-self-start fs-6">Caja abierta</span>
            </div>
        </div>

        <div class="panel">
            <h4 class="mb-4">Registrar nueva venta</h4>

            <form method="POST" id="formVenta">
                <input type="hidden" name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_ventas"]); ?>">

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Efectivo (₡)</label>
                        <input type="number" name="efectivo" id="efectivo"
                            class="form-control" min="0" step="0.01"
                            value="0" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">SINPE Móvil (₡)</label>
                        <input type="number" name="sinpe_movil" id="sinpe"
                            class="form-control" min="0" step="0.01"
                            value="0" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Datáfono (₡)</label>
                        <input type="number" name="datafono" id="datafono"
                            class="form-control" min="0" step="0.01"
                            value="0" required>
                    </div>

                    <div class="col-12">
                        <div class="total">
                            <p class="mb-1">Total de la venta</p>
                            <h2 id="totalVenta">₡0,00</h2>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn-registrar">
                            Registrar venta
                        </button>

                        <a href="<?php echo htmlspecialchars($volver); ?>"
                            class="btn btn-secondary">
                            Volver al panel
                        </a>
                    </div>

                </div>
            </form>
        </div>

        <div class="panel">
            <h4 class="mb-3">Ventas recientes de esta caja</h4>

            <div class="tabla-contenedor">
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
                                <td><?php echo htmlspecialchars($venta["fecha_venta"]); ?></td>
                                <td><?php echo colones($venta["efectivo"]); ?></td>
                                <td><?php echo colones($venta["sinpe_movil"]); ?></td>
                                <td><?php echo colones($venta["datafono"]); ?></td>
                                <td><strong><?php echo colones($venta["total"]); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">
                                Todavía no hay ventas registradas en esta caja.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>

<script>
const campos = [
    document.getElementById("efectivo"),
    document.getElementById("sinpe"),
    document.getElementById("datafono")
];

const totalVenta = document.getElementById("totalVenta");

function calcularTotal() {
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
