import { defineConfig, devices } from '@playwright/test';
import base from './playwright.config';

/**
 * Real case: satu project per tipe dari quotation sampai lunas, dengan jam aplikasi yang dimajukan berbulan-bulan.
 * Terpisah dari suite biasa karena jam palsu berlaku untuk seluruh server. Jalankan: npm run test:e2e:real-case
 */
export default defineConfig({
  ...base,
  testIgnore: [],
  testMatch: /flows\/real-case\/.*\.spec\.ts$/,
  fullyParallel: false,
  timeout: 1_200_000,
  expect: { timeout: 15_000 },
  webServer: { ...base.webServer as object, command: 'E2E_REAL_CASE=1 bash tests/e2e/start-server.sh' } as typeof base.webServer,
  use: { ...base.use, trace: 'retain-on-failure', screenshot: 'only-on-failure' },
  projects: [
    { name: 'setup', testMatch: /.*\.setup\.ts/ },
    { name: 'real-case', use: { ...devices['Desktop Chrome'] }, dependencies: ['setup'] },
  ],
});
