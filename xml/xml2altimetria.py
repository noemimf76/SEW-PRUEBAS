# -*- coding: utf-8 -*-
"""
xml2altimetria.py
Genera el archivo altimetria.svg a partir
de etapaEsquema.xml usando expresiones XPath y programación orientada a objetos.
"""
import xml.etree.ElementTree as ET
from xml.sax.saxutils import escape

class Svg:
    """Escribe un archivo SVG (cabecera, elementos gráficos y cierre)."""

    def __init__(self, ancho, alto):
        self.ancho = ancho
        self.alto = alto
        self.elementos = []

    def polilinea(self, puntos, relleno, trazo, grosor=1.5):
        pts = " ".join(f"{x:.2f},{y:.2f}" for x, y in puntos)
        self.elementos.append(
            f'<polyline points="{pts}" fill="{relleno}" stroke="{trazo}" '
            f'stroke-width="{grosor}" stroke-linejoin="round" />')

    def linea(self, x1, y1, x2, y2, color="#999", grosor=1, discontinua=False):
        dash = ' stroke-dasharray="4,3"' if discontinua else ""
        self.elementos.append(
            f'<line x1="{x1:.2f}" y1="{y1:.2f}" x2="{x2:.2f}" y2="{y2:.2f}" '
            f'stroke="{color}" stroke-width="{grosor}"{dash} />')

    def rectangulo(self, x, y, ancho, alto, relleno, radio=0):
        self.elementos.append(
            f'<rect x="{x:.2f}" y="{y:.2f}" width="{ancho}" height="{alto}" '
            f'rx="{radio}" fill="{relleno}" />')

    def texto(self, x, y, contenido, tam=12, ancla="start", color="#222",
              negrita=False, rotacion=0):
        peso = ' font-weight="bold"' if negrita else ""
        giro = f' transform="rotate({rotacion} {x:.2f} {y:.2f})"' if rotacion else ""
        self.elementos.append(
            f'<text x="{x:.2f}" y="{y:.2f}" font-family="Arial, sans-serif" '
            f'font-size="{tam}" text-anchor="{ancla}" fill="{color}"{peso}{giro}>'
            f'{escape(contenido)}</text>')

    def escribir(self, nombreArchivo):
        with open(nombreArchivo, "w", encoding="utf-8") as f:
            f.write('<?xml version="1.0" encoding="UTF-8"?>\n')
            f.write(f'<svg xmlns="http://www.w3.org/2000/svg" version="1.1" '
                    f'width="{self.ancho}" height="{self.alto}" '
                    f'viewBox="0 0 {self.ancho} {self.alto}">\n')
            f.write(f'<rect width="{self.ancho}" height="{self.alto}" fill="white" />\n')
            for elemento in self.elementos:
                f.write(elemento + "\n")
            f.write('</svg>\n')


