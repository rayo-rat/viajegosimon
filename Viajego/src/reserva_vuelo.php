<?php
// Inicia la sesión y protege la ruta
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

require_once 'db_connect.php'; 

// ID del vuelo a reservar
$vuelo_id = $_GET['id'] ?? null;
$vuelo = null;
$error_message = '';
$user_name = htmlspecialchars($_SESSION['user_name']);

// Parámetros de simulación de cálculo (costos adicionales)
const COSTO_EJECUTIVA = 2500.00;
const COSTO_PRIMERA = 5000.00;
const COSTO_MALETA = 800.00;
const COSTO_ASIENTO_PREF = 350.00;

// Opciones de Clase
$class_options = [
    'Económica' => ['name' => 'Económica', 'cost' => 0.00, 'multiplier' => 1.0],
    'Ejecutiva' => ['name' => 'Ejecutiva', 'cost' => COSTO_EJECUTIVA, 'multiplier' => 1.7],
    'Primera' => ['name' => 'Primera Clase', 'cost' => COSTO_PRIMERA, 'multiplier' => 2.5]
];

// Opciones de Servicios/Extras
$service_options = [
    'maleta_adicional' => ['name' => 'Maleta adicional (25kg)', 'cost' => COSTO_MALETA],
    'asiento_pref' => ['name' => 'Asiento Preferencial', 'cost' => COSTO_ASIENTO_PREF]
];

// Función de utilidad para servicios del vuelo
function get_flight_services_info($services_string) {
    $services_lower = strtolower($services_string);
    $output = '';
    
    $keywords = [
        'maleta 25kg' => ['text' => 'Maleta 25kg', 'icon' => 'suitcase-rolling'],
        'maleta 10kg' => ['text' => 'Maleta 10kg', 'icon' => 'suitcase'],
        'comida' => ['text' => 'Comida/Snack', 'icon' => 'burger'],
        'wifi' => ['text' => 'Wi-Fi a bordo', 'icon' => 'wifi'],
    ];
    
    foreach ($keywords as $key => $map) {
        $status = strpos($services_lower, $key) !== false;
        $output .= '<div class="service-item d-flex justify-content-between align-items-center mb-1">';
        $output .= '<span class="fw-bold" style="color: var(--color-texto-principal);"><i class="fas fa-' . $map['icon'] . ' me-2" style="color: var(--color-texto-secundario);"></i> ' . $map['text'] . ':</span>';
        $output .= '<span class="badge ' . ($status ? 'bg-success' : 'bg-secondary') . '">' . ($status ? 'Sí' : 'No') . '</span>';
        $output .= '</div>';
    }
    return $output;
}

// 1. Obtener datos del vuelo
if ($vuelo_id) {
    try {
        $pdo = connectDB();
        if ($pdo) {
            $sql = "SELECT id, codigo_vuelo, origen_iata, destino_iata, fecha_salida, precio, aerolinea, clase_base, servicios_a_bordo FROM vuelos WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$vuelo_id]);
            $vuelo = $stmt->fetch();
            
            if (!$vuelo) {
                $error_message = "Vuelo no encontrado.";
            }
        }
    } catch (\PDOException $e) {
        $error_message = "Error de conexión a la base de datos.";
    }
} else {
    $error_message = "ID de vuelo no especificado.";
}

if (!$vuelo) {
    // Si hay error, el script termina aquí mostrando el mensaje.
}

