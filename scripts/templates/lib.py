"""Writes WURK template designs (Sprint 20.4): modules/Website/templates/{key}.json, their photo places in
templates/photos/slots.json, and crisp stand-in images. Run a part with: python3 scripts/templates/part_a.py
(needs Pillow and rsvg-convert). Install afterwards with php artisan website:install-templates."""
import colorsys
import json
import os
import re
import subprocess
import tempfile

REPO = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SLOTS = {}  # key -> slot -> {shows, search, decorative?, icon}


# Sprint 136: the page background of each redesigned design — no two in an industry alike, and not all cream.
GROUNDS = {
    'stay-boutique-guesthouse': 'sage',
    'stay-coastal': 'sky',
    'salon-hair-braids': 'clay',
    'salon-luxury': 'white',
    'hospitality-cafe-bakery': 'butter',
    'hospitality-takeaway': 'bone',
    'trades-home-services': 'stone',
    'trades-builder-renovations': 'sand',
    'trades-solar-electrical': 'mint',
    'health-doctor': 'mint',
    'health-dental': 'sky',
    'health-physio': 'blush',
    'retail-boutique': 'blush',
    'retail-general-store': 'white',
    'retail-gifts-homeware': 'sand',
    'mechanics-workshop': 'stone',
    'carwash-drive-in': 'sky',
    'professional-consultant': 'butter',
    'professional-advisory': 'stone',
    'law-firm': 'ivory',
    'accounting-practice': 'mint',
    'business-services': 'white',
    'estate-agency': 'sage',
    'property-development': 'clay',
    'rentals-management': 'lilac'
}


class T:
    def __init__(self, category, key, name, position, description, primary, secondary, fonts, corners):
        self.category, self.key, self.name, self.position, self.description = category, key, name, position, description
        self.branding = {'primary': primary, 'secondary': secondary, 'font_pairing': fonts, 'corners': corners}
        if key in GROUNDS:  # Sprint 136: each design's own page background
            self.branding['ground'] = GROUNDS[key]
        self.pages = []
        self.header = []
        self.button = ('Contact us', '/contact')
        self.alts = {}
        self.sample_doc = None  # Sprint 41: the example business shown only in previews
        SLOTS[key] = {}

    def sample(self, business, place):
        self.sample_doc = {'business': business, 'place': place, 'blocks': {}}

    def sb(self, page, block_id, **props):
        """Props the example business shows in place of a block's (previews only)."""
        self.sample_doc['blocks'].setdefault(f'{page}:{block_id}', {}).update(props)

    def img(self, slot, alt, shows, search, icon, decorative=False):
        """A photo place: the stand-in's address, and what HQ's photo should show."""
        SLOTS[self.key][slot] = {'shows': shows, 'search': search, 'icon': icon, **({'decorative': True} if decorative else {})}
        self.alts[slot] = alt
        return {'src': f'/images/templates/{self.key}/{slot}-1600.webp', 'alt': alt}

    def photo(self, slot):
        """A photo place already declared, used again (a gallery, a second page)."""
        assert slot in SLOTS[self.key], slot
        return {'src': f'/images/templates/{self.key}/{slot}-1600.webp', 'alt': self.alts[slot]}

    def page(self, key, title, blocks, seo_title=None, seo_description=None, menu=True):
        header = blk('header', 'Header', buttonLabel=self.button[0], buttonHref=self.button[1], sticky=True)
        footer = blk('footer', 'Footer')
        # Sprint 43 (Signature): the header lies over a full-screen first photo; the footer ends in the name, large.
        first = next((b for b in blocks if b['type'] != 'PromotionBanner'), None)
        if getattr(self, 'signature', False):
            footer['props'].update(layout=getattr(self, 'footer_layout', 'signature'), text=getattr(self, 'footer_text', ''))
            header['props']['mobileBar'] = True
            if getattr(self, 'footer_contact', None):  # the example's address and numbers: previews only
                self.sb(key, 'footer', **self.footer_contact)
            if first and first['type'] == 'Hero' and first['props'].get('layout') in ('editorial', 'table', 'lodge'):
                header['props']['layout'] = 'overlay'
        self.pages.append({'key': key, 'title': title, 'slug': key, 'is_home': key == 'home',
                           'seo_title': seo_title, 'seo_description': seo_description,
                           'content': {'schema': 1, 'blocks': [header, *blocks, footer]}})
        if menu and key != 'home' and not getattr(self, 'custom_menu', False):
            self.header.append({'label': title, 'type': 'page', 'page': key})

    def write(self):
        legal = [{'label': l, 'type': 'page', 'page': p} for l, p in (('Privacy policy', 'privacy'), ('Terms of use', 'terms'), ('Cookies', 'cookies'))]
        legal = [*getattr(self, 'footer_extra', []), *legal]
        if self.sample_doc:  # an example special is the example business's offer, not one an owner made: previews only
            for page in self.pages:
                for block in page['content']['blocks']:
                    if block['type'] == 'PromotionBanner' and block['props'].get('text'):
                        self.sample_doc['blocks'].setdefault(f"{page['key']}:{block['id']}", {})['text'] = block['props']['text']
                        block['props']['text'] = ''
        if self.sample_doc:  # the example's name becomes the owner's own when a site is built (and in previews, the example's)
            name = self.sample_doc['business']
            self.pages = json.loads(json.dumps(self.pages, ensure_ascii=False).replace(json.dumps(name, ensure_ascii=False)[1:-1], '{{business}}'))
            place = self.sample_doc.get('place') or ''
            for page in self.pages:  # search titles carry the owner's name, never the example's town
                for field in ('seo_title', 'seo_description'):
                    text = page.get(field) or ''
                    if place and place in text:
                        text = re.sub(r'\s+(in|near|around)\s+' + re.escape(place), '', text).replace(place, '').strip(' ,—-')
                        if field == 'seo_title' and '{{business}}' not in text:
                            text = f"{text}{' | ' if ' — ' in text else ' — '}{{{{business}}}}"
                        page[field] = text
        doc = {'category': self.category, 'key': self.key, 'name': self.name, 'position': self.position, 'description': self.description,
               'definition': {'branding': self.branding, 'menus': {'header': self.header, 'footer': legal}, 'pages': self.pages,
                              **({'sample': self.sample_doc} if self.sample_doc else {})}}
        with open(f'{REPO}/modules/Website/templates/{self.key}.json', 'w') as f:
            json.dump(doc, f, indent=2, ensure_ascii=False)
            f.write('\n')


