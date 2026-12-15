class Carrusel {

    constructor(busqueda) {
        this.busqueda = busqueda;   
        this.actual = 0;            
        this.maximo = 4;           
        this.fotos = [];            
    }

   
    getFotografias() {
    $.ajax({
        url: "https://api.flickr.com/services/feeds/photos_public.gne",
        method: "GET",
        dataType: "jsonp",
        jsonp: "jsoncallback",
        data: {
            tags: this.busqueda,
            tagmode: "any",
            format: "json"
        },
        success: this.procesarJSONFotografias.bind(this),
        error: function () {
            console.error("No se pudieron obtener las fotografías de Flickr");
        }
    });
}

    
    procesarJSONFotografias(datos) {
        this.fotos = [];
        for (let i = 0; i <= this.maximo && i < datos.items.length; i++) {
            const url = datos.items[i].media.m.replace("_m.jpg", "_z.jpg");
            this.fotos.push({ url: url, titulo: datos.items[i].title });
        }
        this.mostrarFotografias();
    }

    mostrarFotografias() {
        const foto = this.fotos[this.actual];

        const articulo = $("<article></article>");
        const encabezado = $("<h2></h2>").text("Instantáneas de LaVuelta");
        const imagen = $("<img />")
            .attr("src", foto.url)
            .attr("alt", "Fotografía de la Vuelta Ciclista a España 2026");

        articulo.append(encabezado, imagen);
        $("main").children().first().after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    } cambiarFotografia() {
        this.actual++;
        if (this.actual > this.maximo) {
            this.actual = 0;
        }
        $("article h2 + img").attr("src", this.fotos[this.actual].url);
    }
}

const carrusel = new Carrusel("La Vuelta 2026");
carrusel.getFotografias();