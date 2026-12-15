import datetime as dt
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.dates as mdates
from matplotlib.patches import FancyBboxPatch, Patch
from matplotlib.lines import Line2D

D = lambda m, d: dt.date(2026, m, d)
TODAY = D(9, 27)
DONE, PLANNED, MILESTONE, INK, MUTED, GRID = '#1E40AF', '#93C5FD', '#D97706', '#111827', '#4B5563', '#E5E7EB'

rows = [
    ('Setup', None, None),
    ('DigitalOcean LAMP server + Colors lab', D(9, 21), D(9, 23)),
    ('Requirements + use cases', D(9, 23), D(9, 25)),
    ('Lab 4 check-in', D(9, 25), None),
    ('Design', None, None),
    ('ERD + UML diagrams', D(9, 24), D(9, 26)),
    ('API design (OpenAPI)', D(9, 25), D(9, 26)),
    ('Build', None, None),
    ('Database schema', D(9, 25), D(9, 25)),
    ('PHP API endpoints', D(9, 25), D(9, 27)),
    ('Front end (HTML / CSS / JS)', D(9, 26), D(9, 27)),
    ('Testing (API + UI)', D(9, 26), D(9, 27)),
    ('Deploy to droplet', D(9, 27), D(9, 27)),
    ('Deliver', None, None),
    ('Slides + SwaggerHub', D(9, 26), D(9, 27)),
    ('Slides due (Webcourses)', D(9, 27), None),
    ('Domain + HTTPS, Lighthouse re-run', D(9, 28), D(9, 30)),
    ('Rehearse demo (12 min)', D(9, 29), D(10, 4)),
    ('Presentation window (weeks 6-7)', D(9, 28), D(10, 9)),
]

fig, ax = plt.subplots(figsize=(11.8, 4.95), dpi=200)
plt.rcParams['font.family'] = 'DejaVu Sans'
start, end = D(9, 21), D(10, 10)
n = len(rows)
labels = []
for i, (name, s, e) in enumerate(rows):
    y = n - 1 - i
    if s is None:
        ax.text(mdates.date2num(start) - 0.2, y, name.upper(), ha='right', va='center',
                fontsize=11, fontweight='bold', color=DONE)
        ax.axhline(y - 0.5 if False else y + 0.5, color=GRID, lw=0.8, zorder=0) if i else None
        continue
    ax.text(mdates.date2num(start) - 0.2, y, name, ha='right', va='center', fontsize=11, color=INK)
    if e is None:
        x = mdates.date2num(s) + 0.5
        ax.scatter([x], [y], marker='D', s=110, color=MILESTONE, edgecolor='white', linewidth=2, zorder=3)
        continue
    x0 = mdates.date2num(s)
    width = (e - s).days + 1
    color = DONE if e <= TODAY else PLANNED
    ax.add_patch(FancyBboxPatch((x0 + 0.06, y - 0.3), width - 0.12, 0.6,
                                boxstyle='round,pad=0,rounding_size=0.12', linewidth=0, facecolor=color, zorder=2))

ax.axvline(mdates.date2num(TODAY) + 1, color=MUTED, lw=1.2, ls=(0, (3, 3)), zorder=1)
ax.text(mdates.date2num(TODAY) + 1.1, n - 0.35, 'Today: Sep 27, 11:59 PM', fontsize=9.5, color=MUTED, va='bottom')

ax.set_xlim(mdates.date2num(start), mdates.date2num(end))
ax.set_ylim(-0.7, n - 0.2)
days = [start + dt.timedelta(days=k) for k in range((end - start).days)]
ax.set_xticks([mdates.date2num(d) + 0.5 for d in days])
ax.set_xticklabels([d.strftime('%a\n%-d') if d.day != 1 and d != start else d.strftime('%a\n%b %-d') for d in days])
ax.xaxis.tick_top()
ax.tick_params(axis='x', labelsize=9, colors=MUTED, length=0, pad=6)
ax.set_yticks([])
for d in range((end - start).days + 1):
    ax.axvline(mdates.date2num(start) + d, color=GRID, lw=0.6, zorder=0)
for spine in ax.spines.values():
    spine.set_visible(False)

ax.legend(handles=[Patch(color=DONE, label='Completed'), Patch(color=PLANNED, label='Planned'),
                   Line2D([], [], marker='D', color='w', markerfacecolor=MILESTONE, markersize=9, label='Milestone')],
          loc='lower right', frameon=False, fontsize=10, ncol=3, bbox_to_anchor=(1, -0.09))
plt.subplots_adjust(left=0.27, right=0.985, top=0.90, bottom=0.09)
fig.savefig('gantt.png', facecolor='white')
