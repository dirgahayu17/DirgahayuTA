<?php
session_start();
include 'koneksi_dirga.php';

if (!isset($_SESSION['user_id']))
    header("Location: login_dirga.php");
$user_id = $_SESSION['user_id'];

$stmt = $koneksi->prepare("SELECT * FROM tbl_users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $koneksi->prepare("SELECT * FROM tbl_user_targets WHERE user_id=? ORDER BY updated_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$targets = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $koneksi->prepare("
    SELECT SUM(f.kalori * cm.jumlah_porsi) AS total_kalori
    FROM tbl_catatan_makan cm
    JOIN tbl_foods f ON cm.id_makanan=f.id_makanan
    WHERE cm.user_id=? AND cm.tanggal=CURDATE()
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$meals_today = $stmt->get_result()->fetch_assoc();
$total_kalori = $meals_today['total_kalori'] ?? 0;
$stmt->close();

$sisa_kalori = $targets['target_kalori'] - $total_kalori;

$stmt = $koneksi->prepare("SELECT * FROM tbl_foods WHERE kalori <= ? ORDER BY kalori DESC LIMIT 5");
$stmt->bind_param("i", $sisa_kalori);
$stmt->execute();
$foods_recommend = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$result = $koneksi->query("SELECT * FROM tbl_foods");
$foods_all = $result->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare("
    SELECT f.nama_makanan, cm.jumlah_porsi, cm.waktu_makan
    FROM tbl_catatan_makan cm
    JOIN tbl_foods f ON cm.id_makanan=f.id_makanan
    WHERE cm.user_id=? AND cm.tanggal=CURDATE()
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Catatan Makan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:#f4f6f9;">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand">🍏 Diet Planner</a>
            <div>
                <a href="dashboard_dirga.php" class="btn btn-light btn-sm">Dashboard</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <h4>Catatan Makan - <?php echo htmlspecialchars($user['name']); ?></h4>
        <div class="alert alert-success">
            Sisa Kalori Hari Ini : <b><?php echo $sisa_kalori; ?> kcal</b>
        </div>
        <div class="card p-3 mb-4">
            <h5>Tambah Makanan</h5>
            <form id="mealForm">
                <div class="row">
                    <div class="col-md-4">
                        <select name="id_makanan" class="form-control" required>
                            <option value="">-- Pilih Makanan --</option>
                            <?php foreach ($foods_all as $food): ?>
                                <option value="<?php echo $food['id_makanan']; ?>">
                                    <?php echo $food['nama_makanan'] . " (" . $food['kalori'] . " kcal)"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <select name="waktu_makan" class="form-control">
                            <option value="Pagi">Pagi</option>
                            <option value="Siang">Siang</option>
                            <option value="Malam">Malam</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <input type="number" name="jumlah_porsi" class="form-control" placeholder="Porsi" required>
                    </div>

                    <div class="col-md-2">
                        <button class="btn btn-success w-100">Tambah</button>
                    </div>

                </div>
            </form>
        </div>
        <div class="card p-3 mb-4">
            <h5>Rekomendasi Makanan</h5>
            <div class="row">
                <?php foreach ($foods_recommend as $food): ?>
                    <div class="col-md-3 mb-3">
                        <div class="card p-2">
                            <h6><?php echo htmlspecialchars($food['nama_makanan']); ?></h6>
                            <p>Kalori : <?php echo $food['kalori']; ?></p>
                            <p>Protein : <?php echo $food['protein']; ?> g</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card p-3">
            <h5>Makanan Hari Ini</h5>
            <table class="table">
                <tr>
                    <th>Nama</th>
                    <th>Porsi</th>
                    <th>Waktu</th>
                </tr>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($h['nama_makanan']); ?></td>
                        <td><?php echo $h['jumlah_porsi']; ?></td>
                        <td><?php echo $h['waktu_makan']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <script>
        document.getElementById("mealForm").addEventListener("submit", function (e) {
            e.preventDefault();

            let data = Object.fromEntries(new FormData(this));

            fetch("/add_meal.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data)
            })
                .then(() => location.reload());
        });
    </script>
</body>
</html>