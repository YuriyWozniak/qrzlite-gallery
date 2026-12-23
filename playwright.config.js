// Browser tests against a Joomla site that has the plugin: JOOMLA_SITE=/path/to/joomla npm run test:browser
const { defineConfig, devices } = require('@playwright/test');

const port = 8097;

module.exports = defineConfig({
  testDir: 'tests/Browser',
  outputDir: '.cache/browser',
  // One site with one set of settings: one test at a time
  workers: 1,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  reporter: 'list',
  globalSetup: require.resolve('./tests/Browser/setup.js'),
  use: { baseURL: `http://127.0.0.1:${port}/`, screenshot: 'only-on-failure', ...devices['Desktop Chrome'] },
  webServer: {
    command: `php -S 127.0.0.1:${port} -t "${process.env.JOOMLA_SITE}"`,
    url: `http://127.0.0.1:${port}/language/en-GB/install.xml`,
    stderr: 'ignore',
    env: { PHP_CLI_SERVER_WORKERS: '4' },
  },
});
