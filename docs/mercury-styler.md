# Mercury Styler

Mercury Styler has no runtime presets: each style is a **generated theme**, a full
copy of Mercury with the style's tokens, fonts, logo and colour scheme. This is
its official mechanism. The themes have no base theme and are committed.

Generated with (`scripts/generate-themes.sh`):

    dr mercury-styler:generate <style> mercury_<style> --name="Mercury <Style>" --no-sample

for encore, flatpack, hometown, junction, meadow, mixdown, mosaic, orbit, plinth,
tangram, vitrine and zine. No generated file was edited. Regenerating is not an
upgrade path: compare and merge by hand. The default theme is `mercury_meadow`.
Screenshots of each are in `docs/screenshots/`.
