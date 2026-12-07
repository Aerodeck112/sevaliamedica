#!/usr/bin/env python3
"""
Generează resources/data/hub/mures.json din date OpenStreetMap (© contributorii OpenStreetMap, licență ODbL):
conturul județului Mureș, unitățile administrativ-teritoriale (municipii, orașe, comune) cu conturul lor și satele /
localitățile componente (cod SIRUTA, cod poștal, populație, coordonate).

Intrări (descărcate din Overpass API, vezi docs/HUB.md):
  county.json  — rel(2248573);out geom;
  uats.json    — rel(2248573);map_to_area->.j;rel["boundary"="administrative"]["admin_level"="8"](area.j);out geom;
  places.json  — rel(2248573);map_to_area->.j;node["place"~"^(city|town|village)$"](area.j);out;

Utilizare: python3 -I tools/hub/build_mures.py <dir-intrări> resources/data/hub/mures.json
"""
import json
import math
import sys
import unicodedata

SRC, OUT = sys.argv[1], sys.argv[2]
LAT0 = 46.55  # paralela de referință pentru proiecție (centrul județului)
KX = math.cos(math.radians(LAT0))
W = 1000.0  # lățimea hărții SVG în unități


def slug(name):
    s = unicodedata.normalize('NFKD', name.replace('ș', 's').replace('ț', 't').replace('Ș', 'S').replace('Ț', 'T'))
    s = ''.join(c for c in s if not unicodedata.combining(c)).lower()
    out = ''.join(c if c.isalnum() else '-' for c in s)
    while '--' in out:
        out = out.replace('--', '-')
    return out.strip('-')


def rings(members):
    """Lipește segmentele (way) cu rol outer în inele închise."""
    segs = [[(p['lon'], p['lat']) for p in m['geometry']] for m in members if m['type'] == 'way' and m.get('role', 'outer') in ('outer', '') and m.get('geometry')]
    result = []
    while segs:
        ring = segs.pop(0)
        changed = True
        while ring[0] != ring[-1] and changed:
            changed = False
            for i, s in enumerate(segs):
                if s[0] == ring[-1]:
                    ring += s[1:]
                elif s[-1] == ring[-1]:
                    ring += s[::-1][1:]
                elif s[-1] == ring[0]:
                    ring = s[:-1] + ring
                elif s[0] == ring[0]:
                    ring = s[::-1][:-1] + ring
                else:
                    continue
                segs.pop(i)
                changed = True
                break
        if len(ring) > 3:
            result.append(ring)
    return result


def simplify(pts, eps):
    if len(pts) < 3:
        return pts
    (x1, y1), (x2, y2) = pts[0], pts[-1]
    dmax, idx = 0.0, 0
    for i in range(1, len(pts) - 1):
        x0, y0 = pts[i]
        num = abs((y2 - y1) * x0 - (x2 - x1) * y0 + x2 * y1 - y2 * x1)
        den = math.hypot(y2 - y1, x2 - x1) or 1e-12
        d = num / den
        if d > dmax:
            dmax, idx = d, i
    if dmax > eps:
        return simplify(pts[:idx + 1], eps)[:-1] + simplify(pts[idx:], eps)
    return [pts[0], pts[-1]]


def area(ring):
    return abs(sum(ring[i][0] * ring[i + 1][1] - ring[i + 1][0] * ring[i][1] for i in range(len(ring) - 1))) / 2


def inside(pt, ring):
    x, y = pt
    c = False
    for i in range(len(ring) - 1):
        (x1, y1), (x2, y2) = ring[i], ring[i + 1]
        if (y1 > y) != (y2 > y) and x < (x2 - x1) * (y - y1) / (y2 - y1) + x1:
            c = not c
    return c


county = json.load(open(f'{SRC}/county.json'))['elements'][0]
county_rings = rings(county['members'])
xs = [p[0] for r in county_rings for p in r]
ys = [p[1] for r in county_rings for p in r]
minx, maxx, miny, maxy = min(xs), max(xs), min(ys), max(ys)
scale = W / ((maxx - minx) * KX)
H = round((maxy - miny) * scale, 1)


