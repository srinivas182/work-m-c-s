# Sprint 38: Stock that survives load-shedding

| | |
|---|---|
| **Status** | Approved by WURK (1 Dec 2026: "barcode scanning with the phone camera, low-stock alerts, reordering from suppliers on WhatsApp, app works offline") |
| **Release** | v1.0.0-rc.8 |
| **Depends on** | Sprint 19 (shop, variants, stock), Sprint 26.2 (stock per branch), Sprint 22 (offline queue on the phone), Sprint 20 (push notifications) |
| **Next** | Sprint 39: funding, AI coach and price comparison |

## Why

Small shops count stock on paper, find out they've run out when a customer asks, and phone suppliers from memory. Stock apps need a scanner, a laptop and steady power and signal, and South Africa often has none of these.

## What the market leaders do

| Leader | What works | Where it falls short | What WURK does better |
|---|---|---|---|
| **Lightspeed, Vend** | Strong inventory and purchase orders | Expensive, made for retail chains, needs signal | In the same app as bookings, website and shop; counts queue offline and send when the power is back |
| **Shopify POS** | Barcode scanning | US-first; purchase orders by email; extra cost | Scans with the phone camera (no scanner needed); handheld scanners also work; reorders open in the owner's own WhatsApp, which is how SA suppliers actually take orders |
| **Yoco, iKhokha** | Simple product lists at the till | No low-stock alerts or supplier reorders | A push once when an item runs low (not every sale), and a ready reorder list per supplier |
| **Paper and Excel** | Free | Out of date the moment it's written | Every delivery and count recorded, with who did it |

## Scope

### 38.1 Find by scan or search (Shop → Stock)
- **Use the camera** reads EAN, UPC, Code 128/39 and QR with the phone's camera (Chrome on Android; elsewhere the button is hidden). A handheld scanner types into the search box. Finds by barcode or SKU and jumps to the item; an unknown code says how to add it.

### 38.2 Count or receive
- **Delivery in (+)** adds; **Counted (set to)** sets the shelf total. Each one is recorded (`shop_stock_moves`: change, reason, who). Per branch where there are several.
- Works **offline**: the phone keeps the change and sends it when signal returns (the offline queue from Sprint 22).

### 38.3 Running low
- Per item: barcode, **running low at**, **order how many**, supplier.
- When a sale or count takes an item to or below its level, the people who manage the shop get **one push**. No more pushes until the item is restocked above the level.

### 38.4 Suppliers and reorders
- Suppliers with a WhatsApp number. **Running low** groups items per supplier with a ready message ("Hi Sasko Depot, please can we order: - 24 × White bread (BRD-W)…"). **Reorder on WhatsApp** opens the owner's own WhatsApp with the message filled in, so it's free and nothing is sent until they press send. **Ordered** notes it.
- Items running low without a supplier are listed so the owner can link one.

## Verification

| # | Check | How | Result |
|---|---|---|---|
| 1 | Find by barcode and by SKU; unknown code 404 | `StockTest` | Pass |
| 2 | Delivery adds, count sets; moves recorded (+12, −4) | `StockTest` | Pass |
| 3 | Push once when low; again only after a restock | `StockTest` | Pass |
| 4 | Low items grouped by supplier; wa.me link with +27 number and the list | `StockTest` | Pass |
| 5 | Untracked items refused | `StockTest` | Pass |
| 6 | CI green | CI | |
