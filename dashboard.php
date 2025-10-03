<?php
include 'config.php';
if(!isset($_SESSION['idUsuario'])){
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="p-6">
    <h1 class="text-3xl font-bold">Bienvenido, <?php echo $_SESSION['nombre']; ?> 👋</h1>
    <p class="mt-2">Rol: <span class="font-semibold"><?php echo $_SESSION['rol']; ?></span></p>
    <div class="mt-6 space-x-4">
        <a href="logout.php" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Cerrar Sesión</a>
    </div>
</div>
</body>
</html>
