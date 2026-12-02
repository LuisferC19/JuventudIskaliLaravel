import os
import urllib.request

from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

BASE = "https://raw.githubusercontent.com/google/fonts/main/ofl/"
OUT = "resources/fonts"
TMP = os.path.join(OUT, "_tmp")
os.makedirs(TMP, exist_ok=True)


def bajar(ruta, nombre):
    destino = os.path.join(TMP, nombre)
    urllib.request.urlretrieve(BASE + ruta, destino)
    return destino


def normalizar(fuente, salida):
    # dompdf infla el interlineado con las metricas originales; se fijan valores compactos
    h, o = fuente["hhea"], fuente["OS/2"]
    h.ascent, h.descent, h.lineGap = 900, -300, 0
    o.sTypoAscender, o.sTypoDescender, o.sTypoLineGap = 900, -300, 0
    o.usWinAscent, o.usWinDescent = 900, 300
    fuente.save(os.path.join(OUT, salida))
    print("listo", salida)


for n in ["Regular", "Medium", "SemiBold", "Bold"]:
    normalizar(
        TTFont(bajar(f"poppins/Poppins-{n}.ttf", f"Poppins-{n}.ttf")),
        f"Poppins-{n}.ttf",
    )

fre = bajar("fredoka/Fredoka%5Bwdth%2Cwght%5D.ttf", "Fredoka-var.ttf")
for nombre, w in [("Medium", 500), ("Bold", 700)]:
    normalizar(
        instancer.instantiateVariableFont(TTFont(fre), {"wght": w, "wdth": 100}),
        f"Fredoka-{nombre}.ttf",
    )

dan = bajar("dancingscript/DancingScript%5Bwght%5D.ttf", "DancingScript-var.ttf")
for nombre, w in [("SemiBold", 600), ("Bold", 700)]:
    normalizar(
        instancer.instantiateVariableFont(TTFont(dan), {"wght": w}),
        f"DancingScript-{nombre}.ttf",
    )

for f in os.listdir(TMP):
    os.remove(os.path.join(TMP, f))
os.rmdir(TMP)
