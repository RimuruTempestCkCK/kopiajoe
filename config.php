<?php
// config.php
function getConnection(){
    $host = 'localhost';
    $user = 'root';
    $pass = ''; // sesuaikan dengan password MySQL kamu
    $db   = 'kopiajoe';

    $conn = new mysqli($host,$user,$pass,$db);

    if($conn->connect_error){
        die("Koneksi gagal: " . $conn->connect_error);
    }

    return $conn;
}
