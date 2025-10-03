<?php
session_start();
include "config.php";

$mensaje = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $usuario = $resultado->fetch_assoc();
        if (password_verify($password, $usuario["password"])) {
            $_SESSION["usuario_id"] = $usuario["idUsuario"];
            $_SESSION["rol"] = $usuario["rol"];
            header("Location: index.php");
            exit;
        } else {
            $mensaje = "Contraseña incorrecta";
        }
    } else {
        $mensaje = "Usuario no encontrado";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <title>Login</title>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center h-screen">
  <div class="bg-gray-800 p-8 rounded shadow w-96">
    <h2 class="text-2xl font-bold mb-4">Iniciar Sesión</h2>
    <?php if($mensaje): ?>
      <p class="mb-4 text-sm text-red-400"><?php echo $mensaje; ?></p>
    <?php endif; ?>
    <form method="POST">
      <input type="email" name="email" placeholder="Correo" required class="w-full mb-3 p-2 rounded bg-gray-700">
      <input type="password" name="password" placeholder="Contraseña" required class="w-full mb-3 p-2 rounded bg-gray-700">
      <button class="w-full bg-green-600 hover:bg-green-700 p-2 rounded">Ingresar</button>
    </form>
    <p class="mt-4 text-sm">¿No tienes cuenta? <a href="registro.php" class="text-blue-400">Regístrate</a></p>
  </div>
</body>
</html>
