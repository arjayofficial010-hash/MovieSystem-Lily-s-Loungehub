<?php
// seat_selection.php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
include "db.php";

$movie_id = isset($_GET['movie_id']) ? (int)$_GET['movie_id'] : 0;
if ($movie_id <= 0) {
    echo "Invalid movie."; exit;
}

// fetch movie
$stmt = $conn->prepare("SELECT * FROM movies WHERE id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$movie) { echo "Movie not found."; exit; }

// fetch seats
$sq = $conn->prepare("SELECT seat_number, is_booked FROM seats WHERE movie_id = ? ORDER BY seat_number ASC");
$sq->bind_param("i", $movie_id);
$sq->execute();
$seats_res = $sq->get_result();
$seats = [];
while ($r = $seats_res->fetch_assoc()) $seats[$r['seat_number']] = $r['is_booked'];
$sq->close();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Select Seats - <?=htmlspecialchars($movie['title'])?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* quick per-page seat styles */
    .seat-map { display:flex; flex-direction:column; gap:6px; margin: 10px 0; align-items:center; }
    .seat-row { display:flex; gap:8px; }
    .seat { width:44px; height:38px; border-radius:6px; display:flex; align-items:center; justify-content:center; cursor:pointer; user-select:none; }
    .seat.available { background:#333; color:white; }
    .seat.booked { background:#555; color:#bbb; cursor:not-allowed; opacity:0.6; }
    .seat.selected { background: orange; color:black; border:2px solid #fff; }
    .legend { display:flex; gap:12px; justify-content:center; margin-top:8px; }
  </style>
</head>
<body>
<header class="main-header">
  <h1><?=htmlspecialchars($movie['title'])?></h1>
  <nav>
    <a href="now_showing.php">Back</a>
    <a href="home.php">Home</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <section class="card">
    <img src="uploads/<?=htmlspecialchars($movie['poster'])?>" style="max-width:150px">
    <h3><?=htmlspecialchars($movie['title'])?></h3>
    <p><?=nl2br(htmlspecialchars($movie['description']))?></p>
    <p>Price per seat: ₱<?=number_format($movie['price'],2)?></p>

    <h4>Select your seat(s)</h4>
    <form id="seatForm" method="post" action="confirm_booking.php">
      <input type="hidden" name="movie_id" value="<?=$movie_id?>">
      <div class="seat-map" id="seatMap">
        <?php
        $rows = ['A','B','C','D','E','F'];
        $cols = range(1,8);
        foreach ($rows as $r) {
            echo "<div class='seat-row'>";
            foreach ($cols as $c) {
                $sn = $r.$c;
                $is_booked = isset($seats[$sn]) && $seats[$sn];
                $cls = $is_booked ? 'seat booked' : 'seat available';
                echo "<div data-seat='$sn' class='$cls'>$sn</div>";
            }
            echo "</div>";
        }
        ?>
      </div>

      <div class="legend">
        <div style="display:flex;gap:6px;align-items:center"><div style="width:22px;height:18px;background:#333;border-radius:4px"></div> Available</div>
        <div style="display:flex;gap:6px;align-items:center"><div style="width:22px;height:18px;background:orange;border-radius:4px"></div> Selected</div>
        <div style="display:flex;gap:6px;align-items:center"><div style="width:22px;height:18px;background:#555;border-radius:4px"></div> Booked</div>
      </div>

      <input type="hidden" name="selected_seats" id="selectedSeats">
      <p><button type="submit">Confirm Booking</button></p>
    </form>
  </section>
</main>

<script>
  // client-side selection
  const seatMap = document.getElementById('seatMap');
  const selectedInput = document.getElementById('selectedSeats');
  let selected = [];

  seatMap.addEventListener('click', (e) => {
    const el = e.target.closest('.seat');
    if (!el || el.classList.contains('booked')) return;
    const seat = el.getAttribute('data-seat');
    if (el.classList.contains('selected')) {
      el.classList.remove('selected');
      selected = selected.filter(s => s !== seat);
    } else {
      el.classList.add('selected');
      selected.push(seat);
    }
    selectedInput.value = selected.join(',');
  });

  // ensure user chooses at least 1 seat
  document.getElementById('seatForm').addEventListener('submit', function(ev) {
    if (!selected.length) {
      ev.preventDefault();
      alert('Please choose at least one seat.');
    }
  });
</script>
</body>
</html>
