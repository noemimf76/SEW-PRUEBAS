
class Formulario {

    constructor() {
        this.puntuacion = 0;

        this.correctas = {
            numero: 4,
            fecha: "2026-08-25",
            salida: "andorra-la-vella",
            llegada: "andorra-la-vella",
            tipo: "media_montana",
            hitos: ["puerto_montana"],
            longitud: 104.8,
            desnivel: 2953
        };

        const boton = document.querySelector('form button[type="submit"]');

        boton.addEventListener('click', (evento) => {
            evento.preventDefault();
            this.analizar(evento);
        });
    }

    analizar(evento) {
        const form = evento.target.closest('form');
        this.puntuacion = 0;

        this.dureza = form.querySelector('input[name="range"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="nombre"]').value;

        const numero = form.querySelector('input[name="numero"]').value;
        if (Number(numero) === this.correctas.numero) this.puntuacion++;

       
        const fecha = form.querySelector('input[name="fecha"]').value;
        if (fecha === this.correctas.fecha) this.puntuacion++;

   
        const salida = form.querySelector('select[name="ciudad-salida"]').value;
        if (salida === this.correctas.salida) this.puntuacion++;

     
        const llegada = form.querySelector('select[name="ciudad-llegada"]').value;
        if (llegada === this.correctas.llegada) this.puntuacion++;

   
        const tipo = form.querySelector('input[name="tipo_etapa"]:checked')?.value;
        if (tipo === this.correctas.tipo) this.puntuacion++;

 
        const hitos = Array.from(
            form.querySelectorAll('input[name="hitos"]:checked')
        ).map(h => h.value).sort().join(',');

        if (hitos === [...this.correctas.hitos].sort().join(',')) {
            this.puntuacion++;
        }

      
        const longitud = form.querySelector('input[name="longitud"]').value;
        if (Number(longitud) === this.correctas.longitud) this.puntuacion++;

      
        const desnivel = form.querySelector('input[name="desnivel"]').value;
        if (Number(desnivel) === this.correctas.desnivel) this.puntuacion++;

        this.calificar();
    }

    calificar() {
        const parrafo = document.createElement('p');

        parrafo.textContent = `${this.usuario} has obtenido ${this.puntuacion} puntos,
        la dureza que has asignado a la etapa es ${this.dureza}
        y tu descripción ${this.descripcion}`;

        const form = document.querySelector('form');

        form.insertAdjacentElement('afterend', parrafo);
    }
}


const formulario = new Formulario();

