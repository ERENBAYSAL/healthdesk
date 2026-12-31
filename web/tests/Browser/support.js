import { test as base, expect } from '@playwright/test';

export { expect };

// Her testte tarayici konsolu izlenir: betik hatasi veya icerik guvenligi (CSP) ihlali testi dusurur.
export const test = base.extend({
    page: async ({ page }, use) => {
        const problems = [];
        page.on('pageerror', (error) => problems.push(error.message));
        page.on('console', (message) => message.type() === 'error' && problems.push(message.text()));
        await page.goto('/locale/tr');
        await use(page);
        expect(problems).toEqual([]);
    },
});

export async function signIn(page, name) {
    await page.goto('/login');
    await page.locator('form[action$="/login"] input[name=email]').fill(`${name}@healthdesk.test`);
    await page.locator('form[action$="/login"] input[name=password]').fill('demo1234');
    await page.locator('form[action$="/login"] input[name=password]').press('Enter');
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));
}
