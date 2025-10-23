<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

// sadece kullanıcılar bilet yazdırabilir
requireRole(['user']);

$ticket_id = $_GET['id'] ?? '';
$pdo = getDB();

// bilet detaylarını aldım
$sql = "SELECT t.*, trip.departure_city, trip.destination_city, trip.departure_time, trip.arrival_time, trip.price, bc.name as company_name,
           u.full_name, u.email
    FROM Tickets t 
    JOIN Trips trip ON t.trip_id = trip.id 
    JOIN Bus_Company bc ON trip.company_id = bc.id 
    JOIN User u ON t.user_id = u.id
    WHERE t.id = '$ticket_id' AND t.user_id = '{$_SESSION['user_id']}'";

$stmt = $pdo->query($sql);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

// koltuk numaralarını ayrı aldım
if ($ticket) {
    $seat_stmt = $pdo->query("SELECT seat_number FROM Booked_Seats WHERE ticket_id = '$ticket_id'");
    $seat_numbers = array_column($seat_stmt->fetchAll(PDO::FETCH_ASSOC), 'seat_number');
    $ticket['seat_numbers'] = implode(', ', $seat_numbers);
}

if (!$ticket) {
    header('Location: my_tickets.php');
    exit();
}

// tcpdf kütüphanesini dahil ettim
require_once('includes/tcpdf/tcpdf.php');

// pdf dokümanı oluşturdum
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// font ayarladım
$pdf->SetFont('freeserif', '', 12, '', false, 'UTF-8');

// doküman başlığını falan ayarladım
$pdf->SetCreator('şubilet');
$pdf->SetAuthor('şubilet');
$pdf->SetTitle('Bilet - ' . $ticket_id);
$pdf->SetSubject('Otobüs Bileti');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);

$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$pdf->AddPage();

$pdf->SetFont('freeserif', 'B', 16, '', false, 'UTF-8');

$pdf->Cell(0, 15, 'OTOBÜS BİLETİ', 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('freeserif', '', 12, '', false, 'UTF-8');

// bilet detayları
$pdf->Cell(40, 8, 'Bilet No:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket_id, 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Yolcu Adı:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket['full_name'], 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Firma:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket['company_name'], 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Güzergah:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket['departure_city'] . ' → ' . $ticket['destination_city'], 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Kalkış:', 0, 0, 'L');
$pdf->Cell(0, 8, date('d.m.Y H:i', strtotime($ticket['departure_time'])), 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Varış:', 0, 0, 'L');
$pdf->Cell(0, 8, date('d.m.Y H:i', strtotime($ticket['arrival_time'])), 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Koltuk:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket['seat_numbers'], 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Fiyat:', 0, 0, 'L');
$pdf->Cell(0, 8, $ticket['total_price'] . ' TL', 0, 1, 'L');
$pdf->Ln(3);

$pdf->Cell(40, 8, 'Satın Alma:', 0, 0, 'L');
$pdf->Cell(0, 8, date('d.m.Y H:i', strtotime($ticket['created_at'])), 0, 1, 'L');
$pdf->Ln(10);

$pdf->SetFont('freeserif', 'B', 10, '', false, 'UTF-8');
$pdf->Cell(0, 8, 'ÖNEMLİ NOTLAR:', 0, 1, 'L');
$pdf->SetFont('freeserif', '', 9, '', false, 'UTF-8');
$pdf->Cell(0, 6, '• Bu bilet geçerlidir ve kimlik ile birlikte gösterilmelidir.', 0, 1, 'L');
$pdf->Cell(0, 6, '• Kalkış saatinden 30 dakika önce terminalde bulunmanız önerilir.', 0, 1, 'L');
$pdf->Cell(0, 6, '• Kalkış saatinden 1 saat öncesine kadar iptal edilebilir.', 0, 1, 'L');
$pdf->Cell(0, 6, '• İptal durumunda ücret hesabınıza iade edilir.', 0, 1, 'L');

$pdf->Ln(10);
$pdf->SetFont('freeserif', 'B', 10, '', false, 'UTF-8');
$pdf->Cell(0, 8, 'Bilet Kodu:', 0, 1, 'C');
$pdf->SetFont('freeserif', '', 8, '', false, 'UTF-8');
$pdf->Cell(0, 6, $ticket_id, 0, 1, 'C');

$pdf->Output('bilet_' . $ticket_id . '.pdf', 'D');
?>