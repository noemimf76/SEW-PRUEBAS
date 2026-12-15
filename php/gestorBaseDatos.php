<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Declaración de atributos de la clase */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {   
        $db = null;
        try {
           
            $db = $this->conectarServidor();
            $cadenaSQL = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            
           
            if ($db->multi_query($cadenaSQL)) {
                do {
                    if ($resultado = $db->store_result()) {
                        $resultado->free();
                    }
                } while ($db->more_results() && $db->next_result());
            } else {
                throw new Exception("Error al ejecutar el script SQL: " . $db->error);
            }

            return "Base de datos 'lavuelta2026' y sus tablas creadas con éxito.";

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en crearBaseDatos: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error general en crearBaseDatos: " . $e->getMessage());
        } finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $db = null;

        try {
            $db = $this->conectarServidor();
            $cadenaSQL = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");   

            $db->query($cadenaSQL);

            return "Base de datos 'lavuelta2026' borrada con éxito.";

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en borrarBaseDatos: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error general en borrarBaseDatos: " . $e->getMessage());
        } finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $db = null;

        try {
            $db = $this->conectarServidor();

            /* conectarServidor no selecciona base de datos: se elige aquí
            (si tu script ya empieza con USE lavuelta2026, no molesta) */
            $db->select_db($this->database);

            $cadenaSQL = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");   

            if ($db->multi_query($cadenaSQL)) {
                do {
                    if ($resultado = $db->store_result()) {
                        $resultado->free();
                    }
                } while ($db->more_results() && $db->next_result());
            } else {
                throw new Exception("Error al ejecutar el script SQL: " . $db->error);
            }

          
            $db->query("SET FOREIGN_KEY_CHECKS = 1");

            return "Base de datos 'lavuelta2026' inicializada: todas las tablas están vacías.";

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en inicializarBaseDatos: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error general en inicializarBaseDatos: " . $e->getMessage());
        } finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }
    
    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $db = null;
        $sentencia = null;
        $fichero = null;

        try {
            $db = $this->conectarBaseDatos();

           
            $sql = $this->leerScriptSQL("insertarEtapa.sql");
            $sentencia = $db->prepare($sql);
            if ($sentencia === false) {
                throw new Exception("Error al preparar la inserción: " . $db->error);
            }
            $ruta = __DIR__ . "/etapas.csv";
            $fichero = fopen($ruta, "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir el fichero '$ruta'.");
            }

            $insertadas = 0;
            $esCabecera = true;

            while (($linea = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
               
                if ($esCabecera) {
                    $esCabecera = false;
                    continue;
                }
                
                if ($linea === [null]) {
                    continue;
                }

                $numero  = (int) $linea[0];
                $fecha   = $linea[1];
                $salida  = $linea[2];
                $llegada = $linea[3];
                $distancia = (float) $linea[4];
                

                $sentencia->bind_param("isssd", $numero,$fecha, $salida, $llegada, $distancia);
                $sentencia->execute();
                $insertadas++;
            }

            return "Se han importado $insertadas etapas desde etapas.csv.";

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en cargarCSV: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error general en cargarCSV: " . $e->getMessage());
        } finally {
            if ($fichero !== null && $fichero !== false) {
                fclose($fichero);
            }
            if ($sentencia !== null) {
                $sentencia->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $db = null;
        $sentenciaCorredor = null;
        $sentenciaEquipo = null;

        try{
            $ruta = __DIR__ . "/../js/recursos/lavuelta.json";
            if (!file_exists($ruta)) {
                throw new Exception("No se encuentra el archivo '$ruta'.");
            }

            $contenido = file_get_contents($ruta);
            if ($contenido === false) {
                throw new Exception("No se pudo leer el contenido de '$ruta'.");
            }

            $datos = json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);

            $db = $this->conectarBaseDatos();

            $sentenciaEquipo = $db->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $sentenciaCorredor = $db->prepare($this->leerScriptSQL("insertarCorredor.sql"));
            if ($sentenciaEquipo === false || $sentenciaCorredor === false) {
                throw new Exception("Error al preparar las inserciones: " . $db->error);
            }

            $db->begin_transaction();

            $idEquipo = 0;
            $totalEquipos = 0;
            $totalCorredores = 0;

            foreach ($datos["equipos"] as $equipo) {
                $idEquipo++;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $totalEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad"];

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $totalCorredores++;
                }
            }

            $db->commit();

            return "Se han importado $totalEquipos equipos y $totalCorredores corredores desde lavuelta.json.";

        } catch (JsonException $e) {
            throw new Exception("El archivo JSON no es válido: " . $e->getMessage());
        } catch (mysqli_sql_exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error MySQL en cargarJSON: " . $e->getMessage());
        } catch (Exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error general en cargarJSON: " . $e->getMessage());
        } finally {
            if ($sentenciaEquipo !== null && $sentenciaEquipo !== false) {
                $sentenciaEquipo->close();
            }
            if ($sentenciaCorredor !== null && $sentenciaCorredor !== false) {
                $sentenciaCorredor->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $db = null;
        $sentenciaAbandono = null;
        try{
            $ruta = __DIR__ . "/abandonos.xml";
            if(!file_exists($ruta)){
                throw new Exception("No se encuentra el archivo '$ruta'.");
            } 
            $contenido = file_get_contents($ruta);

            if ($contenido === false) {
                throw new Exception("No se pudo leer el contenido de '$ruta'.");
            }

            $xml = new SimpleXMLElement($contenido);

            $db = $this->conectarBaseDatos();

            $sentencia = $db->prepare($this->leerScriptSQL("insertarAbandono.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la inserción: " . $db->error);
            }

            $db->begin_transaction();

            $totalAbandonos = 0;

            foreach ($xml->etapa as $etapaXml) {
                 $etapa = (int) $etapaXml["numero"];

                foreach ($etapaXml->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = (string) $abandono;  

                    $sentencia->bind_param("iis", $dorsal, $etapa, $motivo);
                    $sentencia->execute();
                    $totalAbandonos++;
                }
            }

            $db->commit();

            return "Se han importado $totalAbandonos abandonos desde abandonos.xml.";

        } catch (mysqli_sql_exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error MySQL en cargarXML: " . $e->getMessage());
        } catch (Exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error general en cargarXML: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }


    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
        $ruta = __DIR__ . "/etapa21.csv";
        $fichero = null;
        $corredores = [];

        try {
            $fichero = fopen($ruta, "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir el fichero '$ruta'.");
            }

            $esCabecera = true;
            while (($linea = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
                if ($esCabecera) {
                    $esCabecera = false;
                    continue;
                }
                if ($linea === [null]) {
                    continue;
                }

                /* Puesto;Corredor;Dorsal;Equipo;Tiempo;Diferencia;Bonificacion;Penalizacion */
                $corredores[] = new Corredor(
                    $linea[0], $linea[1], $linea[2], $linea[3],
                    $linea[4], $linea[5], $linea[6], $linea[7]
                );
            }

        } catch (Exception $e) {
            throw new Exception("Error leyendo etapa21.csv: " . $e->getMessage());
        } finally {
            if ($fichero !== null && $fichero !== false) {
                fclose($fichero);
            }
        }

            return $corredores;
        }

        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $db = null;
        $sentencia = null;

        try {

            set_time_limit(600);

            $db = $this->conectarBaseDatos();

            $db->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));

            $sentencia = $db->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la inserción: " . $db->error);
            }

            $db->begin_transaction();

            

            $total = 0;

            for ($n = 1; $n <= $etapa; $n++) {
                foreach ($this->descargarDatosEtapa($n) as $c) {
                    $dorsal = (int) $c->dorsal;

                    if ($dorsal === 0) {
                        continue;
                    }

                    $posicion     = (int) $c->puesto;
                    $tiempo       = $this->tiempoEnSegundos($c->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($c->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($c->penalizacion);

                    $sentencia->bind_param(
                        "iiiiii",
                        $n, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion
                    );
                    $sentencia->execute();
                    $total++;
                }
            }

            $db->commit();

            return "Se han guardado $total filas de clasificación de las etapas 1 a $etapa.";

        } catch (mysqli_sql_exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error MySQL en obtenerClasificacionEtapas: " . $e->getMessage());
        } catch (Exception $e) {
            if ($db !== null) {
                $db->rollback();
            }
            throw new Exception("Error general en obtenerClasificacionEtapas: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
            if ($db !== null) {
                $db->close();
            }
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $db = null;

        $datos = [
            'etapaActual' => 0,
            'infoEtapa'   => [],
            'etapa'       => [],
            'general'     => [],
            'equipos'     => []
        ];

        try {
            $db = $this->conectarBaseDatos();

            $resultado = $db->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));  
            $fila = $resultado->fetch_assoc();
            $resultado->free();

            $etapaActual = (int) ($fila["ultima"] ?? 0);
          
            if ($etapaActual === 0) {
                return $datos;
            }

            $datos['etapaActual'] = $etapaActual;
            $datos['infoEtapa']   = $this->obtenerInfoEtapa($db, $etapaActual);
            $datos['etapa']       = $this->obtenerClasificacionEtapaIndividual($db, $etapaActual);
            $datos['general']     = $this->obtenerClasificacionGeneral($db, $etapaActual);
            $datos['equipos']     = $this->obtenerClasificacionEquipos($db, $etapaActual);

            return $datos;

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en obtenerDatosClasificaciones: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error general en obtenerDatosClasificaciones: " . $e->getMessage());
        } finally {
            if ($db !== null) {
                $db->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = null;

        try {
            $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la consulta: " . $conexion->error);
            }

            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $sentencia->bind_result($salida, $llegada, $fecha);

            if (!$sentencia->fetch()) {
                throw new Exception("No existe la etapa $etapa en la base de datos.");
            }

            /* "2026-09-13" -> "13/09/2026" */
            $fechaFormateada = (new DateTime($fecha))->format("d/m/Y");

            return "$salida > $llegada - $fechaFormateada";

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en obtenerInfoEtapa: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
        }
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = null;
        $clasificacion = [];

        try {
            $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la consulta: " . $conexion->error);
            }

            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $sentencia->bind_result($posicion, $dorsal, $ciclista, $nacionalidad, $equipo, $tiempo);

            while ($sentencia->fetch()) {
                $clasificacion[] = [
                    "posicion"     => $posicion,
                    "dorsal"       => $dorsal,
                    "ciclista"     => $ciclista,
                    "nacionalidad" => $nacionalidad,
                    "equipo"       => $equipo,
                    "tiempo"       => $tiempo
                ];
            }

            return $clasificacion;

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en obtenerClasificacionEtapaIndividual: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null;
        $clasificacion = [];

        try {
            $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la consulta: " . $conexion->error);
            }

       
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $sentencia->bind_result($dorsal, $ciclista, $nacionalidad, $equipo, $totalSegundos, $tiempo);

            $posicion = 0;
            while ($sentencia->fetch()) {
                $posicion++;
                $clasificacion[] = [
                    "posicion"     => $posicion,
                    "dorsal"       => $dorsal,
                    "ciclista"     => $ciclista,
                    "nacionalidad" => $nacionalidad,
                    "equipo"       => $equipo,
                    "tiempo"       => $tiempo
                ];
            }

            return $clasificacion;

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en obtenerClasificacionGeneral: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null;

        try {
            $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
            if ($sentencia === false) {
                throw new Exception("Error al preparar la consulta: " . $conexion->error);
            }

            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $sentencia->bind_result($etapa, $idEquipo, $codigoUci, $equipo, $segundos);

            $equipos = [];     
            $contadores = [];  

            while ($sentencia->fetch()) {
                if (!isset($equipos[$idEquipo])) {
                    $equipos[$idEquipo] = [
                        "codigo_uci" => $codigoUci,
                        "equipo"     => $equipo,
                        "total"      => 0
                    ];
                }

                $clave = $etapa . "-" . $idEquipo;
                $contadores[$clave] = $contadores[$clave] ?? 0;

                
                if ($contadores[$clave] < 3) {
                    $equipos[$idEquipo]["total"] += $segundos;
                    $contadores[$clave]++;
                }
            }

            
            uasort($equipos, fn($a, $b) => $a["total"] <=> $b["total"]);

            $clasificacion = [];
            $posicion = 0;
            foreach ($equipos as $datos) {
                $posicion++;
                $clasificacion[] = [
                    "posicion"   => $posicion,
                    "codigo_uci" => $datos["codigo_uci"],
                    "equipo"     => $datos["equipo"],
                    "tiempo"     => $this->segundosATiempo($datos["total"])
                ];
            }

            return $clasificacion;

        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error MySQL en obtenerClasificacionEquipos: " . $e->getMessage());
        } finally {
            if ($sentencia !== null && $sentencia !== false) {
                $sentencia->close();
            }
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

    /* Convierte segundos enteros a "hh:mm:ss" */
    private function segundosATiempo(int $segundos): string
    {
        $horas = intdiv($segundos, 3600);
        $minutos = intdiv($segundos % 3600, 60);
        $seg = $segundos % 60;

        return sprintf("%02d:%02d:%02d", $horas, $minutos, $seg);
    }

} // Fin de la clase GestorBaseDatos
