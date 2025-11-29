<?php
// Inicia la sesión y protege la ruta
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

require_once 'db_connect.php'; 

// ID del hotel a reservar
$hotel_id = $_GET['id'] ?? null;
$hotel = null;
$error_message = '';
$user_name = htmlspecialchars($_SESSION['user_name']);

// Parámetros de simulación de cálculo (costos adicionales por noche)
const COSTO_DOBLE = 200.00;
const COSTO_PREMIUM = 500.00;
const COSTO_DESAYUNO = 150.00;
const COSTO_TODO_INCLUIDO = 800.00;

// Variables dinámicas para el formulario (simulación de datos)
$room_options = [
    'standard' => ['name' => 'Estándar', 'multiplier' => 1.0],
    'doble' => ['name' => 'Doble', 'multiplier' => 1.5, 'cost' => COSTO_DOBLE],
    'premium' => ['name' => 'Premium', 'multiplier' => 2.0, 'cost' => COSTO_PREMIUM]
];

$meal_options = [
    'alojamiento' => ['name' => 'Solo Alojamiento', 'cost' => 0.00],
    'desayuno' => ['name' => 'Desayuno', 'cost' => COSTO_DESAYUNO],
    'todo_incluido' => ['name' => 'Todo Incluido', 'cost' => COSTO_TODO_INCLUIDO]
];

// Función de utilidad para servicios (copiada de index.php)
function get_service_icons($services_string, $is_info_defined = true) {
    $services_lower = strtolower($services_string);
    $output = '';
    
    $keywords = [
        'alberca' => ['text' => 'Piscina', 'icon' => 'swimming-pool'],
        'wifi' => ['text' => 'Wi-Fi', 'icon' => 'wifi'],
        'comida' => ['text' => 'Comida', 'icon' => 'utensils'],
        'estacionamiento' => ['text' => 'Estacionamiento', 'icon' => 'parking'],
    ];
    
    foreach ($keywords as $key => $map) {
        $status = strpos($services_lower, $key) !== false;
        $output .= '<div class="service-item d-flex justify-content-between align-items-center mb-1">';
        // FIX VISUAL: Se usa el color secundario (dorado/durazno) para el icono
        $output .= '<span class="fw-bold"><i class="fas fa-' . $map['icon'] . ' me-2" style="color: var(--color-texto-secundario);"></i> ' . $map['text'] . ':</span>';
        
        if ($is_info_defined) {
            $output .= '<span class="badge ' . ($status ? 'bg-success' : 'bg-secondary') . '">' . ($status ? 'Sí' : 'No') . '</span>';
        } else {
            $output .= '<span class="badge badge-service-teal">' . ($status ? $map['text'] : 'No') . '</span>';
        }
        $output .= '</div>';
    }
    return $output;
}

// 1. Obtener datos del hotel
if ($hotel_id) {
    try {
        $pdo = connectDB();
        if ($pdo) {
            $sql = "SELECT id, nombre, ciudad, estrellas, precio_noche, servicios, agencia FROM hoteles WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$hotel_id]);
            $hotel = $stmt->fetch();
            
            if (!$hotel) {
                $error_message = "Hotel no encontrado.";
            }
        }
    } catch (\PDOException $e) {
        $error_message = "Error de conexión a la base de datos.";
    }
} else {
    $error_message = "ID de hotel no especificado.";
}

// Si hay error o no hay hotel, redirigir
if (!$hotel) {
    // Si la redirección es indeseada, simplemente mostrar el error:
    // header('Location: /index.php'); exit();
}

