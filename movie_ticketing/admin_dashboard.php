<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] !== 1) {
    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
  <h1>Lily's Loungehub Admin</h1>
  <nav>
    <a href="add_movie.php">Add Movie</a>
    <a href="view_reservations.php">View Reservations</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <section class="card">
    <h2>Quick actions</h2>
    <p>Use Add Movie to upload posters, title, description and price. Each movie will get its own seat map.</p>
    <a class="btn" href="add_movie.php">Add Movie</a>
    <a class="btn" href="view_reservations.php">View Reservations</a>
  </section>
</main>
</body>
</html>
