# 🗺️ Map Setup Guide
> **Smart Tourism KSA — GPS Location Feature (Leaflet + OpenStreetMap)**

The project now uses **Leaflet.js + OpenStreetMap** — a 100% free, no-API-key-required solution.

---

## ✅ No API Key Needed

All map features work out-of-the-box:

| Feature | Technology | Cost |
|---------|------------|------|
| Admin map picker | Leaflet.js + OpenStreetMap CDN | Free |
| Click / drag marker | Leaflet.js events | Free |
| Public mini-map preview | Leaflet.js + OpenStreetMap CDN | Free |
| "View on Google Maps" button | Google Maps URL (`google.com/maps?q=LAT,LNG`) | Free* |

> *Opening a Google Maps URL in a new tab does not require an API key.

---

## 📦 What's Included (CDN, no install needed)

Both pages load Leaflet automatically from CDN:

```html
<!-- CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" ...>

<!-- JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" ...></script>
```

No npm, no build step, no account registration.

---

## 🗄️ Database Migration (run once)

In **phpMyAdmin → smart_tourism_ksa → SQL tab**, run:

```sql
ALTER TABLE place
    ADD COLUMN latitude  DECIMAL(10,8) DEFAULT NULL AFTER placeImage,
    ADD COLUMN longitude DECIMAL(11,8) DEFAULT NULL AFTER latitude;
```

> [!NOTE]
> This is non-destructive. Existing places get `NULL` coordinates and won't show any map UI until edited and pinned on the map.

---

## 🧪 Test Checklist

- [ ] Go to Admin → Add Place — map loads centred on Saudi Arabia
- [ ] Click on map → red pin drops, lat/lng update
- [ ] Drag the pin → lat/lng update in real time
- [ ] Submit without pinning → blocked with warning
- [ ] Submit with pin → saved to DB
- [ ] Edit an existing place with coords → pin loads at saved position
- [ ] Public Places page → "View on Google Maps" button appears for pinned places
- [ ] Mini-map preview renders correctly on place cards

---

## OpenStreetMap Attribution

By using OpenStreetMap tiles you agree to their [tile usage policy](https://operations.osmfoundation.org/policies/tiles/).
The attribution `© OpenStreetMap contributors` is automatically shown on every map.