// Inicializar el total base
$base_price = $hotel['precio_noche'] ?? 0.00;
$total_final = $base_price; // Se calculará con JS o POST, aquí solo el valor base.
$hotel_name = $hotel['nombre'] ?? 'Hotel Desconocido';
$agency_name = $hotel['agencia'] ?? 'Agencia Desconocida';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar | <?php echo htmlspecialchars($hotel_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-dark text-white">

    <div class="container py-5">
        <h1 class="text-center fw-bold mb-5" style="color: var(--color-acento-rojo);">
            <i class="fas fa-hotel me-2"></i> Reserva tu Estancia
        </h1>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error_message); ?></div>
        <?php else: ?>

        <div class="row justify-content-center">
            
            <div class="col-lg-6 mb-4">
                <div class="card p-4 h-100 shadow-lg" style="background-color: var(--color-fondo-secundario);">
                    <h2 class="h4 fw-bold mb-4" style="color: var(--color-texto-secundario);">Opciones para: <?php echo htmlspecialchars($hotel_name); ?></h2>
                    <span class="offer-tag badge bg-danger text-white mb-3">Oferta de: <?php echo htmlspecialchars($agency_name); ?></span>

                    <form id="reservaForm" action="/pago.php" method="POST">
                        <input type="hidden" name="hotel_id" value="<?php echo htmlspecialchars($hotel['id']); ?>">
                        <input type="hidden" name="base_price" id="base_price_input" value="<?php echo $base_price; ?>">
                        <input type="hidden" name="hotel_name" value="<?php echo htmlspecialchars($hotel_name); ?>">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">


                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="far fa-calendar-alt me-2" style="color: var(--color-texto-secundario);"></i> Fechas y Huéspedes</h3>
                            
                            <p class="small text-white mb-3">Completa las siguientes opciones para calcular el precio total.</p>
                            
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="fecha_llegada" class="form-label small" style="color: var(--color-texto-principal);">Llegada</label>
                                    <input type="date" class="form-control bg-dark text-white" id="fecha_llegada" name="fecha_llegada" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="fecha_salida" class="form-label small" style="color: var(--color-texto-principal);">Salida</label>
                                    <input type="date" class="form-control bg-dark text-white" id="fecha_salida" name="fecha_salida" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="huespedes" class="form-label small" style="color: var(--color-texto-principal);">Huéspedes</label>
                                    <input type="number" class="form-control bg-dark text-white" id="huespedes" name="huespedes" value="2" min="1" required>
                                </div>
                            </div>
                            <p class="small text-danger mt-2" id="dateError" style="display:none;">La fecha de salida debe ser posterior a la fecha de llegada.</p>
                            <input type="hidden" id="num_noches" name="num_noches" value="1">
                        </div>

                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="fas fa-bed me-2" style="color: var(--color-texto-secundario);"></i> Servicios Deseados</h3>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="tipo_habitacion" class="form-label small" style="color: var(--color-texto-principal);">Tipo de Habitación</label>
                                    <select class="form-select bg-dark text-white" id="tipo_habitacion" name="tipo_habitacion" required>
                                        <?php foreach ($room_options as $key => $room): ?>
                                            <option value="<?php echo $key; ?>" data-costo="<?php echo $room['cost'] ?? 0; ?>"><?php echo $room['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="small text-white-50 mt-1" id="room_cost_info">Precio por tipo variable.</p>
                                </div>
                                <div class="col-md-6">
                                    <label for="opciones_alimentacion" class="form-label small" style="color: var(--color-texto-principal);">Opciones de Alimentación</label>
                                    <select class="form-select bg-dark text-white" id="opciones_alimentacion" name="opciones_alimentacion" required>
                                        <?php foreach ($meal_options as $key => $meal): ?>
                                            <option value="<?php echo $key; ?>" data-costo="<?php echo $meal['cost']; ?>"><?php echo $meal['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="small text-white-50 mt-1" id="meal_cost_info">Costo adicional por día.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="fas fa-tags me-2" style="color: var(--color-texto-secundario);"></i> Incluido en la Oferta</h3>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <span class="form-label small" style="color: var(--color-texto-principal);">Servicios Incluidos:</span>
                                    <p class="text-white fw-bold mb-0">Solo Alojamiento</p>
                                </div>
                                <div class="col-md-6">
                                    <span class="form-label small" style="color: var(--color-texto-principal);">Categoría:</span>
                                    <p class="text-warning mb-0">
                                        <?php echo str_repeat('★', $hotel['estrellas'] ?? 0); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="calculateBtn" class="btn w-100 btn-lg" style="background-color: var(--color-acento-rojo); color: var(--color-fondo-principal);">
                            <i class="fas fa-calculator me-2"></i> Calcular Total y Continuar
                        </button>
                        
                        <input type="hidden" name="total_final_reserva" id="total_final_reserva_input">
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card p-4 h-100 shadow-lg" style="background-color: var(--color-fondo-principal);">
                    <h2 class="h5 fw-bold mb-4" style="color: var(--color-texto-secundario);">Información Definida por el Hotel</h2>
                    
                    <div class="mb-4">
                        <?php echo get_service_icons($hotel['servicios'], true); ?>
                        <p class="small mt-3 text-white-50">Estas comodidades dependen del hotel y la agencia y no son seleccionables.</p>
                    </div>
                    
                    <hr style="border-color: var(--color-borde-suave);">
                    
                    <div class="text-center mt-auto">
                        <h3 class="h6 fw-bold" style="color: var(--color-texto-secundario);">Precio Base de Referencia</h3>
                        <div class="price-box p-3 rounded" style="background-color: var(--color-fondo-secundario);">
                            <p class="mb-0 small" style="color: var(--color-texto-principal);">Precio por Noche (Base)</p>
                            <p class="mb-0 fw-bold display-4" style="color: var(--color-acento-rojo);">$<?php echo number_format($base_price, 2); ?></p>
                            <p class="mb-0" style="color: var(--color-texto-principal);">MXN</p>
                        </div>
                        <p class="small mt-3 text-white-50">
                            El precio final exacto dependerá de las fechas y opciones de habitación/alimentos seleccionadas por el usuario.
                        </p>
                        
                        <h3 class="h4 fw-bold mt-4" style="color: var(--color-texto-secundario);">Total Estimado:</h3>
                        <p class="display-5 fw-bold" id="total_display" style="color: var(--color-texto-secundario);">$<?php echo number_format($base_price, 2); ?> MXN</p>
                    </div>

                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="/index.php#catalogo-nacional" class="text-decoration-none small" style="color: var(--color-texto-principal);">
                <i class="fas fa-arrow-left me-1"></i> Regresar al Catálogo
            </a>
        </div>
        
        <?php endif; ?>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('reservaForm');
            const fechaLlegada = document.getElementById('fecha_llegada');
            const fechaSalida = document.getElementById('fecha_salida');
            const huespedes = document.getElementById('huespedes');
            const tipoHabitacion = document.getElementById('tipo_habitacion');
            const opcionesAlimentacion = document.getElementById('opciones_alimentacion');
            const basePriceElement = document.getElementById('base_price_input');
            const totalDisplay = document.getElementById('total_display');
            const dateError = document.getElementById('dateError');
            const numNochesInput = document.getElementById('num_noches');
            const totalFinalInput = document.getElementById('total_final_reserva_input'); // Input oculto

            // Costos definidos en PHP (se simplifican aquí para el JS)
            const roomCosts = {
                'standard': {cost: 0, multiplier: 1.0},
                'doble': {cost: <?php echo COSTO_DOBLE; ?>, multiplier: 1.5},
                'premium': {cost: <?php echo COSTO_PREMIUM; ?>, multiplier: 2.0}
            };
            const mealCosts = {
                'alojamiento': 0.00,
                'desayuno': <?php echo COSTO_DESAYUNO; ?>,
                'todo_incluido': <?php echo COSTO_TODO_INCLUIDO; ?>
            };

            function calculateTotal() {
                const basePrice = parseFloat(basePriceElement.value);
                
                // 1. Calcular Noches
                const llegada = new Date(fechaLlegada.value);
                const salida = new Date(fechaSalida.value);
                
                if (salida <= llegada || isNaN(llegada.getTime()) || isNaN(salida.getTime())) {
                    dateError.style.display = 'block';
                    numNochesInput.value = 1; 
                    return basePrice; // Devuelve el precio base si las fechas son inválidas
                }
                dateError.style.display = 'none';

                const diffTime = Math.abs(salida - llegada);
                const numNoches = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                numNochesInput.value = numNoches;
                
                // 2. Costo por Habitación y Multiplicador
                const selectedRoomKey = tipoHabitacion.value;
                const roomData = roomCosts[selectedRoomKey] || roomCosts['standard'];
                const roomPriceModifier = roomData.multiplier; 

                // 3. Costo por Alimentación (Adicional por noche)
                const selectedMealKey = opcionesAlimentacion.value;
                const mealPricePerNight = mealCosts[selectedMealKey];
                
                // 4. Cálculo Final
                // Costo_Base_Noche * Multiplicador_Habitación + Costo_Alimentacion
                const costPerNight = (basePrice * roomPriceModifier) + mealPricePerNight;
                const total = costPerNight * numNoches;
                
                return parseFloat(total.toFixed(2)); // Asegura 2 decimales
            }

            function updateDisplay() {
                const total = calculateTotal();
                
                // Actualizar el valor en el campo oculto antes de mostrar
                totalFinalInput.value = total;

                totalDisplay.textContent = '$' + total.toLocaleString('es-MX', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' MXN';
            }

            // Event Listeners
            fechaLlegada.addEventListener('change', updateDisplay);
            fechaSalida.addEventListener('change', updateDisplay);
            huespedes.addEventListener('input', updateDisplay);
            tipoHabitacion.addEventListener('change', updateDisplay);
            opcionesAlimentacion.addEventListener('change', updateDisplay);
            
            // Forzar cálculo inicial
            updateDisplay();
        });
    </script>
</body>
</html>