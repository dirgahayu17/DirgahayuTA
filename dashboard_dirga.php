<?php
session_start();
include 'koneksi_dirga.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login_dirga.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ambil data user
$stmt = $koneksi->prepare("SELECT * FROM tbl_users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ambil target nutrisi
$stmt = $koneksi->prepare("SELECT * FROM tbl_user_targets WHERE user_id=? ORDER BY updated_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$targets = $stmt->get_result()->fetch_assoc();
$stmt->close();

// total konsumsi hari ini
$stmt = $koneksi->prepare("
    SELECT 
        SUM(f.kalori * cm.jumlah_porsi) AS kalori,
        SUM(f.protein * cm.jumlah_porsi) AS protein,
        SUM(f.karbo * cm.jumlah_porsi) AS karbo,
        SUM(f.lemak * cm.jumlah_porsi) AS lemak
    FROM tbl_catatan_makan cm
    JOIN tbl_foods f ON cm.id_makanan=f.id_makanan
    WHERE cm.user_id=? AND cm.tanggal=CURDATE()
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$progress = $stmt->get_result()->fetch_assoc();
$stmt->close();

// hitung persen progress
$progress_percent = [
    'kalori' => $targets['target_kalori'] ? round(($progress['kalori'] ?? 0) / $targets['target_kalori'] * 100) : 0,
    'protein' => $targets['target_protein'] ? round(($progress['protein'] ?? 0) / $targets['target_protein'] * 100) : 0,
    'karbo' => $targets['target_karbo'] ? round(($progress['karbo'] ?? 0) / $targets['target_karbo'] * 100) : 0,
    'lemak' => $targets['target_lemak'] ? round(($progress['lemak'] ?? 0) / $targets['target_lemak'] * 100) : 0,
];

// hitung BMI
$tinggi_m = $user['tinggi_cm'] / 100;
$bmi = $user['berat_kg'] / ($tinggi_m * $tinggi_m);
if ($bmi < 18.5)
    $bmi_status = 'Underweight';
elseif ($bmi < 25)
    $bmi_status = 'Normal';
else
    $bmi_status = 'Overweight';

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Diet Planner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
        }

        .navbar {
            background: #2c3e50;
        }

        .navbar a {
            color: white !important;
            font-weight: 500;
        }

        .card-custom {
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .progress {
            height: 22px;
        }

        .btn-edit {
            float: right;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand text-white fw-bold">🍏 Diet Planner</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard_dirga.php">Dashboard</a>
                <a class="nav-link" href="foods_dirga.php">Catatan Makan</a>
                <a class="nav-link" href="exercises.php">Olahraga</a>
                <a class="nav-link" href="water.php">Air</a>
                <a class="nav-link text-danger" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">

        <!-- USER INFO -->
        <div class="card card-custom p-4 mb-4">
            <button class="btn btn-warning btn-sm btn-edit" data-bs-toggle="modal" data-bs-target="#editProfileModal">✏
                Edit Profil</button>
            <h4>Halo, <?php echo htmlspecialchars($user['name']); ?> 👋</h4>
            <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
            <p>Berat Badan: <b><?php echo $user['berat_kg']; ?> kg</b></p>
            <p>Tujuan: <b><?php echo ucfirst($user['tujuan']); ?></b></p>
            <p>Tingkat Aktivitas: <b><?php echo ucfirst($user['tingkat_aktivitas']); ?></b></p>
        </div>

        <!-- BMI -->
        <div class="card card-custom p-4 mb-4">
            <h5>BMI Anda</h5>
            <h2><?php echo round($bmi, 1); ?></h2>
            <span class="badge 
<?php
if ($bmi_status == 'Normal')
    echo 'bg-success';
elseif ($bmi_status == 'Underweight')
    echo 'bg-warning';
else
    echo 'bg-danger';
?>">
                <?php echo $bmi_status; ?>
            </span>
        </div>

        <!-- TARGET NUTRISI -->
        <div class="card card-custom p-4 mb-4">
            <h5>Target Nutrisi Harian</h5>
            <div class="row text-center mt-3">
                <div class="col-md-3">
                    <div class="bg-success text-white p-3 rounded">
                        <h6>Kalori</h6>
                        <h4><?php echo $targets['target_kalori']; ?> kcal</h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="bg-primary text-white p-3 rounded">
                        <h6>Protein</h6>
                        <h4><?php echo $targets['target_protein']; ?> g</h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="bg-warning text-white p-3 rounded">
                        <h6>Karbo</h6>
                        <h4><?php echo $targets['target_karbo']; ?> g</h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="bg-info text-white p-3 rounded">
                        <h6>Lemak</h6>
                        <h4><?php echo $targets['target_lemak']; ?> g</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- PROGRESS -->
        <div class="card card-custom p-4">
            <h5>Progress Konsumsi Hari Ini</h5>

            <p>Kalori</p>
            <div class="progress mb-3">
                <div class="progress-bar bg-success" style="width:<?php echo $progress_percent['kalori']; ?>%">
                    <?php echo $progress_percent['kalori']; ?>%</div>
            </div>

            <p>Protein</p>
            <div class="progress mb-3">
                <div class="progress-bar bg-primary" style="width:<?php echo $progress_percent['protein']; ?>%">
                    <?php echo $progress_percent['protein']; ?>%</div>
            </div>

            <p>Karbohidrat</p>
            <div class="progress mb-3">
                <div class="progress-bar bg-warning" style="width:<?php echo $progress_percent['karbo']; ?>%">
                    <?php echo $progress_percent['karbo']; ?>%</div>
            </div>

            <p>Lemak</p>
            <div class="progress">
                <div class="progress-bar bg-info" style="width:<?php echo $progress_percent['lemak']; ?>%">
                    <?php echo $progress_percent['lemak']; ?>%</div>
            </div>
        </div>

    </div>

    <!-- MODAL EDIT PROFILE -->
    <div class="modal fade" id="editProfileModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="update_profile.php">
                    <div class="modal-header">
                        <h5>Edit Profil</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label>Berat Badan (kg)</label>
                        <input type="number" name="berat_kg" class="form-control mb-3"
                            value="<?php echo $user['berat_kg']; ?>" required>
                        <label>Tujuan Diet</label>
                        <select name="tujuan" class="form-control mb-3">
                            <option value="cutting" <?php if ($user['tujuan'] == 'cutting')
                                echo 'selected'; ?>>Menurunkan
                                Berat</option>
                            <option value="bulking" <?php if ($user['tujuan'] == 'bulking')
                                echo 'selected'; ?>>Menambah
                                Berat</option>
                            <option value="maintain" <?php if ($user['tujuan'] == 'maintain')
                                echo 'selected'; ?>>Menjaga
                                Berat</option>
                        </select>
                        <label>Tingkat Aktivitas</label>
                        <select name="tingkat_aktivitas" class="form-control">
                            <option value="rendah" <?php if ($user['tingkat_aktivitas'] == 'rendah')
                                echo 'selected'; ?>>
                                Rendah</option>
                            <option value="sedang" <?php if ($user['tingkat_aktivitas'] == 'sedang')
                                echo 'selected'; ?>>
                                Sedang</option>
                            <option value="tinggi" <?php if ($user['tingkat_aktivitas'] == 'tinggi')
                                echo 'selected'; ?>>
                                Tinggi</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-success">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>