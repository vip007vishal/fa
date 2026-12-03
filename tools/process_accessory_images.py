"""
FOX APPARELS - offline accessory asset processor.

Processes user-supplied accessory images in accessories/ and licensed sourced
assets in accessories/sourced/ (never modifying originals), ensures genuine
alpha transparency (removing white/grey/checkerboard backgrounds via border
flood-fill), writes WebP cutouts to public/assets/images/accessories/, and
regenerates app/Database/Seeds/accessory_manifest.json.

Run from project root:  python tools/process_accessory_images.py
"""
import collections
import json
import os
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ACC_DIR = os.path.join(ROOT, 'accessories')
PUBLIC = os.path.join(ROOT, 'public')
MANIFEST = os.path.join(ROOT, 'app', 'Database', 'Seeds', 'accessory_manifest.json')
MAX_EDGE = 1200

# (relative_path_under_accessories, subcategory, name, slug, colour_slug, price, source_url, licence_type, description)
ITEMS = [
    (
        'elegant-black-gold-sunglasses-stylish-accessory.png',
        'sunglasses',
        'Black & Gold Club Sunglasses',
        'black-gold-club-sunglasses',
        'black',
        6490,
        'user-supplied:accessories/elegant-black-gold-sunglasses-stylish-accessory.png',
        'User-supplied Commercial Asset',
        'Architectural browline sunglasses crafted with black acetate rims, brushed gold bridge and tinted UV lenses.',
    ),
    (
        'sunglasses.png',
        'sunglasses',
        'Obsidian Round Frame Sunglasses',
        'obsidian-round-sunglasses',
        'black',
        6990,
        'user-supplied:accessories/sunglasses.png',
        'User-supplied Commercial Asset',
        'Softly rounded dark acetate frames accented with slim champagne-gold temples and nose bridge.',
    ),
    (
        'aviator-sunglasses-golden-frame-blue-lenses-stylish-summer-accessory_191095-79352.avif',
        'sunglasses',
        'Gold Aviator Blue-Lens Sunglasses',
        'gold-aviator-sunglasses',
        'gold',
        7490,
        'user-supplied:accessories/aviator-sunglasses-golden-frame-blue-lenses-stylish-summer-accessory_191095-79352.avif',
        'User-supplied Commercial Asset',
        'Double-bridge gold metal aviator frames paired with deep cobalt-tinted protective lenses.',
    ),
    (
        'stylish-black-cat-eye-sunglasses_191095-79327.avif',
        'sunglasses',
        'Sculpted Cat-Eye Sunglasses',
        'sculpted-cat-eye-sunglasses',
        'black',
        6290,
        'user-supplied:accessories/stylish-black-cat-eye-sunglasses_191095-79327.avif',
        'User-supplied Commercial Asset',
        'Polished obsidian cat-eye frames with sculpted temples and graduated smoke lenses.',
    ),
    (
        'elegant-watch-with-silver-golden-chain-isolated.png',
        'watches',
        'Two-Tone Atelier Dress Watch',
        'two-tone-atelier-watch',
        'gold',
        14990,
        'user-supplied:accessories/elegant-watch-with-silver-golden-chain-isolated.png',
        'User-supplied Commercial Asset',
        'Brushed stainless steel and gold-plated link bracelet watch with fluted bezel and silver sunburst dial.',
    ),
    (
        'download (2).jpg',
        'watches',
        'Chronograph Skeleton Watch',
        'chronograph-skeleton-watch',
        'white',
        16490,
        'user-supplied:accessories/download (2).jpg',
        'User-supplied Commercial Asset',
        'Open-worked mechanical skeleton dial housed in a polished steel case with an ivory alligator-embossed strap.',
    ),
    (
        'download (34).avif',
        'watches',
        'Silver Minimalist Dress Watch',
        'silver-minimalist-watch',
        'grey',
        12490,
        'user-supplied:accessories/download (34).avif',
        'User-supplied Commercial Asset',
        'Slim brushed-steel dress watch with a clean ivory baton dial and integrated five-link bracelet.',
    ),
    (
        'white-watch-resting-white-surface_862489-23725.avif',
        'watches',
        'Ivory Minimalist Watch',
        'ivory-minimalist-watch',
        'white',
        11490,
        'user-supplied:accessories/white-watch-resting-white-surface_862489-23725.avif',
        'User-supplied Commercial Asset',
        'Matte-finish minimalist timepiece with crisp linear indices and a smooth ivory leather strap.',
    ),
    (
        'minimalist-analog-wristwatch-with-black-leather-strap-displayed-against-clean-white-background_1107960-7974.avif',
        'watches',
        'Black Leather Analog Watch',
        'black-leather-analog-watch',
        'black',
        11990,
        'user-supplied:accessories/minimalist-analog-wristwatch-with-black-leather-strap-displayed-against-clean-white-background_1107960-7974.avif',
        'User-supplied Commercial Asset',
        'Classic silver-cased analog dress watch paired with a stitched black calfskin strap.',
    ),
    (
        'sourced/cognac-leather-belt.jpg',
        'leather',
        'Burnished Cognac Leather Belt',
        'burnished-cognac-belt',
        'brown',
        4490,
        'studio-generated:accessories/sourced/cognac-leather-belt.jpg',
        'FOX Atelier Proprietary Studio Asset',
        'Full-grain burnished cognac leather dress belt finished with a brushed champagne-gold buckle.',
    ),
    (
        'sourced/espresso-bifold-wallet.jpg',
        'leather',
        'Espresso Calfskin Bifold Wallet',
        'espresso-calfskin-wallet',
        'brown',
        4990,
        'studio-generated:accessories/sourced/espresso-bifold-wallet.jpg',
        'FOX Atelier Proprietary Studio Asset',
        'Pebbled espresso-brown calfskin bifold wallet with tonal saddle stitching and six card slots.',
    ),
    (
        'sourced/cashmere-silk-scarf.jpg',
        'other',
        'Ivory & Espresso Cashmere Scarf',
        'ivory-espresso-cashmere-scarf',
        'beige',
        5490,
        'studio-generated:accessories/sourced/cashmere-silk-scarf.jpg',
        'FOX Atelier Proprietary Studio Asset',
        'Fine-weave cashmere and silk scarf in warm ivory and espresso with delicate hand-twisted fringe.',
    ),
    (
        'sourced/charcoal-wool-cap.jpg',
        'other',
        'Charcoal Brushed Wool Cap',
        'charcoal-brushed-wool-cap',
        'grey',
        3290,
        'studio-generated:accessories/sourced/charcoal-wool-cap.jpg',
        'FOX Atelier Proprietary Studio Asset',
        'Six-panel tailored baseball cap cut from brushed charcoal wool with an adjustable tonal strap.',
    ),
]