class Altimetria:
    """Lee etapaEsquema.xml con XPath y dibuja el perfil en altimetria.svg."""

    NS = {"e": "http://www.uniovi.es/etapa"}

    # Dimensiones y márgenes del dibujo
    ANCHO, ALTO = 1000, 620
    MI, MD, MS, MINF = 80, 80, 260, 70

    COLOR_PERFIL = "#d9391f"
    COLOR_TRAZO = "#8c1d0c"

    # Insignia: símbolo -> (color de fondo, color del texto)
    INSIGNIAS = {
        "S": ("#3bb0d8", "white"),
        "M": ("#e8372c", "white"),
        "SP": ("#dfe34a", "#333"),
    }
    INSIGNIA_PUERTO = ("#b565c7", "white")

    def __init__(self, archivoXml="etapaEsquema.xml", archivoSvg="altimetria.svg"):
        self.archivoXml = archivoXml
        self.archivoSvg = archivoSvg
        self.raiz = ET.parse(archivoXml).getroot()
        self.puntos = []   # (distancia, altitud, nombre o None)
        self.hitos = {}    # distancia -> símbolo de la insignia ("1", "3", "SP",etc)
        self.total = 0.0
        self.altMax = 0.0
        self.yMax = 0.0

    # Lectura de datos mediante XPath 
    def valor(self, xpath, base=None):
        """Devuelve el texto del primer elemento que cumple la expresión XPath."""
        elemento = (base if base is not None else self.raiz).find(xpath, self.NS)
        return elemento.text.strip() if elemento is not None and elemento.text else None

    def leerHitos(self):
        for puerto in self.raiz.findall(".//e:hitos/e:puerto_montana", self.NS):
            distancia = float(self.valor("e:distancia", puerto))
            self.hitos[distancia] = puerto.get("categoria", "").split("_")[0]
        for sprint in self.raiz.findall(".//e:hitos/e:sprint", self.NS):
            distancia = float(self.valor("e:distancia", sprint))
            self.hitos[distancia] = "SP"

    def leerPerfil(self):
        self.total = float(self.valor("e:longitud"))
        altSalida = float(self.valor("e:coordenadas_salida/e:altitud"))
        altMeta = float(self.valor("e:coordenadas_meta/e:altitud"))

        intermedios = []
        for p in self.raiz.findall(".//e:puntos_anonimos/e:punto_anonimo", self.NS):
            distancia = float(self.valor("e:distancia", p))
            altitud = float(self.valor("e:altitud", p))
            intermedios.append((distancia, altitud, self.valor("e:nombre", p)))
        intermedios.sort(key=lambda t: t[0])

        self.puntos = [(0.0, altSalida, None)] + intermedios + [(self.total, altMeta, None)]
        self.altMax = max(p[1] for p in self.puntos)
        self.yMax = (int(self.altMax // 200) + 1) * 200  # múltiplo de 200 por encima del máximo

    # Conversión a coordenadas SVG 
    def x(self, distancia):
        return self.MI + distancia / self.total * (self.ANCHO - self.MI - self.MD)

    def y(self, altitud):
        return (self.ALTO - self.MINF) - altitud / self.yMax * (self.ALTO - self.MS - self.MINF)

    @staticmethod
    def formatearAltitud(altitud):
        return f"{altitud:,.0f}".replace(",", ".")

    # Dibujo 
    def dibujarEscalaVertical(self, svg):
        for alt in range(0, int(self.yMax) + 1, 200):
            svg.linea(self.MI, self.y(alt), self.ANCHO - self.MD, self.y(alt),
                      color="#ddd", discontinua=True)
            svg.texto(self.MI - 6, self.y(alt) + 4, str(alt), tam=10, ancla="end")

    def dibujarPerfil(self, svg):
        base = self.y(0)
        vertices = [(self.x(d), self.y(a)) for d, a, _ in self.puntos]
        # Se cierra la polilínea por el suelo para poder rellenarla
        cerrada = [(self.x(0), base)] + vertices + [(self.x(self.total), base), (self.x(0), base)]
        svg.polilinea(cerrada, self.COLOR_PERFIL, self.COLOR_TRAZO)

    def dibujarInsignia(self, svg, px, simbolo):
        """Insignia (S, M, SP o categoría del puerto) sobre la línea vertical."""
        fondo, letra = self.INSIGNIAS.get(simbolo, self.INSIGNIA_PUERTO)
        svg.rectangulo(px - 13, self.MS - 38, 26, 30, fondo, radio=6)
        svg.texto(px, self.MS - 17, simbolo, tam=15, ancla="middle", color=letra, negrita=True)

    def dibujarHitos(self, svg):
        base = self.y(0)
        yEtiqueta = self.MS - 50
        for distancia, altitud, nombre in self.puntos:
            if not nombre:
                continue
            px, py = self.x(distancia), self.y(altitud)
            # Línea vertical desde la etiqueta hasta el punto del perfil
            svg.linea(px, self.MS - 8, px, py, color="#333", grosor=1)
            # Texto vertical con el nombre y la altitud
            svg.texto(px + 4, yEtiqueta if distancia in self.hitos else self.MS - 12,
                      f"{nombre} / {self.formatearAltitud(altitud)} m",
                      tam=13, negrita=True, rotacion=-90)
            # Insignia solo si el punto es un hito (puerto, sprint...)
            if distancia in self.hitos:
                self.dibujarInsignia(svg, px, self.hitos[distancia])
            # Marca y kilómetro en el eje horizontal
            svg.linea(px, base, px, base + 6, color="#333")
            svg.texto(px, base + 20, f"{distancia:g}", tam=11, ancla="middle")

    def dibujarEjeHorizontal(self, svg):
        base = self.y(0)
        svg.linea(self.MI, base, self.ANCHO - self.MD, base, color="#333", grosor=1.5)
        svg.texto(self.x(0), base + 20, "0", tam=11, ancla="middle")
        svg.texto(self.x(self.total), base + 20, f"{self.total:g} km", tam=11, ancla="middle")
        svg.linea(self.x(0), base, self.x(0), base + 6, color="#333")
        svg.linea(self.x(self.total), base, self.x(self.total), base + 6, color="#333")

    def dibujarSalidaMeta(self, svg):
        base = self.y(0)
        salida = self.valor("e:salida").upper()
        meta = self.valor("e:meta").upper()
        altSalida = self.puntos[0][1]
        altMeta = self.puntos[-1][1]
        # Insignias S y M con su línea hasta el perfil
        svg.linea(self.x(0), self.MS - 8, self.x(0), self.y(altSalida), color="#333")
        svg.linea(self.x(self.total), self.MS - 8, self.x(self.total), self.y(altMeta), color="#333")
        self.dibujarInsignia(svg, self.x(0), "S")
        self.dibujarInsignia(svg, self.x(self.total), "M")
        # Leyenda
        svg.texto(28, base - 8, f"{salida} / {self.formatearAltitud(altSalida)} m",
                  tam=15, negrita=True, rotacion=-90)
        svg.texto(self.ANCHO - 22, base - 8, f"{meta} / {self.formatearAltitud(altMeta)} m",
                  tam=15, negrita=True, rotacion=-90)

    def dibujarDesnivel(self, svg):
        desnivel = self.formatearAltitud(float(self.valor("e:desnivel")))
        svg.texto(self.ANCHO / 2, self.ALTO - 15, f"Desnivel positivo: {desnivel} m",
                  tam=15, ancla="middle", negrita=True)

    # Proceso completo 
    def generar(self):
        self.leerHitos()
        self.leerPerfil()
        svg = Svg(self.ANCHO, self.ALTO)
        self.dibujarEscalaVertical(svg)
        self.dibujarPerfil(svg)
        self.dibujarEjeHorizontal(svg)
        self.dibujarHitos(svg)
        self.dibujarSalidaMeta(svg)
        self.dibujarDesnivel(svg)
        svg.escribir(self.archivoSvg)
        print(f"Archivo {self.archivoSvg} generado correctamente.")


if __name__ == "__main__":
    Altimetria("etapaEsquema.xml", "altimetria.svg").generar()