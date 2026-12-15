class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.apiToken = "bRyRbs6vRuo8FU4l2VMKqonHgV8sZimM3f2sSPnD";
        this.url = "https://api.thenewsapi.com/v1/news/all?api_token=" + this.apiToken +
            "&language=es&limit=5&search=";
        this.seccion = null;
    }

    crearSeccion() {
        if (this.seccion === null) {
            this.seccion = $("<section></section>").append($("<h2></h2>").text("Noticias"));
            $("main").append(this.seccion);
        }
        return this.seccion;
    }

  
    buscar() {
        this.crearSeccion();
        return fetch(this.url + encodeURIComponent(this.busqueda))
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status + " al consultar TheNewsApi");
                }
                return respuesta.json();
            })
            .then(json => this.procesarInformacion(json))
            .catch(error => this.mostrarError(error));
    }

   
    procesarInformacion(json) {
        const noticias = json.data;

        if (!noticias || noticias.length === 0) {
            this.seccion.append(
                $("<p></p>").text("No se han encontrado noticias.")
            );
            return;
        }

        noticias.forEach(noticia => {
            const encabezado = $("<h3></h3>")
                .text(noticia.title);

            const parrafo = $("<p></p>")
                .text(noticia.description);

            const enlace = $("<a></a>")
                .attr("href", noticia.url)
                .attr("target", "_blank")
                .text("Leer noticia completa en " + noticia.source);

            this.seccion.append(encabezado, parrafo, enlace);
        });
    }

    mostrarError(error) {
        console.error(error);
        this.seccion.append($("<p></p>").text("No se han podido obtener las noticias."));
    }
}
const noticias = new Noticias("Vuelta a España 2026 POSTNL PICNIC");
noticias.buscar();