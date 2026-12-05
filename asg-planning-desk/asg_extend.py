"""Bring the ASG demo data up to today with estimated months.

ASG's workbook stops at September 2026. This adds October and November 2026 to
asg-data/asg_demo.json as Mizan estimates, so the desk reads as of the end of November.
Each SKU and channel gets the same month a year earlier, scaled by how its last three
actual months compare with the same three months a year earlier (ratio kept between
0.5 and 2). The months are listed under "estimated" in the JSON and the page labels them.
The sales budget is extended so it still covers the 12 months ahead.

Run after asg_import.py, then generate.py:  python3 asg_extend.py
Running it twice does nothing the second time.
"""
import json
from collections import defaultdict
from pathlib import Path

ADD = 2   # October and November 2026

path = Path(__file__).parent / "asg-data" / "asg_demo.json"
d = json.loads(path.read_text())
if d.get("estimated"):
    print("Already extended:", d["estimated"])
    raise SystemExit
y0, m0 = map(int, d["start"].split("-"))
label = lambda k: f"{y0 + (m0 - 1 + k) // 12}-{(m0 - 1 + k) % 12 + 1:02d}"
n = d["months"]

for q in d["monthly"]["qty"]:
    now, before = sum(q[n - 3:n]), sum(q[n - 15:n - 12])
    ratio = min(2, max(.5, now / before)) if before else 1
    for k in range(n, n + ADD):
        q.append(round(q[k - 12] * ratio) if before else round(now / 3))

# budget: same month a year earlier by family and channel, plus 10%, for the new months at the far end
fam = {r[0]: r[d["items"]["cols"].index("line")] for r in d["items"]["rows"]}
fam_m = defaultdict(float)
for sku, ch, q in zip(d["monthly"]["sku"], d["monthly"]["channel"], d["monthly"]["qty"]):
    for k, v in enumerate(q):
        fam_m[(fam[sku], ch, k)] += v
have = {(r[0], r[1], r[2]) for r in d["budget"]["rows"]}
for (f, ch, k), v in sorted(fam_m.items()):
    if n <= k < n + ADD and v * 1.1 >= 1 and (label(k + 12), f, ch) not in have:
        d["budget"]["rows"].append([label(k + 12), f, ch, round(v * 1.1)])

d["months"] = n + ADD
d["estimated"] = [label(k) for k in range(n, n + ADD)]
d["note"] += " October and November 2026 are Mizan estimates."
path.write_text(json.dumps(d, separators=(",", ":")))
tot = lambda k: sum(q[k] for q in d["monthly"]["qty"])
print("Added", d["estimated"], {label(k): tot(k) for k in range(n - 14, n + ADD) if k >= n - 2 or k >= n + ADD - 14})
