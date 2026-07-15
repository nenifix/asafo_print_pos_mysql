"""Rasterize the project SVG into a multi-resolution Windows icon."""

from pathlib import Path

from PIL import Image
from PyQt6.QtCore import QByteArray, QRectF
from PyQt6.QtGui import QGuiApplication, QImage, QPainter
from PyQt6.QtSvg import QSvgRenderer


root = Path(__file__).resolve().parent.parent
app = QGuiApplication([])
svg = (root / "icon.svg").read_bytes()
renderer = QSvgRenderer(QByteArray(svg))
if not renderer.isValid():
    raise SystemExit("icon.svg could not be rendered")

png = root / "installer" / "asafo_pos.png"
canvas = QImage(256, 256, QImage.Format.Format_ARGB32)
canvas.fill(0)
painter = QPainter(canvas)
renderer.render(painter, QRectF(0, 0, 256, 256))
painter.end()
if not canvas.save(str(png), "PNG"):
    raise SystemExit("Unable to write the PNG icon")

with Image.open(png) as image:
    image.save(
        root / "installer" / "asafo_pos.ico",
        format="ICO",
        sizes=[(16, 16), (24, 24), (32, 32), (48, 48), (64, 64), (128, 128), (256, 256)],
    )