$base_price = $vuelo['precio'] ?? 0.00;
$vuelo_name = $vuelo['codigo_vuelo'] . ' (' . $vuelo['origen_iata'] . ' → ' . $vuelo['destino_iata'] . ')';
$airline_name = $vuelo['aerolinea'] ?? 'Aerolínea Desconocida';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Vuelo | <?php echo htmlspecialchars($vuelo_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-dark text-white">

    <div class="container py-5">
        <h1 class="text-center fw-bold mb-5" style="color: var(--color-acento-rojo);">
            <i class="fas fa-plane me-2"></i> Reserva tu Vuelo
        </h1>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger text-center"><?php echo htmlspecialchars($error_message); ?></div>
        <?php else: ?>

        <div class="row justify-content-center">
            
            <div class="col-lg-6 mb-4">
                <div class="card p-4 h-100 shadow-lg" style="background-color: var(--color-fondo-secundario);">
                    <h2 class="h4 fw-bold mb-4" style="color: var(--color-texto-secundario);">Opciones para: <?php echo htmlspecialchars($vuelo_name); ?></h2>
                    <span class="offer-tag badge bg-danger text-white mb-3">Aerolínea: <?php echo htmlspecialchars($airline_name); ?></span>

                    <form id="reservaVueloForm" action="/pago.php" method="POST">
                        <input type="hidden" name="vuelo_id" value="<?php echo htmlspecialchars($vuelo['id']); ?>">
                        <input type="hidden" name="base_price" id="base_price_input" value="<?php echo $base_price; ?>">
                        <input type="hidden" name="hotel_name" value="<?php echo htmlspecialchars($vuelo_name); ?>">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($_SESSION['user_id']); ?>">


                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="far fa-calendar-alt me-2" style="color: var(--color-texto-secundario);"></i> Fechas y Pasajeros</h3>
                            
                            <p class="small" style="color: var(--color-texto-principal);">Completa las siguientes opciones para calcular el precio total.</p>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-12">
                                    <label class="form-label small" style="color: var(--color-texto-principal);">Tipo de Viaje</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="trip_type" id="one_way" value="one_way" checked>
                                        <label class="form-check-label" for="one_way" style="color: var(--color-texto-principal);">Solo Ida</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="trip_type" id="round_trip" value="round_trip">
                                        <label class="form-check-label" for="round_trip" style="color: var(--color-texto-principal);">Ida y Vuelta</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="fecha_salida" class="form-label small" style="color: var(--color-texto-principal);">Fecha de Salida</label>
                                    <input type="date" class="form-control bg-dark text-white" id="fecha_salida" name="fecha_salida" value="<?php echo date('Y-m-d', strtotime($vuelo['fecha_salida'])); ?>" required>
                                </div>
                                <div class="col-md-4" id="returnDateContainer" style="display: none;">
                                    <label for="fecha_regreso" class="form-label small" style="color: var(--color-texto-principal);">Fecha de Regreso</label>
                                    <input type="date" class="form-control bg-dark text-white" id="fecha_regreso" name="fecha_regreso">
                                </div>
                                <div class="col-md-4">
                                    <label for="pasajeros" class="form-label small" style="color: var(--color-texto-principal);">Pasajeros</label>
                                    <input type="number" class="form-control bg-dark text-white" id="pasajeros" name="pasajeros" value="1" min="1" required>
                                </div>
                            </div>

                            <div class="row g-3 mt-2">
                                <div class="col-md-4">
                                    <label for="horario" class="form-label small" style="color: var(--color-texto-principal);">Horario</label>
                                    <select class="form-select bg-dark text-white" id="horario" name="horario">
                                        <option value="Tarde">Tarde (12:00 - 17:59)</option>
                                        <option value="Mañana">Mañana (05:00 - 11:59)</option>
                                        <option value="Noche">Noche (18:00 - 04:59)</option>
                                    </select>
                                </div>
                            </div>

                            <input type="hidden" id="num_noches" name="num_noches" value="1">
                            <input type="hidden" name="is_flight" value="1">
                        </div>

                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="fas fa-couch me-2" style="color: var(--color-texto-secundario);"></i> Clase y Extras</h3>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-12">
                                    <label for="clase_vuelo" class="form-label small" style="color: var(--color-texto-principal);">Clase de Vuelo</label>
                                    <select class="form-select bg-dark text-white" id="clase_vuelo" name="clase_vuelo" required>
                                        <?php foreach ($class_options as $key => $class): ?>
                                            <option value="<?php echo $key; ?>" data-costo="<?php echo $class['cost'] ?? 0; ?>" data-multiplier="<?php echo $class['multiplier']; ?>"><?php echo $class['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="small text-white-50 mt-1" id="class_cost_info">El costo base por asiento ya incluye la clase **<?php echo $vuelo['clase_base']; ?>**.</p>
                                </div>
                            </div>
                            
                            <h4 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="fas fa-plus-circle me-2" style="color: var(--color-texto-secundario);"></i> Servicios Adicionales</h4>

                            <?php foreach ($service_options as $key => $service): ?>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="<?php echo $key; ?>" name="<?php echo $key; ?>" data-costo="<?php echo $service['cost']; ?>">
                                    <label class="form-check-label" for="<?php echo $key; ?>" style="color: var(--color-texto-principal);">
                                        <?php echo $service['name']; ?> (+$<?php echo number_format($service['cost'], 2); ?>)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="section-box p-3 mb-4" style="border: 1px solid var(--color-borde-suave);">
                            <h3 class="h6 fw-bold mb-3" style="color: var(--color-texto-secundario);"><i class="fas fa-tags me-2" style="color: var(--color-texto-secundario);"></i> Incluido Base</h3>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <span class="form-label small" style="color: var(--color-texto-principal);">Clase Base:</span>
                                    <p class="text-white fw-bold mb-0"><?php echo htmlspecialchars($vuelo['clase_base']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <span class="form-label small" style="color: var(--color-texto-principal);">Servicios Base:</span>
                                    <p class="text-warning mb-0" style="color: var(--color-texto-secundario) !important;">
                                        <?php echo htmlspecialchars($vuelo['servicios_a_bordo']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="calculateBtn" class="btn w-100 btn-lg" style="background-color: var(--color-acento-rojo); color: var(--color-fondo-principal);">
                            <i class="fas fa-calculator me-2"></i> Calcular Total y Continuar
                        </button>
                        
                        <input type="hidden" name="total_final_reserva" id="total_final_reserva_input">
                        <input type="hidden" name="room_type" id="room_type_input">
                        <input type="hidden" name="meal_plan" id="meal_plan_input">
                        <input type="hidden" name="departure_time" id="departure_time_input">
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card p-4 h-100 shadow-lg" style="background-color: var(--color-fondo-principal);">
                    <h2 class="h5 fw-bold mb-4" style="color: var(--color-texto-secundario);">Información Definida por Aerolínea</h2>
                    
                    <div class="mb-4">
                        <?php echo get_flight_services_info($vuelo['servicios_a_bordo']); ?>
                        <p class="small mt-3 text-white-50">Estas características ya están incluidas en el precio base.</p>
                    </div>
                    
                    <hr style="border-color: var(--color-borde-suave);">
                    
                    <div class="text-center mt-auto">
                        <h3 class="h6 fw-bold" style="color: var(--color-texto-secundario);">Precio Base de Referencia</h3>
                        <div class="price-box p-3 rounded" style="background-color: var(--color-fondo-secundario);">
                            <p class="mb-0 small" style="color: var(--color-texto-principal);">Precio por Asiento (Base)</p>
                            <p class="mb-0 fw-bold display-4" style="color: var(--color-acento-rojo);">$<?php echo number_format($base_price, 2); ?></p>
                            <p class="mb-0" style="color: var(--color-texto-principal);">MXN</p>
                        </div>
                        <p class="small mt-3 text-white-50">
                            El precio final dependerá de la clase, número de pasajeros y servicios adicionales.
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
            const form = document.getElementById('reservaVueloForm');
            const pasajeros = document.getElementById('pasajeros');
            const claseVuelo = document.getElementById('clase_vuelo');
            const basePriceElement = document.getElementById('base_price_input');
            const totalDisplay = document.getElementById('total_display');
            const tripTypeRadios = document.querySelectorAll('input[name="trip_type"]');
            const returnDateContainer = document.getElementById('returnDateContainer');
            const horarioSelect = document.getElementById('horario');

            // Hidden fields to send reservation details
            const roomTypeInput = document.getElementById('room_type_input');
            const mealPlanInput = document.getElementById('meal_plan_input');
            const departureTimeInput = document.getElementById('departure_time_input');
            
            // Costos de clase (copiados de PHP)
            const classOptions = {
                'Económica': {cost: 0, multiplier: 1.0, name: 'Económica'},
                'Ejecutiva': {cost: <?php echo COSTO_EJECUTIVA; ?>, multiplier: 1.7, name: 'Ejecutiva'},
                'Primera': {cost: <?php echo COSTO_PRIMERA; ?>, multiplier: 2.5, name: 'Primera Clase'}
            };

            const serviceCheckboxes = {
                maleta_adicional: document.getElementById('maleta_adicional'),
                asiento_pref: document.getElementById('asiento_pref')
            };

            // Event listener para mostrar/ocultar fecha de regreso
            tripTypeRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    returnDateContainer.style.display = this.value === 'round_trip' ? 'block' : 'none';
                    updateDisplay();
                });
            });

            function calculateTotal() {
                const basePrice = parseFloat(basePriceElement.value);
                const numPasajeros = parseInt(pasajeros.value) || 1;
                
                // 1. Multiplicador de Ida y Vuelta
                const tripType = document.querySelector('input[name="trip_type"]:checked').value;
                const tripMultiplier = tripType === 'round_trip' ? 2 : 1;
                
                // 2. Multiplicador de Clase
                const selectedClassKey = claseVuelo.value;
                const classData = classOptions[selectedClassKey] || classOptions['Económica'];
                const classMultiplier = classData.multiplier; 

                // 3. Costos Adicionales por Servicio (por pasajero)
                let extraCostPerPax = 0;
                let selectedExtras = [];

                for (const key in serviceCheckboxes) {
                    if (serviceCheckboxes[key].checked) {
                        extraCostPerPax += parseFloat(serviceCheckboxes[key].getAttribute('data-costo'));
                        selectedExtras.push(serviceCheckboxes[key].nextElementSibling.textContent.split(' (+')[0]);
                    }
                }
                
                // 4. Cálculo Final
                const totalCostPerPax = (basePrice * classMultiplier) + extraCostPerPax;
                const total = (totalCostPerPax * numPasajeros) * tripMultiplier;
                
                // 5. Update Hidden Fields for Submission
                roomTypeInput.value = classOptions[selectedClassKey].name;
                mealPlanInput.value = 'Extras: ' + (selectedExtras.length > 0 ? selectedExtras.join(', ') : 'Ninguno');
                departureTimeInput.value = horarioSelect.value;
                
                return parseFloat(total.toFixed(2));
            }

            function updateDisplay() {
                const total = calculateTotal();
                
                document.getElementById('total_final_reserva_input').value = total;

                totalDisplay.textContent = '$' + total.toLocaleString('es-MX', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' MXN';
            }

            // Event Listeners
            pasajeros.addEventListener('input', updateDisplay);
            claseVuelo.addEventListener('change', updateDisplay);
            horarioSelect.addEventListener('change', updateDisplay);
            serviceCheckboxes.maleta_adicional.addEventListener('change', updateDisplay);
            serviceCheckboxes.asiento_pref.addEventListener('change', updateDisplay);
            
            // Forzar cálculo inicial
            updateDisplay();
        });
    </script>
</body>
</html>