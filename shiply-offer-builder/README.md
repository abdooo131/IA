# Shiply Offer & Contract Builder

Make a Shiply branded price offer, or a service agreement, for any company in a few minutes.
Use the switch at the top: **Offer builder** makes the presentation, **Contract builder** makes an A4 agreement.
Both share the client name and prices, so the contract's price annex fills itself in.

## How to open it

Open `index.html` in Chrome (double click it). No install, no server.

## How to make an offer

1. **Client & offer**: type the company name, upload their logo if you have it, pick the language (English, Arabic, or both).
2. **Delivery prices**: type the price for each service and zone. Use "Change all prices by %" to discount or raise every price at once.
3. Go through the other sections (size fees, light bulky, zones, remote areas, COD, value added services, insurance, terms, contact). Every section has a "show" switch to hide its slide.
4. **Save** keeps the offer in this browser. **⤓ JSON** downloads it as a file so you can send it to a colleague, **⤒ JSON** loads it back.
5. **Export PDF**: in the print window choose "Save as PDF". Each slide becomes one 16:9 page.
6. **Present**: full screen slides. Arrow keys or click to move, Esc to exit.

## Contract builder

1. Switch to **Contract builder**.
2. **Agreement details**: number, dates, city, duration, COD transfer cycle, notice and payment days. These fill the clauses automatically.
3. **First party / Second party**: legal names, register numbers, address, signatory. Empty fields print as blank lines to fill by hand.
4. **Clauses**: edit, add or remove clauses in English and Arabic.
5. **Export PDF** gives an A4 contract with signature block and annexes (prices, zones).

The default clauses are a starting draft. Have them reviewed by your lawyer before using them with clients.

## Files

* `index.html`, `styles.css`, `app.js`: the tool
* `contract.js`: the contract builder
* `assets/`: Shiply slide backgrounds and logo mark, taken from the "Move Smarter. Ship Faster" deck

Light bulky prices are calculated automatically: every delivery price plus the light bulky extra.
