import { defineConfig } from '@playwright/test';

if (!process.env.PLAYWRIGHT_E2E_URL) {
    throw new Error('Run npm run test:e2e to provision the isolated application.');
}

export default defineConfig({
    testDir: './tests/E2E',
    workers: 1,
    retries: 0,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: process.env.PLAYWRIGHT_E2E_URL,
        browserName: 'chromium',
        headless: true,
        launchOptions: { executablePath: process.env.E2E_CHROMIUM },
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
});
