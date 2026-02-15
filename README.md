# 🌐 ASSET-TOOL // Local Processing Node

**"Man is an individual only because of his intangible memory. But memory cannot exist without the shell to house it."**

`asset-tool` ist ein hochperformantes, lokales Mini-CDN Labor für Webentwickler. Es transformiert chaotische Rohdaten (RAW) in optimierte, einsatzbereite Asset-Packs für MVPs und POCs.

---

## 🛠 SYSTEM SPECS (The Shell)
- **Environment:** PHP 8.2 Apache / Dockerized LAMP Stack
- **Processing Core:** ImageMagick & GD-Library Hybrid-Pipeline
- **Persistence:** Persistent Host-Mounts für `/raw` und `/output`
- **UI:** Business-Punk High-Contrast Terminal (Grid/List View)

## 🧬 WORKFLOW CAPABILITIES
- **Neural Scrubbing:** Automatisierte Dateinamen-Bereinigung (Slugify) für URL-safe Assets.
- **Visual Synthesis:** High-Precision SVG-to-Raster Rendering.
- **Logic Kits:** Dynamische `workflows.json` Steuerung zur Generierung von:
   - **PWA Sets:** Manifest & Icons (192, 512).
   - **Social Kits:** Open Graph Previews (LinkedIn, Threads, Meta).
   - **Favicon Kits:** Full-Scale Icon Sets inkl. Apple Touch Icons.
   - **App Store Packs:** Scharf skalierte Icons für iOS & Android.
- **Data Extraction:** Instant ZIP-Archivierung kompletter Workflow-Sets.

## 🚀 INITIALIZE SYSTEM
Um den Visual Node auf deinem Ubuntu-System zu aktivieren:

### 1. Repository klonen
```bash
git clone https://github.com
cd asset-tool
