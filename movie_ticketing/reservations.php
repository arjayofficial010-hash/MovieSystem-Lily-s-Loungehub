<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
include "db.php";

$user_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("
  SELECT r.id, m.title, r.seat_number, r.reserved_at
  FROM reservations r
  JOIN movies m ON r.movie_id = m.id
  WHERE r.user_id = ?
  ORDER BY r.reserved_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>My Reservations</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
  <h1>My Reservations</h1>
  <nav>
    <a href="home.php">Home</a>
    <a href="now_showing.php">Now Showing</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <section class="card">
    <h2>Your Reservations</h2>
    <table class="table">
      <thead><tr><th>#</th><th>Movie</th><th>Seat</th><th>Reserved At</th></tr></thead>
      <tbody>
      <?php
      $i = 1;
      while ($r = $res->fetch_assoc()) {
          echo "<tr>
                  <td>{$i}</td>
                  <td>".htmlspecialchars($r['title'])."</td>
                  <td>".htmlspecialchars($r['seat_number'])."</td>
                  <td>".htmlspecialchars($r['reserved_at'])."</td>
                </tr>";
          $i++;
      }
      if ($i === 1) echo "<tr><td colspan='4'>No reservations found.</td></tr>";
      ?>
      </tbody>
    </table>
  </section>
</main>
</body>
</html>