VERSIONS = {'Hero': 2}


def blk(id, type, **props):
    return {'id': id, 'type': type, 'version': VERSIONS.get(type, 1), 'props': props}


def hero(layout, heading, text, primary, secondary=('', ''), images=(), facts=()):
    return blk('hero', 'Hero', layout=layout, heading=heading, text=text, primaryLabel=primary[0], primaryHref=primary[1],
               secondaryLabel=secondary[0], secondaryHref=secondary[1], facts=[{'text': f} for f in facts],
               images=list(images), autoplay=False)


def services(id, heading, items, intro='', note=''):
    return blk(id, 'ServicesPrices', heading=heading, intro=intro, note=note,
               items=[{'name': n, 'description': d, 'duration': t, 'price': 0, 'from': False} for n, d, t in items])


FEATURE_ICONS = {'sparkles', 'heart', 'shield', 'clock', 'calendar', 'star', 'users', 'pin', 'check', 'scissors', 'gem', 'camera', 'gift',
                 'message', 'wallet', 'droplets', 'leaf', 'flower', 'hand', 'eye', 'palette', 'smile', 'award', 'home', 'car', 'truck', 'phone'}
ICON_ALIASES = {'shield-check': 'shield', 'map-pin': 'pin', 'message-circle': 'message', 'sprout': 'leaf', 'baby': 'smile', 'footprints': 'hand',
                'graduation-cap': 'award', 'wind': 'sparkles', 'badge-check': 'check', 'calendar-check': 'calendar', 'store': 'home'}


def features(id, heading, items, intro=''):
    def ic(i):
        i = ICON_ALIASES.get(i, i)
        assert i in FEATURE_ICONS, f'feature icon {i} is not one the site can show'
        return i
    return blk(id, 'FeatureGrid', heading=heading, intro=intro, items=[{'icon': ic(i), 'title': t, 'text': x} for i, t, x in items])


def steps(id, heading, items, intro=''):
    return blk(id, 'Steps', heading=heading, intro=intro, items=[{'title': t, 'text': x} for t, x in items])


