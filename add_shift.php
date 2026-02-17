<?php
require_once "db.php";

$doctor_id = $_POST['doctor_id'];
$shift_start = $_POST['shift_start']; // e.g. "09:00:00"
$shift_end   = $_POST['shift_end'];   // e.g. "23:00:00"

// Begin transaction
$pdo->beginTransaction();

try {
    // Insert into doctor_shift
    $stmt = $pdo->prepare("INSERT INTO doctor_shift (doctor_id, shift_start, shift_end, is_active, created_at)
                           VALUES (?, ?, ?, 1, NOW())");
    $stmt->execute([$doctor_id, $shift_start, $shift_end]);

    // Slot creation loop
    $slot_duration = 30; // minutes
    $current = new DateTime($shift_start);
    $end     = new DateTime($shift_end);

    while ($current < $end) {
        $slot_start = $current->format('H:i:s');
        $slot_end = $current->add(new DateInterval('PT' . $slot_duration . 'M'))->format('H:i:s');

        $slotStmt = $pdo->prepare("INSERT INTO schedule_slot (doctor_id, start_dt, end_dt, status, created_at)
                                   VALUES (?, ?, ?, 'available', NOW())");
        $slotStmt->execute([$doctor_id, $slot_start, $slot_end]);
    }

    $pdo->commit();
    echo "Shift and slots successfully added!";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
?>
