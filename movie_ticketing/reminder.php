<?php
// reminder.php
include "db.php";

// Find movies starting in 10 minutes
$sql = "
    SELECT r.id AS reservation_id, r.user_id, u.username, 
           m.title, m.schedule_datetime
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN movies m ON r.movie_id = m.id
    WHERE TIMESTAMPDIFF(MINUTE, NOW(), m.schedule_datetime) = 10
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    while ($row = $result->fetch_assoc()) {
        $msg = "⏰ Reminder: Your movie \"" . $row['title'] . "\" starts at " . date("h:i A", strtotime($row['schedule_datetime']));
        $stmt->bind_param("is", $row['user_id'], $msg);
        $stmt->execute();
        echo "Notification created for user: " . $row['username'] . "\n";
    }
    $stmt->close();
} else {
    echo "No reminders to send right now.\n";
}

$conn->close();
?>
