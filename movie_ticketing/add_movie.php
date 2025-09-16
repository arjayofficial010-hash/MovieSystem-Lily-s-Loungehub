<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] !== 1) {
    header("Location: index.php");
    exit;
}
include "db.php";

// Auto-delete expired movies
$conn->query("
    DELETE seats FROM seats 
    INNER JOIN movies ON seats.movie_id = movies.id
    WHERE movies.schedule_datetime < NOW()
");
$conn->query("DELETE FROM movies WHERE schedule_datetime < NOW()");

$err = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $schedule = $_POST['schedule']; // YYYY-MM-DDTHH:MM

    // handle poster upload
    if (!isset($_FILES['poster']) || $_FILES['poster']['error'] !== UPLOAD_ERR_OK) {
        $err = "Please upload a poster image.";
    } else {
        $f = $_FILES['poster'];
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($f['type'],$allowed)) {
            $err = "Poster must be JPG/PNG/WEBP.";
        } else {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $fname = uniqid('poster_') . "." . $ext;
            $target = __DIR__ . "/uploads/" . $fname;
            if (!move_uploaded_file($f['tmp_name'], $target)) {
                $err = "Failed to move uploaded file.";
            }
        }
    }

    if ($err === "") {
        // insert movie with schedule
        $stmt = $conn->prepare("INSERT INTO movies (title, description, price, poster, schedule_datetime) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdss", $title, $description, $price, $fname, $schedule);
        if ($stmt->execute()) {
            $movie_id = $stmt->insert_id;

            // generate seats for this movie (rows A-F, cols 1-8)
            $rows = ['A','B','C','D','E','F'];
            $cols = range(1,8);

            $ins = $conn->prepare("INSERT INTO seats (movie_id, seat_number) VALUES (?, ?)");
            foreach ($rows as $r) {
                foreach ($cols as $c) {
                    $seat = $r . $c;
                    $ins->bind_param("is", $movie_id, $seat);
                    $ins->execute();
                }
            }
            $ins->close();

            $success = "Movie added and seats generated.";
        } else {
            $err = "Failed to add movie.";
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Add Movie</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
        <h1>Add Movie</h1>
    </div>
  <nav>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="view_reservations.php">View Reservations</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <section class="card">
    <h2>Add Movie</h2>
    <?php if ($err) echo "<p class='error'>$err</p>"; ?>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <form method="post" enctype="multipart/form-data">
      <label>Title</label>
      <input name="title" required>
      <label>Price</label>
      <input name="price" type="number" step="0.01" required>
      <label>Description</label>
      <textarea name="description"></textarea>
      <label>Poster (jpg/png/webp)</label>
      <input type="file" name="poster" accept="image/*" required>
      <label>Schedule Date & Time</label>
      <input type="datetime-local" name="schedule" required>
      <button type="submit">Add Movie</button>
    </form>
  </section>

  <section class="card">
    <h3>Existing Movies</h3>
    <div class="movies-grid">
    <?php
      $res = $conn->query("SELECT * FROM movies ORDER BY schedule_datetime ASC");
      while ($m = $res->fetch_assoc()) {
        echo "<div class='movie-card'>
                <img src='uploads/".htmlspecialchars($m['poster'])."' alt='poster'>
                <h4>".htmlspecialchars($m['title'])."</h4>
                <p>Price: ₱".number_format($m['price'],2)."</p>
                <p>Schedule: ".htmlspecialchars($m['schedule_datetime'])."</p>
              </div>";
      }
    ?>
    </div>
  </section>
</main>
</body>
</html>
