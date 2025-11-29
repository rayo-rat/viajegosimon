<?php
// Inicia la sesión
session_start();

// Verifica si el usuario NO ha iniciado sesión (protección de ruta)
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

require_once 'db_connect.php'; // Incluir la conexión a la base de datos

// Si la sesión existe, obtén el nombre y ID del usuario
$user_id = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name']);

$user_bookings = []; // Array para almacenar las reservas reales

// --- PASO CLAVE: OBTENER RESERVAS DE LA BASE DE DATOS ---
try {
    $pdo = connectDB(); 
    if ($pdo) {
        // Consultar TODAS las reservas del usuario, ordenadas por más reciente primero
        $sql = "SELECT id, reservation_code, hotel_name, agency, date_start, date_end, room_type, meal_plan, total_price, status, pdf_filename, created_at 
                FROM reservas 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        $user_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // En caso de error, el array queda vacío.
}
// --------------------------------------------------------

// Función utilitaria para obtener la clase de estado
function get_status_class($status) {
    switch ($status) {
        case 'Confirmada': return 'bg-success';
        case 'Completada': return 'bg-primary';
        case 'Pendiente': return 'bg-warning text-dark';
        default: return 'bg-secondary';
    }
}

// Check if there is a new booking ID to highlight from la redirección
$new_booking_id = $_SESSION['new_booking_id'] ?? null;
unset($_SESSION['new_booking_id']); // Limpiar para que no se resalte en el futuro

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Viajes | ViajeGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilo para resaltar la reserva recién pagada */
        .highlight-new-booking {
            border: 3px solid var(--color-acento-rojo) !important;
            box-shadow: 0 0 15px rgba(215, 38, 61, 0.5);
        }
    </style>
</head>
<body>
    
    <div class="container mt-5 pt-5">
        <h1 class="display-4 fw-bold mb-5 text-center" style="color: var(--color-texto-principal);">
            <i class="fas fa-suitcase-rolling me-2" style="color: var(--color-acento-rojo);"></i> Mis Viajes
        </h1>
        
        <?php if ($new_booking_id): 
            // Buscamos el código de reserva de la recién comprada para el mensaje
            $new_code = array_reduce($user_bookings, function($carry, $item) use ($new_booking_id) {
                return ($item['id'] == $new_booking_id) ? $item['reservation_code'] : $carry;
            }, '');
        ?>
            <div class="alert alert-success text-center fw-bold">
                <i class="fas fa-check-circle me-2"></i> ¡Reserva #<?php echo htmlspecialchars($new_code); ?> pagada con éxito!
            </div>
        <?php endif; ?>

        <p class="lead text-center mb-4" style="color: var(--color-texto-secundario);">
            Hola, <?php echo $user_name; ?>! Aquí está tu historial de reservas.
        </p>

        <?php if (empty($user_bookings)): ?>
            <div class="alert alert-info text-center">
                Aún no tienes viajes reservados. ¡Explora nuestro catálogo!
                <a href="/index.php" class="alert-link">Volver al inicio</a>
            </div>
        <?php else: ?>
            
            <div class="row row-cols-1 g-4">
                <?php foreach ($user_bookings as $booking): 
                    
                    // El link de descarga apunta al archivo guardado temporalmente en el servidor
                    $download_link = '/temp_vouchers/' . htmlspecialchars($booking['pdf_filename']);
                    
                    $start_date = strtotime($booking['date_start']);
                    $end_date = strtotime($booking['date_end']);
                    
                    // Clase para resaltar la reserva recién creada
                    $highlight_class = ($booking['id'] == $new_booking_id) ? ' highlight-new-booking' : '';
                ?>
                <div class="col">
                    <div class="card p-4 shadow-sm<?php echo $highlight_class; ?>" style="background-color: var(--color-fondo-secundario); border: 1px solid var(--color-borde-suave);">
                        
                        <span class="badge <?php echo get_status_class($booking['status']); ?> float-end me-2 mb-2">
                            <?php echo htmlspecialchars($booking['status']); ?>
                        </span>
                        
                        <div class="d-flex justify-content-between align-items-start">
                            <h3 class="fw-bold mb-3" style="color: var(--color-texto-principal);"><?php echo htmlspecialchars($booking['hotel_name']); ?></h3>
                            <div class="mt-0">
                                <h5 class="fw-bold mb-1 text-end" style="color: var(--color-acento-rojo); font-size: 1.8rem;">
                                    $<?php echo number_format($booking['total_price'], 2); ?>
                                </h5>
                                <p class="small text-end" style="color: var(--color-texto-principal);">/ Total</p>
                            </div>
                        </div>

                        <div class="row booking-details">
                            <div class="col-md-6 border-end" style="border-color: var(--color-borde-suave) !important;">
                                <h4 class="small fw-bold mb-2" style="color: var(--color-texto-secundario);">Detalles de la Estancia</h4>
                                <p class="mb-1"><i class="far fa-calendar-alt me-2" style="color: var(--color-texto-secundario);"></i> Reserva: <strong><?php echo htmlspecialchars($booking['reservation_code']); ?></strong></p>
                                <p class="mb-1"><i class="far fa-calendar-alt me-2" style="color: var(--color-texto-secundario);"></i> Llegada: <strong><?php echo date('d/m/Y', $start_date); ?></strong></p>
                                <p class="mb-1"><i class="far fa-calendar-alt me-2" style="color: var(--color-texto-secundario);"></i> Salida: <strong><?php echo date('d/m/Y', $end_date); ?></strong></p>
                                <p class="mb-1"><i class="fas fa-tag me-2" style="color: var(--color-texto-secundario);"></i> Agencia: <strong><?php echo htmlspecialchars($booking['agency']); ?></strong></p>
                            </div>
                            
                            <div class="col-md-6 ps-4">
                                <h4 class="small fw-bold mb-2" style="color: var(--color-texto-secundario);">Opciones de Reserva</h4>
                                <p class="mb-1"><i class="fas fa-bed me-2" style="color: var(--color-texto-secundario);"></i> Habitación: <strong><?php echo htmlspecialchars($booking['room_type']); ?></strong></p>
                                <p class="mb-1"><i class="fas fa-utensils me-2" style="color: var(--color-texto-secundario);"></i> Alimentación: <strong><?php echo htmlspecialchars($booking['meal_plan']); ?></strong></p>
                            </div>
                        </div>
                        
                        <div class="text-end mt-3">
                            <a href="<?php echo $download_link; ?>" class="btn btn-danger btn-lg" target="_blank">
                                <i class="fas fa-download me-2"></i> Descargar Voucher
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </div>
    
    <div class="text-center mt-5">
        <a href="/index.php" class="btn btn-lg btn-outline-light">
            <i class="fas fa-arrow-left"></i> Volver al Catálogo
        </a>
    </div>
    
</body>
</html>