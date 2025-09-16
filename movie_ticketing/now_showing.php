<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
include "db.php";
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Now Showing</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
        <h1>Now Showing</h1>
    </div>
    <nav>
        <a href="home.php">Home</a>
        <a href="reservations.php">My Reservations</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
  <section class="movies-grid">
    <?php
    $res = $conn->query("SELECT * FROM movies ORDER BY created_at DESC");
    while ($m = $res->fetch_assoc()) {
        // Format schedule_datetime nicely
        $schedule = !empty($m['schedule_datetime']) 
                    ? date("F j, Y g:i A", strtotime($m['schedule_datetime'])) 
                    : "Not scheduled";

        echo "<div class='movie-card'>
                <img src='uploads/".htmlspecialchars($m['poster'])."' alt='poster'>
                <h4>".htmlspecialchars($m['title'])."</h4>
                <p>".nl2br(htmlspecialchars($m['description']))."</p>
                <p><strong>Schedule:</strong> ".$schedule."</p>
                <p>Price: ₱".number_format($m['price'],2)."</p>
                <a class='btn' href='seat_selection.php?movie_id=".$m['id']."'>Select Seats</a>
              </div>";
    }
    ?>
  </section>
</main>
</body>
</html>
