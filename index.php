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
<meta charset="utf-8">
<title>Panel principal</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?></h1>
        <a href="logout.php" class="bg-red-500 text-white px-3 py-2 rounded">Cerrar sesión</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="libros.php" class="bg-white p-6 rounded shadow hover:bg-gray-50 text-center">
            📚 <div class="mt-2 font-bold">Gestión de libros</div>
        </a>
        <a href="prestamos.php" class="bg-white p-6 rounded shadow hover:bg-gray-50 text-center">
            📖 <div class="mt-2 font-bold">Préstamos</div>
        </a>
    </div>
</div>
</body>
</html>
