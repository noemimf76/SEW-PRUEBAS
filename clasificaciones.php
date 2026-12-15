<?php
declare(strict_types=1);

require_once 'php/controladorClasificaciones.php';

$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Noemí Menéndez Fernández" />
    <meta name="description" content="Documento clasificaciones del proyecto LaVuelta2026" />

    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />
    <link rel="icon" href="multimedia/favicon_vuelta.ico"/>

     <script src="js/menu.js" defer></script>
     
    <script src="js/buscador.js" defer></script>
     
</head>

<body>
   <!-- contenido de clasificaciones.html  -->
   <header>
        <h1><a href="index.html" title="Página principal de La Vuelta 2026">La vuelta 2026</a></h1>
        
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Página principal de La Vuelta 2026">Inicio</a>
            <a href="ciclista.html" title="Información sobre los ciclistas participantes">Ciclista</a>
            <a href="equipo.html" title="Detalles de los equipos de la competición">Equipo</a>
            <a href="etapa.html" title="Recorridos, perfiles y detalles de cada etapa">Etapa</a>
            <a href="meteorologia.html" title="Previsión del tiempo para las etapas">Meteorología</a>
            <a href="clasificaciones.php" title="Tiempos, líderes y clasificaciones generales" aria-current="page">Clasificaciones</a>
            <a href="juegos.html" title="Juegos y porras relacionados con la carrera">Juegos</a>
            <a href="ayuda.html" title="Preguntas frecuentes y soporte técnico">Ayuda</a>

        </nav>
    </header> 
    <!--Herramientas-->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda">
                <img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16"/>
            </label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…"/>
        </search>
        <a href="php/admin.php" title="Zona privada de administración">
            <img src="multimedia/admin.png" alt="icono admin" width="16" height="16"/> 
            Admin
        </a>
    </div>
    <nav aria-label="migas">
        <ol>
            <li><a href="index.html" title="Página principal de La Vuelta 2026">Inicio</a></li>
            <li>>></li>
            <li>Clasificaciones</li>
        </ol>
    </nav>
    <main>
        <?= $contenidoMain ?>
    </main>
    
    <footer>
        <p>Noemí Menéndez Fernández</p>
        <address><a href="mailto:UO307632@uniovi.es">UO307632@uniovi.es</a></address>
    </footer>
</body>
</html>