<?php
include 'config.php';
if(!isset($_GET['id'])) { echo json_encode(['error'=>'no id']); exit; }
$id = (int)$_GET['id'];
$res = $conn->query("SELECT * FROM Libros WHERE idLibro=$id");
if($res->num_rows==0){ echo json_encode(['error'=>'no existe']); exit; }
$row = $res->fetch_assoc();
echo json_encode($row);
