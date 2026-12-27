// Showcase preview cards and documentation screenshots, from the test output.
const sharp = require('sharp');
const fs = require('fs');
const styles = ['encore', 'flatpack', 'hometown', 'junction', 'meadow', 'mixdown', 'mosaic', 'orbit', 'plinth', 'tangram', 'vitrine', 'zine'];
(async () => {
  fs.mkdirSync('../docs/screenshots', { recursive: true });
  for (const s of styles) {
    await sharp(`screenshots/${s}-home-desktop.jpg`).extract({ left: 0, top: 0, width: 1440, height: 900 }).resize(640, 400).jpeg({ quality: 80 })
      .toFile(`../web/modules/custom/drupal12_theme_showcase/images/previews/${s}.jpg`);
    for (const page of ['home', 'components']) {
      await sharp(`screenshots/${s}-${page}-desktop.jpg`).resize({ width: 960 }).jpeg({ quality: 65 }).toFile(`../docs/screenshots/${s}-${page}.jpg`);
    }
  }
})();
