import { expect, type Page } from '@playwright/test';

export async function loginStudent(page: Page, scenario: string) {
    const password = process.env.E2E_PASSWORD;
    if (!password) throw new Error('The isolated run did not supply a synthetic password.');

    await page.goto('/login');
    await page.getByLabel('Nama pengguna (NIS/NIP)').fill('e2e-' + scenario);
    await page.getByLabel('Kata sandi').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page).toHaveURL(/\/beranda$/);
}

export async function openRequestForm(page: Page) {
    await page.goto('/pengajuan/baru');
    await page.getByLabel('Jenis surat').selectOption({ label: 'Surat siswa E2E' });
    await page.getByRole('button', { name: 'Lanjutkan' }).click();
    await expect(page.getByRole('heading', { name: 'Surat siswa E2E' })).toBeVisible();
}
