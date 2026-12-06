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

$mensaje = "";
$error = "";

function colones($monto) {
    return "₡" . number_format((float)$monto, 2, ",", ".");
}


// =====================================================
// REGISTRAR MONTO RECIBIDO O COMPLETAR DEPÓSITO
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_deposito = (int)($_POST["id_deposito"] ?? 0);
    $accion = $_POST["accion"] ?? "";
    $monto_ingresado = (float)($_POST["monto_recibido"] ?? 0);

    if ($id_deposito <= 0) {

        $error = "Depósito no válido.";

    } elseif (!in_array($accion, ["abono", "completar"], true)) {

        $error = "Acción no válida.";

    } elseif ($accion === "abono" && (
        !is_finite($monto_ingresado) || $monto_ingresado <= 0
    )) {

        $error = "Ingrese un monto válido.";

    } else {

        $conexion->begin_transaction();

        try {

            // Bloquear depósito.
            $stmt = $conexion->prepare("
                SELECT
                    id_deposito,
                    monto_neto,
                    monto_recibido,
                    estado
                FROM depositos_datafono
                WHERE id_deposito = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $id_deposito);
            $stmt->execute();

            $deposito = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$deposito) {
                throw new Exception("El depósito no existe.");
            }

            if ($deposito["estado"] === "Recibido") {
                throw new Exception("Este depósito ya fue completado.");
            }

            $monto_neto = round((float)$deposito["monto_neto"], 2);
            $monto_anterior = round((float)$deposito["monto_recibido"], 2);

            $pendiente = round($monto_neto - $monto_anterior, 2);

            if ($pendiente <= 0) {
                throw new Exception("Este depósito no tiene saldo pendiente.");
            }

            // Determinar cuánto dinero se recibió.
            if ($accion === "completar") {

                $nuevo_abono = $pendiente;

            } else {

                $nuevo_abono = round($monto_ingresado, 2);

                if ($nuevo_abono > $pendiente) {
                    throw new Exception(
                        "El monto supera el saldo pendiente de " .
                        colones($pendiente)
                    );
                }
            }

            $nuevo_recibido = round(
                $monto_anterior + $nuevo_abono,
                2
            );

            $nuevo_pendiente = round(
                $monto_neto - $nuevo_recibido,
                2
            );

            $nuevo_estado = ($nuevo_pendiente <= 0)
                ? "Recibido"
                : "Parcial";

            // Bloquear saldos financieros.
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
                throw new Exception("No existe el registro de saldos financieros.");
            }

            // Actualizar depósito.
            $stmt = $conexion->prepare("
                UPDATE depositos_datafono
                SET monto_recibido = ?,
                    estado = ?,
                    fecha_deposito = CASE
                        WHEN ? = 'Recibido' THEN NOW()
                        ELSE NULL
                    END
                WHERE id_deposito = ?
            ");

            $stmt->bind_param(
                "dssi",
                $nuevo_recibido,
                $nuevo_estado,
                $nuevo_estado,
                $id_deposito
            );

            $stmt->execute();
            $stmt->close();

            // Trasladar únicamente el dinero realmente recibido.
            $stmt = $conexion->prepare("
                UPDATE saldos_financieros
                SET datafono_pendiente = datafono_pendiente - ?,
                    saldo_bancario = saldo_bancario + ?
                WHERE id_saldo = 1
            ");

            $stmt->bind_param(
                "dd",
                $nuevo_abono,
                $nuevo_abono
            );

            $stmt->execute();
            $stmt->close();

            $conexion->commit();

            if ($nuevo_estado === "Recibido") {

                $mensaje = "Depósito completado correctamente. Se trasladaron " .
                    colones($nuevo_abono) . " al saldo bancario.";

            } else {

                $mensaje = "Abono registrado correctamente: " .
                    colones($nuevo_abono) .
                    ". Saldo pendiente: " .
                    colones($nuevo_pendiente) . ".";
            }

        } catch (Throwable $e) {

            $conexion->rollback();
            $error = $e->getMessage();
        }
    }
}


