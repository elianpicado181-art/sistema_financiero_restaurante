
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
$es_admin = ($rol === "administrador");

$paginaActiva = "gastos";

if (empty($_SESSION["csrf_gastos"])) {
    $_SESSION["csrf_gastos"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipo_mensaje = "danger";

// Caja abierta del usuario.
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

// Registrar gasto.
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
        $monto_texto = trim($_POST["monto"] ?? "");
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

        $monto_valido = is_numeric($monto_texto)
            && is_finite((float) $monto_texto)
            && (float) $monto_texto > 0;

        if (!$id_categoria || !$monto_valido || $descripcion === "") {
            $mensaje = "Completa todos los campos correctamente.";

        } elseif (
            !in_array($medio_pago, $medios_validos, true) ||
            !in_array($origen_dinero, $origenes_validos, true)
        ) {
            $mensaje = "Selecciona un medio de pago y un origen válidos.";

        } elseif (
            in_array(
                $origen_dinero,
                ["Caja operativa", "Efectivo administrador"],
                true
            ) && $medio_pago !== "Efectivo"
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

            // Comprobar que la categoría esté activa.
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

                $monto = (float) $monto_texto;
                $id_caja_gasto = null;

                if ($origen_dinero === "Caja operativa") {
                    if (!$caja) {
                        $mensaje = "No tienes una caja abierta para registrar este gasto.";
                    } else {
                        $id_caja_gasto = (int) $caja["id_caja"];
                    }
                }

                if ($mensaje === "") {
                    $conexion->begin_transaction();

                    try {

                        // Bloquear el saldo para evitar actualizaciones simultáneas.
                        if (
                            in_array(
                                $origen_dinero,
                                ["Efectivo administrador", "Cuenta bancaria"],
                                true
                            )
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

                        // Guardar el gasto.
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

                        // Descontar de los fondos correspondientes.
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
                                SET saldo_bancario = saldo_bancario - ?
                                WHERE id_saldo = 1
                            ");

                            $stmt->bind_param("d", $monto);
                            $stmt->execute();
                            $stmt->close();
                        }

                        // Caja operativa no modifica los saldos generales.
                        $conexion->commit();

                        $_SESSION["csrf_gastos"] = bin2hex(random_bytes(32));
                        $_SESSION["gasto_exitoso"] = "Gasto registrado correctamente.";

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

// Mensaje después de registrar.
if (isset($_SESSION["gasto_exitoso"])) {
    $mensaje = $_SESSION["gasto_exitoso"];
    $tipo_mensaje = "success";
    unset($_SESSION["gasto_exitoso"]);
}

// Categorías activas.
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

// Historial reciente.
$gastos = [];

if ($es_admin) {

    $resultado = $conexion->query("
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
    ");

} else {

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

    <title>Registro de gastos | Monster Dogs</title>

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
        .gastos-page {
            max-width: 1500px;
            margin: 0 auto;
        }

        .gastos-header {
            background: linear-gradient(135deg, #101c35, #1d3c70);
            color: white;
            padding: 28px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .gastos-panel {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .06);
            margin-bottom: 25px;
        }

        .gastos-panel h4,
        .gastos-panel h5 {
            color: #172b4d;
            font-weight: 600;
        }

        .gastos-page .form-control,
        .gastos-page .form-select {
            padding: 11px 13px;
            border-radius: 9px;
        }

        .gastos-page .form-label {
            font-weight: 500;
            color: #344054;
        }

        .gastos-total {
            background: #fff2df;
            border: 1px solid #f5dfbd;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .gastos-total h2 {
            color: #d47b13;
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

        .gastos-tabla {
            overflow-x: auto;
        }

        .gastos-tabla table {
            min-width: 850px;
            vertical-align: middle;
        }

        .gastos-tabla th {
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .gastos-header {
                padding: 20px;
            }

            .gastos-panel {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar.php"; ?>

<main class="main-content">

    <div class="container-fluid py-4 gastos-page">

        <!-- ENCABEZADO -->
        <section class="gastos-header">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                <div>
                    <h2 class="mb-2">
                        <i class="bi bi-receipt me-2"></i>
                        Registro de gastos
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

        <!-- INFORMACIÓN DE CAJA -->
        <?php if ($caja): ?>

            <section class="gastos-panel">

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

        <?php else: ?>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                No tienes una caja abierta. Puedes registrar gastos generales
                utilizando los fondos acumulados del administrador.
            </div>

        <?php endif; ?>

        <!-- FORMULARIO -->
        <section class="gastos-panel">

            <h4 class="mb-4">
                <i class="bi bi-plus-circle me-2"></i>
                Registrar nuevo gasto
            </h4>

            <?php if (count($categorias) === 0): ?>

                <div class="alert alert-warning mb-0">
                    No hay categorías de gastos registradas.
                    Debes agregar categorías antes de registrar gastos.
                </div>

            <?php else: ?>

                <form method="POST" id="formGasto">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["csrf_gastos"], ENT_QUOTES, "UTF-8"); ?>"
                    >

                    <div class="row g-3">

                        <!-- CATEGORÍA -->
                        <div class="col-md-6">

                            <label for="id_categoria" class="form-label">
                                Categoría
                            </label>

                            <select
                                name="id_categoria"
                                id="id_categoria"
                                class="form-select"
                                required
                            >
                                <option value="">
                                    Selecciona una categoría
                                </option>

                                <?php foreach ($categorias as $categoria): ?>

                                    <option value="<?php echo (int) $categoria["id_categoria"]; ?>">
                                        <?php echo htmlspecialchars($categoria["nombre_categoria"], ENT_QUOTES, "UTF-8"); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- MONTO -->
                        <div class="col-md-6">

                            <label for="monto" class="form-label">
                                Monto del gasto (₡)
                            </label>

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

                        <!-- DESCRIPCIÓN -->
                        <div class="col-12">

                            <label for="descripcion" class="form-label">
                                Descripción del gasto
                            </label>

                            <textarea
                                name="descripcion"
                                id="descripcion"
                                class="form-control"
                                rows="2"
                                maxlength="255"
                                placeholder="Describe en qué se utilizó el dinero"
                                required
                            ></textarea>

                        </div>

                        <!-- MEDIO DE PAGO -->
                        <div class="col-md-6">

                            <label for="medio_pago" class="form-label">
                                Medio de pago
                            </label>

                            <select
                                name="medio_pago"
                                id="medio_pago"
                                class="form-select"
                                required
                            >
                                <option value="">
                                    Selecciona el medio de pago
                                </option>

                                <option value="Efectivo">Efectivo</option>
                                <option value="SINPE Móvil">SINPE Móvil</option>
                                <option value="Transferencia bancaria">
                                    Transferencia bancaria
                                </option>
                            </select>

                        </div>

                        <!-- ORIGEN DEL DINERO -->
                        <div class="col-md-6">

                            <label for="origen_dinero" class="form-label">
                                Origen del dinero
                            </label>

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

                        <!-- AVISO -->
                        <div class="col-12">

                            <div class="alert alert-info mb-0">
                                <strong>Importante:</strong>
                                Los gastos generales se descuentan de los fondos
                                acumulados del administrador. No se descuentan
                                de las ventas del día.
                            </div>

                        </div>

                        <!-- TOTAL -->
                        <div class="col-12">

                            <div class="gastos-total">

                                <p class="mb-2">Monto del gasto</p>

                                <h2 id="totalGasto">₡0,00</h2>

                            </div>

                        </div>

                        <!-- BOTÓN -->
                        <div class="col-12 d-flex flex-wrap gap-2">

                            <button type="submit" class="btn-registrar">
                                <i class="bi bi-check-circle me-2"></i>
                                Registrar gasto
                            </button>
                
                            <a href="../admin/dashboard.php" class="btn btn-secondary">
        
        
                            <i class="bi bi-arrow-left me-2"></i>
        
                            Volver al panel
    
                        </a>
                        </div>

                    </div>

                </form>

            <?php endif; ?>

        </section>

        <!-- HISTORIAL -->
        <section class="gastos-panel">

            <h4 class="mb-4">
                <i class="bi bi-clock-history me-2"></i>
                Gastos recientes
            </h4>

            <div class="gastos-tabla">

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
                                        <?php echo htmlspecialchars($gasto["fecha_gasto"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($gasto["nombre_usuario"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($gasto["nombre_categoria"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($gasto["descripcion"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($gasto["medio_pago"], ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($gasto["origen_dinero"], ENT_QUOTES, "UTF-8"); ?>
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
                                <td colspan="7" class="text-center py-4">
                                    Todavía no hay gastos registrados.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const campoMonto = document.getElementById("monto");
const totalGasto = document.getElementById("totalGasto");
const origenDinero = document.getElementById("origen_dinero");
const medioPago = document.getElementById("medio_pago");

function calcularGasto() {
    if (!campoMonto || !totalGasto) return;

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

// Seleccionar medios de pago compatibles con el origen.
if (origenDinero && medioPago) {

    origenDinero.addEventListener("change", function () {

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
