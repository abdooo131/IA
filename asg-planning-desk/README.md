# ASG Planning Desk

Demand forecasting and production planning desk for Ahram Security Group (Ahram, AFM and Sicuro lines).

## Run it locally

Double click `index.html`, or on a Mac:

```
open asg-planning-desk/index.html
```

No server, packages or Docker needed. Everything runs in the browser.

## What it does

* **Monthly forecast per family and sales channel.** Each product family is forecast on its own for dealer, project
  and export, 6 months ahead, and the SKU forecasts are shared out under that total. Forecasts stop at months; only
  the factory schedule in the Production plan is weekly.
* **Accuracy target 80%.** Monthly accuracy (100% minus WAPE, tested 1 to 3 months ahead over the last 6 months) is
  shown per family and channel against the 80% target.
* **Consensus (S&OP):** statistical forecast + sales input + marketing input + S&OP constraint = final, per family,
  channel and month, next to budget and last year. For example 1000 + 50 + 10 − 30 = 1030. Applying it rebuilds the
  plan. Inputs are kept in this browser.
* **New products:** an analogue product's launch curve (the copilot suggestion) or the averaged inputs of marketing,
  sales, product management and demand planning, or a blend. Gates 1 Concept, 2 Development, 3 Launch approved,
  4 Launched; before gate 3 the forecast is shown but not planned.
* **Budget instead of cost:** an optional sales budget sets ABC class and priority (no budget: last 12 months' units).
  Cost price is never used to rank or plan.
* **Seasonality and trends** (Drivers tab): the monthly pattern per family and channel with its two peak months, and
  the trend against the year before.
* **Merchandise view:** a table with each SKU on the left, its monthly sales side by side, then total sales, stock,
  forecast (next 1, 3 or 6 months) and the order quantity or overstock quantity. Above it, sales per department per
  month with share, change on the year before and a trend line. Choose the last 12 or 24 months or any year, in units
  or EGP; click a department to show only its SKUs; sort by any column; copy as CSV.
* **Tabs:** Overview, Forecast (lines and SKUs by month and channel), Consensus, New products, Merchandise, Products, Production plan (capacity schedule,
  late orders, raw materials), Stock health, Drivers (everything that moves the forecast), Pricing, Data issues,
  Upload data.
* Filters by product line, factory, finish and search apply to every tab. Every SKU opens a drawer that explains its
  forecast step by step.

## How the forecast is built (engine.js)

1. Weekly dealer demand: shipped plus recorded lost orders; cancelled orders removed.
2. Stockout weeks filled in; demand that moved to sibling sizes (or finishes) while one was out is taken back off them.
3. Price changes and promotions: the buy ahead, dip and promotion lift are measured from past events and removed.
4. Calendar removed: Ramadan, Eid al Fitr, Eid al Adha, public holidays, year end stocking, and each line's yearly shape.
5. Seven models (30 and 90 day rate, SES, damped trend, Croston, SBA, product share) plus an ensemble are backtested
   on 4 windows of 8 weeks; the lowest error wins per SKU.
6. The winner's level is put back through the calendar and any announced price changes or promotions.
7. Construction activity: cement sales lead lock demand by 6 months; each line's elasticity is measured and applied.
   A devaluation of more than 5% in a month is treated as a coming price rise.
8. Dealer stock above or below normal pulls the next 8 weeks down or up.
9. New SKUs follow an analogue's launch curve (the SKU they replace, a chosen analogue, or the newest sibling launched in
   the history) and/or the team's collaborative inputs; phase outs stop at their end date.
10. Export run rate and confirmed project and export orders are added on top.
11. Each family and channel is forecast monthly (seasonal naive, SES, damped Holt, 3 and 6 month averages, SBA, and for
    dealer the sum of the SKU forecasts), backtested over the last 6 months; the most accurate wins. Consensus inputs
    are added, and the SKU forecasts are scaled so they add up to the final in every month. Confirmed project orders
    are kept as a floor.

The plan then uses forecast demand over each source's lead time plus safety stock (service level by ABC and XYZ
class, ABC from budget units), rounds to cartons and minimum batch, and schedules factory orders most urgent first within weekly capacity.

## Put it online (AWS Lightsail, beside Tally)

From your Mac, in the repository folder:

