> v0.2.0 ~ "VROOM in System admin, loaded on first use"

# v0.2.0 — VROOM in System admin, loaded on first use

---
## New

- **VROOM settings in System admin › Maps and routing:** the host and API key are settings rows with one-line descriptions (the full help as tips), removing a saved key is a toggle under it, and the section saves from its header. Elsewhere the settings panel looks as before.
- In System admin the settings are saved from the page's settings bar.

---
## Faster

- VROOM is listed as a route optimization engine as soon as Fleet-Ops loads, but its own code downloads only the first time a route is optimized with it — no longer on every home and Fleet-Ops page. With a Fleet-Ops that cannot register engines lazily it still loads up front.

---
## Upgrading

- Requires **Fleetbase console v0.10.0** or later: `@fleetbase/ember-core` and `@fleetbase/ember-ui` **^0.5.0**, and **fleetbase/core-api ^2.1.0** for System admin.
- The server's CI now runs on **PHP 8.4**, as core-api 2.0.14 and later need it.
- No migrations and no configuration changes.

---
## Need help?
- [GitHub Discussions](https://github.com/fleetbase/fleetbase/discussions)
- [Discord](https://discord.gg/HnTqQ6zAVn)
---
