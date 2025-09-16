<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
include "db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: now_showing.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$movie_id = isset($_POST['movie_id']) ? (int)$_POST['movie_id'] : 0;
$selected = isset($_POST['selected_seats']) ? trim($_POST['selected_seats']) : '';

if ($movie_id <= 0 || $selected === '') {
    echo "No seats selected. <a href='now_showing.php'>Back</a>";
    exit;
}
$seats = array_filter(array_map('trim', explode(',', $selected)));

if (count($seats) === 0) {
    echo "No seats selected. <a href='now_showing.php'>Back</a>";
    exit;
}

// begin transaction
$conn->begin_transaction();

try {
    // prepare statements
    $checkStmt = $conn->prepare("SELECT is_booked FROM seats WHERE movie_id = ? AND seat_number = ? FOR UPDATE");
    $updateStmt = $conn->prepare("UPDATE seats SET is_booked = 1, booked_by = ? WHERE movie_id = ? AND seat_number = ?");
    $resStmt = $conn->prepare("INSERT INTO reservations (user_id, movie_id, seat_number) VALUES (?, ?, ?)");

    foreach ($seats as $s) {
        $checkStmt->bind_param("is", $movie_id, $s);
        $checkStmt->execute();
        $r = $checkStmt->get_result()->fetch_assoc();
        if (!$r) throw new Exception("Seat $s not found.");
        if ((int)$r['is_booked'] === 1) throw new Exception("Seat $s is already booked.");

        $updateStmt->bind_param("iis", $user_id, $movie_id, $s);
        $updateStmt->execute();

        $resStmt->bind_param("iis", $user_id, $movie_id, $s);
        $resStmt->execute();
    }

    // fetch movie details
    $movieStmt = $conn->prepare("SELECT title, schedule_datetime, price FROM movies WHERE id = ?");
    $movieStmt->bind_param("i", $movie_id);
    $movieStmt->execute();
    $movie = $movieStmt->get_result()->fetch_assoc();

    $title = $movie['title'];
    $schedule = date("F j, Y g:i A", strtotime($movie['schedule_datetime']));
    $price = number_format($movie['price'], 2);
    $seatList = implode(', ', $seats);

    // insert notification for user
    $notifStmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at, is_read) VALUES (?, ?, NOW(), 0)");
    $message = "🎬 Movie: <b>{$title}</b><br>🗓️ Schedule: <b>{$schedule}</b><br>💰 Price: ₱{$price}<br>Seats: {$seatList}";
    $notifStmt->bind_param("is", $user_id, $message);
    $notifStmt->execute();

    $conn->commit();

    echo "<!doctype html><html><head><meta charset='utf-8'><title>Booking Confirmed</title>
          <link rel='stylesheet' href='style.css'></head><body>
          <div class='container'><div class='card'><h2>Booking confirmed</h2>
          <p>Your seats: ".htmlspecialchars($seatList)."</p>
          <p><a class='btn' href='reservations.php'>Go to My Reservations</a> 
          <a class='btn' href='now_showing.php'>Back to Movies</a></p>
          </div></div></body></html>";

} catch (Exception $e) {
    $conn->rollback();
    echo "<p style='color:red'>Booking failed: ".htmlspecialchars($e->getMessage())."</p>";
    echo "<p><a href='seat_selection.php?movie_id=".$movie_id."'>Back to seat selection</a></p>";
} finally {
    if (isset($checkStmt)) $checkStmt->close();
    if (isset($updateStmt)) $updateStmt->close();
    if (isset($resStmt)) $resStmt->close();
    if (isset($movieStmt)) $movieStmt->close();
    if (isset($notifStmt)) $notifStmt->close();
}
