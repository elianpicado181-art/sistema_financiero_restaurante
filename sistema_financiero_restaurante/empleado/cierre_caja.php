<?php
session_start();
require_once "../config/conexion.php";

if (!isset($_SESSION["id_usuario"])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_usuario = (int) $_SESSION["id_usuario"];
$rol = $_SESSION["rol"] ?? "";

if (!in_array($rol, ["administrador", "empleado"], true)) {
    header("Location: ../index.php");
    exit;
}

$es_admin = ($rol === "administrador");

if (empty($_SESSION["token_cierre"])) {
    $_SESSION["token_cierre"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$error = "";
$resumen_cierre = null;
$id_caja_seleccionada = 0;

function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function colones($monto) {
    return "₡" . number_format((float)$monto, 2, ",", ".");
}

function obtenerResumen($conexion, $id_caja) {
    $stmt = $conexion->prepare("
        SELECT
            COALESCE(SUM(efectivo), 0) AS ventas_efectivo,
            COALESCE(SUM(sinpe_movil), 0) AS ventas_sinpe,
            COALESCE(SUM(datafono), 0) AS ventas_datafono,
            COALESCE(SUM(ROUND(datafono * 0.03, 2)), 0) AS comision_datafono,
            COALESCE(SUM(datafono - ROUND(datafono * 0.03, 2)), 0) AS neto_datafono
        FROM ventas
        WHERE id_caja = ?
    ");

    $stmt->bind_param("i", $id_caja);
    $stmt->execute();
    $ventas = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conexion->prepare("
        SELECT
            COALESCE(SUM(
                CASE WHEN origen_dinero = 'Caja operativa'
                THEN monto ELSE 0 END
            ), 0) AS gastos_efectivo,
            COALESCE(SUM(
                CASE WHEN origen_dinero = 'SINPE Móvil'
                THEN monto ELSE 0 END
            ), 0) AS gastos_sinpe,
            COALESCE(SUM(
                CASE WHEN origen_dinero = 'Cuenta bancaria'
                THEN monto ELSE 0 END
            ), 0) AS gastos_bancarios
        FROM gastos
        WHERE id_caja = ?
    ");

    $stmt->bind_param("i", $id_caja);
    $stmt->execute();
    $gastos = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return [
        "ventas_efectivo" => (float)$ventas["ventas_efectivo"],
        "gastos_efectivo" => (float)$gastos["gastos_efectivo"],
        "ventas_sinpe" => (float)$ventas["ventas_sinpe"],
        "gastos_sinpe" => (float)$gastos["gastos_sinpe"],
        "neto_sinpe" => (float)$ventas["ventas_sinpe"],
        "ventas_datafono" => (float)$ventas["ventas_datafono"],
        "comision_datafono" => (float)$ventas["comision_datafono"],
        "neto_datafono" => (float)$ventas["neto_datafono"],
        "gastos_bancarios" => (float)$gastos["gastos_bancarios"]
    ];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token"] ?? "";

    if (!hash_equals($_SESSION["token_cierre"], $token)) {
        $error = "La solicitud no es válida. Recargue la página.";
    } else {
        $id_caja_post = (int)($_POST["id_caja"] ?? 0);

        $efectivo_contado = filter_var(
            $_POST["efectivo_contado"] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $observacion = trim($_POST["observacion_diferencia"] ?? "");

        if ($id_caja_post <= 0) {
            $error = "Seleccione una caja válida.";
        } elseif (
            $efectivo_contado === false ||
            !is_finite($efectivo_contado) ||
            $efectivo_contado < 0
        ) {
            $error = "El efectivo contado no puede ser negativo.";
        } else {
            $conexion->begin_transaction();

            try {
                if ($es_admin) {
                    $stmt = $conexion->prepare("
                        SELECT id_caja, monto_inicial, estado
                        FROM cajas
                        WHERE id_caja = ?
                        FOR UPDATE
                    ");

                    $stmt->bind_param("i", $id_caja_post);
                } else {
                    $stmt = $conexion->prepare("
                        SELECT id_caja, monto_inicial, estado
                        FROM cajas
                        WHERE id_caja = ?
                          AND id_usuario = ?
                        FOR UPDATE
                    ");

                    $stmt->bind_param(
                        "ii",
                        $id_caja_post,
                        $id_usuario
                    );
                }

                $stmt->execute();
                $caja = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$caja || $caja["estado"] !== "Abierta") {
                    throw new Exception(
                        "La caja no existe o ya está cerrada."
                    );
                }

                $id_caja = (int)$caja["id_caja"];
                $monto_inicial = (float)$caja["monto_inicial"];

                $resumen = obtenerResumen($conexion, $id_caja);

                $efectivo_esperado = $monto_inicial
                    + $resumen["ventas_efectivo"]
                    - $resumen["gastos_efectivo"];

                $diferencia = round(
                    $efectivo_contado - $efectivo_esperado,
                    2
                );

                if (abs($diferencia) >= 0.01 && $observacion === "") {
                    throw new Exception(
                        "Debe justificar la diferencia de efectivo."
                    );
                }

                $fondo_reservado = min($efectivo_contado, 25000);
                $efectivo_retirado = max(
                    0,
                    $efectivo_contado - 25000
                );

                $stmt = $conexion->prepare("
                    SELECT id_saldo
                    FROM saldos_financieros
                    WHERE id_saldo = 1
                    FOR UPDATE
                ");

                $stmt->execute();
                $saldo_existente = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$saldo_existente) {
                    throw new Exception(
                        "No existe el registro de saldos financieros."
                    );
                }

                $stmt = $conexion->prepare("
                    INSERT INTO cierres_caja (
                        id_caja,
                        id_usuario,
                        fecha_cierre,
                        efectivo_esperado,
                        efectivo_contado,
                        diferencia,
                        observacion_diferencia,
                        ventas_efectivo,
                        gastos_efectivo,
                        ventas_sinpe,
                        gastos_sinpe,
                        neto_sinpe,
                        ventas_datafono,
                        comision_datafono,
                        neto_datafono,
                        gastos_bancarios
                    )
                    VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "iidddsddddddddd",
                    $id_caja,
                    $id_usuario,
                    $efectivo_esperado,
                    $efectivo_contado,
                    $diferencia,
                    $observacion,
                    $resumen["ventas_efectivo"],
                    $resumen["gastos_efectivo"],
                    $resumen["ventas_sinpe"],
                    $resumen["gastos_sinpe"],
                    $resumen["neto_sinpe"],
                    $resumen["ventas_datafono"],
                    $resumen["comision_datafono"],
                    $resumen["neto_datafono"],
                    $resumen["gastos_bancarios"]
                );

                $stmt->execute();
                $id_cierre = $conexion->insert_id;
                $stmt->close();

                $stmt = $conexion->prepare("
                    UPDATE cierres_caja
                    SET fondo_reservado = ?,
                        efectivo_retirado = ?,
                        saldo_acumulado = 1
                    WHERE id_cierre = ?
                ");

                $stmt->bind_param(
                    "ddi",
                    $fondo_reservado,
                    $efectivo_retirado,
                    $id_cierre
                );

                $stmt->execute();
                $stmt->close();

                $stmt = $conexion->prepare("
                    SELECT id_venta, datafono
                    FROM ventas
                    WHERE id_caja = ?
                      AND datafono > 0
                    ORDER BY id_venta ASC
                ");

                $stmt->bind_param("i", $id_caja);
                $stmt->execute();
                $ventas_datafono = $stmt->get_result();

                $insertar_deposito = $conexion->prepare("
                    INSERT INTO depositos_datafono (
                        id_venta,
                        monto_bruto,
                        comision,
                        monto_neto,
                        fecha_registro,
                        estado
                    )
                    VALUES (?, ?, ?, ?, NOW(), 'Pendiente')
                ");

                $total_datafono_neto = 0;

                while ($venta = $ventas_datafono->fetch_assoc()) {
                    $id_venta = (int)$venta["id_venta"];
                    $monto_bruto = (float)$venta["datafono"];
                    $comision = round($monto_bruto * 0.03, 2);
                    $monto_neto = round($monto_bruto - $comision, 2);

                    $insertar_deposito->bind_param(
                        "iddd",
                        $id_venta,
                        $monto_bruto,
                        $comision,
                        $monto_neto
                    );

                    $insertar_deposito->execute();

                    $total_datafono_neto = round(
                        $total_datafono_neto + $monto_neto,
                        2
                    );
                }

                $insertar_deposito->close();
                $stmt->close();

                if (
                    abs(round(
                        $total_datafono_neto - $resumen["neto_datafono"],
                        2
                    )) > 0.01
                ) {
                    throw new Exception(
                        "El total de depósitos individuales no coincide con el resumen del datáfono."
                    );
                }

                $stmt = $conexion->prepare("
                    UPDATE saldos_financieros
                    SET efectivo_administrador = efectivo_administrador + ?,
                        saldo_bancario = saldo_bancario + ?,
                        datafono_pendiente = datafono_pendiente + ?
                    WHERE id_saldo = 1
                ");

                $stmt->bind_param(
                    "ddd",
                    $efectivo_retirado,
                    $resumen["ventas_sinpe"],
                    $total_datafono_neto
                );

                $stmt->execute();
                $stmt->close();

                $stmt = $conexion->prepare("
                    UPDATE cajas
                    SET estado = 'Cerrada'
                    WHERE id_caja = ?
                      AND estado = 'Abierta'
                ");

                $stmt->bind_param("i", $id_caja);
                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception("No se pudo cerrar la caja.");
                }

                $stmt->close();
                $conexion->commit();

                $resumen_cierre = [
                    "id_caja" => $id_caja,
                    "efectivo_esperado" => $efectivo_esperado,
                    "efectivo_contado" => $efectivo_contado,
                    "diferencia" => $diferencia,
                    "fondo_reservado" => $fondo_reservado,
                    "efectivo_retirado" => $efectivo_retirado,
                    "sinpe" => $resumen["ventas_sinpe"],
                    "datafono" => $total_datafono_neto
                ];

                $_SESSION["token_cierre"] = bin2hex(random_bytes(32));

                $mensaje = "Caja cerrada correctamente. Los depósitos de datáfono quedaron registrados como pendientes.";
            } catch (Throwable $e) {
                $conexion->rollback();
                $error = $e->getMessage();
            }
        }
    }
}
if ($es_admin) {
    $resultado_cajas = $conexion->query("
        SELECT
            c.id_caja,
            c.fecha_apertura,
            c.monto_inicial,
            u.nombre AS nombre_usuario
        FROM cajas c
        INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
        WHERE c.estado = 'Abierta'
        ORDER BY c.fecha_apertura DESC
    ");

    $id_caja_seleccionada = (int)(
        $_POST["id_caja"] ?? $_GET["id_caja"] ?? 0
    );
} else {
    $stmt = $conexion->prepare("
        SELECT id_caja, fecha_apertura, monto_inicial
        FROM cajas
        WHERE id_usuario = ?
          AND estado = 'Abierta'
        ORDER BY fecha_apertura DESC
    ");

    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $resultado_cajas = $stmt->get_result();

    $fila_caja = $resultado_cajas->fetch_assoc();

    $id_caja_seleccionada = $fila_caja
        ? (int)$fila_caja["id_caja"]
        : 0;

    $stmt->close();

    $stmt = $conexion->prepare("
        SELECT id_caja, fecha_apertura, monto_inicial
        FROM cajas
        WHERE id_usuario = ?
          AND estado = 'Abierta'
        ORDER BY fecha_apertura DESC
    ");

    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $resultado_cajas = $stmt->get_result();
}

$caja_actual = null;
$resumen_actual = null;
$efectivo_esperado_actual = 0;

if ($id_caja_seleccionada > 0 && !$mensaje) {
    if ($es_admin) {
        $stmt = $conexion->prepare("
            SELECT
                c.id_caja,
                c.fecha_apertura,
                c.monto_inicial,
                u.nombre AS nombre_usuario
            FROM cajas c
            INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
            WHERE c.id_caja = ?
              AND c.estado = 'Abierta'
        ");

        $stmt->bind_param("i", $id_caja_seleccionada);
    } else {
        $stmt = $conexion->prepare("
            SELECT id_caja, fecha_apertura, monto_inicial
            FROM cajas
            WHERE id_caja = ?
              AND id_usuario = ?
              AND estado = 'Abierta'
        ");

        $stmt->bind_param(
            "ii",
            $id_caja_seleccionada,
            $id_usuario
        );
    }

    $stmt->execute();
    $caja_actual = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($caja_actual) {
        $resumen_actual = obtenerResumen(
            $conexion,
            $id_caja_seleccionada
        );

        $efectivo_esperado_actual =
            (float)$caja_actual["monto_inicial"]
            + $resumen_actual["ventas_efectivo"]
            - $resumen_actual["gastos_efectivo"];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cierre de caja | Monster Dogs</title>


<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<!-- Bootstrap Icons: necesario para los íconos del sidebar -->
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet"
>

<!-- Estilos del sistema -->
<link rel="stylesheet" href="../assets/css/admin-dashboard.css">
<link rel="stylesheet" href="../assets/css/cierre-caja.css">

</head>
<body>

<?php
$paginaActiva = "cierre";
require_once "../includes/sidebar.php";
?>

<main class="main-content">
<div class="cierre-contenido">

    <header class="encabezado-cierre">
        <div>
            <h2 class="fw-bold mb-1">Cierre de caja</h2>
            <p class="text-muted mb-0">
                Resumen de ventas, gastos y movimientos del turno.
            </p>
        </div>
    </header>

    <?php if ($mensaje): ?>
        <div class="alert alert-success">
            <h5><?php echo h($mensaje); ?></h5>

            <?php if ($resumen_cierre): ?>
                <p class="mb-1">
                    Caja cerrada:
                    #<?php echo (int)$resumen_cierre["id_caja"]; ?>
                </p>

                <p class="mb-1">
                    Efectivo esperado:
                    <?php echo colones($resumen_cierre["efectivo_esperado"]); ?>
                </p>

                <p class="mb-1">
                    Efectivo contado:
                    <?php echo colones($resumen_cierre["efectivo_contado"]); ?>
                </p>

                <p class="mb-1">
                    Diferencia:
                    <?php echo colones($resumen_cierre["diferencia"]); ?>
                </p>

                <p class="mb-1">
                    Fondo reservado:
                    <?php echo colones($resumen_cierre["fondo_reservado"]); ?>
                </p>

                <p class="mb-1">
                    Efectivo retirado:
                    <?php echo colones($resumen_cierre["efectivo_retirado"]); ?>
                </p>

                <p class="mb-1">
                    SINPE agregado al banco:
                    <?php echo colones($resumen_cierre["sinpe"]); ?>
                </p>

                <p class="mb-0">
                    Datáfono pendiente:
                    <?php echo colones($resumen_cierre["datafono"]); ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php echo h($error); ?>
        </div>
    <?php endif; ?>

    <?php if (!$mensaje): ?>

        <?php if ($es_admin): ?>
            <section class="panel-cierre">
                <h5 class="titulo-seccion">Seleccionar caja abierta</h5>

                <form method="GET">
                    <label class="form-label">
                        Caja que desea cerrar
                    </label>

                    <select name="id_caja"
                            class="form-select"
                            onchange="this.form.submit()"
                            required>

                        <option value="">Seleccione una caja</option>

                        <?php while ($fila = $resultado_cajas->fetch_assoc()): ?>
                            <option
                                value="<?php echo (int)$fila["id_caja"]; ?>"
                                <?php echo $id_caja_seleccionada === (int)$fila["id_caja"] ? "selected" : ""; ?>>

                                Caja #<?php echo (int)$fila["id_caja"]; ?>
                                - <?php echo h($fila["nombre_usuario"]); ?>
                                - <?php echo h($fila["fecha_apertura"]); ?>

                            </option>
                        <?php endwhile; ?>

                    </select>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($caja_actual && $resumen_actual): ?>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">Información de la caja</h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Número de caja</small>
                            <strong>
                                #<?php echo (int)$caja_actual["id_caja"]; ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Fecha de apertura</small>
                            <strong>
                                <?php echo h($caja_actual["fecha_apertura"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Fondo inicial</small>
                            <strong>
                                <?php echo colones($caja_actual["monto_inicial"]); ?>
                            </strong>
                        </div>
                    </div>

                    <?php if ($es_admin): ?>
                        <div class="col-md-4">
                            <div class="dato-financiero">
                                <small>Persona que abrió la caja</small>
                                <strong>
                                    <?php echo h($caja_actual["nombre_usuario"]); ?>
                                </strong>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">1. Resumen de efectivo</h5>

                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="dato-financiero">
                            <small>Fondo inicial</small>
                            <strong>
                                <?php echo colones($caja_actual["monto_inicial"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="dato-financiero">
                            <small>Ventas en efectivo</small>
                            <strong>
                                <?php echo colones($resumen_actual["ventas_efectivo"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="dato-financiero">
                            <small>Gastos excepcionales de caja</small>
                            <strong>
                                <?php echo colones($resumen_actual["gastos_efectivo"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="dato-financiero">
                            <small>Efectivo esperado</small>
                            <strong class="positivo">
                                <?php echo colones($efectivo_esperado_actual); ?>
                            </strong>
                        </div>
                    </div>
                </div>

                <p class="text-muted mt-3 mb-0">
                    Al cerrar se conservarán hasta ₡25.000 como fondo operativo.
                    El excedente se trasladará al efectivo acumulado del administrador.
                </p>
            </section>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">
                    2. Dinero recibido por SINPE Móvil
                </h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Ventas por SINPE</small>
                            <strong>
                                <?php echo colones($resumen_actual["ventas_sinpe"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Gastos SINPE registrados en esta caja</small>
                            <strong>
                                <?php echo colones($resumen_actual["gastos_sinpe"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Ingreso que se suma al banco</small>
                            <strong class="positivo">
                                <?php echo colones($resumen_actual["neto_sinpe"]); ?>
                            </strong>
                        </div>
                    </div>
                </div>

                <p class="text-muted mt-3 mb-0">
                    El ingreso por SINPE se suma al saldo bancario acumulado.
                </p>
            </section>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">
                    3. Dinero recibido por datáfono
                </h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Ventas por datáfono</small>
                            <strong>
                                <?php echo colones($resumen_actual["ventas_datafono"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Comisión del 3%</small>
                            <strong>
                                <?php echo colones($resumen_actual["comision_datafono"]); ?>
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="dato-financiero">
                            <small>Depósito neto esperado</small>
                            <strong class="pendiente">
                                <?php echo colones($resumen_actual["neto_datafono"]); ?>
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning mt-3 mb-0">
                    El sistema generará un depósito pendiente por cada venta
                    con datáfono al confirmar el cierre.
                </div>
            </section>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">
                    4. Otros movimientos bancarios
                </h5>

                <div class="dato-financiero">
                    <small>Gastos bancarios registrados en esta caja</small>
                    <strong>
                        <?php echo colones($resumen_actual["gastos_bancarios"]); ?>
                    </strong>
                </div>
            </section>

            <section class="panel-cierre">
                <h5 class="titulo-seccion">
                    5. Registrar cierre físico de caja
                </h5>

                <form method="POST">
                    <input type="hidden"
                           name="token"
                           value="<?php echo h($_SESSION["token_cierre"]); ?>">

                    <input type="hidden"
                           name="id_caja"
                           value="<?php echo (int)$id_caja_seleccionada; ?>">

                    <div class="mb-3">
                        <label class="form-label">
                            Efectivo contado físicamente (₡)
                        </label>

                        <input type="number"
                               name="efectivo_contado"
                               class="form-control"
                               min="0"
                               step="0.01"
                               placeholder="Ingrese el dinero contado en caja"
                               required>

                        <div class="form-text">
                            Efectivo esperado:
                            <?php echo colones($efectivo_esperado_actual); ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Justificación de diferencia (si existe)
                        </label>

                        <textarea name="observacion_diferencia"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Explique cualquier sobrante o faltante de efectivo"></textarea>
                    </div>

                    <button type="submit"
                            class="btn btn-primary"
                            onclick="return confirm('¿Está seguro de cerrar esta caja? Esta acción no se puede deshacer.');">
                        Confirmar cierre de caja
                    </button>
                        <a href="../admin/dashboard.php" class="btn btn-secondary">
                       <i class="bi bi-arrow-left me-2"></i>
                          Volver al panel
                        </a>
                </form>
            </section>

        <?php elseif ($es_admin): ?>

            <div class="alert alert-info">
                Seleccione una caja abierta para consultar su resumen y realizar el cierre.
            </div>

        <?php else: ?>

            <div class="alert alert-info">
                No tiene una caja abierta disponible para cerrar.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>
</main>

</body>
</html>