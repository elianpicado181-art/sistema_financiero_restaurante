
<?php
session_start();

if (
    !isset($_SESSION["id_usuario"]) ||
    !in_array($_SESSION["rol"] ?? "", ["administrador", "empleado"], true)
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/conexion.php";

$id_usuario = (int)$_SESSION["id_usuario"];
$nombre = $_SESSION["nombre"] ?? "Usuario";
$rol = $_SESSION["rol"];

$mensaje = "";
$error = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


// =====================================================
// PROCESAR APERTURA DE CAJA
// =====================================================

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

                // Registrar apertura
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


// =====================================================
// CONSULTAR CAJA ABIERTA
// =====================================================

$sql = "SELECT
            c.id_caja,
            c.fecha_apertura,
            c.monto_inicial,
            c.estado,
            u.nombre
        FROM cajas c
        INNER JOIN usuarios u
            ON c.id_usuario = u.id_usuario
        WHERE c.id_usuario = ?
        AND c.estado = 'Abierta'
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();

$caja = $stmt->get_result()->fetch_assoc();

$stmt->close();
$conexion->close();


// =====================================================
// FUNCIÓN DE SEGURIDAD PARA MOSTRAR DATOS
// =====================================================

function e($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Caja operativa | Monster Dogs</title>

    <!-- BOOTSTRAP -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- BOOTSTRAP ICONS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- CSS GENERAL DEL PANEL -->
    <link
        rel="stylesheet"
        href="../assets/css/admin-dashboard.css"
    >

    <!-- ESTILOS PROPIOS DE CAJA OPERATIVA -->
    <style>
        .encabezado-caja {
            background: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(31, 55, 100, 0.05);
        }

        .encabezado-caja h2 {
            color: #172b4d;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .encabezado-caja p {
            color: #64748b;
            margin-bottom: 0;
        }

        .card-caja {
            background: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 15px;
            padding: 28px;
            box-shadow: 0 4px 15px rgba(31, 55, 100, 0.05);
        }

        .icono-caja {
            width: 65px;
            height: 65px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #e8f0ff;
            color: #315fba;
            border-radius: 16px;
            font-size: 30px;
            flex-shrink: 0;
        }

        .monto {
            font-size: 30px;
            font-weight: 700;
            color: #218653;
            margin-top: 8px;
        }

        .form-control {
            padding: 12px;
            border-radius: 9px;
        }

        .input-group-text {
            background: #f1f5f9;
            border-color: #dee5ee;
            color: #475569;
            font-weight: 600;
        }

        .btn {
            border-radius: 9px;
            padding: 11px 20px;
            font-weight: 600;
        }

        .btn-abrir {
            background: #315fba;
            color: #ffffff;
            border: none;
        }

        .btn-abrir:hover {
            background: #254d99;
            color: #ffffff;
        }

        .dato-caja {
            background: #f8fafc;
            border: 1px solid #e8edf4;
            border-radius: 10px;
            padding: 16px;
            height: 100%;
        }

        .dato-caja small {
            color: #64748b;
            display: block;
            margin-bottom: 7px;
        }

        .dato-caja h5 {
            color: #172b4d;
            font-weight: 600;
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .card-caja {
                padding: 20px;
            }

            .encabezado-caja {
                padding: 20px;
            }

            .monto {
                font-size: 25px;
            }
        }
    </style>

</head>

<body>

<?php
$paginaActiva = "caja";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="container-fluid px-4 py-4">

        <!-- ENCABEZADO -->
        <div class="encabezado-caja">

            <h2>
                <i class="bi bi-cash-stack"></i>
                Caja operativa
            </h2>

            <p>
                Administración de apertura y estado de caja.
            </p>

        </div>


        <!-- MENSAJES -->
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

            <!-- =========================================
                 CAJA ABIERTA
            ========================================== -->

            <div class="card-caja">

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="icono-caja">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                    <div>

                        <h4 class="mb-1">
                            Caja operativa abierta
                        </h4>

                        <span class="badge bg-success">
                            <i class="bi bi-check-circle"></i>
                            Abierta
                        </span>

                    </div>

                </div>


                <!-- INFORMACIÓN DE LA CAJA -->
                <div class="row g-3">

                    <div class="col-md-4">

                        <div class="dato-caja">

                            <small>Número de caja</small>

                            <h5>
                                #<?php echo e($caja["id_caja"]); ?>
                            </h5>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="dato-caja">

                            <small>Responsable</small>

                            <h5>
                                <?php echo e($caja["nombre"]); ?>
                            </h5>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="dato-caja">

                            <small>Fecha de apertura</small>

                            <h5>
                                <?php echo e($caja["fecha_apertura"]); ?>
                            </h5>

                        </div>

                    </div>


                    <div class="col-12 mt-3">

                        <small class="text-muted">
                            Efectivo inicial
                        </small>

                        <div class="monto">

                            ₡<?php
                            echo number_format(
                                (float)$caja["monto_inicial"],
                                2,
                                ",",
                                "."
                            );
                            ?>

                        </div>

                    </div>

                </div>


                <hr class="my-4">


                <div class="alert alert-info">

                    <i class="bi bi-info-circle"></i>

                    La caja se encuentra abierta. Ya puede continuar
                    con el registro de las operaciones correspondientes.

                </div>


                <!-- BOTÓN VOLVER AL PANEL -->
                <div class="d-flex flex-wrap gap-2">

                    <a
                        href="../admin/dashboard.php"
                        class="btn btn-secondary"
                    >
                        <i class="bi bi-arrow-left me-2"></i>
                        Volver al panel
                    </a>

                </div>

            </div>


        <?php else: ?>


            <!-- =========================================
                 FORMULARIO DE APERTURA
            ========================================== -->

            <div class="card-caja">

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="icono-caja">
                        <i class="bi bi-wallet2"></i>
                    </div>

                    <div>

                        <h4 class="mb-1">
                            Abrir caja operativa
                        </h4>

                        <p class="text-muted mb-0">
                            Registre el efectivo inicial para comenzar
                            las operaciones.
                        </p>

                    </div>

                </div>


                <form method="POST" action="caja.php">

                    <!-- TOKEN DE SEGURIDAD -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo e($_SESSION["csrf_token"]); ?>"
                    >


                    <!-- RESPONSABLE -->
                    <div class="mb-4">

                        <label class="form-label fw-semibold">
                            Responsable de la apertura
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?php echo e($nombre); ?>"
                            disabled
                        >

                    </div>


                    <!-- MONTO INICIAL -->
                    <div class="mb-4">

                        <label class="form-label fw-semibold">
                            Monto inicial de efectivo
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                ₡
                            </span>

                            <input
                                type="number"
                                name="monto_inicial"
                                class="form-control"
                                value="25000"
                                min="0.01"
                                step="0.01"
                                required
                            >

                        </div>

                        <small class="text-muted">
                            El monto habitual de apertura es ₡25.000,
                            destinado a proporcionar vueltos a los clientes.
                        </small>

                    </div>


                    <!-- BOTONES -->
                    <div class="d-flex flex-wrap gap-2">

                        <button
                            type="submit"
                            class="btn btn-abrir"
                        >

                            <i class="bi bi-unlock me-2"></i>
                            Abrir caja

                        </button>

                        <a
                            href="../admin/dashboard.php"
                            class="btn btn-secondary"
                        >
                            <i class="bi bi-arrow-left me-2"></i>
                            Volver al panel
                        </a>

                    </div>

                </form>

            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
