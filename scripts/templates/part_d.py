"""Sprint 20.4d: real estate (with the property listings section) and legal & accounting — three designs each."""
from lib import *


def form(purpose, heading, intro, questions=(), submit='Send', details='Anything else?'):
    return blk('form', 'Form', purpose=purpose, heading=heading, intro=intro, detailsLabel=details, submitLabel=submit,
               leads='yes', askNews='yes', questions=[{'label': l, 'type': t, 'choices': c, 'required': r} for l, t, c, r in questions])


# Real estate: scripts/templates/realestate.py (Sprint 56, Signature).

# ───────────────────────── Legal & accounting: scripts/templates/legal.py (Sprint 53, Signature) ─────────────────────────

write_slots()
print('ok')
