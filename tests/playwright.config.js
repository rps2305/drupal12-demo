const { defineConfig } = require('@playwright/test');
module.exports = defineConfig({
  testDir: '.',
  timeout: 120000,
  workers: 4,
  reporter: [['list']],
  use: { baseURL: process.env.BASE_URL || 'http://localhost:8099', ignoreHTTPSErrors: false },
});
