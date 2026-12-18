import { test, expect, type Page } from '@playwright/test';
import { submitRequest } from './request';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import { fillLogin, loginAdmin, loginStudent, openRequestForm } from './student';

test('Editor menyarankan kunci unik dan menyisipkan format serta data', async ({ page }) => {
    await loginAdmin(page);
    await page.goto('/admin/types/create');
    await page.getByLabel('Nama', { exact: true }).fill('Surat contoh');
    await page.getByLabel('Kode klasifikasi').fill('TEST');
    for (const key of ['nama_2', 'nama_3']) {
        await page.getByRole('button', { name: 'Tambah isian' }).click();
        const field = page.locator('#builder fieldset').nth(key === 'nama_2' ? 0 : 1);
        await field.getByLabel('Label').fill('Nama');
        await field.getByLabel('Label').press('Tab');
        await expect(field.getByLabel('Kunci isian')).toHaveValue(key);
    }
    const template = page.getByLabel('Isi template');
    await template.fill('Contoh');
    await template.selectText();
    await page.getByRole('button', { name: 'Tebal' }).click();
    const menu = page.getByLabel('Sisipkan data');
    await menu.focus();
    await menu.selectOption('nama_2');
    await expect(template).toHaveValue('[b]Contoh[/b]{{nama_2}}');
    const popup = page.waitForEvent('popup');
    await page.getByRole('button', { name: 'Pratinjau draf' }).click();
    const preview = await popup;
    await expect(preview.locator('article b')).toHaveText('Contoh');
    await expect(preview.locator('article')).toContainText('Contoh Nama');
    await expect(preview.locator('article .letterhead')).toBeVisible();
    await expect(preview.locator('article')).toContainText('NIP');
});

