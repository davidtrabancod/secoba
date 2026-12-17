<?php
// Importación del feed XML de vehículos.
// 1) Lee feed/vehiculos.xml  2) Lo valida  3) Genera una ficha HTML por vehículo en vehiculos/
// 4) Añade los enlaces a las fichas en index.html y catalogo.html.
//
// El servidor de prácticas no tiene las extensiones DOM ni SimpleXML, así que el XML se lee
// con expresiones regulares (el feed tiene una estructura fija y sencilla).

// Los fallos de escritura se comunican con mensajes propios, no con avisos de PHP dentro del HTML
ini_set('display_errors', '0');

$feed = 'feed/vehiculos.xml';
$xsd  = 'feed/vehiculos.xsd';

$combustibles = array(
    'Gasoline' => 'Gasolina',
    'Diesel'   => 'Diésel',
    'Electric' => 'Eléctrico',
    'Hybrid'   => 'Híbrido'
);

function h($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// Devuelve el contenido de una etiqueta dentro de un bloque XML (cadena vacía si no existe)
function etiqueta($bloque, $nombre)
{
    if (preg_match('#<' . $nombre . '>(.*?)</' . $nombre . '>#s', $bloque, $m)) {
        return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8'));
    }
    return '';
}

// Barra de navegación ($base es la ruta a la raíz del sitio: '' o '../')
function menu($base)
{
    return <<<HTML
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container">
        <a class="navbar-brand" href="{$base}index.html">AUTOPLAZA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Alternar navegación">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
            <li class="nav-item"><a class="nav-link" href="{$base}index.html">Inicio</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}catalogo.html">Catálogo</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}importar.php">Importar XML</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}contacto.html">Contacto</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}ayuda.html">Atención al cliente</a></li>
            <li class="nav-item"><a class="nav-link" href="{$base}aviso_legal.html">Aviso legal</a></li>
          </ul>
        </div>
      </div>
    </nav>
  </header>
HTML;
}

function pie($base)
{
    return <<<HTML
  <footer class="bg-light border-top py-4 mt-5">
    <div class="container">
      <address class="text-center small mb-2">
        <strong>AutoPlaza</strong> (proyecto educativo) · Calle Ficticia 1, 33000 Oviedo ·
        Tel. <a href="tel:+34985000000">985 00 00 00</a> ·
        <a href="mailto:info@autoplaza.example">info@autoplaza.example</a>
      </address>
      <div class="justify-content-center d-flex gap-3 small">
        <a href="{$base}aviso_legal.html">Aviso legal</a>
        <a href="{$base}ayuda.html">Atención al cliente</a>
        <a href="{$base}contacto.html">Contacto</a>
      </div>
    </div>
  </footer>

  <script src="{$base}vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
HTML;
}

// Decide en qué sección del catálogo cae un vehículo según su carrocería (BodyType)
function tipo_catalogo($carroceria)
{
    $c = strtolower($carroceria);
    if (preg_match('/suv|crossover|todoterreno/', $c)) {
        return 'SUVs';
    }
    if (preg_match('/moto|scooter|naked/', $c)) {
        return 'Motos';
    }
    if (preg_match('/caravan|camper/', $c)) {
        return 'Caravanas';
    }
    return 'Turismos';
}

