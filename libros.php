<?php
// libros.php - Gestión completa de libros (CRUD) con subida de portada, búsqueda, paginación y modo oscuro.
// Requiere: config.php que define $conn (mysqli) y session_start() en él o aquí.

include 'config.php';
session_start();
if(!isset($_SESSION['idUsuario'])){
    header("Location: login.php");
    exit;
}

// Ajustes
$uploadDir = __DIR__ . '/uploads/';
$uploadWebPath = 'uploads/'; // ruta relativa para <img src="...">

// Mensajes
$mensaje = "";
$error = "";

// --- Manejo de form: Agregar libro ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'agregar') {
    $titulo = $conn->real_escape_string(trim($_POST['titulo']));
    $autor  = $conn->real_escape_string(trim($_POST['autor']));
    $categoria = $conn->real_escape_string(trim($_POST['categoria']));
    $isbn = $conn->real_escape_string(trim($_POST['isbn']));
    $ejemplares = max(1, (int)$_POST['ejemplares']);

    // portada (opcional)
    $portadaPath = null;
    if(isset($_FILES['portada']) && $_FILES['portada']['error'] === UPLOAD_ERR_OK){
        $tmp = $_FILES['portada']['tmp_name'];
        $name = basename($_FILES['portada']['name']);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if(!in_array($ext, $allowed)){
            $error = "Formato de imagen no permitido. Usa jpg/jpeg/png/webp/gif.";
        } else {
            $newName = uniqid('cover_') . '.' . $ext;
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            if(move_uploaded_file($tmp, $uploadDir . $newName)){
                $portadaPath = $conn->real_escape_string($uploadWebPath . $newName);
            } else {
                $error = "Error al mover la portada subida.";
            }
        }
    }

    if(!$error){
        $stmt = $conn->prepare("INSERT INTO Libros (titulo, autor, categoria, isbn, portada, ejemplares, disponibles) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $disponibles = $ejemplares;
        $stmt->bind_param("sssssss", $titulo, $autor, $categoria, $isbn, $portadaPath, $ejemplares, $disponibles);
        if($stmt->execute()){
            $mensaje = "Libro agregado correctamente.";
        } else {
            $error = "Error al insertar libro: " . $stmt->error;
            // si hubo portada subida y falla, se puede borrar el archivo
            if($portadaPath && file_exists($uploadDir . basename($portadaPath))) unlink($uploadDir . basename($portadaPath));
        }
        $stmt->close();
    }
}

// --- Manejo de form: Editar libro ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar'){
    $id = (int)$_POST['idLibro'];
    $titulo = $conn->real_escape_string(trim($_POST['titulo']));
    $autor  = $conn->real_escape_string(trim($_POST['autor']));
    $categoria = $conn->real_escape_string(trim($_POST['categoria']));
    $isbn = $conn->real_escape_string(trim($_POST['isbn']));
    $ejemplares = max(1, (int)$_POST['ejemplares']);

    // obtener portada antigua para eliminar si se reemplaza
    $oldPortada = $conn->query("SELECT portada FROM Libros WHERE idLibro=$id")->fetch_assoc()['portada'];

    $portadaPath = $oldPortada;
    if(isset($_FILES['portada']) && $_FILES['portada']['error'] === UPLOAD_ERR_OK){
        $tmp = $_FILES['portada']['tmp_name'];
        $name = basename($_FILES['portada']['name']);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if(!in_array($ext, $allowed)){
            $error = "Formato de imagen no permitido. Usa jpg/jpeg/png/webp/gif.";
        } else {
            $newName = uniqid('cover_') . '.' . $ext;
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            if(move_uploaded_file($tmp, $uploadDir . $newName)){
                $portadaPath = $conn->real_escape_string($uploadWebPath . $newName);
                // borrar la anterior si existe
                if($oldPortada && file_exists($uploadDir . basename($oldPortada))){
                    @unlink($uploadDir . basename($oldPortada));
                }
            } else {
                $error = "Error al mover la portada subida.";
            }
        }
    }

    if(!$error){
        $stmt = $conn->prepare("UPDATE Libros SET titulo=?, autor=?, categoria=?, isbn=?, portada=?, ejemplares=?, disponibles=? WHERE idLibro=?");
        // Ajuste simple: si ejemplares cambia, ajustar disponibles proporcionalmente (no perfecto)
        $disponibles = $ejemplares;
        $stmt->bind_param("ssssssii", $titulo, $autor, $categoria, $isbn, $portadaPath, $ejemplares, $disponibles, $id);
        if($stmt->execute()){
            $mensaje = "Libro actualizado correctamente.";
        } else {
            $error = "Error al actualizar libro: " . $stmt->error;
        }
        $stmt->close();
    }
}