def stats(id, heading, items, note=''):
    return blk(id, 'Stats', heading=heading, note=note, items=[{'value': v, 'label': l} for v, l in items])


def packages(id, heading, items, intro=''):
    return blk(id, 'Packages', heading=heading, intro=intro, items=[
        {'name': n, 'price': 0, 'from': False, 'inclusions': '\n'.join(inc), 'validUntil': '', 'highlight': hi, 'buttonLabel': b, 'buttonHref': h}
        for n, inc, hi, b, h in items])


def faq(id, heading, items):
    return blk(id, 'Faq', heading=heading, items=[{'question': q, 'answer': a} for q, a in items])


def gallery(id, heading, images, intro=''):
    return blk(id, 'Gallery', heading=heading, intro=intro, images=list(images))


def image_text(id, heading, text, image, side='right', button=('', '')):
    return blk(id, 'ImageText', heading=heading, text=text, image=image['src'], imageAlt=image['alt'], imageSide=side,
               buttonLabel=button[0], buttonHref=button[1])


def estimate(t, page, id, heading, rows, extras=(), unit='', intro='', note='', cta=('Send me this quote', '/booking')):
    """Sprint 143: the instant estimate. Owners start at "Ask us" (hidden until they add prices); the example shows prices."""
    b = blk(id, 'Estimate', heading=heading, intro=intro, items=[{'name': n, 'price': 0} for n, _ in rows], unit=unit,
            extras=[{'name': n, 'price': 0} for n, _ in extras], note=note or 'An estimate from our usual prices. We confirm the exact price before we start.',
            ctaLabel=cta[0], ctaHref=cta[1])
    t.sb(page, id, items=[{'name': n, 'price': int(r * 100)} for n, r in rows], extras=[{'name': n, 'price': int(r * 100)} for n, r in extras])
    return b


def cta(id, heading, text, label, href):
    return blk(id, 'CallToAction', heading=heading, text=text, buttonLabel=label, buttonHref=href)


def reviews(heading='What customers say'):
    # Never invented reviews: empty until the owner adds real ones (hidden on the live site while empty).
    return blk('reviews', 'Testimonials', heading=heading, items=[])


def team(heading, intro=''):
    return blk('team', 'Team', heading=heading, intro=intro, people=[])


def contact(heading, intro):
    return blk('contact', 'Contact', heading=heading, intro=intro, address='', phone='', whatsapp='', email='')


def hours(note='Please confirm public holiday hours with us.'):
    return blk('hours', 'OpeningHours', heading='Opening hours', note=note)


def areas(heading, intro='', note=''):
    return blk('areas', 'ServiceAreas', heading=heading, intro=intro, areas=[], note=note, mapQuery='')


def directions(heading='Find us', landmark=''):
    return blk('directions', 'Directions', heading=heading, address='', landmark=landmark, showMap=True)


def quote(heading, intro, service_names, questions=(), details='Tell us more', submit='Send my request'):
    return blk('quote', 'QuoteForm', heading=heading, intro=intro, services=[{'name': n} for n in service_names],
               detailsLabel=details, submitLabel=submit, leads='yes', askNews='yes',
               questions=[question(*q) for q in questions])


QUESTION_TYPES = {'short': 'short', 'text': 'short', 'number': 'short', 'long': 'long', 'choice': 'choice', 'select': 'choice',
                  'date': 'date', 'yesno': 'yesno', 'file': 'file'}


def question(label, kind, choices, required):
    """A quote-form question in the block's own terms (types, comma-separated choices, "yes"/"no")."""
    assert kind in QUESTION_TYPES, f'unknown question type {kind}'
    if isinstance(choices, (list, tuple)):
        choices = ', '.join(choices)
    if isinstance(required, bool):
        required = 'yes' if required else 'no'
    assert required in ('yes', 'no')
    return {'label': label, 'type': QUESTION_TYPES[kind], 'choices': choices, 'required': required}


def book(heading='Book online', intro='Choose a service and a time that suits you.', mode='appointments'):
    return blk('book-online', 'BookOnline', mode=mode, heading=heading, intro=intro, fallbackText='Call or message us to book.',
               fallbackLabel='Contact us', fallbackHref='/contact')


def menu(id, heading, sections, intro='', note=''):
    return blk(id, 'FoodMenu', heading=heading, intro=intro, note=note, sections=[
        {'name': n, 'dishes': [{'name': d, 'description': x, 'price': 0, 'tags': []} for d, x in dishes]} for n, dishes in sections])


