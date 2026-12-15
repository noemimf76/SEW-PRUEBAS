class Buscador {
  constructor() {
    const iconoLupa = document.querySelector('search label img');
    const inputBusqueda = document.getElementById('busqueda');

    if (iconoLupa) {
      iconoLupa.addEventListener('click', this.buscar.bind(this));
    }

    if (inputBusqueda) {
      inputBusqueda.addEventListener('keypress', (event) => {
        if (event.key === 'Enter') {
          this.buscar(event);
        }
      });
    }
  }

  buscar(event) {
    this.limpiar_busqueda();
   

    const inputBusqueda = document.getElementById('busqueda');
    const textoBusqueda = inputBusqueda ? inputBusqueda.value.trim() : '';

    if (textoBusqueda !== '') {
      const escapado = textoBusqueda.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      const regexp = new RegExp(escapado, 'gi');
      const resultados = [];

      const walker = document.createTreeWalker(
        document.querySelector('body'),
        NodeFilter.SHOW_TEXT
      );

      let nodoActual = walker.nextNode();
      while (nodoActual !== null) {
        regexp.lastIndex = 0;
        if (regexp.test(nodoActual.textContent)) {
          resultados.push(nodoActual);
        }
        nodoActual = walker.nextNode();
      }

      resultados.forEach(node => {
        const partes = node.textContent.split(new RegExp(`(${escapado})`, 'gi'));
        node.replaceWith(...partes.map((parte, indice) => {
          if (indice % 2 === 0) return document.createTextNode(parte);
          const marca = document.createElement('mark');
          marca.textContent = parte;
          return marca;
        }));
      });

      const primeraMarca = document.querySelector('mark');
      if (primeraMarca) {
        primeraMarca.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
      
    }
  }

  limpiar_busqueda() {
    const marcas = document.querySelectorAll('mark');
    marcas.forEach(marca => {
      marca.replaceWith(document.createTextNode(marca.textContent));
    });
    document.querySelector('body').normalize();
  }
}

new Buscador();