test('Filter pengguna mempertahankan tab dan dialog dapat dibatalkan', async ({ page }) => {
    await loginAdmin(page);
    await page.goto('/admin/users');
    const guru = page.getByRole('button', { name: 'Guru', exact: true });
    await guru.click();
    await expect(guru).toHaveAttribute('aria-pressed', 'true');
    const search = page.getByLabel('Cari nama');
    let releaseFilter: () => void;
    const filterGate = new Promise<void>(resolve => { releaseFilter = resolve; });
    await page.route('**/livewire-*/update*', async route => {
        await filterGate;
        await route.continue();
    }, { times: 1 });
    try {
        await search.fill('zzzzz');
        await expect(page.getByText('Memuat hasil...')).toBeVisible();
        if (process.env.ESURAT_SCREENSHOTS) {
            const folder = join(process.env.ESURAT_SCREENSHOTS, 'interactions');
            await mkdir(folder, { recursive: true });
            await page.screenshot({ path: join(folder, 'filter-loading.png') });
        }
    } finally {
        releaseFilter!();
    }
    await expect(page.locator('.empty')).toHaveText('Tidak ada akun yang sesuai. Coba reset filter.');
    if (process.env.ESURAT_SCREENSHOTS) {
        const folder = join(process.env.ESURAT_SCREENSHOTS, 'interactions');
        await mkdir(folder, { recursive: true });
        await page.screenshot({ path: join(folder, 'empty-search.png') });
    }
    await page.getByRole('button', { name: 'Reset Filter' }).click();
    await expect(search).toHaveValue('');
    await expect(guru).toHaveAttribute('aria-pressed', 'true');
    await page.getByRole('link', { name: 'Kelola' }).first().click();
    const remove = page.getByRole('button', { name: 'Hapus akun' });
    await remove.click();
    await expect(page.getByRole('button', { name: 'Batal', exact: true })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(remove).toBeFocused();
    await page.goto('/admin/users');
    const deleted = page.getByRole('button', { name: 'Dihapus', exact: true });
    await deleted.click();
    await page.getByRole('button', { name: 'Pulihkan', exact: true }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Pulihkan' }).click();
    await page.getByRole('button', { name: 'Saya sudah mencatat akses akun' }).click();
    await deleted.click();
    await expect(page.locator('.empty')).toHaveText('Tidak ada akun dalam kategori ini.');
    if (process.env.ESURAT_SCREENSHOTS) {
        await page.screenshot({ path: join(process.env.ESURAT_SCREENSHOTS, 'interactions', 'empty-category.png') });
    }
});

const sizes = [
    ['desktop', 1440, 900], ['tablet', 768, 1024], ['mobile', 390, 844], ['narrow', 320, 740],
] as const;

for (const [device, width, height] of sizes) {
    test('Navigasi dan tata letak ' + device, async ({ page, browser, baseURL }) => {
        test.setTimeout(120000);
        async function capture(current: Page, name: string) {
            await expect(current.locator('main h1')).toBeVisible();
            await current.evaluate(() => document.fonts.ready);
            expect(await current.evaluate(() => document.documentElement.scrollWidth - innerWidth), name).toBeLessThanOrEqual(0);
            const overlay = current.locator('.account[open] .panel, dialog[open]');
            if (await overlay.count()) {
                await expect(overlay).toHaveCSS('opacity', '1');
                await expect(overlay).toHaveCSS('transform', 'none');
                expect(await overlay.evaluate(el => {
                    const rect = el.getBoundingClientRect();
                    return el.contains(document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2));
                })).toBe(true);
                if (await current.locator('dialog[open]').count()) {
                    await expect(current.locator('body')).toHaveCSS('overflow', 'hidden');
                    expect(await overlay.evaluate(el => getComputedStyle(el, '::backdrop').backgroundColor)).toBe('rgba(15, 23, 42, 0.42)');
                }
            }
            const root = process.env.ESURAT_SCREENSHOTS;
            if (root && !['admin-users', 'admin-user-create', 'admin-letter-type-edit', 'student-request-form', 'admin-request-detail'].includes(name)) {
                await mkdir(join(root, device), { recursive: true });
                await current.screenshot({ path: join(root, device, name + '.png'), fullPage: await overlay.count() === 0 });
            }
        }

        async function checkDetail(current: Page, name: string) {
            const row = current.locator('.request-list tbody tr').first();
            const ticket = row.getByRole('link', { name: /^REQ-/ });
            const detail = row.getByRole('link', { name: /^Detail REQ-/ });
            await expect(detail).toHaveAttribute('href', (await ticket.getAttribute('href'))!);
            await expect(detail).toHaveText('Detail');
            await detail.scrollIntoViewIfNeeded();
            await expect(detail).toBeInViewport({ ratio: 1 });
            const box = (await detail.boundingBox())!;
            if (width < 640) {
                expect(box.height).toBeGreaterThanOrEqual(44);
                expect(box.x).toBeGreaterThan((await ticket.boundingBox())!.x);
            }
            expect(await current.locator('.request-list').evaluate(el => el.scrollWidth - el.clientWidth)).toBe(0);
            await capture(current, name);
            const url = await ticket.getAttribute('href');
            await detail.click();
            await expect(current).toHaveURL(url!);
            await current.goBack();
        }

        await page.setViewportSize({ width, height });
        await page.goto('/login');
        await capture(page, 'login');
        await page.getByLabel('Tampilkan sandi').click();
        await expect(page.getByLabel('Kata sandi')).toHaveAttribute('type', 'text');
        await loginAdmin(page);
        await capture(page, 'admin-dashboard');
        const quickLinks = page.getByRole('navigation', { name: 'Akses cepat' }).getByRole('link');
        await expect(quickLinks).toHaveText(['Arsip surat terbit', 'Catat surat masuk', 'Kelola pengguna']);
        const first = await quickLinks.nth(0).boundingBox();
        const second = await quickLinks.nth(1).boundingBox();
        expect(first!.height).toBeGreaterThanOrEqual(44);
        if (width >= 768) {
            expect(first!.y).toBe(second!.y);
        } else {
            expect(first!.x).toBe(second!.x);
            expect(second!.y).toBeGreaterThan(first!.y);
        }
        if (device === 'desktop') {
            await page.getByLabel('Menu akun').click();
            await capture(page, 'account-menu');
            await page.keyboard.press('Escape');
            await expect(page.getByLabel('Menu akun')).toBeFocused();
            await page.emulateMedia({ reducedMotion: 'reduce' });
            for (const [w, h] of [[1366, 768], [1024, 768], [360, 800]]) {
                await page.setViewportSize({ width: w, height: h });
                await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth)).toBe(w);
            }
            await page.setViewportSize({ width, height });
            await page.getByLabel('Menu akun').click();
            expect(await page.locator('.account .panel').evaluate(el => getComputedStyle(el).animationName)).toBe('none');
            await page.keyboard.press('Escape');
            await page.locator('.stat').filter({ hasText: 'Diajukan' }).click();
            await expect(page.getByRole('combobox', { name: 'Status', exact: true })).toHaveValue('diajukan');
            await page.getByRole('button', { name: 'Reset Filter' }).click();
            await expect(page.getByRole('combobox', { name: 'Status', exact: true })).toHaveValue('');
        }
        if (width < 1024) {
            const toggle = page.getByLabel('Buka menu');
            await toggle.focus();
            await page.keyboard.press('Enter');
            await expect(page.getByLabel('Tutup menu')).toBeFocused();
            await capture(page, 'admin-navigation');
            expect((await page.locator('#drawer').boundingBox())!.x).toBe(0);
            await page.keyboard.press('Escape');
            await expect(toggle).toBeFocused();
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await toggle.click();
            await expect(page.locator('#drawer')).toHaveCSS('animation-name', 'none');
            await page.keyboard.press('Escape');
            await page.emulateMedia({ reducedMotion: 'no-preference' });
        }
        await page.goto('/admin/users');
        await capture(page, 'admin-users');
        await page.getByRole('link', { name: 'Kelola' }).first().click();
        await page.getByRole('button', { name: 'Hapus akun' }).click();
        await expect(page.getByRole('dialog')).toBeInViewport();
        await capture(page, 'confirmation-dialog');
        await page.keyboard.press('Escape');
        await expect(page.getByRole('button', { name: 'Hapus akun' })).toBeFocused();
        await expect(page.locator('body')).not.toHaveCSS('overflow', 'hidden');
        await page.goto('/admin/users/create?role=siswa');
        await capture(page, 'admin-user-create');
        await page.goto('/admin/types/1/edit');
        await capture(page, 'admin-letter-type-edit');
        await page.goto('/pengajuan');
        await checkDetail(page, 'admin-request-list');
        const submitted = page.getByRole('link', { name: /^REQ-(?!E2E-REPORT)/ });
        const tickets = page.getByRole('link', { name: /^REQ-/ });
        await (await submitted.count() ? submitted : tickets).first().click();
        await capture(page, 'admin-request-detail');

        for (const scenario of ['report', 'teacher']) {
            const user = await browser.newPage({ baseURL, viewport: { width, height } });
            await loginStudent(user, scenario);
            await capture(user, scenario === 'teacher' ? 'teacher-dashboard' : 'student-dashboard');
            await expect(user.getByRole('navigation', { name: 'Akses cepat' }).getByRole('link')).toHaveText(['Riwayat pengajuan', 'Surat terbit']);
            await expect(user.locator('a[href$="/admin/users"]')).toHaveCount(0);
            if (scenario === 'report') {
                await openRequestForm(user);
                await capture(user, 'student-request-form');
                await user.goto('/pengajuan');
                await checkDetail(user, 'student-request-history');
                if (width < 640) {
                    await user.getByRole('button', { name: 'Cari dan filter' }).click();
                    await expect(user.getByLabel('Cari pengajuan')).toBeVisible();
                }
                expect(await user.locator('.compact').evaluate(el => el.scrollWidth - el.clientWidth)).toBe(0);
            }
            if (scenario === 'teacher') {
                await submitRequest(user, 'Detail riwayat guru', 'Surat guru E2E');
                await user.goto('/pengajuan');
                await checkDetail(user, 'teacher-request-history');
            }
            await user.close();
        }
    });
}