// =====================================================
// CONSULTAR SALDOS
// =====================================================

$resultado_saldos = $conexion->query("
    SELECT
        efectivo_administrador,
        saldo_bancario,
        datafono_pendiente
    FROM saldos_financieros
    WHERE id_saldo = 1
");

$saldos = $resultado_saldos->fetch_assoc();


// =====================================================
// DEPÓSITOS PENDIENTES Y PARCIALES
// =====================================================

$pendientes = $conexion->query("
    SELECT
        d.id_deposito,
        d.id_venta,
        d.monto_bruto,
        d.comision,
        d.monto_neto,
        d.monto_recibido,
        d.fecha_registro,
        d.estado,
        u.nombre AS nombre_usuario
    FROM depositos_datafono d
    INNER JOIN ventas v
        ON d.id_venta = v.id_venta
    INNER JOIN usuarios u
        ON v.id_usuario = u.id_usuario
    WHERE d.estado IN ('Pendiente', 'Parcial')
    ORDER BY d.fecha_registro ASC
");


// =====================================================
// HISTORIAL DE DEPÓSITOS RECIBIDOS
// =====================================================

$recibidos = $conexion->query("
    SELECT
        d.id_deposito,
        d.id_venta,
        d.monto_bruto,
        d.comision,
        d.monto_neto,
        d.monto_recibido,
        d.fecha_registro,
        d.fecha_deposito,
        u.nombre AS nombre_usuario
    FROM depositos_datafono d
    INNER JOIN ventas v
        ON d.id_venta = v.id_venta
    INNER JOIN usuarios u
        ON v.id_usuario = u.id_usuario
    WHERE d.estado = 'Recibido'
    ORDER BY d.fecha_deposito DESC
");

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Depósitos de datáfono | Monster Dogs</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">

    <style>
        .panel {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
            margin-bottom: 25px;
        }

        .saldo-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .saldo-card small {
            color: #64748b;
            display: block;
            margin-bottom: 8px;
        }

        .saldo-card strong {
            font-size: 1.35rem;
            color: #172554;
        }

        .titulo {
            color: #172554;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .campo-monto {
            width: 125px;
        }
    </style>

</head>

<body>

<?php
$paginaActiva = "depositos";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

        <div>
            <h2 class="fw-bold mb-1">Depósitos de datáfono</h2>
            <p class="text-muted mb-0">
                Control de depósitos pendientes y recibidos.
            </p>
        </div>

    </div>


    <?php if ($mensaje): ?>

        <div class="alert alert-success">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- SALDOS -->

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="saldo-card">
                <small>Efectivo administrador</small>
                <strong>
                    <?php echo colones($saldos["efectivo_administrador"] ?? 0); ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="saldo-card">
                <small>Saldo bancario</small>
                <strong>
                    <?php echo colones($saldos["saldo_bancario"] ?? 0); ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="saldo-card">
                <small>Datáfono pendiente</small>
                <strong class="text-warning">
                    <?php echo colones($saldos["datafono_pendiente"] ?? 0); ?>
                </strong>
            </div>
        </div>

    </div>


    <!-- DEPÓSITOS PENDIENTES -->

    <div class="panel">

        <h5 class="titulo">Depósitos pendientes</h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Depósito</th>
                        <th>Venta</th>
                        <th>Empleado</th>
                        <th>Fecha</th>
                        <th>Bruto</th>
                        <th>Comisión</th>
                        <th>Neto</th>
                        <th>Recibido</th>
                        <th>Pendiente</th>
                        <th>Estado</th>
                        <th>Registrar</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($pendientes->num_rows > 0): ?>

                    <?php while ($fila = $pendientes->fetch_assoc()): ?>

                        <?php
                        $pendiente = round(
                            (float)$fila["monto_neto"] -
                            (float)$fila["monto_recibido"],
                            2
                        );
                        ?>

                        <tr>

                            <td>#<?php echo (int)$fila["id_deposito"]; ?></td>

                            <td>#<?php echo (int)$fila["id_venta"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_usuario"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_registro"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_bruto"]); ?>
                            </td>

                            <td class="text-danger">
                                <?php echo colones($fila["comision"]); ?>
                            </td>

                            <td class="fw-bold">
                                <?php echo colones($fila["monto_neto"]); ?>
                            </td>

                            <td class="text-success">
                                <?php echo colones($fila["monto_recibido"]); ?>
                            </td>

                            <td class="text-warning fw-bold">
                                <?php echo colones($pendiente); ?>
                            </td>

                            <td>

                                <?php if ($fila["estado"] === "Parcial"): ?>

                                    <span class="badge bg-warning text-dark">
                                        Parcial
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Pendiente
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="d-flex flex-column gap-2">

                                    <!-- REGISTRAR MONTO MANUAL -->

                                    <form method="POST"
                                          class="d-flex gap-1"
                                          onsubmit="return confirm('¿Confirma el monto recibido?');">

                                        <input
                                            type="hidden"
                                            name="id_deposito"
                                            value="<?php echo (int)$fila["id_deposito"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="accion"
                                            value="abono"
                                        >

                                        <input
                                            type="number"
                                            name="monto_recibido"
                                            class="form-control form-control-sm campo-monto"
                                            min="0.01"
                                            max="<?php echo $pendiente; ?>"
                                            step="0.01"
                                            placeholder="Monto recibido"
                                            required
                                        >

                                        <button type="submit"
                                                class="btn btn-primary btn-sm">
                                            Añadir
                                        </button>

                                    </form>


                                    <!-- COMPLETAR DEPÓSITO -->

                                    <form method="POST"
                                          onsubmit="return confirm('¿Confirma que recibió todo el saldo pendiente?');">

                                        <input
                                            type="hidden"
                                            name="id_deposito"
                                            value="<?php echo (int)$fila["id_deposito"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="accion"
                                            value="completar"
                                        >

                                        <button type="submit"
                                                class="btn btn-success btn-sm w-100">
                                            Marcar recibido
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="11" class="text-center text-muted py-4">
                            No hay depósitos pendientes.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- HISTORIAL -->

    <div class="panel">

        <h5 class="titulo">Historial de depósitos recibidos</h5>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">

                    <tr>
                        <th>Depósito</th>
                        <th>Venta</th>
                        <th>Empleado</th>
                        <th>Fecha registro</th>
                        <th>Fecha recibido</th>
                        <th>Monto bruto</th>
                        <th>Comisión</th>
                        <th>Monto neto</th>
                        <th>Total recibido</th>
                        <th>Estado</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($recibidos->num_rows > 0): ?>

                    <?php while ($fila = $recibidos->fetch_assoc()): ?>

                        <tr>

                            <td>#<?php echo (int)$fila["id_deposito"]; ?></td>

                            <td>#<?php echo (int)$fila["id_venta"]; ?></td>

                            <td>
                                <?php echo htmlspecialchars($fila["nombre_usuario"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_registro"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($fila["fecha_deposito"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_bruto"]); ?>
                            </td>

                            <td class="text-danger">
                                <?php echo colones($fila["comision"]); ?>
                            </td>

                            <td>
                                <?php echo colones($fila["monto_neto"]); ?>
                            </td>

                            <td class="text-success fw-bold">
                                <?php echo colones($fila["monto_recibido"]); ?>
                            </td>

                            <td>
                                <span class="badge bg-success">Recibido</span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            Todavía no hay depósitos recibidos.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- BOTÓN VOLVER AL PANEL -->
    <div class="mt-4 mb-3">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-2"></i>
            Volver al panel
        </a>
    </div>

</main>

</body>
</html>