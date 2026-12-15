
class Etapa {

    constructor() {
        this.xml = "";
        this.arbol = null;
        const inputArchivo = document.getElementById("archivoXML");

        inputArchivo.addEventListener("change", () => {
            this.cargarArchivo();
        });
    }

    cargarArchivo() {
        const archivo = document.getElementById("archivoXML").files[0];

        if (!archivo) {
            return;
        }

        const lector = new FileReader();

        lector.onload = (evento) => {
            this.xml = evento.target.result;
            this.procesarXML();
        };

        lector.readAsText(archivo);
    }

    procesarXML() {

        this.arbol = $($.parseXML(this.xml));
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML();
        cargador.leerArchivoKML();


        this.limpiarSelector();
    }

    actualizarTitulo(){
        const numero = this.texto("etapa > numero");
        const salida = this.texto("etapa > salida");
        const meta = this.texto("etapa > meta");
        const fecha = this.texto("etapa > fecha");

        $("main > h2").text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral(){
        const section = $("<section></section>");
         section.append($("<h3></h3>").text("Datos"));

        const datos = $("<ul></ul>");
        datos.append($("<li></li>").text("Longitud: " + this.conUnidad("etapa > longitud")));
        datos.append($("<li></li>").text("Desnivel: " + this.conUnidad("etapa > desnivel")));
        datos.append($("<li></li>").text("Coordenadas de la salida: " + this.coordenadas("etapa > coordenadas_salida")));
        datos.append($("<li></li>").text("Coordenadas de la meta: " + this.coordenadas("etapa > coordenadas_meta")));
        datos.append($("<li></li>").text("Tiempo del ganador: " + this.formatearDuracion(this.texto("etapa > tiempo_ganador"))));
        section.append(datos);

        section.append($("<h4></h4>").text("Referencias"));

        const referencias = $("<ul></ul>");
        this.arbol.find("etapa > referencias > referencia").each((i, referencia) => {
            const url = $(referencia).text().trim();
            const enlace = $("<a></a>")
                .attr("href", url)
                .attr("target", "_blank")
                .text(url);
            referencias.append($("<li></li>").append(enlace));
        });
        section.append(referencias);

        $("main").append(section);
    }

    generarClasificaciones(){
        const section = $("<section></section>");
        section.append($("<h3></h3>").text("Clasificaciones"));

        this.añadirClasificacion(section, "Etapa",
            "clasificacion_etapa > corredor_etapa", "nombre_corredor", "equipo");
        this.añadirClasificacion(section, "General",
            "clasificacion_general > corredor_general", "nombre_corredor", "equipo");
        this.añadirClasificacion(section, "General por equipos",
            "clasificacion_equipos > equipo_posicion", "nombre_equipo", null);

        $("main").append(section);
    }

    añadirClasificacion(seccion, titulo, filas, campoNombre, campoEquipo) {
        const lista = $("<ol></ol>");

        this.arbol.find("etapa > " + filas).each((i, fila) => {
            const $fila = $(fila);
            let texto = $fila.children(campoNombre).text().trim();

            if (campoEquipo) {
                texto += " (" + $fila.children(campoEquipo).text().trim() + ")";
            }

            const diferencia = $fila.children("diferencia").text().trim();
            if (diferencia) {
                texto += " +" + this.formatearDuracion(diferencia);
            }

            lista.append($("<li></li>").text(texto));
        });

        seccion.append($("<h4></h4>").text(titulo), lista);
    }


    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        const numero = this.texto("etapa > numero");

        this.arbol.find("etapa > galeria_fotografias > fotografia").each((i, foto) => {
            const imagen = $("<img />")
                .attr("src", $(foto).text().trim())
                .attr("alt", "Fotografía " + (i + 1) + " de la etapa " + numero);
            seccion.append(imagen);
        });

        this.arbol.find("etapa > galeria_videos > video").each((i, video) => {
            const elemento = $("<video></video>")
                .attr("src", $(video).text().trim())
                .attr("controls", "controls");
            seccion.append(elemento);
        });

        this.arbol.find("etapa > galeria_sonidos > sonido").each((i, sonido) => {
            const elemento = $("<audio></audio>")
                .attr("src", $(sonido).text().trim())
                .attr("controls", "controls");
            seccion.append(elemento);
        });

        $("main").append(seccion);
    }

    generarAltimetria(){
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        const imagen = $("<img />")
                .attr("src", "xml/altimetria.svg")
                .attr("alt", "Gráfico de altimetría de la etapa " + this.texto("etapa > numero"));
        seccion.append(imagen);

        $("main").append(seccion);
    }

    limpiarSelector(){

        $("main > label").remove();
        $("main > input").remove();
    }
    // Métodos auxiliares

    texto(selector) {
        return this.arbol.find(selector).first().text().trim();
    }

    conUnidad(selector) {
        const elemento = this.arbol.find(selector).first();
        return elemento.text().trim() + " " + elemento.attr("unidad");
    }

    coordenadas(base) {
        return "longitud " + this.conUnidad(base + " > longitud_coord") +
            ", latitud " + this.conUnidad(base + " > latitud_coord") +
            ", altitud " + this.conUnidad(base + " > altitud");
    }


    // "PT2H40M35S" -> "2 h 40 min 35 s"
    formatearDuracion(iso) {
        const p = /^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/.exec(iso);
        if (!p) {
            return iso;
        }
        const partes = [];
        if (p[1]){
            partes.push(p[1] + " h");
        }
        if (p[2]) {
            partes.push(p[2] + " min");
        }
        if (p[3]) {
            partes.push(p[3] + " s");
        }
        return partes.join(" ");
    }



}
const etapa = new Etapa();

class CargadorKML{
    constructor(){
        this.ruta_kml = "xml/etapa.kml";
        this.xml = "";
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML(){
        fetch(this.ruta_kml)
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("No se pudo leer " + this.ruta_kml + " (" + respuesta.status + ")");
                }
                return respuesta.text();
            })
            .then(texto => {
                this.xml = texto;
                this.procesarArchivoKML();
                this.insertarCapaKML();
            })
            .catch(error => {
                console.error("Error al cargar el archivo KML:", error);
            });
    }

     procesarArchivoKML() {
        const kml = $($.parseXML(this.xml));

        const coordenadas = kml.find("LineString > coordinates").first().text().trim();

        this.puntos_kml = coordenadas.split(/\s+/).map(texto => {
            const [lon, lat, alt] = texto.split(",").map(Number);
            return { lon: lon, lat: lat, alt: alt };
        });

        // El primer punto del recorrido es el punto de salida
        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));

        const contenedor = $("<div></div>");
        seccion.append(contenedor);
        $("main").append(seccion);

       
        const mapa = L.map(contenedor[0]);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

       
        const ruta = this.puntos_kml.map(punto => [punto.lat, punto.lon]);

        const linea = L.polyline(ruta, { color: "red", weight: 4 }).addTo(mapa);

        L.marker([this.salida.lat, this.salida.lon])
            .addTo(mapa)
            .bindPopup("Salida de la etapa");

        mapa.fitBounds(linea.getBounds());
    }
}
