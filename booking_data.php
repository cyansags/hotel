<?php
require_once 'config/database.php';
header('Content-Type: application/json');

try {
    // We only fetch what we absolutely need to keep the data light
    $stmt = $pdo->query("
        SELECT 
            b.id, 
            g.name as guest_name,
            r.room_number,
            b.check_in as start,
            b.check_out as end,
            b.status
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN guests g ON b.guest_id = g.id
        WHERE b.status NOT IN ('Cancelled', 'Checked-out')
    ");

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $events = [];
    foreach ($bookings as $row) {
        $status = strtolower($row['status']);
        
        // Use more "Premium" muted colors so it's easier on the eyes
        $color = ($status === 'checked-in' || $status === 'checked in') ? '#198754' : '#444';

        $events[] = [
            'id'    => $row['id'],
            // Shorten the title: Just Room + Last Name to save space
            'title' => 'R' . $row['room_number'] . ': ' . explode(' ', $row['guest_name'])[0],
            'start' => $row['start'],
            'end'   => $row['end'],
            'backgroundColor' => $color,
            'borderColor' => 'transparent',
            'display' => 'block', // This keeps them as neat bars
        ];
    }
    
    echo json_encode($events);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}