// --- Manejo de eliminar ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'eliminar'){
    $id = (int)$_POST['idLibro'];
    // borrar portada si existe
    $row = $conn->query("SELECT portada FROM Libros WHERE idLibro=$id")->fetch_assoc();
    if($row && $row['portada']){
        $p = $uploadDir . basename($row['portada']);
        if(file_exists($p)) @unlink($p);
    }
    $stmt = $conn->prepare("DELETE FROM Libros WHERE idLibro=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()){
        $mensaje = "Libro eliminado.";
    } else {
        $error = "Error al eliminar libro: " . $stmt->error;
    }
    $stmt->close();
}

// --- Consultas (búsqueda + paginación) ---
$search = isset($_GET['q']) ? $conn->real_escape_string(trim($_GET['q'])) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = "";
if($search !== ''){
    $where = "WHERE titulo LIKE '%$search%' OR autor LIKE '%$search%' OR isbn LIKE '%$search%' OR categoria LIKE '%$search%'";
}

// total
$totalRes = $conn->query("SELECT COUNT(*) as c FROM Libros $where")->fetch_assoc()['c'];
$totalPages = max(1, ceil($totalRes / $perPage));

// listado
$sql = "SELECT * FROM Libros $where ORDER BY titulo ASC LIMIT $perPage OFFSET $offset";
$libros = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Gestión de Libros</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://kit.fontawesome.com/a2e0e6b69d.js" crossorigin="anonymous"></script>
</head>
<body class="bg-gray-100 text-gray-900" id="body">
<div class="container mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold flex items-center gap-2"><i class="fas fa-book"></i> Gestión de Libros</h1>
        <div class="flex items-center gap-3">
            <a href="index.php" class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-2 rounded flex items-center"><i class="fas fa-arrow-left mr-2"></i> Volver</a>
            <button id="modoBtn" class="bg-gray-800 text-white px-3 py-2 rounded hidden md:inline-flex items-center">
                <i id="modoIcon" class="fas fa-moon mr-2"></i> Modo
            </button>
        </div>
    </div>

    <?php if($mensaje): ?>
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded"><?php echo $mensaje; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Formulario Agregar -->
    <div class="bg-white dark:bg-gray-800 p-4 rounded shadow mb-6">
        <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="action" value="agregar">
            <div class="md:col-span-2">
                <label class="block text-sm mb-1">Título</label>
                <input name="titulo" required class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            </div>
            <div class="md:col-span-1">
                <label class="block text-sm mb-1">Autor</label>
                <input name="autor" required class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            </div>
            <div class="md:col-span-1">
                <label class="block text-sm mb-1">Categoría</label>
                <input name="categoria" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            </div>
            <div class="md:col-span-1">
                <label class="block text-sm mb-1">ISBN</label>
                <input name="isbn" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            </div>
            <div class="md:col-span-1">
                <label class="block text-sm mb-1">Ejemplares</label>
                <input name="ejemplares" type="number" value="1" min="1" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            </div>

            <div class="md:col-span-6 flex items-center gap-3 mt-2">
                <div>
                    <label class="block text-sm mb-1">Portada (opcional)</label>
                    <input type="file" name="portada" accept="image/*" class="border p-1 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div class="ml-auto">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded flex items-center">
                        <i class="fas fa-plus mr-2"></i> Agregar libro
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Buscador -->
    <div class="flex items-center justify-between mb-4">
        <form method="get" class="flex items-center gap-2 w-full md:w-1/2">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Buscar por título, autor, ISBN o categoría" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded"><i class="fas fa-search"></i></button>
        </form>
        <div class="text-sm text-gray-600 dark:text-gray-300">Total: <?php echo $totalRes; ?> libros</div>
    </div>

    <!-- Tabla -->
    <div class="overflow-x-auto bg-white dark:bg-gray-800 rounded shadow">
        <table class="min-w-full">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="py-2 px-4 text-left">Portada</th>
                    <th class="py-2 px-4 text-left">Título</th>
                    <th class="py-2 px-4 text-left">Autor</th>
                    <th class="py-2 px-4 text-left">Categoría</th>
                    <th class="py-2 px-4 text-left">ISBN</th>
                    <th class="py-2 px-4 text-left">Ejemplares</th>
                    <th class="py-2 px-4 text-left">Acciones</th>
                </tr>
            </thead>
            <tbody id="librosBody">
            <?php while($row = $libros->fetch_assoc()): ?>
                <tr class="border-t dark:border-gray-700">
                    <td class="py-2 px-4">
                        <?php if($row['portada']): ?>
                            <img src="<?php echo htmlspecialchars($row['portada']); ?>" alt="Portada" class="h-16 object-contain rounded">
                        <?php else: ?>
                            <div class="w-20 h-16 bg-gray-100 dark:bg-gray-700 flex items-center justify-center rounded text-sm text-gray-500">Sin imagen</div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2 px-4"><?php echo htmlspecialchars($row['titulo']); ?></td>
                    <td class="py-2 px-4"><?php echo htmlspecialchars($row['autor']); ?></td>
                    <td class="py-2 px-4"><?php echo htmlspecialchars($row['categoria']); ?></td>
                    <td class="py-2 px-4"><?php echo htmlspecialchars($row['isbn']); ?></td>
                    <td class="py-2 px-4"><?php echo (int)$row['ejemplares']; ?></td>
                    <td class="py-2 px-4">
                        <!-- EDIT button opens small inline form (or you can link to edit page) -->
                        <button onclick="openEdit(<?php echo $row['idLibro']; ?>)" class="bg-yellow-500 hover:bg-yellow-600 text-white px-2 py-1 rounded mr-2"><i class="fas fa-edit"></i></button>

                        <form method="post" style="display:inline" onsubmit="return confirm('Eliminar libro?');">
                            <input type="hidden" name="action" value="eliminar">
                            <input type="hidden" name="idLibro" value="<?php echo $row['idLibro']; ?>">
                            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="mt-4 flex justify-center items-center gap-2">
        <?php for($p=1;$p<=$totalPages;$p++): ?>
            <a href="?q=<?php echo urlencode($search); ?>&page=<?php echo $p; ?>" class="px-3 py-1 rounded <?php echo $p==$page ? 'bg-blue-600 text-white' : 'bg-white border'; ?>"><?php echo $p; ?></a>
        <?php endfor; ?>
    </div>

