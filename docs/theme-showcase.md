# Theme showcase and switcher

- `?style=<name>` shows a style and remembers it in the `d12_style` cookie
  (90 days, HttpOnly, SameSite=Lax). `?style=default` forgets it.
- `?preview_style=<name>` applies to one response only (comparison frames).
- Only the twelve names are accepted. Configuration is never written.
- A theme negotiator picks the theme; admin pages keep the admin theme.
- Render and Dynamic Page Cache vary by theme already. Internal Page Cache is
  subclassed so its key includes the style. A proxy cache or CDN added in front
  must do the same.
- `/theme-showcase` lists styles with screenshot, palette and type sample;
  `/theme-showcase/compare` shows two side by side.

Card screenshots are made from this site by `node tests/make-previews.js` after a
test run.