def before_after(heading, intro='', layout='slider'):
    return blk('ba', 'BeforeAfter', heading=heading, intro=intro, layout=layout, items=[])


def text(id, heading, body):
    return blk(id, 'Text', heading=heading, text=body)


def logos(id, heading):
    return blk(id, 'Logos', heading=heading, items=[])


def video(heading, body, description):
    return blk('video', 'Video', heading=heading, text=body, video={'src': '', 'poster': ''}, description=description)


def accreditations(heading, items, intro=''):
    return blk('accreditations', 'Accreditations', heading=heading, intro=intro, items=[{'name': n, 'logo': '', 'detail': d} for n, d in items])


def write_slots():
    path = f'{REPO}/modules/Website/templates/photos/slots.json'
    data = json.load(open(path))
    for key, slots in SLOTS.items():
        data[key] = {s: {k: v for k, v in d.items() if k != 'icon'} for s, d in slots.items()}
    with open(path, 'w') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
        f.write('\n')
    standins({k: {s: d['icon'] for s, d in v.items()} for k, v in SLOTS.items()})


# ── Stand-ins: crisp, tonal placeholders with a line icon (never blurred), until HQ adds real photos ──
ICONS=os.path.join(REPO, 'node_modules/lucide-react/dist/esm/icons/')
def hexrgb(h): h=h.lstrip('#'); return tuple(int(h[i:i+2],16)/255 for i in (0,2,4))
def rgbhex(c): return '#%02x%02x%02x'%tuple(max(0,min(255,round(x*255))) for x in c)
def shade(h,l,s=None):
    r,g,b=hexrgb(h); hh,ll,ss=colorsys.rgb_to_hls(r,g,b)
    return rgbhex(colorsys.hls_to_rgb(hh,l,ss if s is None else min(ss,s)))
def icon(name):
    src=open(ICONS+name+'.mjs').read()
    out=[]
    for tag,attrs in re.findall(r'\["(\w+)", \{([^}]*)\}\]',src):
        a=dict(re.findall(r'(\w+): "([^"]*)"',attrs)); a.pop('key',None)
        out.append('<%s %s/>'%(tag,' '.join(f'{k}="{v}"' for k,v in a.items())))
    return ''.join(out)