// Valida el feed. Devuelve array('errores' => lista, 'xmllint' => true si se validó con el XSD completo)
function validar($xml, $feed, $xsd)
{
    $errores = array();
    $usado_xmllint = false;

    if (!preg_match('#<VehicleFeed>.*</VehicleFeed>#s', $xml)) {
        $errores[] = 'Falta el elemento raíz <VehicleFeed>.';
        return array('errores' => $errores, 'xmllint' => false);
    }
    if (substr_count($xml, '<Vehicle>') !== substr_count($xml, '</Vehicle>')) {
        $errores[] = 'Hay etiquetas <Vehicle> sin cerrar.';
    }

    preg_match_all('#<Vehicle>(.*?)</Vehicle>#s', $xml, $m);
    if (count($m[1]) === 0) {
        $errores[] = 'El feed no contiene ningún <Vehicle>.';
    }

    // Comprobación de las reglas básicas del esquema: campos obligatorios y su formato
    foreach ($m[1] as $i => $bloque) {
        $n = $i + 1;
        foreach (array('Id', 'Year', 'Make', 'Model', 'Mileage', 'FuelType', 'Price') as $campo) {
            if (etiqueta($bloque, $campo) === '') {
                $errores[] = "Vehículo $n: falta el campo obligatorio $campo.";
            }
        }
        $anio = etiqueta($bloque, 'Year');
        if ($anio !== '' && !preg_match('/^\d{4}$/', $anio)) {
            $errores[] = "Vehículo $n: Year debe ser un año de 4 cifras.";
        }
        $km = etiqueta($bloque, 'Mileage');
        if ($km !== '' && !preg_match('/^\d+$/', $km)) {
            $errores[] = "Vehículo $n: Mileage debe ser un entero no negativo.";
        }
        $precio = etiqueta($bloque, 'Price');
        if ($precio !== '' && !preg_match('/^\d+(\.\d+)?$/', $precio)) {
            $errores[] = "Vehículo $n: Price debe ser un número decimal.";
        }
        $comb = etiqueta($bloque, 'FuelType');
        if ($comb !== '' && !in_array($comb, array('Gasoline', 'Diesel', 'Electric', 'Hybrid'), true)) {
            $errores[] = "Vehículo $n: FuelType debe ser Gasoline, Diesel, Electric o Hybrid.";
        }
        $disp = etiqueta($bloque, 'Availability');
        if ($disp !== '' && !in_array($disp, array('true', 'false', '1', '0'), true)) {
            $errores[] = "Vehículo $n: Availability debe ser true o false.";
        }

        // Estructura del esquema: elementos permitidos, en su orden y sin repetir
        $orden = array('Id', 'VIN', 'Year', 'Make', 'Model', 'Trim', 'BodyType', 'Mileage', 'FuelType', 'Transmission', 'Equipment', 'Price', 'Currency', 'Availability', 'ImageURLs');
        $sin_imagenes = preg_replace('#<ImageURLs>.*?</ImageURLs>#s', '<ImageURLs/>', $bloque);
        preg_match_all('#<([A-Za-z]+)(?:/>|>)#', $sin_imagenes, $tags);
        $ultimo = -1;
        foreach ($tags[1] as $nombre_tag) {
            $pos = array_search($nombre_tag, $orden, true);
            if ($pos === false) {
                $errores[] = "Vehículo $n: el elemento <$nombre_tag> no está permitido por el esquema.";
            } elseif ($pos < $ultimo) {
                $errores[] = "Vehículo $n: el elemento <$nombre_tag> está fuera de orden.";
            } elseif ($pos === $ultimo) {
                $errores[] = "Vehículo $n: el elemento <$nombre_tag> está repetido.";
            } else {
                $ultimo = $pos;
            }
        }
        if (preg_match('#<[A-Za-z]+\s[^>]*>#', $bloque)) {
            $errores[] = "Vehículo $n: el esquema no admite atributos en las etiquetas.";
        }
        if (preg_match('#<ImageURLs>(.*?)</ImageURLs>#s', $bloque, $mi) && strpos($mi[1], '<ImageURL>') === false) {
            $errores[] = "Vehículo $n: ImageURLs debe contener al menos un ImageURL.";
        }
    }

    // Si el servidor dispone de xmllint, se valida además contra el XSD completo
    $desactivadas = (string) ini_get('disable_functions');
    if (!$errores && function_exists('exec') && strpos($desactivadas, 'exec') === false) {
        exec('xmllint --noout --schema ' . escapeshellarg($xsd) . ' ' . escapeshellarg($feed) . ' 2>&1', $salida, $codigo);
        if ($codigo === 0) {
            $usado_xmllint = true;
        } elseif ($codigo !== 127) {
            foreach ($salida as $linea) {
                $errores[] = 'xmllint: ' . $linea;
            }
        }
    }

    return array('errores' => $errores, 'xmllint' => $usado_xmllint);
}

