import { expect, signIn, test } from './support.js';

test('herkese acik sayfalar acilir ve sayfa yana tasmaz', async ({ page }) => {
    for (const path of ['/', '/doctors', '/login', '/register']) {
        await page.goto(path);
        await expect(page.locator('h1:visible, h2:visible').first()).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBeLessThanOrEqual(1);
    }
});

test('koyu tema dugmesi calisir ve hatirlanir', async ({ page }) => {
    await page.goto('/login');
    const isDark = () => page.evaluate(() => document.documentElement.classList.contains('dark'));
    const before = await isDark();
    await page.locator('[data-theme-toggle]:visible').first().click();
    expect(await isDark()).toBe(!before);
    await page.reload();
    expect(await isDark()).toBe(!before);
});

test('randevu sayfasi once giris ister, sonra kaldigi yere doner', async ({ page }) => {
    await page.goto('/appointments/book');
    await expect(page).toHaveURL(/\/login$/);
    await signIn(page, 'ahmet.yildirim');
    await expect(page).toHaveURL(/\/appointments\/book$/);
});

test('panel sayfalari dar telefonda yana tasmaz', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 700 });
    await signIn(page, 'admin');

    for (const path of ['/admin/dashboard', '/admin/appointments', '/admin/audit-log', '/admin/payments', '/admin/system', '/profile']) {
        await page.goto(path);
        expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), path).toBeLessThanOrEqual(1);
    }
});