def remove_bg_floodfill(img: Image.Image) -> Image.Image:
    """Remove border-connected white, off-white, light-grey, or checkerboard pixels."""
    rgba = img.convert('RGBA')
    w, h = rgba.size
    px = rgba.load()

    def is_bg(r, g, b, a):
        if a < 16:
            return True
        mx = max(r, g, b)
        mn = min(r, g, b)
        # Neutral bright/light grey/checkerboard tones
        return mn >= 188 and (mx - mn) <= 22

    visited = bytearray(w * h)
    q = collections.deque()

    for x in range(w):
        for y in (0, h - 1):
            idx = y * w + x
            if not visited[idx] and is_bg(*px[x, y]):
                visited[idx] = 1
                q.append((x, y))
    for y in range(h):
        for x in (0, w - 1):
            idx = y * w + x
            if not visited[idx] and is_bg(*px[x, y]):
                visited[idx] = 1
                q.append((x, y))

    while q:
        cx, cy = q.popleft()
        px[cx, cy] = (0, 0, 0, 0)
        for nx, ny in ((cx - 1, cy), (cx + 1, cy), (cx, cy - 1), (cx, cy + 1)):
            if 0 <= nx < w and 0 <= ny < h:
                nidx = ny * w + nx
                if not visited[nidx] and is_bg(*px[nx, ny]):
                    visited[nidx] = 1
                    q.append((nx, ny))

    # Also clear small enclosed checkerboard/neutral-bright holes (e.g. aviator double-bridge gap)
    for y in range(1, h - 1):
        for x in range(1, w - 1):
            idx = y * w + x
            if visited[idx]:
                continue
            r, g, b, a = px[x, y]
            if a > 0 and min(r, g, b) >= 204 and (max(r, g, b) - min(r, g, b)) <= 8:
                # Flood this enclosed component; clear only if compact (<= 4500 px) so white dials stay intact
                comp = []
                cq = collections.deque([(x, y)])
                visited[idx] = 1
                while cq:
                    cx, cy = cq.popleft()
                    comp.append((cx, cy))
                    if len(comp) > 4500:
                        break
                    for nx, ny in ((cx - 1, cy), (cx + 1, cy), (cx, cy - 1), (cx, cy + 1)):
                        if 0 <= nx < w and 0 <= ny < h:
                            nidx = ny * w + nx
                            if not visited[nidx]:
                                nr, ng, nb, na = px[nx, ny]
                                if na > 0 and min(nr, ng, nb) >= 200 and (max(nr, ng, nb) - min(nr, ng, nb)) <= 10:
                                    visited[nidx] = 1
                                    cq.append((nx, ny))
                if len(comp) <= 4500:
                    for cx, cy in comp:
                        px[cx, cy] = (0, 0, 0, 0)

    # Soften 1px fringe adjacent to transparent pixels
    for y in range(1, h - 1):
        for x in range(1, w - 1):
            r, g, b, a = px[x, y]
            if a == 0:
                continue
            if any(px[nx, ny][3] == 0 for nx, ny in ((x - 1, y), (x + 1, y), (x, y - 1), (x, y + 1))):
                if min(r, g, b) >= 175 and (max(r, g, b) - min(r, g, b)) <= 24:
                    px[x, y] = (r, g, b, int(a * 0.35))

    return rgba