```
asg-planning-desk/deploy/lightsail/deploy.sh 16.16.224.173
```

It packs the last commit's page, copies it over SSH (key `~/.ssh/eve-planner_rsa`) into a new folder under
`~/mizan/releases` on the server, points `~/mizan/current` at it, restarts the `mizan` service (port 8080), checks the
page answers and switches back by itself if not, then keeps the last 3 releases. Tally's files, services and web server
are never touched. It takes under a minute. Uncommitted edits are not deployed.

First time only: in the Lightsail console open the instance, Networking, IPv4 Firewall, and add a Custom TCP rule for
port 8080. Mizan is then at `http://16.16.224.173:8080`. Optional settings: `MIZAN_SSH_KEY`, `MIZAN_SSH_USER`
(the script tries ubuntu, bitnami, ec2-user and admin) and `MIZAN_PORT`.

## Put it online (AWS Amplify)

`amplify.yml` at the repository root publishes this page and `sample-data/` as a static site; nothing else in the
repository goes online. One time setup in the AWS console:

1. Open **AWS Amplify**, choose **Create new app**, then **GitHub**, and allow Amplify to read `abdooo131/IA`.
2. Pick the repository and the branch to publish. Leave "My app is a monorepo" unticked; `amplify.yml` is found.
3. **Next**, then **Save and deploy**. After a minute or two the app shows its `amplifyapp.com` link.

Every push to that branch redeploys the site automatically.

## Use your own data

Open the **Upload data** tab and add CSV or Excel exports. Column names are matched loosely.

| File | Required | Columns (bold are required) | Switches on |
|---|---|---|---|
| Item list | yes | **sku, product, line, source**, department, finish, size, unit_cost, price, model, launch_date, end_date, replaces | launches and phase outs |
| Sales history | yes | **date, sku, qty**, status (shipped, cancelled, lost), channel (dealer, project, export), reason, value | channels, lost orders, cancellations |
| Stock on hand | yes | **sku, on_hand**, committed, incoming | the plan |
| Factories and suppliers | no | **source, lead_time_days**, type, carton, min_batch, weekly_capacity, confirmed | lead times, batches, schedule |
| Price changes and promotions | no | **type, start, pct**, end, line, sku, name | buy ahead, dips, promotion lift |
| Confirmed future orders | no | **due_date, sku, qty**, channel | project and export orders |
| Sales budget | no | **month, qty**, line, channel, sku | ABC by budget, forecast vs budget |
| Market data | no | **month**, cement, usd_egp, cpi | construction lag, devaluations |
| Dealer stock | no | **date, sku, stock, sell_out**, dealer | dealer overstock and understock |
| Stockout days | no | **date, sku, days_out** | lost demand |
| Bill of materials | no | **sku, material, qty_per_unit** | raw material needs |
| Material stock | no | **material, on_hand**, unit, on_order, lead_time_days | material shortages |

* Two years of sales gives seasonality and the construction link; at least 26 weeks is needed.
* Dates can be `YYYY-MM-DD` or `DD/MM/YYYY`. Excel needs an internet connection the first time; CSV works offline.
* Files are read in your browser and never sent anywhere. The last build is remembered in this browser;
  **Switch back to demo data** on the Upload data tab clears it.

`sample-data/` holds the demo data in exactly this format, so you can try the upload with it.

## Files

* `engine.js` is the forecasting and planning engine.
* `template.html` is the page.
* `generate.py` creates the synthetic demo data: seven years of weekly history (October 2019 to September 2026, including
  the 2020 lockdown dip and the 2022 to 2024 devaluations and price rises), 153 SKUs in four departments, about 10 million
  units a year, every factor above built in,
  and every product line, factory and finish in every state so any filter shows a full page), writes `sample-data/`,
  and builds `index.html` from `template.html`, `engine.js` and the demo data. Run `python3 generate.py` after
  changing the template or engine.

## What is real and what is not

* Product families and model codes (MI, ME and CY locks and cylinders, padlocks, rim locks, AFM locks, Sicuro handles)
  follow ASG's public catalogues. Handle, hinge, smart lock and new model codes are placeholders.
* The Egyptian calendar (Ramadan, Eid, public holidays) is real.
* Everything else in the demo is synthetic: sales, stock, costs, capacities, lead times, events, market data, dealers
  and materials. Uploading your own files replaces it.
