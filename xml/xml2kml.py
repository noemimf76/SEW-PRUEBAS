"""
Generación de un archivo KML a partir de etapaEsquema.xml

Organización del programa:
    1. Leer etapaEsquema.xml y generar en memoria el árbol DOM
    2. Escribir etapa.kml
        - Prólogo: etiquetas de encabezado del KML y estilos de color
        - Coordenadas de la etapa (extraídas con expresiones XPath)
        - Epílogo: etiquetas de cierre del KML

Colores de los puntos:
    - Salida y meta -> rojo ->          ff0000ff
    - Puertos de montaña ->  verde ->   ff00ff00
    - Sprints intermedios -> azul   ->  ffff0000
    - Puntos anónimos -> amarillo  ->   ff00ffff
"""

import sys
import xml.etree.ElementTree as ET
from xml.sax.saxutils import escape


NS = {'e': 'http://www.uniovi.es/etapa'}

# Icono blanco que Google Earth tiñe con el <color> del estilo
ICONO = 'http://maps.google.com/mapfiles/kml/shapes/placemark_circle.png'

# id del estilo -> color KML (aabbggrr)
ESTILOS = {
    'rojo': 'ff0000ff',
    'verde': 'ff00ff00',
    'azul': 'ffff0000',
    'amarillo': 'ff00ffff',
}


