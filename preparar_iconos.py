from pathlib import Path

from PIL import Image, ImageOps


ROOT = Path(__file__).resolve().parent
ICON_DIR = ROOT / "public" / "iconos"
BACKUP_DIR = ROOT / "storage" / "app" / "iconos-originales"
TARGET_SIZE = (64, 64)


def preparar():
    BACKUP_DIR.mkdir(parents=True, exist_ok=True)
    if not ICON_DIR.exists():
        raise SystemExit(f"No existe la carpeta de iconos: {ICON_DIR}")

    optimizados = 0
    for source in sorted(ICON_DIR.glob("*.png")):
        backup = BACKUP_DIR / source.name
        if not backup.exists():
            backup.write_bytes(source.read_bytes())

        with Image.open(source) as image:
            image = ImageOps.contain(image.convert("RGBA"), TARGET_SIZE)
            canvas = Image.new("RGBA", TARGET_SIZE, (0, 0, 0, 0))
            canvas.alpha_composite(
                image,
                ((TARGET_SIZE[0] - image.width) // 2, (TARGET_SIZE[1] - image.height) // 2),
            )
            canvas = canvas.quantize(colors=128, method=Image.FASTOCTREE).convert("RGBA")
            canvas.save(source, format="PNG", optimize=True)
            optimizados += 1

    total_kb = sum(path.stat().st_size for path in ICON_DIR.glob("*.png")) / 1024
    print(f"{optimizados} iconos optimizados a 64x64; total: {total_kb:.1f} KB")


if __name__ == "__main__":
    preparar()
