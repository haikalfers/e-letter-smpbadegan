import { expect, test } from '@playwright/test';
import { fillRequest, image } from './request';
import { loginStudent, openRequestForm } from './student';

test('FT-06 guru melihat jenis yang sesuai, memvalidasi dan menyimpan pengajuan', async ({ page }) => {
    await loginStudent(page, 'teacher');
    await page.goto('/pengajuan/baru');
    const types = page.getByLabel('Jenis surat');
    for (const name of ['Surat guru E2E', 'Surat bersama E2E']) {
        await expect(types.getByRole('option', { name })).toHaveCount(1);
    }
    for (const name of ['Surat siswa E2E', 'Surat nonaktif E2E']) {
        await expect(types.getByRole('option', { name })).toHaveCount(0);
    }
    await openRequestForm(page, 'Surat guru E2E');
    const send = page.getByRole('button', { name: 'Kirim pengajuan' });
    const errors = page.getByRole('alert');
    await send.click();
    await expect(errors).toContainText(/Keperluan uji.*wajib/i);
    await expect(errors).toContainText(/Bukti uji.*wajib/i);
    await fillRequest(page, 'Pengajuan guru sintetis');
    const file = page.getByLabel(/Bukti uji/);
    await file.setInputFiles({ name: 'salah.txt', mimeType: 'text/plain', buffer: Buffer.from('uji') });
    await send.click();
    await expect(errors).toContainText(/Bukti uji.*pdf.*png/i);
    await file.setInputFiles(image);
    await send.click();
    await expect(page).toHaveURL(/\/pengajuan\/\d+$/);
    const detail = page.url();
    await page.getByRole('navigation').getByRole('link', { name: 'Riwayat' }).click();
    const row = page.getByRole('row').filter({ hasText: 'Surat guru E2E' });
    await expect(row).toContainText('Diajukan');
    await row.getByRole('link', { name: /^REQ-/ }).click();
    await expect(page).toHaveURL(detail);
    await page.reload();
    for (const value of ['Pengajuan guru sintetis', 'Catatan sintetis', '4', '2030-03-05', 'Cetak']) {
        await expect(page.getByText(value, { exact: true })).toBeVisible();
    }
    await expect(page.getByRole('listitem').filter({ hasText: 'Diajukan' })).toHaveCount(1);
    await expect(page.getByRole('link', { name: image.name })).toBeVisible();
});
