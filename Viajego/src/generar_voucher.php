<?php
// INICIAMOS EL BUFFER DE SALIDA para evitar el error de PDF, aunque ya no lo generaremos directamente.
ob_start();

// Inicia la sesión y protege la ruta
session_start();

// El usuario debe estar logueado para generar el voucher
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}

// Incluir la librería FPDF y la conexión a la base de datos
require('fpdf/fpdf.php'); 
require_once 'db_connect.php'; 

// 1. Recibir y sanear datos de la simulación de pago
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Cliente');

// Datos de la Reserva y Pago recibidos de pago.php
$hotel_id = htmlspecialchars($_POST['hotel_id'] ?? 0);
$hotel_name = htmlspecialchars($_POST['hotel_name'] ?? 'N/A');
$total_final = floatval($_POST['total_final'] ?? 0);
$num_noches = intval($_POST['num_noches'] ?? 0); 
$titular = htmlspecialchars($_POST['titular'] ?? 'N/A');
$numero_tarjeta = htmlspecialchars($_POST['numero_tarjeta'] ?? '0000 0000 0000 0000');
$card_last_four = substr(str_replace(' ', '', $numero_tarjeta), -4);

// Generar ID de Reserva simulado
$reservation_id = 'VG-' . date('Ymd') . '-' . substr(hash('sha256', microtime()), 0, 6);
$transaction_date = date('Y-m-d H:i:s');

// --- DATOS NECESARIOS PARA EL HISTORIAL (Se usan los valores pasados, o placeholders) ---
// Notamos que las fechas no se pasaron por POST. Se asumen a partir de la fecha de hoy.
$date_start = date('Y-m-d'); 
$date_end = date('Y-m-d', strtotime('+' . $num_noches . ' days'));
$room_type = htmlspecialchars($_POST['tipo_habitacion'] ?? 'Doble Estándar');
$meal_plan = htmlspecialchars($_POST['opciones_alimentacion'] ?? 'Desayuno Incluido');
$agency = 'ViajeGO Directo';
$status = 'Confirmada';
// -------------------------------------------------------------------------------------

// --- 2. GENERACIÓN DEL PDF Y GUARDADO EN SERVIDOR (Silencioso) ---
$pdf = new FPDF();

// --- FUNCIÓN DE UTILIDAD: Reemplazo de utf8_decode ---
function fpdf_text($text) {
    return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
}

// [ ... Código FPDF de generación ... ]
$pdf->AddPage();
$pdf->SetMargins(20, 20, 20);
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(215, 38, 61);
$pdf->Cell(0, 10, fpdf_text('VIAJEGO - COMPROBANTE DE RESERVA'), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0); 
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, fpdf_text('Fecha de Transacción: ') . $transaction_date, 0, 1, 'C');
$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, fpdf_text('DETALLES DE LA RESERVA'), 0, 1, 'L');
$pdf->SetLineWidth(0.5);
$pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(50, 7, fpdf_text('ID de Reserva:'), 0, 0, 'L');
$pdf->Cell(0, 7, $reservation_id, 0, 1, 'L');
$pdf->Cell(50, 7, fpdf_text('Cliente:'), 0, 0, 'L');
$pdf->Cell(0, 7, fpdf_text($user_name), 0, 1, 'L');
$pdf->Cell(50, 7, fpdf_text('Hotel Reservado:'), 0, 0, 'L');
$pdf->Cell(0, 7, fpdf_text($hotel_name), 0, 1, 'L');
$pdf->Cell(50, 7, fpdf_text('Llegada / Salida:'), 0, 0, 'L');
$pdf->Cell(0, 7, $date_start . ' / ' . $date_end, 0, 1, 'L');
$pdf->Cell(50, 7, fpdf_text('Habitación / Plan:'), 0, 0, 'L');
$pdf->Cell(0, 7, fpdf_text($room_type . ' / ' . $meal_plan), 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetFillColor(215, 38, 61); 
$pdf->SetTextColor(255, 255, 255); 
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(90, 10, fpdf_text('TOTAL PAGADO:'), 0, 0, 'L', true);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, '$' . number_format($total_final, 2) . ' MXN', 0, 1, 'R', true);
$pdf->Ln(10);

$pdf->SetTextColor(0, 0, 0); 
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, fpdf_text('INFORMACIÓN DE PAGO'), 0, 1, 'L');
$pdf->SetLineWidth(0.5);
$pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(50, 7, fpdf_text('Titular de Tarjeta:'), 0, 0, 'L');
$pdf->Cell(0, 7, fpdf_text($titular), 0, 1, 'L');
$pdf->Cell(50, 7, fpdf_text('Método de Pago:'), 0, 0, 'L');
$pdf->Cell(0, 7, 'Tarjeta terminada en ' . $card_last_four, 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetY(-30);
$pdf->SetFont('Arial', 'I', 8);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, fpdf_text('Este es un comprobante de pago simulado. No tiene validez legal.'), 0, 1, 'C');
$pdf->Cell(0, 5, fpdf_text('¡Gracias por reservar con ViajeGO!'), 0, 1, 'C');


// --- GUARDAR EL ARCHIVO EN EL SERVIDOR ---
$pdf_filename_base = 'Comprobante_' . $reservation_id . '.pdf';
$pdf_dir = __DIR__ . '/temp_vouchers/';
$pdf_filepath = $pdf_dir . $pdf_filename_base;

if (!file_exists($pdf_dir)) {
    mkdir($pdf_dir, 0777, true); // Crear directorio si no existe
}

// Guardar el PDF como archivo en el servidor (salida 'F' de File)
$pdf->Output('F', $pdf_filepath); 

// Limpiar el buffer de salida
ob_end_clean();


// --- PASO CLAVE: INSERTAR LA RESERVA EN LA BASE DE DATOS ---
try {
    $pdo = connectDB();
    if ($pdo) {
        $sql = "INSERT INTO reservas (user_id, reservation_code, hotel_name, agency, date_start, date_end, room_type, meal_plan, total_price, status, pdf_filename) 
                VALUES (:user_id, :code, :hname, :agency, :dstart, :dend, :rtype, :mplan, :price, :status, :pdffile)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $user_id,
            ':code' => $reservation_id,
            ':hname' => $hotel_name,
            ':agency' => $agency,
            ':dstart' => $date_start,
            ':dend' => $date_end,
            ':rtype' => $room_type,
            ':mplan' => $meal_plan,
            ':price' => $total_final,
            ':status' => $status,
            ':pdffile' => $pdf_filename_base
        ]);
        
        // Guardamos el ID de la nueva reserva en sesión para resaltarlo en el dashboard
        $_SESSION['new_booking_id'] = $pdo->lastInsertId();
    }
} catch (PDOException $e) {
    // Manejo de error (Se debe eliminar en producción)
    die("Error al guardar la reserva: " . $e->getMessage());
}


// --- PRIORIDAD: REDIRECCIÓN INMEDIATA A MIS VIAJES ---
header('Location: /dashboard.php');
exit();
?>