def trim_transparent(img: Image.Image, pad_ratio: float = 0.06) -> Image.Image:
    bbox = img.getbbox()
    if not bbox:
        return img
    cropped = img.crop(bbox)
    cw, ch = cropped.size
    pad = max(12, int(max(cw, ch) * pad_ratio))
    side = max(cw, ch) + pad * 2
    canvas = Image.new('RGBA', (side, side), (0, 0, 0, 0))
    canvas.paste(cropped, ((side - cw) // 2, (side - ch) // 2), cropped)
    return canvas


def main():
    manifest = []
    for idx, (rel_path, subcat, name, slug, colour, price, source_url, licence_type, desc) in enumerate(ITEMS, 1):
        src_path = os.path.join(ACC_DIR, rel_path)
        if not os.path.isfile(src_path):
            raise SystemExit(f'Missing accessory source file: {src_path}')

        img = Image.open(src_path)
        orig_size = img.size
        has_alpha = 'A' in img.getbands()
        if has_alpha:
            rgba = img.convert('RGBA')
            amin, amax = rgba.getchannel('A').getextrema()
            if amin != 0 or amax < 250:
                rgba = remove_bg_floodfill(rgba)
        else:
            rgba = remove_bg_floodfill(img)

        rgba = trim_transparent(rgba)
        rgba.thumbnail((MAX_EDGE, MAX_EDGE), Image.LANCZOS)

        amin, amax = rgba.getchannel('A').getextrema()
        if amin != 0 or amax < 250:
            raise SystemExit(f'{rel_path}: failed transparency verification (alpha={amin}..{amax})')

        public_path = f'/assets/images/accessories/{slug}.webp'
        target = PUBLIC + public_path
        os.makedirs(os.path.dirname(target), exist_ok=True)
        rgba.save(target, 'WEBP', quality=90, alpha_quality=100, method=6)

        manifest.append({
            'asset_id': f'FOX-ACC-{idx:02d}',
            'original_file': 'accessories/' + rel_path.replace('\\', '/'),
            'original_dimensions': f'{orig_size[0]}x{orig_size[1]}',
            'public_path': public_path,
            'width': rgba.width,
            'height': rgba.height,
            'file_size': os.path.getsize(target),
            'transparent': True,
            'subcategory': subcat,
            'name': name,
            'slug': slug,
            'colour': colour,
            'price': price,
            'source_url': source_url,
            'licence_type': licence_type,
            'description': desc,
        })
        print(f'OK {manifest[-1]["asset_id"]} -> {public_path} ({rgba.width}x{rgba.height}, {manifest[-1]["file_size"]} B)')

    with open(MANIFEST, 'w', encoding='utf-8') as f:
        json.dump(manifest, f, indent=2)
    print(f'Wrote {len(manifest)} accessories to {MANIFEST}')


if __name__ == '__main__':
    main()
