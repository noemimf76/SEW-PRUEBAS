class Ciudad {

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.poblacion = 0;
        this.coordenadas = { lat: 0, lng: 0 };
    }

    rellenarAtributos(poblacion, coordenadas) {
        this.poblacion = poblacion;
        this.coordenadas = coordenadas;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul>
            <li>Gentilicio: ${this.gentilicio}</li>
            <li>Población: ${this.poblacion.toLocaleString()} habitantes</li>
        </ul>`;
    }

    escribeCoordenadas() {

        const primeraSeccion = document.querySelector('section') || document.body;
        
        const nuevoParrafo = document.createElement('p');
        nuevoParrafo.textContent = `Coordenadas centrales de ${this.nombre}: Latitud ${this.coordenadas.lat}, Longitud ${this.coordenadas.lng}`;
        
        primeraSeccion.appendChild(nuevoParrafo);
    }

    getMeteorologia() {
        $.ajax({
            url: "https://api.openweathermap.org/data/2.5/weather",
            method: "GET",
            dataType: "xml",
            data: {
                lat: this.coordenadas.lat,
                lon: this.coordenadas.lng,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: "9a648324a5c9be153b62d80d940fd40a"
            },
            success: this.procesarXML.bind(this),
            error: function () {
                console.error("No se pudo obtener la información meteorológica");
            }
        });
    }

    procesarXML(xml) {
        const datos = $(xml);

        const aHoraLocal = function (iso) {
            return new Date(iso + "Z").toLocaleTimeString("es-ES", {
                hour: "2-digit",
                minute: "2-digit",
                timeZone: "Europe/Madrid"
            });
        };

        const meteo = {
            temperatura: datos.find("temperature").attr("value"),
            sensacion: datos.find("feels_like").attr("value"),
            humedad: datos.find("humidity").attr("value"),
            presion: datos.find("pressure").attr("value"),
            velocidadViento: datos.find("wind speed").attr("value"),
            direccionViento: datos.find("wind direction").attr("value"),
            amanecer: aHoraLocal(datos.find("sun").attr("rise")),
            atardecer: aHoraLocal(datos.find("sun").attr("set")),
            icono: datos.find("weather").attr("icon")
        };

        this.mostrarMeteorologia(meteo);
    }

    mostrarMeteorologia(meteo) {
        const fecha = new Date().toLocaleDateString("es-ES", {
            day: "2-digit", month: "2-digit", year: "numeric"
        });

        const seccion = $("<section></section>");
        const encabezado = $("<h3></h3>").text("El tiempo meteorológico hoy (" + fecha + ")");
        const icono = $("<img />")
            .attr("src", "https://openweathermap.org/img/wn/" + meteo.icono + "@2x.png")
            .attr("alt", "Icono de las condiciones meteorológicas actuales");

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Temperatura: " + meteo.temperatura + " °C"));
        lista.append($("<li></li>").text("Sensación térmica: " + meteo.sensacion + " °C"));
        lista.append($("<li></li>").text("Humedad: " + meteo.humedad + " %"));
        lista.append($("<li></li>").text("Presión atmosférica: " + meteo.presion + " hPa"));
        lista.append($("<li></li>").text("Velocidad del viento: " + meteo.velocidadViento + " m/s"));
        lista.append($("<li></li>").text("Dirección del viento: " + meteo.direccionViento + "°"));
        lista.append($("<li></li>").text("Salida del sol: " + meteo.amanecer));
        lista.append($("<li></li>").text("Puesta del sol: " + meteo.atardecer));

        seccion.append(encabezado, icono, lista);
        $("main").append(seccion);   
    }
}

const miCiudad = new Ciudad("Andorra La Vella", "España", "Andorrano/a");
miCiudad.rellenarAtributos(24.884 , { lat: 42.50779, lng: 1.52109 });


const seccion = document.createElement('section');
seccion.className = 'seccion-ciudad';


const h3 = document.createElement('h3');
h3.textContent = `${miCiudad.getCiudad()} (${miCiudad.getPais()})`;
seccion.appendChild(h3);

seccion.insertAdjacentHTML('beforeend', miCiudad.getInformacionSecundaria());

const h2s = document.querySelectorAll('h2');
let h2Meteorologia = null;

h2s.forEach(h2 => {
    if (h2.textContent.toLowerCase().includes('meteorología')) {
        h2Meteorologia = h2;
    }
});

if (h2Meteorologia) {
    h2Meteorologia.insertAdjacentElement('afterend', seccion);
} else {
    document.body.appendChild(seccion);
}

miCiudad.escribeCoordenadas();
miCiudad.getMeteorologia();