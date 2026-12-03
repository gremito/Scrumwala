import { defineConfig, devices } from '@playwright/test';

// App must be running: `docker compose up -d --wait` + migrations (see AGENTS.md "Commands").
export default defineConfig({
  testDir: './tests',
  timeout: 30_000,
  retries: process.env.CI ? 1 : 0, // one retry in CI; a test that only passes on retry is reported as flaky
  reporter: [['list'], ['html', { open: 'never', outputFolder: '../test-results/e2e-report' }], ['junit', { outputFile: '../test-results/e2e-junit.xml' }]],
  outputDir: '../test-results/e2e-artifacts',
  use: {
    baseURL: process.env.BASE_URL ?? 'http://127.0.0.1:8080',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
    { name: 'mobile', use: { ...devices['Pixel 7'] } },
  ],
});
