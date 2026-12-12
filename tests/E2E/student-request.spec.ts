import { expect, test, type Page } from '@playwright/test';
import { loginStudent, openRequestForm } from './student';

const validImage = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGNgAAIAAAUAAXpeqz8AAAAASUVORK5CYII=', 'base64');

const attachment = (page: Page) => page.getByLabel(/Bukti uji/);

async function fillFields(page: Page) {
    await page.getByLabel(/Keperluan uji/).fill('Pengajuan sintetis untuk uji');
    await page.getByLabel('Catatan uji').fill('Catatan opsional sintetis');
    await page.getByLabel(/Jumlah uji/).fill('3.5');
    await page.getByLabel(/Tanggal uji/).fill('2030-02-15');
    await page.getByLabel(/Pilihan uji/).selectOption('Elektronik');
}

test('FT-05.01–03 login dan eligibilitas jenis surat', async ({ page }) => {
    await loginStudent(page, 'selection');
    await page.goto('/pengajuan/baru');
    const types = page.getByLabel('Jenis surat');
    await expect(types.getByRole('option', { name: 'Surat siswa E2E' })).toHaveCount(1);
    await expect(types.getByRole('option', { name: 'Surat bersama E2E' })).toHaveCount(1);
    await expect(types.getByRole('option', { name: 'Surat nonaktif E2E' })).toHaveCount(0);
    await expect(types.getByRole('option', { name: 'Surat guru E2E' })).toHaveCount(0);
});

test('FT-05.04 merender keenam jenis input', async ({ page }) => {
    await loginStudent(page, 'fields');
    await openRequestForm(page);
    await expect(page.getByRole('textbox', { name: /Keperluan uji/ })).toHaveAttribute('type', 'text');
    await expect(page.getByLabel('Catatan uji')).toHaveJSProperty('tagName', 'TEXTAREA');
    await expect(page.getByRole('spinbutton', { name: /Jumlah uji/ })).toHaveAttribute('type', 'number');
    await expect(page.getByLabel(/Tanggal uji/)).toHaveAttribute('type', 'date');
    await expect(page.getByRole('combobox', { name: /Pilihan uji/ })).toBeVisible();
    await expect(attachment(page)).toHaveAttribute('type', 'file');
});

test('FT-05.05 menolak isian wajib kosong', async ({ page }) => {
    await loginStudent(page, 'required');
    await openRequestForm(page);
    await page.getByRole('button', { name: 'Kirim pengajuan' }).click();
    const errors = page.getByRole('alert');
    for (const label of ['Keperluan uji', 'Jumlah uji', 'Tanggal uji', 'Pilihan uji', 'Bukti uji']) {
        await expect(errors).toContainText(label);
    }
    await expect(errors).not.toContainText('Catatan uji');
});

test('FT-05.07 menolak lampiran kosong, tipe salah, dan berkas lebih dari 2 MB', async ({ page }) => {
    await loginStudent(page, 'attachments');
    await openRequestForm(page);
    const submit = page.getByRole('button', { name: 'Kirim pengajuan' });
    const errors = page.getByRole('alert');
    const files = [
        { name: 'salah.txt', mimeType: 'text/plain', buffer: Buffer.from('sintetis') },
        { name: 'besar.png', mimeType: 'image/png', buffer: Buffer.concat([validImage, Buffer.alloc(2048 * 1024)]) },
    ];
    await fillFields(page);
    await submit.click();
    await expect(errors).toContainText(/Bukti uji.*wajib/i);
    await attachment(page).setInputFiles(files[0]);
    await submit.click();
    await expect(errors).toContainText(/Bukti uji.*pdf.*jpg.*png/i);
    await attachment(page).setInputFiles(files[1]);
    await submit.click();
    await expect(errors).toContainText(/Bukti uji.*2048/i);
});

test('FT-05.06 dan 08–11 menyimpan pengajuan, riwayat, status dan detail setelah reload', async ({ page }) => {
    await loginStudent(page, 'submission');
    await openRequestForm(page);
    await fillFields(page);
    await attachment(page).setInputFiles({ name: 'bukti.png', mimeType: 'image/png', buffer: validImage });
    await page.getByRole('button', { name: 'Kirim pengajuan' }).click();
    await expect(page).toHaveURL(/\/pengajuan\/\d+$/);
    const detailURL = page.url();
    const verifyDetail = async () => {
        await expect(page.getByRole('heading', { name: 'Surat siswa E2E' })).toBeVisible();
        await expect(page.getByRole('listitem').filter({ hasText: 'Diajukan' })).toHaveCount(1);
        for (const value of ['Pengajuan sintetis untuk uji', 'Catatan opsional sintetis', '3.5', '2030-02-15', 'Elektronik']) {
            await expect(page.getByText(value, { exact: true })).toBeVisible();
        }
        await expect(page.getByRole('link', { name: 'bukti.png' })).toBeVisible();
    };
    await verifyDetail();
    await page.goto('/pengajuan');
    const row = page.getByRole('row').filter({ hasText: 'Surat siswa E2E' });
    await expect(row).toContainText('Diajukan');
    await row.getByRole('link', { name: /^REQ-/ }).click();
    await expect(page).toHaveURL(detailURL);
    await page.reload();
    await verifyDetail();
});