</div>

<!-- EDIT modal (simple) -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-2xl p-6">
        <h3 class="text-xl mb-4 font-bold">Editar libro</h3>
        <form id="editForm" method="post" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="editar">
            <input type="hidden" name="idLibro" id="editId">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="md:col-span-2">
                    <label class="block mb-1">Título</label>
                    <input id="editTitulo" name="titulo" required class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div>
                    <label class="block mb-1">Autor</label>
                    <input id="editAutor" name="autor" required class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div>
                    <label class="block mb-1">Categoría</label>
                    <input id="editCategoria" name="categoria" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div>
                    <label class="block mb-1">ISBN</label>
                    <input id="editIsbn" name="isbn" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div>
                    <label class="block mb-1">Ejemplares</label>
                    <input id="editEjemplares" name="ejemplares" type="number" min="1" class="w-full border px-3 py-2 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
                <div>
                    <label class="block mb-1">Portada (reemplazar)</label>
                    <input name="portada" type="file" accept="image/*" class="w-full border p-1 rounded dark:bg-gray-700 dark:text-gray-100">
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeEdit()" class="px-4 py-2 rounded border">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
// Modo oscuro persistente (aplica clases a <body>)
const modoBtn = document.getElementById('modoBtn');
const modoIcon = document.getElementById('modoIcon');
function cargarModo(){
    if(localStorage.getItem('modo') === 'oscuro'){
        document.getElementById('body').classList.add('bg-gray-900','text-gray-200');
        modoIcon.classList.remove('fa-moon'); modoIcon.classList.add('fa-sun');
        modoBtn.textContent = ' Modo claro';
        modoBtn.prepend(modoIcon);
    } else {
        modoIcon.classList.remove('fa-sun'); modoIcon.classList.add('fa-moon');
        modoBtn.textContent = ' Modo oscuro';
        modoBtn.prepend(modoIcon);
    }
}
cargarModo();
modoBtn.addEventListener('click', ()=>{
    if(localStorage.getItem('modo') === 'oscuro'){
        localStorage.setItem('modo','claro');
    } else {
        localStorage.setItem('modo','oscuro');
    }
    cargarModo();
});

// Edit modal: rellenar campos con fetch simple que pide JSON de libro
function openEdit(id){
    // obtener datos por AJAX a endpoint sencillo (puede ser este mismo archivo con ?getLibro=ID pero para simplicidad haremos fetch)
    fetch('libros_fetch.php?id=' + id)
    .then(r=>r.json())
    .then(data=>{
        document.getElementById('editId').value = data.idLibro;
        document.getElementById('editTitulo').value = data.titulo;
        document.getElementById('editAutor').value = data.autor;
        document.getElementById('editCategoria').value = data.categoria;
        document.getElementById('editIsbn').value = data.isbn;
        document.getElementById('editEjemplares').value = data.ejemplares;
        document.getElementById('editModal').classList.remove('hidden');
        document.getElementById('editModal').classList.add('flex');
    }).catch(e=>{
        alert('Error al cargar datos del libro.');
    });
}
function closeEdit(){
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}
</script>
</body>
</html>
