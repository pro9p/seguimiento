<?php
// Iniciar sesión para recordar al usuario
session_start();

// CONTRASEÑA MAESTRA (Cámbiala por una tuya)
$password_correcta = "Dimexa2024!"; 

// Si ya inició sesión, lo mandamos directo al sistema
if (isset($_SESSION['logueado']) && $_SESSION['logueado'] === true) {
    header("Location: app.php");
    exit;
}

$error = "";
// Si el usuario envía el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_POST['password'] === $password_correcta) {
        $_SESSION['logueado'] = true;
        header("Location: app.php");
        exit;
    } else {
        $error = "Contraseña incorrecta. Acceso denegado.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Restringido - DIMEXA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 flex items-center justify-center h-screen font-sans">
    <div class="bg-white p-8 rounded-2xl shadow-2xl w-96 text-center">
        <div class="text-4xl mb-4">🔒</div>
        <h1 class="text-2xl font-bold text-slate-800 mb-2">Sistema DIMEXA</h1>
        <p class="text-sm text-slate-500 mb-6">Ingresa la contraseña para acceder</p>
        
        <?php if($error): ?>
            <div class="bg-red-100 text-red-700 p-2 rounded mb-4 text-sm font-semibold">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="password" name="password" placeholder="Contraseña" required
                class="w-full border-2 border-slate-200 rounded-lg p-3 mb-4 focus:outline-none focus:border-blue-500 text-center">
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                Ingresar
            </button>
        </form>
    </div>
</body>
</html>
