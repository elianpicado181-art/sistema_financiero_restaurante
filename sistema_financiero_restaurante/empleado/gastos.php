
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

$id_usuario = (int)$_SESSION["id_usuario"];
$rol = $_SESSION["rol"];
$nombre = $_SESSION["nombre"] ?? "Usuario";
$es_admin = ($rol === "administrador");

if (empty($_SESSION["csrf_gastos"])) {
    $_SESSION["csrf_gastos"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipo_mensaje = "danger";

// Buscar caja abierta del usuario.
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


// =====================================================
// REGISTRAR GASTO
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_gastos"], $token)) {

        $mensaje = "La solicitud no es válida. Recarga la página.";

    } else {

        $id_categoria = filter_input(
            INPUT_POST,
            "id_categoria",
            FILTER_VALIDATE_INT
        );

        $descripcion = trim($_POST["descripcion"] ?? "");
        $monto = trim($_POST["monto"] ?? "");
        $medio_pago = $_POST["medio_pago"] ?? "";
        $origen_dinero = $_POST["origen_dinero"] ?? "";

        $medios_validos = [
            "Efectivo",
            "SINPE Móvil",
            "Transferencia bancaria"
        ];

        $origenes_validos = [
            "Caja operativa",
            "Efectivo administrador",
            "Cuenta bancaria"
        ];

        $monto_valido = is_numeric($monto)
            && is_finite((float)$monto)
            && (float)$monto > 0;

        if (
            !$id_categoria ||
            !$monto_valido ||
            $descripcion === ""
        ) {

            $mensaje = "Completa todos los campos correctamente.";

        } elseif (
            !in_array($medio_pago, $medios_validos, true) ||
            !in_array($origen_dinero, $origenes_validos, true)
        ) {

            $mensaje = "Selecciona un medio de pago y un origen válidos.";

        } elseif (
            ($origen_dinero === "Caja operativa" ||
             $origen_dinero === "Efectivo administrador")
            && $medio_pago !== "Efectivo"
        ) {

            $mensaje = "El efectivo debe registrarse con el medio de pago Efectivo.";

        } elseif (
            $origen_dinero === "Cuenta bancaria" &&
            !in_array(
                $medio_pago,
                ["SINPE Móvil", "Transferencia bancaria"],
                true
            )
        ) {

            $mensaje = "Para gastos bancarios selecciona SINPE Móvil o transferencia bancaria.";

        } else {

            // Verificar categoría activa.
            $verificar = $conexion->prepare("
                SELECT id_categoria
                FROM categorias_gastos
                WHERE id_categoria = ?
                  AND estado = 'Activo'
                LIMIT 1
            ");

            $verificar->bind_param("i", $id_categoria);
            $verificar->execute();

            $categoria = $verificar->get_result()->fetch_assoc();
            $verificar->close();

            if (!$categoria) {

                $mensaje = "La categoría seleccionada no está disponible.";

            } else {

                $monto = (float)$monto;
                $id_caja_gasto = null;

                // Los gastos generales no necesitan una caja abierta.
                // Los gastos excepcionales de caja sí.
                if ($origen_dinero === "Caja operativa") {

                    if (!$caja) {

                        $mensaje = "No tienes una caja abierta para registrar este gasto.";

                    } else {

                        $id_caja_gasto = (int)$caja["id_caja"];
                    }
                }

                if ($mensaje === "") {

                    $conexion->begin_transaction();

                    try {

                        // Si el gasto sale de fondos generales,
                        // bloquear el saldo para evitar modificaciones simultáneas.
                        if (
                            $origen_dinero === "Efectivo administrador" ||
                            $origen_dinero === "Cuenta bancaria"
                        ) {

                            $stmt = $conexion->prepare("
                                SELECT id_saldo
                                FROM saldos_financieros
                                WHERE id_saldo = 1
                                FOR UPDATE
                            ");

                            $stmt->execute();
                            $saldo = $stmt->get_result()->fetch_assoc();
                            $stmt->close();

                            if (!$saldo) {
                                throw new Exception(
                                    "No existe el registro de saldos financieros."
                                );
                            }
                        }

                        // Insertar gasto.
                        $insertar = $conexion->prepare("
                            INSERT INTO gastos (
                                id_caja,
                                id_usuario,
                                id_categoria,
                                fecha_gasto,
                                descripcion,
                                monto,
                                medio_pago,
                                origen_dinero
                            )
                            VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)
                        ");

                        $insertar->bind_param(
                            "iiisdss",
                            $id_caja_gasto,
                            $id_usuario,
                            $id_categoria,
                            $descripcion,
                            $monto,
                            $medio_pago,
                            $origen_dinero
                        );

                        $insertar->execute();
                        $insertar->close();

                        // Descontar de los fondos acumulados.
                        if ($origen_dinero === "Efectivo administrador") {

                            $stmt = $conexion->prepare("
                                UPDATE saldos_financieros
                                SET efectivo_administrador =
                                    efectivo_administrador - ?
                                WHERE id_saldo = 1
                            ");

                            $stmt->bind_param("d", $monto);
                            $stmt->execute();
                            $stmt->close();

                        } elseif ($origen_dinero === "Cuenta bancaria") {

                            $stmt = $conexion->prepare("
                                UPDATE saldos_financieros
                                SET saldo_bancario =
                                    saldo_bancario - ?
                                WHERE id_saldo = 1
                            ");

                            $stmt->bind_param("d", $monto);
                            $stmt->execute();
                            $stmt->close();
                        }

                        // Los gastos de caja operativa no modifican
                        // los saldos generales del administrador.

                        $conexion->commit();

                        $_SESSION["csrf_gastos"] = bin2hex(random_bytes(32));

                        $_SESSION["gasto_exitoso"] =
                            "Gasto registrado correctamente.";

                        header("Location: gastos.php");
                        exit;

                    } catch (Throwable $e) {

                        $conexion->rollback();
                        $mensaje = $e->getMessage();
                    }
                }
            }
        }
    }
}


// =====================================================
// MENSAJE DE CONFIRMACIÓN
// =====================================================

if (isset($_SESSION["gasto_exitoso"])) {

    $mensaje = $_SESSION["gasto_exitoso"];
    $tipo_mensaje = "success";

    unset($_SESSION["gasto_exitoso"]);
}


// =====================================================
// CONSULTAR CATEGORÍAS
// =====================================================

$categorias = [];

$resultado_categorias = $conexion->query("
    SELECT id_categoria, nombre_categoria
    FROM categorias_gastos
    WHERE estado = 'Activo'
    ORDER BY nombre_categoria ASC
");

while ($fila = $resultado_categorias->fetch_assoc()) {
    $categorias[] = $fila;
}


// =====================================================
// HISTORIAL RECIENTE
// =====================================================

$gastos = [];

if ($es_admin) {

    // El administrador puede consultar todos los gastos recientes.
    $sql_historial = "
        SELECT
            g.fecha_gasto,
            g.descripcion,
            g.monto,
            g.medio_pago,
            g.origen_dinero,
            cg.nombre_categoria,
            u.nombre AS nombre_usuario
        FROM gastos g
        INNER JOIN categorias_gastos cg
            ON g.id_categoria = cg.id_categoria
        INNER JOIN usuarios u
            ON g.id_usuario = u.id_usuario
        ORDER BY g.fecha_gasto DESC
        LIMIT 30
    ";

    $resultado = $conexion->query($sql_historial);

} else {

    // El empleado consulta solamente sus propios gastos.
    $consulta = $conexion->prepare("
        SELECT
            g.fecha_gasto,
            g.descripcion,
            g.monto,
            g.medio_pago,
            g.origen_dinero,
            cg.nombre_categoria,
            u.nombre AS nombre_usuario
        FROM gastos g
        INNER JOIN categorias_gastos cg
            ON g.id_categoria = cg.id_categoria
        INNER JOIN usuarios u
            ON g.id_usuario = u.id_usuario
        WHERE g.id_usuario = ?
        ORDER BY g.fecha_gasto DESC
        LIMIT 30
    ");

    $consulta->bind_param("i", $id_usuario);
    $consulta->execute();

    $resultado = $consulta->get_result();
}

while ($fila = $resultado->fetch_assoc()) {
    $gastos[] = $fila;
}

if (isset($consulta)) {
    $consulta->close();
}


// =====================================================
// CONFIGURACIÓN DE PÁGINA
// =====================================================

$volver = $es_admin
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

    <title>Registro de gastos | Monster Dogs</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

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

        .form-control,
        .form-select {
            padding: 12px;
        }

        .total {
            background: #fff2df;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .total h2 {
            color: #d47b13;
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

        <h2>Registro de gastos</h2>

        <p class="mb-0">
            Monster Dogs | Sistema financiero
        </p>

    </div>


    <?php if ($mensaje !== ""): ?>

        <div class="alert alert-<?php echo htmlspecialchars($tipo_mensaje); ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>

    <?php endif; ?>


    <!-- INFORMACIÓN DE CAJA -->

    <?php if ($caja): ?>

        <div class="panel">

            <div class="d-flex justify-content-between flex-wrap gap-2">

                <div>

                    <h5>Información de la caja</h5>

                    <p class="mb-1">
                        Usuario:
                        <strong><?php echo htmlspecialchars($nombre); ?></strong>
                    </p>

                    <p class="mb-0">
                        Monto inicial:
                        <strong><?php echo colones($caja["monto_inicial"]); ?></strong>
                    </p>

                </div>

                <span class="badge bg-success align-self-start fs-6">
                    Caja abierta
                </span>

            </div>

        </div>

    <?php else: ?>

        <div class="alert alert-info">
            No tienes una caja abierta. Puedes registrar gastos generales
            utilizando los fondos acumulados del administrador.
        </div>

    <?php endif; ?>


    <!-- FORMULARIO -->

    <div class="panel">

        <h4 class="mb-4">Registrar nuevo gasto</h4>

        <?php if (count($categorias) === 0): ?>

            <div class="alert alert-warning">
                No hay categorías de gastos registradas.
                Debes agregar categorías antes de registrar gastos.
            </div>

        <?php else: ?>

            <form method="POST" id="formGasto">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_gastos"]); ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">Categoría</label>

                        <select
                            name="id_categoria"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Selecciona una categoría
                            </option>

                            <?php foreach ($categorias as $categoria): ?>

                                <option value="<?php echo (int)$categoria["id_categoria"]; ?>">
                                    <?php echo htmlspecialchars($categoria["nombre_categoria"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Monto del gasto (₡)</label>

                        <input
                            type="number"
                            name="monto"
                            id="monto"
                            class="form-control"
                            min="0.01"
                            step="0.01"
                            placeholder="Ejemplo: 15000"
                            required
                        >

                    </div>


                    <div class="col-12">

                        <label class="form-label">
                            Descripción del gasto
                        </label>

                        <textarea
                            name="descripcion"
                            class="form-control"
                            rows="2"
                            maxlength="255"
                            placeholder="Describe en qué se utilizó el dinero"
                            required
                        ></textarea>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Medio de pago</label>

                        <select
                            name="medio_pago"
                            id="medio_pago"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Selecciona el medio de pago
                            </option>

                            <option value="Efectivo">
                                Efectivo
                            </option>

                            <option value="SINPE Móvil">
                                SINPE Móvil
                            </option>

                            <option value="Transferencia bancaria">
                                Transferencia bancaria
                            </option>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Origen del dinero</label>

                        <select
                            name="origen_dinero"
                            id="origen_dinero"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Selecciona el origen
                            </option>

                            <option value="Efectivo administrador">
                                Efectivo acumulado del administrador
                            </option>

                            <option value="Cuenta bancaria">
                                Cuenta bancaria
                            </option>

                            <?php if ($caja): ?>

                                <option value="Caja operativa">
                                    Caja operativa (gasto excepcional)
                                </option>

                            <?php endif; ?>

                        </select>

                    </div>


                    <div class="col-12">

                        <div class="alert alert-info mb-0">

                            <strong>Importante:</strong>

                            Los gastos generales se descuentan de los fondos
                            acumulados del administrador. No se descuentan
                            de las ventas del día.

                        </div>

                    </div>


                    <div class="col-12">

                        <div class="total">

                            <p class="mb-1">Monto del gasto</p>

                            <h2 id="totalGasto">₡0,00</h2>

                        </div>

                    </div>


                    <div class="col-12 d-flex flex-wrap gap-2">

                        <button type="submit" class="btn-registrar">
                            Registrar gasto
                        </button>

                        <a
                            href="<?php echo htmlspecialchars($volver); ?>"
                            class="btn btn-secondary"
                        >
                            Volver al panel
                        </a>

                    </div>

                </div>

            </form>

        <?php endif; ?>

    </div>


    <!-- HISTORIAL -->

    <div class="panel">

        <h4 class="mb-3">Gastos recientes</h4>

        <div class="tabla-contenedor">

            <table class="table table-striped table-hover">

                <thead class="table-dark">

                    <tr>
                        <th>Fecha</th>
                        <th>Responsable</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th>Medio de pago</th>
                        <th>Origen</th>
                        <th>Monto</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($gastos) > 0): ?>

                        <?php foreach ($gastos as $gasto): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($gasto["fecha_gasto"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($gasto["nombre_usuario"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($gasto["nombre_categoria"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($gasto["descripcion"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($gasto["medio_pago"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($gasto["origen_dinero"]); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo colones($gasto["monto"]); ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="text-center">
                                Todavía no hay gastos registrados.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script>

const campoMonto = document.getElementById("monto");
const totalGasto = document.getElementById("totalGasto");
const origenDinero = document.getElementById("origen_dinero");
const medioPago = document.getElementById("medio_pago");

function calcularGasto() {

    if (!campoMonto) return;

    const monto = Number(campoMonto.value) || 0;

    totalGasto.textContent = "₡" + monto.toLocaleString("es-CR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

if (campoMonto) {
    campoMonto.addEventListener("input", calcularGasto);
}

calcularGasto();


// Ayudar a seleccionar un medio de pago compatible.
if (origenDinero && medioPago) {

    origenDinero.addEventListener("change", function() {

        if (
            this.value === "Efectivo administrador" ||
            this.value === "Caja operativa"
        ) {
            medioPago.value = "Efectivo";
        }

        if (this.value === "Cuenta bancaria") {
            medioPago.value = "";
        }

    });
}

</script>

</body>
</html>
