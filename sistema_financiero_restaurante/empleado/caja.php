
<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    !in_array($_SESSION["rol"], ["administrador", "empleado"], true)
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

$id_usuario = (int) $_SESSION["id_usuario"];
$nombre = htmlspecialchars($_SESSION["nombre"], ENT_QUOTES, "UTF-8");
$rol = $_SESSION["rol"];

$volver = $rol === "administrador"
    ? "../admin/dashboard.php"
    : "dashboard.php";

$mensaje = "";
$error = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// PROCESAR APERTURA
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Solicitud no válida.";
    } else {

        $monto_inicial = filter_var(
            $_POST["monto_inicial"] ?? "",
            FILTER_VALIDATE_FLOAT
        );

        if ($monto_inicial === false || $monto_inicial <= 0) {
            $error = "Ingrese un monto inicial válido.";
        } else {

            // Verificar si el usuario ya tiene una caja abierta
            $sql = "SELECT id_caja
                    FROM cajas
                    WHERE id_usuario = ?
                    AND estado = 'Abierta'
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $abierta = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($abierta) {
                $error = "Ya tiene una caja operativa abierta.";
            } else {

                $sql = "INSERT INTO cajas
                        (id_usuario, fecha_apertura, monto_inicial, estado)
                        VALUES (?, NOW(), ?, 'Abierta')";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("id", $id_usuario, $monto_inicial);

                if ($stmt->execute()) {
                    $mensaje = "Caja operativa abierta correctamente.";
                } else {
                    $error = "No fue posible abrir la caja.";
                }

                $stmt->close();
            }
        }
    }
}

// CONSULTAR CAJA ABIERTA
$sql = "SELECT c.id_caja, c.fecha_apertura,
               c.monto_inicial, c.estado, u.nombre
        FROM cajas c
        INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
        WHERE c.id_usuario = ?
        AND c.estado = 'Abierta'
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$caja = $stmt->get_result()->fetch_assoc();

$stmt->close();
$conexion->close();

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Caja operativa | Monster Dogs</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f3f6fc;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .contenido {
            padding: 30px;
        }

        .encabezado {
            background: linear-gradient(110deg, #2457c5, #477ff5);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(37,99,235,.18);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(31,55,100,.06);
        }

        .icono-caja {
            width: 65px;
            height: 65px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #e2f8ed;
            color: #16a36a;
            border-radius: 16px;
            font-size: 30px;
        }

        .monto {
            font-size: 30px;
            font-weight: bold;
            color: #16a36a;
        }

        .form-control {
            padding: 12px;
            border-radius: 9px;
        }

        .btn {
            border-radius: 9px;
            padding: 11px 20px;
            font-weight: 600;
        }
    </style>
</head>

<body>

<div class="contenido">

    <div class="encabezado d-flex justify-content-between align-items-center">

        <div>
            <h3>
                <i class="bi bi-cash-stack"></i>
                Caja operativa
            </h3>

            <p class="mb-0">
                Administración de apertura y estado de caja.
            </p>
        </div>

        <a href="<?php echo e($volver); ?>" class="btn btn-light">
            <i class="bi bi-arrow-left"></i> Volver
        </a>

    </div>

    <?php if ($mensaje !== ""): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i>
            <?php echo e($mensaje); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle"></i>
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($caja): ?>

        <!-- CAJA ABIERTA -->

        <div class="card p-4">

            <div class="d-flex align-items-center gap-3 mb-4">

                <div class="icono-caja">
                    <i class="bi bi-cash-stack"></i>
                </div>

                <div>
                    <h4 class="mb-1">Caja operativa abierta</h4>
                    <span class="badge bg-success">
                        <i class="bi bi-check-circle"></i> Abierta
                    </span>
                </div>

            </div>

            <div class="row g-4">

                <div class="col-md-4">
                    <small class="text-muted">Número de caja</small>
                    <h5>#<?php echo e($caja["id_caja"]); ?></h5>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Responsable</small>
                    <h5><?php echo e($caja["nombre"]); ?></h5>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Fecha de apertura</small>
                    <h5><?php echo e($caja["fecha_apertura"]); ?></h5>
                </div>

                <div class="col-md-12 mt-4">

                    <small class="text-muted">Efectivo inicial</small>

                    <div class="monto">
                        ₡<?php echo number_format($caja["monto_inicial"], 2, ",", "."); ?>
                    </div>

                </div>

            </div>

            <hr>

            <div class="alert alert-info mb-0">
                La caja se encuentra abierta. Ya puede continuar con el
                registro de las operaciones correspondientes.
            </div>

        </div>

    <?php else: ?>

        <!-- FORMULARIO DE APERTURA -->

        <div class="card p-4">

            <div class="d-flex align-items-center gap-3 mb-4">

                <div class="icono-caja">
                    <i class="bi bi-wallet2"></i>
                </div>

                <div>
                    <h4 class="mb-1">Abrir caja operativa</h4>
                    <p class="text-muted mb-0">
                        Registre el efectivo inicial para comenzar las operaciones.
                    </p>
                </div>

            </div>

            <form method="POST" action="caja.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo e($_SESSION["csrf_token"]); ?>">

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Responsable de la apertura
                    </label>

                    <input type="text" class="form-control"
                           value="<?php echo $nombre; ?>" disabled>

                </div>

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Monto inicial de efectivo
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">₡</span>

                        <input type="number"
                               name="monto_inicial"
                               class="form-control"
                               value="25000"
                               min="0.01"
                               step="0.01"
                               required>
                    </div>

                    <small class="text-muted">
                        El monto habitual de apertura es ₡25.000,
                        destinado a proporcionar vueltos a los clientes.
                    </small>

                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-unlock"></i>
                    Abrir caja
                </button>

            </form>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
