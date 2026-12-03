"""Sprint 20.4c: church & NGO, school, funeral services, security — three designs each."""
from lib import *


def form(purpose, heading, intro, questions=(), submit='Send', details='Anything else?'):
    return blk('form', 'Form', purpose=purpose, heading=heading, intro=intro, detailsLabel=details, submitLabel=submit,
               leads='yes', askNews='yes', questions=[{'label': l, 'type': t, 'choices': c, 'required': r} for l, t, c, r in questions])


def banner(text, label, href, tone='brand'):
    return blk('promo', 'PromotionBanner', text=text, linkLabel=label, linkHref=href, tone=tone, starts='', ends='')


def times(id, heading, items, intro=''):
    """Service or meeting times, shown as a feature grid (day and time as the title)."""
    return features(id, heading, [('clock', t, x) for t, x in items], intro)


# Church & NGO: scripts/templates/church.py (Sprint 59, Signature).

# Schools: scripts/templates/school.py (Sprint 58, Signature).

# Funeral services: scripts/templates/funeral.py (Sprint 61, Signature).

# Security: scripts/templates/security.py (Sprint 62, Signature).

write_slots()
print('ok')
