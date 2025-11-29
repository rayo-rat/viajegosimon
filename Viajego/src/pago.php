<?php
// Inicia la sesión y protege la ruta
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

// Se asume que el nombre del usuario se usará solo como referencia en el placeholder
$user_name_full = htmlspecialchars($_SESSION['user_name'] ?? '') . ' ' . htmlspecialchars($_SESSION['user_apellido'] ?? '');

// Verificar que se hayan recibido datos de la reserva
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['total_final_reserva'])) {
    header('Location: /index.php'); // Redirigir a la página principal si no hay datos de reserva
    exit();
}

// Recibir y sanear datos
$hotel_id = htmlspecialchars($_POST['hotel_id'] ?? '');
$hotel_name = htmlspecialchars($_POST['hotel_name'] ?? 'Hotel');
$total_final = floatval($_POST['total_final_reserva']);
$num_noches = intval($_POST['num_noches'] ?? 1);

// Preparar datos para el pago
$formatted_total = number_format($total_final, 2, '.', ',');

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Desglose de Pago | ViajeGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-dark text-white">

    <div class="container my-5" style="max-width: 500px;">
        <div class="card p-4 shadow-lg" style="background-color: var(--color-fondo-secundario);">
            
            <h2 class="fw-bold mb-0" style="color: var(--color-texto-principal);">Desglose de Pago</h2>
            <p class="small mb-4" style="color: var(--color-texto-secundario);">Reservando: <?php echo $hotel_name; ?></p>
            
            <div class="text-center border-bottom pb-3 mb-4" style="border-color: var(--color-borde-suave) !important;">
                <h3 class="fw-bold text-white mb-2">Total Final:</h3>
                <span class="display-3 fw-bold mb-0" style="color: var(--color-acento-rojo); line-height: 1.1;">$<?php echo $formatted_total; ?></span>
                <span class="fw-bold d-block mb-2" style="font-size: 1.5rem; color: var(--color-texto-principal);">MXN</span>
                <p class="small" style="color: var(--color-texto-principal);">Noches: <?php echo $num_noches; ?></p>
            </div>

            <form action="generar_voucher.php" method="POST" autocomplete="off">
                <input type="hidden" name="total_final" value="<?php echo $total_final; ?>">
                <input type="hidden" name="hotel_name" value="<?php echo $hotel_name; ?>">
                <input type="hidden" name="num_noches" value="<?php echo $num_noches; ?>">
                <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>"> 
                
                <h3 class="fw-bold mb-3" style="color: var(--color-texto-secundario);">Datos de Tarjeta</h3>

                <div class="mb-3">
                    <label for="titular" class="form-label" style="color: var(--color-texto-principal);">Titular</label>
                    <input type="text" class="form-control bg-dark text-white" id="titular" name="titular" 
                        placeholder="<?php echo $user_name_full; ?>" pattern="[a-zA-Z\s]+" title="Solo se permiten letras y espacios." autocomplete="name" required>
                </div>
                <div class="mb-3">
                    <label for="numero_tarjeta" class="form-label" style="color: var(--color-texto-principal);">Número de Tarjeta</label>
                    <input type="text" class="form-control bg-dark text-white" id="numero_tarjeta" name="numero_tarjeta" 
                        placeholder="XXXX XXXX XXXX XXXX" maxlength="19" autocomplete="cc-number" required>
                </div>
                <div class="row mb-4">
                    <div class="col-6">
                        <label for="mm_aa" class="form-label" style="color: var(--color-texto-principal);">MM/AA</label>
                        <input type="text" class="form-control bg-dark text-white" id="mm_aa" name="mm_aa" 
                            placeholder="MM/AA" maxlength="5" autocomplete="cc-exp" required>
                    </div>
                    <div class="col-6">
                        <label for="cvv" class="form-label" style="color: var(--color-texto-principal);">CVV</label>
                        <input type="text" class="form-control bg-dark text-white" id="cvv" name="cvv" 
                            placeholder="XXX" pattern="[0-9]{3}" title="Debe ser 3 números." maxlength="3" autocomplete="cc-csc" required>
                    </div>
                </div>

                <button type="submit" class="btn w-100 btn-lg" style="background-color: var(--color-acento-rojo); color: var(--color-fondo-principal);">
                    <i class="fas fa-lock me-2"></i> Pagar Ahora y Generar Comprobante
                </button>
            </form>
            
            <div class="text-center mt-3">
                <a href="#" onclick="history.back(); return false;" class="text-decoration-none small" style="color: var(--color-texto-principal);">
                    <i class="fas fa-arrow-left me-1"></i> Regresar a la Reserva
                </a>
            </div>
            
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const titular = document.getElementById('titular');
            const cardNumber = document.getElementById('numero_tarjeta');
            const expiry = document.getElementById('mm_aa');

            // 1. Validación de Titular (Solo letras)
            titular.addEventListener('input', function(e) {
                // Permite letras, espacios, y caracteres acentuados comunes en español
                this.value = this.value.replace(/[^a-zA-Z\sñÑáéíóúÁÉÍÓÚ]/g, '');
            });

            // 2. Formato de Número de Tarjeta (XXXX XXXX XXXX XXXX)
            cardNumber.addEventListener('input', function(e) {
                const input = e.target;
                let value = input.value.replace(/\D/g, ''); // Remover todo excepto dígitos
                value = value.substring(0, 16); // Limitar a 16 dígitos
                
                // Aplicar el formato XXXX XXXX XXXX XXXX
                value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
                input.value = value;
            });

            // 3. Formato de Expiración (MM/YY)
            expiry.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, ''); // Remover todo excepto dígitos

                if (value.length >= 2) {
                    // Validación: Mes 01-12
                    const month = parseInt(value.substring(0, 2), 10);
                    if (month === 0 || month > 12) {
                        value = '12' + value.substring(2); // Forzar mes a 12 si es inválido
                    }
                    
                    if (value.length > 2) {
                        value = value.substring(0, 2) + '/' + value.substring(2, 4); // Añadir '/' y limitar año
                    }
                }
                
                e.target.value = value;
            });
            
            // 4. FIX: Limpiar el campo titular al inicio (Solo si se usara el 'value')
            // Ahora que usamos placeholder, esta línea no es estrictamente necesaria si el value está vacío, pero se mantiene la precaución.
            // titular.value = titular.value.replace(/[^a-zA-Z\sñÑáéíóúÁÉÍÓÚ]/g, '');
        });
    </script>
</body>
</html>