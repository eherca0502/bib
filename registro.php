<?php
include "config.php";

$mensaje = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = $_POST["nombre"];
    $email = $_POST["email"];
    $password = password_hash($_POST["password"], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre,email,password,rol) VALUES (?,?,?,?)");
    $rol = "lector"; 
    $stmt->bind_param("ssss", $nombre, $email, $password, $rol);

    if ($stmt->execute()) {
        $mensaje = "Usuario registrado correctamente. <a href='login.php' class='text-blue-400'>Inicia sesión</a>";
    } else {
        $mensaje = "Error: " . $stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <title>Registro</title>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center h-screen">
  <div class="bg-gray-800 p-8 rounded shadow w-96">
    <h2 class="text-2xl font-bold mb-4">Registro</h2>
    <?php if($mensaje): ?>
      <p class="mb-4 text-sm"><?php echo $mensaje; ?></p>
    <?php endif; ?>
    <form method="POST">
      <input type="text" name="nombre" placeholder="Nombre" required class="w-full mb-3 p-2 rounded bg-gray-700">
      <input type="email" name="email" placeholder="Correo" required class="w-full mb-3 p-2 rounded bg-gray-700">
      <input type="password" name="password" placeholder="Contraseña" required class="w-full mb-3 p-2 rounded bg-gray-700">
      <button class="w-full bg-blue-600 hover:bg-blue-700 p-2 rounded">Registrarse</button>
    </form>
    <p class="mt-4 text-sm">¿Ya tienes cuenta? <a href="login.php" class="text-blue-400">Inicia sesión</a></p>
  </div>
</body>
</html>
