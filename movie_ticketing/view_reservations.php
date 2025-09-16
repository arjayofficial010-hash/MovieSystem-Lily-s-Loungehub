<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] !== 1) {
    header("Location: index.php");
    exit;
}
include "db.php";
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>View Reservations</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
  <h1>Reservations</h1>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="add_movie.php">Add Movie</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <section class="card">
    <h2>All Reservations</h2>
    <table class="table">
      <thead>
        <tr><th>#</th><th>User</th><th>Movie</th><th>Seat</th><th>Reserved At</th></tr>
      </thead>
      <tbody>
<?php
$stmt = $conn->prepare("
  SELECT r.id, u.username, m.title, r.seat_number, r.reserved_at
  FROM reservations r
  JOIN users u ON r.user_id = u.id
  JOIN movies m ON r.movie_id = m.id
  ORDER BY r.reserved_at DESC
");
$stmt->execute();
$res = $stmt->get_result();
$idx = 1;
while ($row = $res->fetch_assoc()) {
    echo "<tr>
            <td>{$idx}</td>
            <td>".htmlspecialchars($row['username'])."</td>
            <td>".htmlspecialchars($row['title'])."</td>
            <td>".htmlspecialchars($row['seat_number'])."</td>
            <td>".htmlspecialchars($row['reserved_at'])."</td>
          </tr>";
    $idx++;
}
$stmt->close();
?>
      </tbody>
    </table>
  </section>
</main>
</body>
</html>
