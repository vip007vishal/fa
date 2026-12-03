"""
FOX APPARELS - offline garment asset processor.

Reads the original photographs in stock_images/ (never modified), writes web-ready
WebP derivatives with their genuine alpha channel preserved, and regenerates
app/Database/Seeds/garment_manifest.json.

Run from the project root:  python tools/process_stock_images.py
Requires Pillow 11+ (AVIF support). This is a one-off asset tool, not a build step.
"""
import json
import os

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SOURCE = os.path.join(ROOT, 'stock_images')
PUBLIC = os.path.join(ROOT, 'public')
MANIFEST = os.path.join(ROOT, 'app', 'Database', 'Seeds', 'garment_manifest.json')
MAX_EDGE = 1200

# source file, slot, product name, category, colour slug, lightness, formality,
# audience, regular price, studio scale
ITEMS = [
    # ---------------------------------------------------------------- TOPS
    ('download.avif', 'top', 'Nappa Zip Jacket', 'jackets', 'black', 'dark', 'smart_casual', 'unisex', 12990, 1.00),
    ('56XcHUgSPjQk6eeOtuZBpFUOLo.avif', 'top', 'Velvet Evening Blazer', 'jackets', 'navy', 'dark', 'formal', 'unisex', 11490, 1.00),
    ('ZGkX0kCJy00VR21miochPtJZl0.avif', 'top', 'Butter Cashmere Cardigan', 'knitwear', 'yellow', 'light', 'casual', 'women', 8990, 0.96),
    ('download (1).avif', 'top', 'Rose Boucle Jacket', 'jackets', 'pink', 'light', 'smart_casual', 'women', 8490, 1.00),
    ('download (2).avif', 'top', 'Cable Crewneck', 'knitwear', 'white', 'light', 'casual', 'unisex', 6990, 0.98),
    ('download (3).avif', 'top', 'Silk Bow Blouse', 'shirts', 'burgundy', 'dark', 'formal', 'women', 5990, 0.98),
    ('kyCyzCebqycrO7ijocTIOgJaK0.avif', 'top', 'Slate Tailored Blazer', 'jackets', 'blue', 'medium', 'formal', 'unisex', 9490, 1.00),
    ('xdPzBTPOlyAwNMuYx9p4OZoe2YM.avif', 'top', 'Corduroy Field Jacket', 'jackets', 'brown', 'medium', 'casual', 'unisex', 7990, 1.00),
    # ---------------------------------------------------------------- BOTTOMS
    ('download (5).avif', 'bottom', 'Black Pleated Tuxedo Trousers', 'pants', 'black', 'dark', 'formal', 'unisex', 5490, 1.00),
    ('TJsia5VG0GDOQESYUhqMOTJZYfY.avif', 'bottom', 'Ivory Wide Wool Trousers', 'pants', 'white', 'light', 'formal', 'unisex', 5990, 1.00),
    ('download (4).avif', 'bottom', 'Stone Pleated Trousers', 'pants', 'beige', 'medium', 'smart_casual', 'unisex', 4990, 1.00),
    ('download (10).avif', 'bottom', 'Dove Silk Wide Trousers', 'pants', 'grey', 'medium', 'smart_casual', 'unisex', 5490, 1.00),
    ('download (13).avif', 'bottom', 'Black Cigarette Trousers', 'pants', 'black', 'dark', 'formal', 'women', 4490, 0.98),
    ('download (6).avif', 'bottom', 'Slate Fluid Wide Trousers', 'pants', 'blue', 'dark', 'smart_casual', 'unisex', 5290, 1.00),
    ('download (7).avif', 'bottom', 'Cream Cuffed Trousers', 'pants', 'white', 'light', 'smart_casual', 'unisex', 4790, 1.00),
    ('download (8).avif', 'bottom', 'Ecru Wide Trousers', 'pants', 'white', 'light', 'casual', 'unisex', 4490, 1.00),
    ('download (11).avif', 'bottom', 'Champagne Satin Drawstring Trousers', 'pants', 'champagne', 'light', 'lounge', 'women', 4790, 1.00),
    ('download (12).avif', 'bottom', 'Powder Pleated Maxi Skirt', 'skirts', 'blue', 'light', 'smart_casual', 'women', 5990, 1.00),
    ('download (9).avif', 'bottom', 'Rose Tweed Mini Skirt', 'skirts', 'pink', 'light', 'casual', 'women', 4290, 0.80),
    # ---------------------------------------------------------------- FOOTWEAR
    ('download (15).avif', 'footwear', 'Black Satin Pumps', 'footwear', 'black', 'dark', 'formal', 'women', 7490, 1.18),
    ('download (16).avif', 'footwear', 'Bordeaux Mary Jane Flats', 'footwear', 'burgundy', 'dark', 'smart_casual', 'women', 5990, 1.00),
    ('download (17).avif', 'footwear', 'Dark Penny Loafers', 'footwear', 'brown', 'dark', 'smart_casual', 'unisex', 7990, 1.05),
    ('download (14).avif', 'footwear', 'Ivory Ballet Flats', 'footwear', 'white', 'light', 'casual', 'women', 5490, 0.98),
    ('download (18).avif', 'footwear', 'Black Kitten Slingbacks', 'footwear', 'black', 'dark', 'smart_casual', 'women', 6990, 1.00),
    ('download (19).avif', 'footwear', 'Rose Satin Mules', 'footwear', 'pink', 'light', 'lounge', 'women', 5990, 1.00),
    ('download (20).avif', 'footwear', 'Cognac Tassel Loafers', 'footwear', 'brown', 'medium', 'smart_casual', 'unisex', 8490, 1.00),
    ('download (21).avif', 'footwear', 'Black Patent Loafers', 'footwear', 'black', 'dark', 'formal', 'unisex', 8990, 1.00),
    ('download (22).avif', 'footwear', 'Gold Strappy Sandals', 'footwear', 'gold', 'medium', 'formal', 'women', 7990, 1.22),
    ('download (23).avif', 'footwear', 'Nude Leather Pumps', 'footwear', 'beige', 'medium', 'formal', 'women', 6990, 1.16),
    ('download (24).avif', 'footwear', 'Bow Ballet Flats', 'footwear', 'white', 'light', 'casual', 'women', 5490, 1.00),
    ('download (25).avif', 'footwear', 'Burgundy Penny Loafers', 'footwear', 'burgundy', 'dark', 'smart_casual', 'unisex', 7990, 1.00),
    ('download (26).avif', 'footwear', 'Black Suede Loafers', 'footwear', 'black', 'dark', 'casual', 'unisex', 7490, 1.04),
    ('download (27).avif', 'footwear', 'Pearl Satin Slingbacks', 'footwear', 'champagne', 'light', 'formal', 'women', 6490, 1.15),
]