def proj(lon, lat):
    return round((lon - minx) * KX * scale, 1), round((maxy - lat) * scale, 1)


def path(rs, eps):
    out = []
    for r in rs:
        # Un inel închis are capetele identice: se simplifică pe jumătăți, altfel linia de referință e degenerată.
        mid = len(r) // 2
        pts = simplify(r[:mid + 1], eps)[:-1] + simplify(r[mid:], eps)
        if len(pts) < 4:
            continue
        out.append('M' + ' '.join(f'{x},{y}' for x, y in (proj(*p) for p in pts[:-1])) + 'Z')
    return ''.join(out)


places = [e for e in json.load(open(f'{SRC}/places.json'))['elements'] if e['type'] == 'node']
uat_rels = json.load(open(f'{SRC}/uats.json'))['elements']
sup_names = {p['tags'].get('siruta:name_sup') for p in places}

uats = []
for rel in uat_rels:
    t = rel['tags']
    rs = rings(rel['members'])
    if not rs:
        continue
    # Unitatea trebuie să fie în județ: centrul ei în conturul județului.
    big = max(rs, key=area)
    cx = sum(p[0] for p in big) / len(big)
    cy = sum(p[1] for p in big) / len(big)
    if not any(inside((cx, cy), r) for r in county_rings) and t.get('name') not in sup_names:
        continue
    uats.append({'rel': rel, 'rings': rs, 'name': t['name'], 'type': t.get('place:ro', 'comună'), 'population_osm': t.get('population')})

by_name = {u['name']: u for u in uats}
for u in uats:
    u['villages'] = []
for p in places:
    t = p['tags']
    u = by_name.get(t.get('siruta:name_sup'))
    if u is None:
        u = next((x for x in uats if any(inside((p['lon'], p['lat']), r) for r in x['rings'])), None)
    if u is None:
        continue
    u['villages'].append({
        'name': t['name'],
        'siruta': t.get('siruta:code'),
        'postal': t.get('postal_code'),
        'population': int(t['population']) if (t.get('population') or '').isdigit() else None,
        'lat': round(p['lat'], 5), 'lon': round(p['lon'], 5),
        'seat': t.get('siruta:type') in ('9', '17', '22') or t['name'] == u['name'],
        'hu': t.get('name:hu'),
    })

out_uats = []
for u in sorted(uats, key=lambda x: slug(x['name'])):
    vs = sorted(u['villages'], key=lambda v: (not v['seat'], slug(v['name'])))
    if not vs:
        continue
    seat = next((v for v in vs if v['name'] == u['name']), None) or next((v for v in vs if v['seat']), vs[0])
    big = max(u['rings'], key=area)
    lx, ly = proj(seat['lon'], seat['lat'])
    out_uats.append({
        'slug': slug(u['name']),
        'name': u['name'],
        'type': u['type'],
        'lat': seat['lat'], 'lon': seat['lon'],
        'population': sum(v['population'] or 0 for v in vs) or None,
        'path': path(u['rings'], 0.0012),
        'label': [lx, ly],
        'villages': [{k: v for k, v in x.items() if v is not None and k != 'seat'} | {'seat': x is seat} for x in vs],
    })

data = {
    'source': 'Date © contributorii OpenStreetMap (ODbL), coduri SIRUTA / poștale din etichetele OSM.',
    'projection': {'minLon': minx, 'maxLat': maxy, 'kx': KX, 'scale': scale, 'width': W, 'height': H},
    'county': path(county_rings, 0.0008),
    'uats': out_uats,
}
json.dump(data, open(OUT, 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
print(f'{len(out_uats)} unități, {sum(len(u["villages"]) for u in out_uats)} localități, {round(len(json.dumps(data, ensure_ascii=False)) / 1024)} KB')
