import { defineConfig, devices } from '@playwright/test';
import { fileURLToPath } from 'node:url';

const port = 8099;
const baseURL = `http://127.0.0.1:${port}`;

// Testler kendi veritabaninda calisir; gelistirme veritabanina dokunulmaz.
const env = {
    APP_ENV: 'local',
    APP_URL: baseURL,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: fileURLToPath(new URL('./database/browser-tests.sqlite', import.meta.url)),
    MAIL_MAILER: 'array',
    QUEUE_CONNECTION: 'sync',
    CACHE_STORE: 'database',
    SESSION_DRIVER: 'database',
    PHP_CLI_SERVER_WORKERS: '4',
};

export default defineConfig({
    testDir: './tests/Browser',
    outputDir: './storage/framework/testing/browser',
    // Testler ayni demo verisini paylasir; sirayla calisir.
    workers: 1,
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: 'list',
    use: { baseURL, locale: 'tr-TR', reducedMotion: 'reduce', trace: 'retain-on-failure' },
    projects: [
        {
            name: 'chrome',
            use: { ...devices['Desktop Chrome'], launchOptions: { executablePath: process.env.CHROME_PATH || undefined } },
        },
        {
            name: 'telefon',
            testMatch: /public\.spec\.js/,
            use: { ...devices['Pixel 7'], launchOptions: { executablePath: process.env.CHROME_PATH || undefined } },
        },
    ],
    webServer: {
        command: `php -r "touch(getenv('DB_DATABASE'));" && php artisan migrate:fresh --seed --force && php artisan serve --port=${port} --no-reload`,
        url: `${baseURL}/up`,
        env,
        timeout: 120000,
        reuseExistingServer: false,
        // Laravel sunucuyu ayri bir surec grubunda acar; dogrudan oldurulurse arkada acik kalir ve komut bitmez.
        gracefulShutdown: { signal: 'SIGTERM', timeout: 10000 },
    },
});