class GeneradorKML:

    def cargarXML(self, archivoXML):
        """Función cargarXML(archivoXML)
            Devuelve la raíz del árbol DOM del archivo XML
        """
        try:
            arbol = ET.parse(archivoXML)

        except IOError:
            print('No se encuentra el archivo ', archivoXML)
            sys.exit(1)

        except ET.ParseError:
            print("Error procesando en el archivo XML = ", archivoXML)
            sys.exit(1)

        return arbol.getroot()


    def escribePrologo(self, archivo, nombre):
        """Función escribePrologo(archivo, nombre)
            Escribe las etiquetas de encabezado del archivo KML y los estilos de los puntos
        """
        archivo.write('<?xml version="1.0" encoding="UTF-8"?>\n')
        archivo.write('<kml xmlns="http://www.opengis.net/kml/2.2">\n')
        archivo.write('<Document>\n')
        archivo.write('    <name>' + escape(nombre) + '</name>\n')

        for idEstilo, color in ESTILOS.items():
            archivo.write('    <Style id="' + idEstilo + '">\n')
            archivo.write('        <IconStyle>\n')
            archivo.write('            <color>' + color + '</color>\n')
            archivo.write('            <scale>1.1</scale>\n')
            archivo.write('            <Icon>\n')
            archivo.write('                <href>' + ICONO + '</href>\n')
            archivo.write('            </Icon>\n')
            archivo.write('        </IconStyle>\n')
            archivo.write('    </Style>\n')


    def addPlacemark(self, archivo, nombre, descripcion, punto, modoAltitud, estilo):
        """Función addPlacemark(archivo, nombre, descripcion, punto, modoAltitud, estilo)
            Escribe un <Placemark> de tipo punto con el color del estilo indicado.
            Si nombre es None o vacío, el punto se escribe sin <name> (sin etiqueta)
        """
        archivo.write('    <Placemark>\n')
        if nombre:
            archivo.write('        <name>' + escape(nombre) + '</name>\n')
        archivo.write('        <description>' + escape(descripcion) + '</description>\n')
        archivo.write('        <styleUrl>#' + estilo + '</styleUrl>\n')
        archivo.write('        <Point>\n')
        archivo.write('            <altitudeMode>' + modoAltitud + '</altitudeMode>\n')
        archivo.write('            <coordinates>' + punto['lon'] + ',' + punto['lat'] + ',' + punto['alt'] + '</coordinates>\n')
        archivo.write('        </Point>\n')
        archivo.write('    </Placemark>\n')


    def addLineString(self, archivo, nombre, puntos, modoAltitud, color, ancho):
        """Función addLineString(archivo, nombre, puntos, modoAltitud, color, ancho)
            Escribe un <Placemark> con una línea que une la lista de puntos
        """
        archivo.write('    <Placemark>\n')
        archivo.write('        <name>' + escape(nombre) + '</name>\n')
        archivo.write('        <Style>\n')
        archivo.write('            <LineStyle>\n')
        archivo.write('                <color>' + color + '</color>\n')
        archivo.write('                <width>' + ancho + '</width>\n')
        archivo.write('            </LineStyle>\n')
        archivo.write('        </Style>\n')
        archivo.write('        <LineString>\n')
        archivo.write('            <extrude>0</extrude>\n')
        archivo.write('            <tessellate>1</tessellate>\n')
        archivo.write('            <altitudeMode>' + modoAltitud + '</altitudeMode>\n')
        archivo.write('            <coordinates>\n')
        for p in puntos:
            archivo.write('                ' + p['lon'] + ',' + p['lat'] + ',' + p['alt'] + '\n')
        archivo.write('            </coordinates>\n')
        archivo.write('        </LineString>\n')
        archivo.write('    </Placemark>\n')


    def escribeEpilogo(self, archivo):
        """Función escribeEpilogo(archivo)
            Escribe las etiquetas de cierre del archivo KML
        """
        archivo.write('</Document>\n')
        archivo.write('</kml>\n')


    def puntosXPath(self, raiz, expresionXPath, atributo=None):
        """Función puntosXPath(raiz, expresionXPath, atributo)
            Devuelve una lista de diccionarios con lon, lat, alt, nombre (si existe) y el valor
            del atributo indicado (categoria, tipo...) de los nodos que cumplen la expresión XPath.
        """
        lista = []
        for nodo in raiz.findall(expresionXPath, NS):
            nombre = nodo.find('e:nombre', NS)
            lista.append({
                'lon': nodo.find('e:longitud_coord', NS).text.strip(),
                'lat': nodo.find('e:latitud_coord', NS).text.strip(),
                'alt': nodo.find('e:altitud', NS).text.strip(),
                'nombre': nombre.text.strip() if nombre is not None else None,
                'atributo': nodo.get(atributo) if atributo else None,
            })
        return lista


    def generaKML(self, archivoXML, archivoKML):
        """Función generaKML(archivoXML, archivoKML)
            Lee archivoXML, genera su árbol DOM y escribe archivoKML
        """
        raiz = self.cargarXML(archivoXML)

        try:
            archivo = open(archivoKML, 'w', encoding='utf-8')

        except IOError:
            print('No se puede crear el archivo ', archivoKML)
            sys.exit(1)

        nombre = raiz.find('./e:nombre', NS).text.strip()

        salida = self.puntosXPath(raiz, './e:coordenadas_salida')
        puertos = self.puntosXPath(raiz, './e:hitos/e:puerto_montana', 'categoria')
        sprints = self.puntosXPath(raiz, './e:hitos/e:sprint', 'tipo')
        anonimos = self.puntosXPath(raiz, './e:puntos_anonimos/e:punto_anonimo')
        meta = self.puntosXPath(raiz, './e:coordenadas_meta')

        self.escribePrologo(archivo, nombre)

        # Salida y meta: rojo
        for p in salida:
            self.addPlacemark(archivo, 'Salida', 'Salida de la etapa', p, 'clampToGround', 'rojo')
        for p in meta:
            self.addPlacemark(archivo, 'Meta', 'Meta de la etapa', p, 'clampToGround', 'rojo')

        # Puertos de montaña: verde. Un puerto no tiene nombre en el XML, pero casi siempre
        # coincide con un punto anónimo con nombre: se aprovecha ese nombre.
        nombresPorCoordenada = {(a['lon'], a['lat']): a['nombre'] for a in anonimos if a['nombre']}
        for i, p in enumerate(puertos, start=1):
            nombrePuerto = nombresPorCoordenada.get((p['lon'], p['lat']), 'Puerto ' + str(i))
            categoria = p['atributo'].replace('_', ' ')
            self.addPlacemark(archivo, nombrePuerto, 'Puerto de montaña, ' + categoria,
                              p, 'clampToGround', 'verde')

        # Sprints: azul
        for i, p in enumerate(sprints, start=1):
            nombreSprint = nombresPorCoordenada.get((p['lon'], p['lat']), 'Sprint ' + str(i))
            self.addPlacemark(archivo, nombreSprint, 'Sprint ' + p['atributo'],
                              p, 'clampToGround', 'azul')

        # Puntos anónimos: amarillo (se omiten los que ya se han dibujado como puerto o sprint)
        yaDibujados = {(p['lon'], p['lat']) for p in puertos + sprints}
        for i, p in enumerate(anonimos, start=1):
            if (p['lon'], p['lat']) in yaDibujados:
                continue
            self.addPlacemark(archivo, None, 'Punto del recorrido',
                              p, 'clampToGround', 'amarillo')

        # Línea del recorrido: salida, puntos anónimos y meta (el color de la línea sí
        # va en LineStyle, en formato aabbggrr)
        self.addLineString(archivo, 'Recorrido', salida + anonimos + meta, 'clampToGround', 'ff0000ff', '5')

        self.escribeEpilogo(archivo)

        archivo.close()


    def main(self):
        """Genera etapa.kml a partir de etapaEsquema.xml"""

        self.generaKML('etapaEsquema.xml', 'etapa.kml')
        print('Archivo etapa.kml generado correctamente')

if __name__ == "__main__":
    GeneradorKML().main()