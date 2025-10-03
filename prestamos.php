<?php
include 'config.php';
if(!isset($_SESSION['idUsuario'])){
    header("Location: login.php");
    exit;
}

$mensaje = "";
$error = "";


if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='prestar'){
    $idLibro = (int)$_POST['idLibro'];
    $idUsuario = $_SESSION['idUsuario'];

    
    $row = $conn->query("SELECT * FROM Libros WHERE idLibro=$idLibro")->fetch_assoc();
    if($row && $row['disponibles']>0){
        $conn->query("INSERT INTO Prestamos (idUsuario,idLibro,fecha_prestamo) VALUES ($idUsuario,$idLibro,NOW())");
        $conn->query("UPDATE Libros SET disponibles=disponibles-1 WHERE idLibro=$idLibro");
        $mensaje = "Libro prestado correctamente.";
    } else {
        $error = "No hay ejemplares disponibles.";
    }
}

// Devolver libro
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='devolver'){
    $idPrestamo = (int)$_POST['idPrestamo'];
    $prestamo = $conn->query("SELECT * FROM Prestamos WHERE idPrestamo=$idPrestamo")->fetch_assoc();
    if($prestamo && !$prestamo['fecha_devolucion']){
        $conn->query("UPDATE Prestamos SET fecha_devolucion=NOW() WHERE idPrestamo=$idPrestamo");
        $conn->query("UPDATE Libros SET disponibles=disponibles+1 WHERE idLibro=".$prestamo['idLibro']);
        $mensaje = "Libro devuelto correctamente.";
    } else {
        $error = "Error al devolver.";
    }
}

// libros disponibles
$libros = $conn->query("SELECT * FROM Libros ORDER BY titulo");
$prestamos = $conn->query("SELECT p.*, l.titulo FROM Prestamos p JOIN Libros l ON p.idLibro=l.idLibro WHERE p.idUsuario=".$_SESSION['idUsuario']." ORDER BY p.fecha_prestamo DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Préstamos</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Préstamos de <?php echo htmlspecialchars($_SESSION['usuario']); ?></h1>
        <a href="index.php" class="bg-gray-500 text-white px-3 py-2 rounded">Volver</a>
    </div>

    <?php if($mensaje): ?><div class="p-3 bg-green-100 text-green-700 mb-4"><?php echo $mensaje; ?></div><?php endif; ?>
    <?php if($error): ?><div class="p-3 bg-red-100 text-red-700 mb-4"><?php echo $error; ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded shadow mb-6">
        <h2 class="font-bold mb-3">Prestar libro</h2>
        <form method="post" class="flex gap-3">
            <input type="hidden" name="action" value="prestar">
            <select name="idLibro" class="border px-3 py-2 rounded flex-1">
                <?php while($l=$libros->fetch_assoc()): ?>
                    <option value="<?php echo $l['idLibro']; ?>"><?php echo $l['titulo']." (".$l['disponibles']." disponibles)"; ?></option>
                <?php endwhile; ?>
            </select>
            <button class="bg-blue-600 text-white px-4 py-2 rounded">Prestar</button>
        </form>
    </div>

    <div class="bg-white p-4 rounded shadow">
        <h2 class="font-bold mb-3">Mis préstamos</h2>
        <table class="w-full border">
            <tr class="bg-gray-200">
                <th class="p-2 text-left">Libro</th>
                <th class="p-2">Fecha préstamo</th>
                <th class="p-2">Fecha devolución</th>
                <th class="p-2">Acciones</th>
            </tr>
            <?php while($p=$prestamos->fetch_assoc()): ?>
                <tr class="border-t">
                    <td class="p-2"><?php echo htmlspecialchars($p['titulo']); ?></td>
                    <td class="p-2"><?php echo $p['fecha_prestamo']; ?></td>
                    <td class="p-2"><?php echo $p['fecha_devolucion'] ?: '-'; ?></td>
                    <td class="p-2">
                        <?php if(!$p['fecha_devolucion']): ?>
                        <form method="post">
                            <input type="hidden" name="action" value="devolver">
                            <input type="hidden" name="idPrestamo" value="<?php echo $p['idPrestamo']; ?>">
                            <button class="bg-green-600 text-white px-3 py-1 rounded">Devolver</button>
                        </form>
                        <?php else: ?>✔ Devuelto<?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>
