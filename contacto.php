<?php
// Procesa el formulario de contacto (como en la PA5) y responde con los datos recibidos.
// No guarda ni envía nada: solo muestra el resumen al usuario.

function h($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// Devuelve el valor de un campo del formulario (cadena vacía si no existe)
function campo($nombre)
{
    if (isset($_POST[$nombre]) && is_string($_POST[$nombre])) {
        return trim($_POST[$nombre]);
    }
    return '';
}

$nombre   = campo('nombre');
$email    = campo('email');
$telefono = campo('telefono');
$tipo     = campo('tipo');
$vehiculo = campo('vehiculo');
$fecha    = campo('fecha');
$mensaje  = campo('mensaje');

$tipos = array(
    'prueba'      => 'una prueba de conducción',
    'presupuesto' => 'un presupuesto personalizado'
);

$errores = array();
$fecha_mostrar = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errores[] = 'Esta página recibe los datos del formulario de contacto. Rellena el formulario para enviar tu solicitud.';
} else {
    if ($nombre === '' || strlen($nombre) > 100) {
        $errores[] = 'Indica tu nombre (máximo 100 caracteres).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electrónico no es válido.';
    }
    if (!isset($tipos[$tipo])) {
        $errores[] = 'Elige un tipo de solicitud.';
    }
    if ($fecha !== '') {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $f) && checkdate((int) $f[2], (int) $f[3], (int) $f[1])) {
            $fecha_mostrar = $f[3] . '/' . $f[2] . '/' . $f[1];
        } else {
            $errores[] = 'La fecha preferida no es válida.';
        }
    }
    if (strlen($mensaje) > 1000 || strlen($telefono) > 20 || strlen($vehiculo) > 100) {
        $errores[] = 'Alguno de los campos supera la longitud permitida.';
    }
    if (!isset($_POST['acepto'])) {
        $errores[] = 'Debes aceptar el aviso legal.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Solicitud de contacto - AutoPlaza</title>
  <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container">
        <a class="navbar-brand" href="index.html">AUTOPLAZA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Alternar navegación">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
            <li class="nav-item"><a class="nav-link" href="index.html">Inicio</a></li>
            <li class="nav-item"><a class="nav-link" href="catalogo.html">Catálogo</a></li>
            <li class="nav-item"><a class="nav-link" href="importar.php">Importar XML</a></li>
            <li class="nav-item"><a class="nav-link active" aria-current="page" href="contacto.html">Contacto</a></li>
            <li class="nav-item"><a class="nav-link" href="ayuda.html">Atención al cliente</a></li>
            <li class="nav-item"><a class="nav-link" href="aviso_legal.html">Aviso legal</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>

  <main class="container my-4">
<?php if ($errores) { ?>
    <h1 class="h2 mb-3">No se ha podido enviar la solicitud</h1>
    <div class="text-danger">
      <ul>
<?php foreach ($errores as $error) { ?>
        <li><?php echo h($error); ?></li>
<?php } ?>
      </ul>
    </div>
    <a href="contacto.html" class="btn btn-primary">Volver al formulario</a>
<?php } else { ?>
    <h1 class="h2 mb-3">Solicitud recibida</h1>
    <div class="mb-4">
      <p>Estimado/a <?php echo h($nombre); ?>,</p>
      <p>Hemos recibido su solicitud de <?php echo h($tipos[$tipo]); ?>. Nos pondremos en contacto con Vd. lo antes posible.</p>
      <p>Un saludo.</p>
    </div>

    <h2 class="h4">Datos de su solicitud</h2>
    <table class="table table-striped">
      <tbody>
        <tr><th scope="row">Nombre</th><td><?php echo h($nombre); ?></td></tr>
        <tr><th scope="row">Correo electrónico</th><td><?php echo h($email); ?></td></tr>
        <tr><th scope="row">Teléfono</th><td><?php echo $telefono === '' ? '-' : h($telefono); ?></td></tr>
        <tr><th scope="row">Tipo de solicitud</th><td><?php echo h(ucfirst($tipos[$tipo])); ?></td></tr>
        <tr><th scope="row">Vehículo de interés</th><td><?php echo $vehiculo === '' ? '-' : h($vehiculo); ?></td></tr>
        <tr><th scope="row">Fecha preferida</th><td><?php echo $fecha_mostrar === '' ? '-' : h($fecha_mostrar); ?></td></tr>
        <tr><th scope="row">Mensaje</th><td><?php echo $mensaje === '' ? '-' : nl2br(h($mensaje)); ?></td></tr>
      </tbody>
    </table>
    <p class="text-muted small">Proyecto educativo: estos datos solo se muestran en pantalla y no se almacenan.</p>
    <a href="index.html" class="btn btn-outline-primary">Volver a la portada</a>
<?php } ?>
  </main>

  <footer class="bg-light border-top py-4 mt-5">
    <div class="container">
      <address class="text-center small mb-2">
        <strong>AutoPlaza</strong> (proyecto educativo) · Calle Ficticia 1, 33000 Oviedo ·
        Tel. <a href="tel:+34985000000">985 00 00 00</a> ·
        <a href="mailto:info@autoplaza.example">info@autoplaza.example</a>
      </address>
      <div class="justify-content-center d-flex gap-3 small">
        <a href="aviso_legal.html">Aviso legal</a>
        <a href="ayuda.html">Atención al cliente</a>
        <a href="contacto.html">Contacto</a>
      </div>
    </div>
  </footer>

  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