FOLDERS = {'top': 'tops', 'bottom': 'bottoms', 'footwear': 'footwear'}


def slugify(name):
    return name.lower().replace(' ', '-')


def dominant_hex(img):
    """Median colour of the opaque pixels only."""
    small = img.copy()
    small.thumbnail((160, 160))
    opaque = [p[:3] for p in small.getdata() if p[3] > 240]
    channels = [sorted(p[i] for p in opaque)[len(opaque) // 2] for i in range(3)]
    return '#%02X%02X%02X' % tuple(channels)


def main():
    available = {f for f in os.listdir(SOURCE) if not f.startswith('.')}
    mapped = {row[0] for row in ITEMS}
    if available != mapped:
        raise SystemExit('Inventory mismatch.\n  unmapped: %s\n  missing: %s'
                         % (sorted(available - mapped), sorted(mapped - available)))

    manifest = []
    order = {'top': 0, 'bottom': 0, 'footwear': 0}
    for source, slot, name, category, colour, lightness, formality, audience, price, scale in ITEMS:
        slug = slugify(name)
        img = Image.open(os.path.join(SOURCE, source))
        original_size = img.size
        img = img.convert('RGBA')
        alpha_min, alpha_max = img.getchannel('A').getextrema()
        if alpha_min != 0 or alpha_max < 250:
            raise SystemExit(source + ': no genuine alpha transparency')

        img.thumbnail((MAX_EDGE, MAX_EDGE), Image.LANCZOS)
        public_path = '/assets/images/garments/%s/%s.webp' % (FOLDERS[slot], slug)
        target = PUBLIC + public_path
        os.makedirs(os.path.dirname(target), exist_ok=True)
        img.save(target, 'WEBP', quality=88, alpha_quality=100, method=6)

        order[slot] += 1
        manifest.append({
            'asset_id': 'FOX-%s-%02d' % (slot[:3].upper(), order[slot]),
            'original_file': 'stock_images/' + source,
            'original_dimensions': '%dx%d' % original_size,
            'public_path': public_path,
            'width': img.width,
            'height': img.height,
            'file_size': os.path.getsize(target),
            'transparent': True,
            'slot': slot,
            'name': name,
            'slug': slug,
            'category': category,
            'colour': colour,
            'dominant_hex': dominant_hex(img),
            'lightness': lightness,
            'formality': formality,
            'audience': audience,
            'price': price,
            'scale': scale,
            'offset_x': 0,
            'offset_y': 0,
            'sort_order': order[slot],
            'active': True,
        })

    with open(MANIFEST, 'w', encoding='utf-8', newline='\n') as handle:
        json.dump(manifest, handle, indent=2)
        handle.write('\n')

    print('Processed %d images %s' % (len(manifest), order))
    print('Total output: %.1f KB' % (sum(m['file_size'] for m in manifest) / 1024))


if __name__ == '__main__':
    main()