test('Perubahan wajib membatasi navigasi dan tetap menyediakan keluar', async ({ page }) => {
    await fillLogin(page, 'first-login');
    await expect(page).toHaveURL(/\/password$/);
    await expect(page.getByRole('navigation')).toHaveCount(0);
    await expect(page.getByLabel('Kata sandi saat ini', { exact: true })).toBeEditable();
    await page.goto('/beranda');
    await expect(page).toHaveURL(/\/password$/);
    await page.getByRole('button', { name: 'Keluar' }).click();
    await page.goto('/beranda');
    await expect(page).toHaveURL(/\/login$/);
});


test('Masuk menampilkan proses dan kembali tersedia setelah validasi', async ({ page }) => {
    await page.goto('/login');
    await page.evaluate(() => {
        window.addEventListener('submit', event => {
            const button = (event as SubmitEvent).submitter;
            sessionStorage.setItem('submitted-label', button?.textContent ?? '');
            sessionStorage.setItem('submitted-disabled', button?.getAttribute('aria-disabled') ?? '');
        }, { once: true });
    });
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page.getByRole('alert')).toBeVisible();
    expect(await page.evaluate(() => sessionStorage.getItem('submitted-label'))).toBe('Memproses...');
    expect(await page.evaluate(() => sessionStorage.getItem('submitted-disabled'))).toBe('true');
    await expect(page.getByRole('button', { name: 'Masuk' })).toBeEnabled();
});
