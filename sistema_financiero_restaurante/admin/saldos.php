
<?php
session_start();

// =====================================================
// SEGURIDAD: SOLO ADMINISTRADOR
// =====================================================

if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "administrador"
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

$id_usuario = (int)$_SESSION["id_usuario"];
$nombre = $_SESSION["nombre"] ?? "Administrador";


// =====================================================
// TOKEN DE SEGURIDAD
// =====================================================

if (empty($_SESSION["csrf_saldos"])) {
    $_SESSION["csrf_saldos"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipo_mensaje = "danger";


// =====================================================
// CONFIGURACIÓN DE LOS SALDOS
// =====================================================

$tipos_saldo = [
    "Efectivo administrador" => [
        "columna" => "efectivo_administrador",
        "nombre" => "Efectivo del administrador"
    ],

    "Cuenta bancaria" => [
        "columna" => "saldo_bancario",
        "nombre" => "Cuenta bancaria"
    ],

    "Datáfono pendiente" => [
        "columna" => "datafono_pendiente",
        "nombre" => "Datáfono pendiente"
    ]
];


// =====================================================
// PROCESAR AJUSTE FINANCIERO
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_saldos"], $token)) {

        $mensaje = "La solicitud no es válida. Recarga la página.";

    } else {

        $tipo_saldo = $_POST["tipo_saldo"] ?? "";
        $nuevo_saldo_texto = trim($_POST["nuevo_saldo"] ?? "");
        $justificacion = trim($_POST["justificacion"] ?? "");

        if (!isset($tipos_saldo[$tipo_saldo])) {

            $mensaje = "Selecciona un tipo de saldo válido.";

        } elseif (
            $nuevo_saldo_texto === "" ||
            !is_numeric($nuevo_saldo_texto) ||
            !is_finite((float)$nuevo_saldo_texto)
        ) {

            $mensaje = "Ingresa un saldo válido.";

        } elseif ($justificacion === "") {

            $mensaje = "Debes indicar la justificación del ajuste.";

        } elseif (strlen($justificacion) > 1000) {

            $mensaje = "La justificación no puede superar los 1000 caracteres.";

        } else {

            $nuevo_saldo = round((float)$nuevo_saldo_texto, 2);

            // Nombre de columna obtenido de una lista permitida.
            $columna = $tipos_saldo[$tipo_saldo]["columna"];

            $conexion->begin_transaction();

            try {

                // Bloquear el registro para evitar modificaciones simultáneas.
                $consulta = $conexion->prepare("
                    SELECT `$columna`
                    FROM saldos_financieros
                    WHERE id_saldo = 1
                    FOR UPDATE
                ");

                $consulta->execute();

                $resultado = $consulta->get_result();
                $registro = $resultado->fetch_assoc();

                $consulta->close();

                if (!$registro) {
                    throw new Exception(
                        "No se encontró el registro de saldos financieros."
                    );
                }

                $saldo_anterior = (float)$registro[$columna];

                $diferencia = round(
                    $nuevo_saldo - $saldo_anterior,
                    2
                );

                // Actualizar el saldo seleccionado.
                $actualizar = $conexion->prepare("
                    UPDATE saldos_financieros
                    SET `$columna` = ?
                    WHERE id_saldo = 1
                ");

                $actualizar->bind_param("d", $nuevo_saldo);
                $actualizar->execute();
                $actualizar->close();

                // Guardar el historial del ajuste.
                $historial = $conexion->prepare("
                    INSERT INTO ajustes_saldos (
                        id_usuario,
                        tipo_saldo,
                        saldo_anterior,
                        saldo_nuevo,
                        diferencia,
                        justificacion
                    )
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $historial->bind_param(
                    "isddds",
                    $id_usuario,
                    $tipo_saldo,
                    $saldo_anterior,
                    $nuevo_saldo,
                    $diferencia,
                    $justificacion
                );

                $historial->execute();
                $historial->close();

                $conexion->commit();

                $_SESSION["csrf_saldos"] = bin2hex(random_bytes(32));

                $_SESSION["mensaje_saldos"] =
                    "El saldo se actualizó correctamente y el ajuste quedó registrado.";

                header("Location: saldos.php");
                exit;

            } catch (Throwable $e) {

                $conexion->rollback();

                $mensaje = "No se pudo realizar el ajuste: " . $e->getMessage();
            }
        }
    }
}


// =====================================================
// MENSAJE DE CONFIRMACIÓN
// =====================================================

if (isset($_SESSION["mensaje_saldos"])) {

    $mensaje = $_SESSION["mensaje_saldos"];
    $tipo_mensaje = "success";

    unset($_SESSION["mensaje_saldos"]);
}


// =====================================================
// CONSULTAR SALDOS ACTUALES
// =====================================================

$consulta_saldos = $conexion->query("
    SELECT
        efectivo_administrador,
        saldo_bancario,
        datafono_pendiente
    FROM saldos_financieros
    WHERE id_saldo = 1
");

$saldos = $consulta_saldos->fetch_assoc();


// =====================================================
// CONSULTAR HISTORIAL DE AJUSTES
// =====================================================

$historial = [];

$consulta_historial = $conexion->query("
    SELECT
        a.tipo_saldo,
        a.saldo_anterior,
        a.saldo_nuevo,
        a.diferencia,
        a.justificacion,
        a.fecha_ajuste,
        u.nombre AS nombre_usuario
    FROM ajustes_saldos a
    INNER JOIN usuarios u
        ON a.id_usuario = u.id_usuario
    ORDER BY a.fecha_ajuste DESC
    LIMIT 30
");

while ($fila = $consulta_historial->fetch_assoc()) {
    $historial[] = $fila;
}


// =====================================================
// FUNCIONES
// =====================================================

function colones($monto) {
    return "₡" . number_format(
        (float)$monto,
        2,
        ",",
        "."
    );
}

function claseSaldo($monto) {
    return (float)$monto < 0
        ? "negativo"
        : "positivo";
}

function textoDiferencia($monto) {

    $monto = (float)$monto;

    if ($monto > 0) {
        return "+" . colones($monto);
    }

    return colones($monto);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Saldos financieros | Monster Dogs</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f3f6fc;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .encabezado {
            background: linear-gradient(120deg, #111d35, #1c3155);
            color: white;
            padding: 28px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(31,55,100,.12);
        }

        .panel {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(31,55,100,.06);
            border: 1px solid #e9eef6;
        }

        .saldo-card {
            background: white;
            border-radius: 15px;
            padding: 24px;
            height: 100%;
            box-shadow: 0 4px 15px rgba(31,55,100,.06);
            border: 1px solid #e9eef6;
            transition: .25s;
        }

        .saldo-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(31,55,100,.10);
        }

        .saldo-icono {
            width: 50px;
            height: 50px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .icono-efectivo {
            color: #16a36a;
            background: #e2f8ed;
        }

        .icono-banco {
            color: #3977f6;
            background: #e8f0ff;
        }

        .icono-datafono {
            color: #8b5cf6;
            background: #f0eaff;
        }

        .saldo-valor {
            font-size: 27px;
            font-weight: bold;
            margin-top: 10px;
            word-break: break-word;
        }

        .positivo {
            color: #15945c;
        }

        .negativo {
            color: #dc3545;
        }

        .subtitulo {
            color: #718096;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            padding: 12px;
        }

        .btn-guardar {
            background: #1769d2;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 9px;
            font-weight: 600;
        }

        .btn-guardar:hover {
            background: #1053a9;
            color: white;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }

        .tabla-contenedor table {
            min-width: 850px;
        }

        .volver {
            color: white;
            text-decoration: none;
            display: inline-block;
            margin-top: 12px;
        }

        .volver:hover {
            color: #cbd5e1;
        }

    </style>

</head>

<body>

<div class="container-fluid px-4 py-4">

    <!-- ENCABEZADO -->

    <div class="encabezado">

        <h2>
            <i class="bi bi-wallet2"></i>
            Saldos financieros
        </h2>

        <p class="mb-0">
            Monster Dogs | Control de dinero acumulado
        </p>

        <a href="dashboard.php" class="volver">
            <i class="bi bi-arrow-left"></i>
            Volver al panel de administración
        </a>

    </div>


    <!-- MENSAJES -->

    <?php if ($mensaje !== ""): ?>

        <div class="alert alert-<?php echo htmlspecialchars($tipo_mensaje); ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>

    <?php endif; ?>


    <?php if (!$saldos): ?>

        <div class="alert alert-danger">
            No existe el registro principal de saldos financieros.
            Verifica la tabla saldos_financieros.
        </div>

    <?php else: ?>


        <!-- TARJETAS DE SALDOS -->

        <div class="row g-4 mb-4">


            <!-- EFECTIVO ADMINISTRADOR -->

            <div class="col-md-6 col-xl-4">

                <div class="saldo-card">

                    <div class="saldo-icono icono-efectivo">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                    <h5>Efectivo del administrador</h5>

                    <p class="subtitulo">
                        Dinero acumulado de los cierres de caja.
                    </p>

                    <div class="saldo-valor <?php echo claseSaldo($saldos["efectivo_administrador"]); ?>">
                        <?php echo colones($saldos["efectivo_administrador"]); ?>
                    </div>

                    <?php if ((float)$saldos["efectivo_administrador"] < 0): ?>
                        <small class="text-danger">
                            Saldo negativo: existe un faltante acumulado.
                        </small>
                    <?php endif; ?>

                </div>

            </div>


            <!-- CUENTA BANCARIA -->

            <div class="col-md-6 col-xl-4">

                <div class="saldo-card">

                    <div class="saldo-icono icono-banco">
                        <i class="bi bi-bank"></i>
                    </div>

                    <h5>Cuenta bancaria</h5>

                    <p class="subtitulo">
                        Dinero acumulado recibido por SINPE y otros ingresos bancarios.
                    </p>

                    <div class="saldo-valor <?php echo claseSaldo($saldos["saldo_bancario"]); ?>">
                        <?php echo colones($saldos["saldo_bancario"]); ?>
                    </div>

                    <?php if ((float)$saldos["saldo_bancario"] < 0): ?>
                        <small class="text-danger">
                            Saldo negativo: existe un faltante acumulado.
                        </small>
                    <?php endif; ?>

                </div>

            </div>


            <!-- DATAFONO -->

            <div class="col-md-6 col-xl-4">

                <div class="saldo-card">

                    <div class="saldo-icono icono-datafono">
                        <i class="bi bi-credit-card"></i>
                    </div>

                    <h5>Datáfono pendiente</h5>

                    <p class="subtitulo">
                        Dinero neto pendiente de recibir del banco.
                    </p>

                    <div class="saldo-valor <?php echo claseSaldo($saldos["datafono_pendiente"]); ?>">
                        <?php echo colones($saldos["datafono_pendiente"]); ?>
                    </div>

                    <?php if ((float)$saldos["datafono_pendiente"] < 0): ?>
                        <small class="text-danger">
                            Saldo negativo.
                        </small>
                    <?php endif; ?>

                </div>

            </div>

        </div>


        <!-- FORMULARIO DE AJUSTES -->

        <div class="panel">

            <h4 class="mb-2">
                <i class="bi bi-sliders"></i>
                Ajustar saldos financieros
            </h4>

            <p class="text-muted mb-4">
                Puedes corregir, aumentar, reducir o establecer un saldo en cero.
                Cada modificación quedará registrada en el historial.
            </p>


            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_saldos"]); ?>"
                >


                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">
                            Saldo que deseas modificar
                        </label>

                        <select
                            name="tipo_saldo"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Selecciona un saldo
                            </option>

                            <?php foreach ($tipos_saldo as $tipo => $datos): ?>

                                <option value="<?php echo htmlspecialchars($tipo); ?>">
                                    <?php echo htmlspecialchars($datos["nombre"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Nuevo saldo (₡)
                        </label>

                        <input
                            type="number"
                            name="nuevo_saldo"
                            class="form-control"
                            step="0.01"
                            placeholder="Ejemplo: 150000 o -50000"
                            required
                        >

                        <small class="text-muted">
                            Puedes ingresar cantidades negativas.
                        </small>

                    </div>


                    <div class="col-12">

                        <label class="form-label">
                            Justificación del ajuste
                        </label>

                        <textarea
                            name="justificacion"
                            class="form-control"
                            rows="3"
                            maxlength="1000"
                            placeholder="Explica por qué estás modificando este saldo..."
                            required
                        ></textarea>

                    </div>


                    <div class="col-12">

                        <div class="alert alert-info mb-0">

                            <strong>Importante:</strong>

                            El sistema guardará el saldo anterior, el nuevo
                            saldo, la diferencia, la fecha y el usuario
                            responsable del ajuste.

                        </div>

                    </div>


                    <div class="col-12">

                        <button type="submit" class="btn-guardar">

                            <i class="bi bi-save"></i>
                            Guardar ajuste

                        </button>

                    </div>

                </div>

            </form>

        </div>


    <?php endif; ?>


    <!-- HISTORIAL DE AJUSTES -->

    <div class="panel">

        <h4 class="mb-3">
            <i class="bi bi-clock-history"></i>
            Historial de ajustes financieros
        </h4>

        <p class="text-muted">
            Últimos 30 ajustes realizados por los administradores.
        </p>


        <div class="tabla-contenedor">

            <table class="table table-striped table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>Fecha</th>
                        <th>Responsable</th>
                        <th>Tipo de saldo</th>
                        <th>Saldo anterior</th>
                        <th>Nuevo saldo</th>
                        <th>Diferencia</th>
                        <th>Justificación</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (count($historial) > 0): ?>

                        <?php foreach ($historial as $ajuste): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($ajuste["fecha_ajuste"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($ajuste["nombre_usuario"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($ajuste["tipo_saldo"]); ?>
                                </td>

                                <td>
                                    <?php echo colones($ajuste["saldo_anterior"]); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo colones($ajuste["saldo_nuevo"]); ?>
                                    </strong>
                                </td>

                                <td class="<?php echo claseSaldo($ajuste["diferencia"]); ?>">
                                    <strong>
                                        <?php echo textoDiferencia($ajuste["diferencia"]); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($ajuste["justificacion"]); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="text-center text-muted">
                                Todavía no existen ajustes financieros registrados.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


</div>

</body>
</html>
