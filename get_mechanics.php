<?php
include 'db.php';

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$stmt = $conn->prepare("SELECT m.id, m.name, 
    COALESCE((SELECT capacity FROM mechanic_capacity mc WHERE mc.mechanic_id = m.id AND mc.capacity_date = ?), m.max_appointments) as max_appointments,
    (SELECT COUNT(*) FROM appointments a WHERE a.mechanic_id = m.id AND a.appointment_date = ?) as count
    FROM mechanics m");
$stmt->bind_param("ss", $date, $date);
$stmt->execute();
$result = $stmt->get_result();

$mechanics = [];
while ($row = $result->fetch_assoc()) {
    $mechanics[] = $row;
}

header('Content-Type: application/json');
echo json_encode($mechanics);
?>
