class Ciclista{
    constructor(dorsal, nacionalidad,nacionalidad_codigo,nombre, apellidos, fecha_nacimiento){
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidad_codigo = nacionalidad_codigo;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fecha_nacimiento = fecha_nacimiento;
    }

    getNombreCompleto(){
        return `${this.nombre} - ${this.apellidos}`;
    }

    getDorsal(){
        return this.dorsal;
    }

    getInformacionAdicional(){
        return `${this.fecha_nacimiento}, ${this.nacionalidad}`;
    }
}
class Equipo{
    constructor(nombreEquipo, codigoUCI, pais){
        this.nombreEquipo = nombreEquipo;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
        this.gerente ="";
        this.categoria ="";
        this.paginaWeb ="";
        this.alineacion = [];
    }

    rellenarAtributos(gerente, categoria, paginaWeb){
        this.gerente = gerente;
        this.categoria = categoria;
        this.paginaWeb = paginaWeb;
    }

    datosBasicos(){
        return `${this.nombreEquipo} (${this.codigoUCI})`; 
    }

    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        return `<ul> 
            <li> Nombre del director: ${this.gerente}</li>
            <li> Categoría del equipo: ${this.categoria} </li>
            </ul>`;
    }

    getPaginaWeb() {
        const primeraSeccion = document.querySelector('section') || document.body;
        const nuevoParrafo = document.createElement('p');
        nuevoParrafo.innerHTML = `Página web oficial: <a href="${this.paginaWeb}">Página oficial del equipo en La Vuelta 2026</a>`;
        primeraSeccion.appendChild(nuevoParrafo);
    }

    async leerEquipo(){
        try {
            const respuesta = await fetch('js/recursos/lavuelta.json');

            if (!respuesta.ok) {
                throw new Error(`Error en la petición: ${respuesta.statusText}`);
            }

            const datos = await respuesta.json();

            const equipoFiltrado = datos.equipos.find(
                equipo => equipo.codigo_uci === this.codigoUCI
            );

            if (equipoFiltrado) {
                this.alinearCiclistas(equipoFiltrado);
            } else {
                console.warn(`No se encontró ningún equipo con el código UCI: ${this.codigoUCI}`);
            }
        } catch (error) {
            console.error("Hubo un problema al leer el equipo:", error);
        }
    }

    alinearCiclistas(infoEquipo){
        this.alineacion = [];

        infoEquipo.corredores.forEach(c => {
            const ciclista = new Ciclista(
                c.dorsal,
                c.nacionalidad,
                c.nacionalidad_codigo,
                c.nombre,
                c.apellidos,
                c.fecha_nacimiento
            );
            this.alineacion.push(ciclista);
        });
    }

    mostrarAlineacion(){

        const ordenados = this.alineacion.slice().sort((a, b) => Number(a.getDorsal()) - Number(b.getDorsal()));

        const seccion = document.createElement('section');

        const titulo = document.createElement('h3');
        titulo.textContent = 'Alineación de corredores';
        seccion.appendChild(titulo);

        ordenados.forEach(ciclista => {
            const articulo = `
                <article>
                    <h4>${ciclista.getNombreCompleto()}</h4>
                    <img src="multimedia/icono_ciclista.png" alt="icono de ciclista genérico" />
                    <p>Dorsal: ${ciclista.getDorsal()}</p>
                    <p>${ciclista.getInformacionAdicional()}</p>
                </article>`;
            seccion.insertAdjacentHTML('beforeend', articulo);
        });

        const seccionEquipo = document.querySelector('section.seccion-equipo');
        if (seccionEquipo) {
            seccionEquipo.insertAdjacentElement('afterend', seccion);
        } else {
            document.body.appendChild(seccion);
        }
    }
}


const miEquipo = new Equipo("Team Picnic-PostNL", "TPP", "Países Bajos");

miEquipo.rellenarAtributos(
    "West Phil", 
    "UCI WorldTeam", 
    "https://www.lavuelta.es/es/equipo/TPP/team-picnic-postnl"
);

const seccionEquipo = document.createElement('section');
seccionEquipo.className = 'seccion-equipo';


const h3Equipo = document.createElement('h3');
h3Equipo.textContent = `${miEquipo.datosBasicos()} , ${miEquipo.getPais()}`;
seccionEquipo.appendChild(h3Equipo);

seccionEquipo.insertAdjacentHTML('beforeend', miEquipo.getInformacionSecundaria());

const h2s = document.querySelectorAll('h2');
let h2Equipo = null;

h2s.forEach(h2 => {
    if (h2.textContent.toLowerCase().includes('team picnic postnl')) {
        h2Equipo = h2;
    }
});

if (h2Equipo) {
    h2Equipo.insertAdjacentElement('afterend', seccionEquipo);
} else {
    document.body.appendChild(seccionEquipo);
}
miEquipo.getPaginaWeb();

miEquipo.leerEquipo().then(() => miEquipo.mostrarAlineacion());
