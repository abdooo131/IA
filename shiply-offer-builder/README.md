# Shiply Offer Builder

Make a Shiply branded price offer for any company in a few minutes.
Type the prices on the left, the presentation builds itself on the right.

## How to open it

Open `index.html` in Chrome (double click it). No install, no server.

## How to make an offer

1. **Client & offer**: type the company name, upload their logo if you have it, pick the language (English, Arabic, or both).
2. **Delivery prices**: type the price for each service and zone. Use "Change all prices by %" to discount or raise every price at once.
3. Go through the other sections (size fees, light bulky, zones, remote areas, COD, value added services, insurance, terms, contact). Every section has a "show" switch to hide its slide.
4. **Save** keeps the offer in this browser. **⤓ JSON** downloads it as a file so you can send it to a colleague, **⤒ JSON** loads it back.
5. **Export PDF**: in the print window choose "Save as PDF". Each slide becomes one 16:9 page.
6. **Present**: full screen slides. Arrow keys or click to move, Esc to exit.

## Files

* `index.html`, `styles.css`, `app.js`: the tool
* `assets/`: Shiply slide backgrounds and logo mark, taken from the "Move Smarter. Ship Faster" deck

Light bulky prices are calculated automatically: every delivery price plus the light bulky extra.