def art(primary, name, w=1600, h=1000, variant=0):
    bg1=shade(primary,0.93,0.30); bg2=shade(primary,0.86,0.35); ink=shade(primary,0.30,0.55); line=shade(primary,0.70,0.4)
    s=h*0.42
    s=h*0.30; x=w/2-s/2; y=h/2-s/2
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">
<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{bg1}"/><stop offset="1" stop-color="{bg2}"/></linearGradient>
<pattern id="p" width="22" height="22" patternUnits="userSpaceOnUse" patternTransform="rotate(35)"><line x1="0" y1="0" x2="0" y2="22" stroke="{line}" stroke-opacity="0.22" stroke-width="1.5"/></pattern></defs>
<rect width="{w}" height="{h}" fill="url(#g)"/>
<rect x="{w*0.06}" y="{h*0.1}" width="{w*0.88}" height="{h*0.8}" fill="url(#p)"/>
<circle cx="{x+s/2}" cy="{y+s/2}" r="{s*0.82}" fill="{bg1}"/>
<circle cx="{x+s/2}" cy="{y+s/2}" r="{s*0.82}" fill="none" stroke="{ink}" stroke-opacity="0.25" stroke-width="2"/>
<g transform="translate({x},{y}) scale({s/24})" fill="none" stroke="{ink}" stroke-width="0.9" stroke-linecap="round" stroke-linejoin="round">{icon(name)}</g>
</svg>'''


def standins(icons):
    from PIL import Image
    for key, slots in icons.items():
        primary = json.load(open(f'{REPO}/modules/Website/templates/{key}.json'))['definition']['branding']['primary']
        out = f'{REPO}/public/images/templates/{key}'
        os.makedirs(out, exist_ok=True)
        for slot, icon_name in sorted(slots.items()):
            with tempfile.TemporaryDirectory() as tmp:
                with open(f'{tmp}/a.svg', 'w') as f:
                    f.write(art(primary, icon_name))
                subprocess.run(['rsvg-convert', f'{tmp}/a.svg', '-o', f'{tmp}/a.png'], check=True)
                img = Image.open(f'{tmp}/a.png').convert('RGB')
                img.save(f'{out}/{slot}-1600.webp', 'WEBP', quality=80, method=6)
                img.resize((640, 400), Image.LANCZOS).save(f'{out}/{slot}-640.webp', 'WEBP', quality=80, method=6)


# ── Sprint 41: richer designs with an example business (previews only) ──
def menu_items(t, items):
    """The header menu: ('Label', 'page') or ('Label', [('Sub', 'page'), …]). Call after adding the pages."""
    t.custom_menu = True
    out = []
    for label, target in items:
        if isinstance(target, list):
            first = target[0][1]
            out.append({'label': label, 'type': 'page', 'page': first,
                        'children': [{'label': l, 'type': 'page', 'page': p} for l, p in target]})
        else:
            out.append({'label': label, 'type': 'page', 'page': target})
    t.header = out


def footer_links(t, pages):
    t.footer_extra = [{'label': l, 'type': 'page', 'page': p} for l, p in pages]


def priced(t, page, id, heading, rows, intro='', note=''):
    """A price list: (name, description, duration, rand, from?). Owners start at "Ask us"; the example shows prices."""
    b = services(id, heading, [(n, d, du) for n, d, du, *_ in rows], intro=intro, note=note)
    t.sb(page, id, items=[{'name': n, 'description': d, 'duration': du, 'price': int(r * 100), 'from': bool(f[0]) if f else False}
                          for n, d, du, r, *f in rows])
    return b


def offers(t, page, id, heading, rows, intro=''):
    """Packages: (name, [inclusions], rand, highlight, button, href)."""
    b = packages(id, heading, [(n, inc, hi, bl, bh) for n, inc, r, hi, bl, bh in rows], intro=intro)
    t.sb(page, id, items=[{'name': n, 'price': int(r * 100), 'from': False, 'inclusions': '\n'.join(inc), 'validUntil': '', 'highlight': hi,
                           'buttonLabel': bl, 'buttonHref': bh} for n, inc, r, hi, bl, bh in rows])
    return b


def said(t, page, heading, rows, id='reviews'):
    """Reviews: empty for owners (never invented); the example shows (quote, name, detail, stars)."""
    b = blk(id, 'Testimonials', heading=heading, items=[], real='not-yet')
    t.sb(page, id, items=[{'quote': q, 'name': n, 'detail': d, 'rating': r} for q, n, d, r in rows], real='yes')
    return b


def crew(t, page, heading, intro, rows):
    """The team: empty for owners; the example shows (name, role, bio, photo slot or '')."""
    b = blk('team', 'Team', heading=heading, intro=intro, people=[])
    t.sb(page, 'team', people=[{'name': n, 'role': r, 'bio': x, 'photo': (t.photo(s)['src'] if s else '')} for n, r, x, s in rows])
    return b


def reach(t, page, heading, intro, address, phone, whatsapp='', email=''):
    b = contact(heading, intro)
    t.sb(page, 'contact', address=address, phone=phone, whatsapp=whatsapp or phone, email=email)
    return b


def open_hours(t, page, rows, note='Public holidays: please check with us.'):
    """Seven (opens, closes) pairs, Monday first; ('', '') = closed."""
    b = hours(note)
    t.sb(page, 'hours', hours=[{'opens': o, 'closes': c} for o, c in rows])
    return b


def where(t, page, heading, intro, names, note=''):
    b = areas(heading, intro, note)
    t.sb(page, 'areas', areas=[{'name': n} for n in names])
    return b


def shop(t, page, id, heading, rows, intro='', limit='up-to-6'):
    """Products from the shop; the example shows (name, rand, was rand or None, photo slot[, sizes])."""
    b = blk(id, 'ProductGrid', heading=heading, intro=intro, category='', limit=limit)
    # 134a: an optional fifth item — the sizes in stock, shown on the card (fashion).
    t.sb(page, id, samples=[{'name': row[0], 'price_cents': int(row[1] * 100), 'compare_at_cents': (int(row[2] * 100) if row[2] else None), 'photo': t.photo(row[3])['src'],
                             **({'sizes': list(row[4])} if len(row) > 4 else {})} for row in rows])
    return b


def promo(id, text, label, href):
    return blk(id, 'PromotionBanner', text=text, linkLabel=label, linkHref=href, starts='', ends='')


def facts_bar(id, heading, rows, note=''):
    return stats(id, heading, rows, note)


# ── Sprint 43: the Signature layer ──────────────────────────────────────────────────────────────────────────────────

def sig(block, **props):
    """The same block in its Signature look: sig(gallery(...), layout='editorial', kicker='Portfolio')."""
    block['props'].update(props)
    return block


def statement(id, kicker, text, signature='', link=('', '')):
    return blk(id, 'Statement', kicker=kicker, text=text, signature=signature, linkLabel=link[0], linkHref=link[1])


def marquee(id, words):
    return blk(id, 'Marquee', items=[{'text': w} for w in words])


def cards(t, page, id, kicker, heading, rows, intro=''):
    """Service photo cards: (title, text, photo, rand-from or 0, href). Prices are the example's only (previews)."""
    b = blk(id, 'ServiceCards', kicker=kicker, heading=heading, intro=intro,
            items=[{'title': ti, 'text': tx, 'image': ph['src'], 'imageAlt': ph['alt'], 'price': 0, 'linkHref': h} for ti, tx, ph, r, h in rows])
    t.sb(page, id, items=[{'title': ti, 'text': tx, 'image': ph['src'], 'imageAlt': ph['alt'], 'price': int(r * 100), 'linkHref': h}
                          for ti, tx, ph, r, h in rows])
    return b


# ── Sprint 46: hospitality ──────────────────────────────────────────────────────────────────────────────────────────

def carte(t, page, id, heading, sections, intro='', note='', layout='card', kicker='', link=('', '')):
    """A food menu: sections of (name, [(dish, description, rand, [tags])], photo or None). The dishes are a starting
    point for the owner (prices "ask us" = 0); the example shows the prices (previews only)."""
    def secs(priced):
        out = []
        for name, dishes, *ph in sections:
            sec = {'name': name, 'dishes': [{'name': d, 'description': x, 'price': int(r * 100) if priced else 0,
                                             'tags': [{'tag': g if isinstance(g, str) else g[0]} for g in (tg[0] if tg else [])]} for d, x, r, *tg in dishes]}
            if ph and ph[0]:
                sec.update(photo=ph[0]['src'], photoAlt=ph[0]['alt'])
            out.append(sec)
        return out
    b = blk(id, 'FoodMenu', heading=heading, intro=intro, note=note, sections=secs(False), layout=layout, kicker=kicker,
            linkLabel=link[0], linkHref=link[1])
    t.sb(page, id, sections=secs(True))
    return b


def rooms(t, page, id, heading, rows, intro='', note='', button=('Enquire about this room', '/book'), layout='suites', kicker=''):
    """Rooms: (name, photo, sleeps, rand per night, description, [features]). Rates are the example's only."""
    def rs(priced):
        return [{'name': n, 'photo': ph['src'], 'photoAlt': ph['alt'], 'sleeps': sl, 'price': int(r * 100) if priced else 0,
                 'description': d, 'features': '\n'.join(f)} for n, ph, sl, r, d, f in rows]
    b = blk(id, 'RoomsRates', heading=heading, intro=intro, note=note, rooms=rs(False), buttonLabel=button[0], buttonHref=button[1],
            layout=layout, kicker=kicker)
    t.sb(page, id, rooms=rs(True))
    return b


# ── Sprint 56: real estate ──────────────────────────────────────────────────────────────────────────────────────────

def homes(t, page, id, heading, rows, intro='', button=('', ''), detail='/contact'):
    """Property listings. Owners start with none (never invented homes); the example shows
    (title, photo, deal 'sale'|'rent', rand, area, beds, baths, parking, size m², status)."""
    b = blk(id, 'Listings', heading=heading, intro=intro, buttonLabel=button[0], buttonHref=button[1], listings=[])
    t.sb(page, id, listings=[{'title': ti, 'photo': ph['src'], 'photoAlt': ph['alt'], 'deal': d, 'price': int(r * 100), 'area': a,
                              'beds': str(be), 'baths': str(ba), 'parking': str(pa), 'size': str(sz), 'status': st, 'detailsHref': detail}
                             for ti, ph, d, r, a, be, ba, pa, sz, st in rows])
    return b
