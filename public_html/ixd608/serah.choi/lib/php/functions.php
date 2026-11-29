<?php

function print_p($v) {
    echo "<pre>", print_r($v), "</pre>";
}

function file_get_json($filename) {
    $file = file_get_contents($filename);
    return json_decode($file);
}

include "auth.php";

function makeConn() {
    global $host, $user, $pass, $database;
    $conn = new mysqli($host, $user, $pass, $database);
    if($conn->connect_error) die($conn->connect_error);
    $conn->set_charset('utf8');
    return $conn;
}

function makePDOConn() {
    global $host, $user, $pass, $database;
    $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);
    return $pdo;
}

function makeQuery($conn, $qry) {
    $result = $conn->query($qry);
    if($conn->errno) die($conn->error);
    $a = [];
    while($row = $result->fetch_object()) {
        $a[] = $row;
    }
    return $a;
}

?>