// Genera las fichas HTML. Devuelve array('fichas' => lista, 'avisos' => lista)
function generar_fichas($xml, $combustibles)
{
    $fichas = array();
    $avisos = array();

    if (!is_dir('vehiculos/img')) {
        mkdir('vehiculos/img', 0755, true);
    }

    preg_match_all('#<Vehicle>(.*?)</Vehicle>#s', $xml, $m);
    foreach ($m[1] as $bloque) {
        $id       = etiqueta($bloque, 'Id');
        $marca    = etiqueta($bloque, 'Make');
        $modelo   = etiqueta($bloque, 'Model');
        $version  = etiqueta($bloque, 'Trim');
        $anio     = etiqueta($bloque, 'Year');
        $km       = (int) etiqueta($bloque, 'Mileage');
        $precio   = (float) etiqueta($bloque, 'Price');
        $moneda   = etiqueta($bloque, 'Currency');
        $moneda   = $moneda === '' ? 'USD' : $moneda;
        $disp     = etiqueta($bloque, 'Availability');
        $disponible = !($disp === 'false' || $disp === '0');

        $titulo  = $marca . ' ' . $modelo . ($version !== '' ? ' ' . $version : '') . ' (' . $anio . ')';
        $archivo = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $id), '-')) . '.html';
        $precio_txt = number_format($precio, 2, ',', '.') . ' ' . $moneda;

        // Imágenes: las rutas relativas se copian desde feed/img/ a vehiculos/img/
        preg_match_all('#<ImageURL>(.*?)</ImageURL>#s', $bloque, $im);
        $imagenes = array();
        foreach ($im[1] as $url) {
            $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_XML1, 'UTF-8'));
            if (preg_match('#^https?://#i', $url)) {
                $imagenes[] = $url;
                continue;
            }
            $nombre_img = basename($url);
            $origen = 'feed/img/' . $nombre_img;
            if (preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $nombre_img) && is_file($origen)
                && copy($origen, 'vehiculos/img/' . $nombre_img)) {
                $imagenes[] = 'img/' . $nombre_img;
            } else {
                $avisos[] = 'No se pudo copiar la imagen "' . $url . '" del vehículo ' . $id . '.';
            }
        }

        $t = h($titulo);
        $fotos = '';
        foreach ($imagenes as $k => $src) {
            $fotos .= '<div class="col-12 col-md-6"><img src="' . h($src) . '" class="img-fluid rounded ficha-foto" alt="' . $t . ' - foto ' . ($k + 1) . '"></div>' . "\n      ";
        }

        $filas = array('Referencia' => $id);
        if (etiqueta($bloque, 'VIN') !== '') {
            $filas['Bastidor (VIN)'] = etiqueta($bloque, 'VIN');
        }
        $filas['Marca'] = $marca;
        $filas['Modelo'] = $modelo;
        if ($version !== '') {
            $filas['Versión'] = $version;
        }
        if (etiqueta($bloque, 'BodyType') !== '') {
            $filas['Carrocería'] = etiqueta($bloque, 'BodyType');
        }
        $filas['Tipo en el catálogo'] = tipo_catalogo(etiqueta($bloque, 'BodyType'));
        $filas['Año'] = $anio;
        $filas['Kilómetros'] = number_format($km, 0, ',', '.') . ' km';
        $comb = etiqueta($bloque, 'FuelType');
        $filas['Combustible'] = isset($combustibles[$comb]) ? $combustibles[$comb] : $comb;
        if (etiqueta($bloque, 'Transmission') !== '') {
            $filas['Transmisión'] = etiqueta($bloque, 'Transmission');
        }
        if (etiqueta($bloque, 'Equipment') !== '') {
            $filas['Equipamiento'] = etiqueta($bloque, 'Equipment');
        }
        $filas['Precio'] = $precio_txt;

        $tabla = '';
        foreach ($filas as $etiq => $valor) {
            $tabla .= '<tr><th scope="row">' . h($etiq) . '</th><td>' . h($valor) . '</td></tr>' . "\n        ";
        }

        $clase = $disponible ? 'bg-success' : 'bg-secondary';
        $texto_disp = $disponible ? 'Disponible' : 'No disponible';
        $menu = menu('../');
        $pie = pie('../');
        $p = h($precio_txt);

        $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$t} - AutoPlaza</title>
  <link rel="stylesheet" href="../vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
{$menu}

  <main class="container my-4">
    <p><a href="../catalogo.html">&larr; Volver al catálogo</a></p>
    <h1 class="h2">{$t}</h1>
    <p class="lead">{$p} <span class="badge {$clase}">{$texto_disp}</span></p>

    <div class="row g-3 mb-4">
      {$fotos}
    </div>

    <h2 class="h4">Características</h2>
    <table class="table table-striped">
      <tbody>
        {$tabla}
      </tbody>
    </table>

    <a class="btn btn-primary" href="../contacto.html">Solicitar prueba de conducción o presupuesto</a>
  </main>

{$pie}
</body>
</html>

HTML;

        if (file_put_contents('vehiculos/' . $archivo, $html) === false) {
            $avisos[] = 'No se pudo escribir vehiculos/' . $archivo . '.';
            continue;
        }
        $fichas[] = array('archivo' => $archivo, 'titulo' => $titulo, 'precio' => $precio_txt, 'tipo' => tipo_catalogo(etiqueta($bloque, 'BodyType')));
    }

    return array('fichas' => $fichas, 'avisos' => $avisos);
}

