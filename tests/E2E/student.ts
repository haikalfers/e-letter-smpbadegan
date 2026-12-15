import { expect, type Page } from '@playwright/test';

export async function fillLogin(page: Page, scenario: string) {
    const password = process.env.E2E_PASSWORD;
    if (!password) throw new Error('The isolated run did not supply a synthetic password.');

    await page.goto('/login');
    await page.getByLabel('Nama pengguna (NIS/NIP)').fill('e2e-' + scenario);
    const field = page.getByLabel('Kata sandi');
    await expect(field).toHaveAttribute('type', 'password');
    await expect(field).toBeEditable();
    await field.click();
    // Playwright includes fill arguments in HTML step titles.
    await field.evaluate((input: HTMLInputElement, secret) => {
        input.value = secret;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }, password);
    await page.getByRole('button', { name: 'Masuk' }).click();
}

export async function loginStudent(page: Page, scenario: string) {
    await fillLogin(page, scenario);
    await expect(page).toHaveURL(/\/beranda$/);
}

export async function loginAdmin(page: Page) {
    await fillLogin(page, 'admin');
    await expect(page).toHaveURL(/\/admin$/);
}

export async function openRequestForm(page: Page, type = 'Surat siswa E2E') {
    await page.goto('/pengajuan/baru');
    await page.getByLabel('Jenis surat').selectOption({ label: type });
    await page.getByRole('button', { name: 'Lanjutkan' }).click();
    await expect(page.getByRole('heading', { name: type })).toBeVisible();
}
