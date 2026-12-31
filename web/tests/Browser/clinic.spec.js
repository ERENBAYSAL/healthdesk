import { expect, signIn, test } from './support.js';

test('hasta randevu alir, resepsiyon ekranina yenilemeden duser', async ({ page, browser }) => {
    const desk = await (await browser.newContext({ locale: 'tr-TR' })).newPage();
    await desk.goto('/locale/tr');
    await signIn(desk, 'derya.aslan');
    await expect(desk).toHaveURL(/\/staff$/);

    await signIn(page, 'selma.korkmaz');
    await page.goto('/appointments/book');
    await page.locator('.hd-spec').first().click();
    await page.locator('.hd-doc:visible').first().click();
    await page.locator('.hd-dayb:enabled').last().click();
    await page.locator('.hd-timeb:enabled').first().click();
    await page.locator('form.hd-book button:not([type=button]):visible').first().click();
    await page.waitForURL((url) => !url.pathname.endsWith('/book'));

    const toast = desk.locator('.hd-live-toast');
    await expect(toast).toContainText('Selma Korkmaz', { timeout: 15000 });
    await desk.context().close();
});

test('yonetici acik hatalari ve sistem durumunu gorur', async ({ page }) => {
    await signIn(page, 'admin');
    await page.goto('/admin/system');
    await expect(page.getByRole('heading', { name: 'Sistem Durumu' })).toBeVisible();
    await expect(page.getByText('Açık hata yok.')).toBeVisible();
});

test('baska cihazdaki oturum uzaktan kapatilir', async ({ page, browser }) => {
    const other = await (await browser.newContext({ locale: 'tr-TR' })).newPage();
    await signIn(other, 'zeynep.kurt');

    await signIn(page, 'zeynep.kurt');
    await page.goto('/profile');
    await page.getByRole('button', { name: 'Diğer tüm oturumları kapat' }).click();
    await expect(page.getByText('Bu cihaz')).toBeVisible();

    await other.goto('/profile');
    await expect(other).toHaveURL(/\/login$/);
    await other.context().close();
});

test('roller birbirinin sayfasina giremez', async ({ page }) => {
    await signIn(page, 'ahmet.yildirim');

    for (const path of ['/admin/dashboard', '/staff', '/doctor/patients']) {
        expect((await page.request.get(path)).status()).toBe(403);
    }
});
