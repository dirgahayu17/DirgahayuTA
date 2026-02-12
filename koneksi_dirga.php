<?php
$koneksi = mysqli_connect("localhost", "root", "", "db_diet_dirga");

if (mysqli_connect_errno()) {
    echo "Koneksi database gagal : " . mysqli_connect_error();
}
?>