// Sustituye lo que hay entre las marcas IMPORTADOS-INICIO / IMPORTADOS-FIN de una página
function actualizar_enlaces($fichero, $lista)
{
    if (!is_file($fichero) || !is_writable($fichero)) {
        return false;
    }
    $html = file_get_contents($fichero);
    $ini = '<!-- IMPORTADOS-INICIO -->';
    $fin = '<!-- IMPORTADOS-FIN -->';
    $a = strpos($html, $ini);
    $b = strpos($html, $fin);
    if ($a === false || $b === false || $b < $a) {
        return false;
    }
    $nuevo = substr($html, 0, $a + strlen($ini)) . "\n" . $lista . "\n" . substr($html, $b);
    return file_put_contents($fichero, $nuevo) !== false;
}

// ---- Proceso principal ----
$informe = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $xml = is_readable($feed) ? file_get_contents($feed) : false;

    if ($xml === false) {
        $informe = '<p class="text-danger">No se puede leer el fichero ' . h($feed) . '.</p>';
    } else {
        $res = validar($xml, $feed, $xsd);

        if ($res['errores']) {
            $informe = '<div class="text-danger"><p><strong>El feed no es válido:</strong></p><ul>';
            foreach ($res['errores'] as $e) {
                $informe .= '<li>' . h($e) . '</li>';
            }
            $informe .= '</ul></div>';
        } else {
            $gen = generar_fichas($xml, $combustibles);

            $lista = '';
            $lista_cat = '';
            $enlaces = '';
            foreach ($gen['fichas'] as $f) {
                $lista .= '        <li class="list-group-item"><a href="vehiculos/' . h($f['archivo']) . '">' . h($f['titulo']) . '</a> <span class="text-muted">- ' . h($f['precio']) . '</span></li>' . "\n";
                $lista_cat .= '        <li class="list-group-item"><span class="badge bg-secondary me-2">' . h($f['tipo']) . '</span><a href="vehiculos/' . h($f['archivo']) . '">' . h($f['titulo']) . '</a> <span class="text-muted">- ' . h($f['precio']) . '</span></li>' . "\n";
                $enlaces .= '<li><a href="vehiculos/' . h($f['archivo']) . '">' . h($f['titulo']) . '</a></li>';
            }
            $lista = rtrim($lista);
            $lista_cat = rtrim($lista_cat);

            if (!$gen['fichas']) {
                // Si no se ha generado ninguna ficha no se tocan la portada ni el catálogo
                $informe = '<p class="text-danger">No se ha podido generar ninguna ficha. Comprueba que la carpeta <code>vehiculos/</code> tiene permisos de escritura. La portada y el catálogo no se han modificado.</p>';
            } else {
                $ok_index = actualizar_enlaces('index.html', $lista);
                $ok_cat = actualizar_enlaces('catalogo.html', $lista_cat);

                $informe  = '<p><strong>Importación terminada.</strong></p>';
                $informe .= '<ol>';
                $informe .= '<li>Feed leído: <code>' . h($feed) . '</code>.</li>';
                $informe .= '<li>Validación correcta' . ($res['xmllint'] ? ' (contra el esquema XSD completo con xmllint).' : ' (campos obligatorios y formatos del esquema).') . '</li>';
                $informe .= '<li>Fichas generadas (' . count($gen['fichas']) . '): <ul>' . $enlaces . '</ul></li>';
                $informe .= '<li>Enlaces añadidos en la portada: ' . ($ok_index ? 'sí' : 'NO (no se pudo escribir index.html)') . '; en el catálogo: ' . ($ok_cat ? 'sí' : 'NO (no se pudo escribir catalogo.html)') . '.</li>';
                $informe .= '</ol>';
            }
            foreach ($gen['avisos'] as $aviso) {
                $informe .= '<p class="text-danger">' . h($aviso) . '</p>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Importar feed XML - AutoPlaza</title>
  <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<?php echo menu(''); ?>

  <main class="container my-4">
    <h1 class="h2 mb-3">Importar feed XML de vehículos</h1>
    <p>
      Este proceso lee el fichero <code>feed/vehiculos.xml</code>, lo valida con su esquema
      <code>feed/vehiculos.xsd</code>, genera una ficha HTML por cada vehículo en la carpeta
      <code>vehiculos/</code> y añade los enlaces a esas fichas en la portada y en el catálogo.
    </p>
    <p>
      <a href="feed/vehiculos.xml">Ver el feed XML</a> ·
      <a href="feed/vehiculos.xsd">Ver el esquema XSD</a>
    </p>

    <form action="importar.php" method="post" class="mb-4">
      <button type="submit" class="btn btn-primary">Importar vehículos</button>
    </form>

<?php echo $informe; ?>
  </main>

<?php echo pie(''); ?>
</body>
</html>
