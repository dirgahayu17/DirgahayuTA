<?php
session_start();
include 'koneksi_dirga.php';
function calculate_bmr($gender, $weight, $height, $birth_date)
{
    $birth_timestamp = strtotime($birth_date);
    $age = date("Y") - date("Y", $birth_timestamp);
    if (strtoupper($gender) == "L") {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age + 5;
    } else {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age - 161;
    }
    return $bmr;
}
function calculate_tdee($bmr, $activity_level)
{
    switch (strtolower($activity_level)) {
        case 'rendah':
            $multiplier = 1.2;
            break;
        case 'sedang':
            $multiplier = 1.55;
            break;
        case 'tinggi':
            $multiplier = 1.725;
            break;
        default:
            $multiplier = 1.2;
    }
    return $bmr * $multiplier;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $gender = $_POST['gender'];
    $birth_date = $_POST['tanggal_lahir'];
    $height = intval($_POST['tinggi_cm']);
    $weight = floatval($_POST['berat_kg']);
    $activity = $_POST['tingkat_aktivitas'];
    $tujuan = $_POST['tujuan'];

    $stmt = $koneksi->prepare("SELECT id FROM tbl_users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        die("Email sudah terdaftar");
    }

    $bmr = calculate_bmr($gender, $weight, $height, $birth_date);
    $tdee = calculate_tdee($bmr, $activity);

    $target_kalori = $tdee;
    if ($tujuan == 'diet') {
        $target_kalori -= 500;
    } elseif ($tujuan == 'naik') {
        $target_kalori += 500;
    }

    $target_protein = round(($target_kalori * 0.3) / 4);
    $target_karbo = round(($target_kalori * 0.4) / 4);
    $target_lemak = round(($target_kalori * 0.3) / 9);

    $stmt = $koneksi->prepare("INSERT INTO tbl_users (name,email,password,gender,tanggal_lahir,tinggi_cm,berat_kg,tingkat_aktivitas,tujuan) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("sssssiiss", $name, $email, $password, $gender, $birth_date, $height, $weight, $activity, $tujuan);
    $stmt->execute();
    $user_id = $stmt->insert_id;

    $stmt = $koneksi->prepare("INSERT INTO tbl_user_targets (user_id,target_kalori,target_protein,target_lemak,target_karbo) VALUES (?,?,?,?,?)");
    $stmt->bind_param("iiiii", $user_id, $target_kalori, $target_protein, $target_lemak, $target_karbo);
    $stmt->execute();

    $_SESSION['user_id'] = $user_id;

    $stmt->close();
    $koneksi->close();

    header("Location: dashboard_dirga.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perencanaan Diet Dan Nutrisi</title>
</head>

<body>
    <div class="container">
        <div class="header">
            <div class="emoji">🥗</div>
            <h1>NutriPlan</h1>
            <p>Aplikasi Perencanaan Diet & Nutrisi</p>
        </div>
        <div class="tab-content active">
            <div class="form-section">
                <h2>Daftar Pengguna Baru</h2>
                <form method="POST" action="registrasi_dirga.php">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nama Lengkap:</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Email:</label>
                            <input type="email" name="email" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Password:</label>
                            <input type="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label>Jenis Kelamin:</label>
                            <select name="gender" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tanggal Lahir:</label>
                            <input type="date" name="tanggal_lahir" required>
                        </div>
                        <div class="form-group">
                            <label>Tinggi Badan (cm):</label>
                            <input type="number" name="tinggi_cm" required min="100" max="250">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Berat Badan (kg):</label>
                            <input type="number" name="berat_kg" required min="30" max="200" step="0.1">
                        </div>
                        <div class="form-group">
                            <label>Tingkat Aktivitas:</label>
                            <select name="tingkat_aktivitas" required>
                                <option value="rendah">Rendah (Jarang Olahraga)</option>
                                <option value="sedang">Sedang (3-5x/minggu)</option>
                                <option value="tinggi">Tinggi (Intensif)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Tujuan:</label>
                        <select name="tujuan" required>
                            <option value="diet">Menurunkan Berat Badan</option>
                            <option value="jaga">Menjaga Berat Badan</option>
                            <option value="naik">Menaikkan Berat Badan</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-full">Daftar Sekarang</button>
                </form>
            </div>
        </div>
</body>
</html>