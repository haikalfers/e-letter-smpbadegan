import { expect, type Page } from '@playwright/test';
import { openRequestForm } from './student';

export const image = {
    name: 'bukti-sintetis.png',
    mimeType: 'image/png',
    buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGNgAAIAAAUAAXpeqz8AAAAASUVORK5CYII=', 'base64'),
};

export async function fillRequest(page: Page, purpose: string) {
    await page.getByLabel(/Keperluan uji/).fill(purpose);
    await page.getByLabel('Catatan uji').fill('Catatan sintetis');
    await page.getByLabel(/Jumlah uji/).fill('4');
    await page.getByLabel(/Tanggal uji/).fill('2030-03-05');
    await page.getByLabel(/Pilihan uji/).selectOption('Cetak');
    await page.getByLabel(/Bukti uji/).setInputFiles(image);
}

export async function submitRequest(page: Page, purpose: string, type?: string) {
    await openRequestForm(page, type);
    await fillRequest(page, purpose);
    await page.getByRole('button', { name: 'Kirim pengajuan' }).click();
    await expect(page).toHaveURL(/\/pengajuan\/\d+$/);
    return page.url();
}

export async function processRequest(page: Page, status: string, note?: string) {
    await page.getByLabel('Tindakan').selectOption(status);
    if (note) await page.getByLabel('Catatan atau alasan').fill(note);
    await page.getByRole('button', { name: 'Simpan tindakan' }).click();
}

export async function issueRequest(page: Page) {
    await page.getByRole('link', { name: 'Pratinjau penerbitan' }).click();
    await page.getByRole('checkbox', { name: /Saya sudah memeriksa/ }).check();
    await page.getByRole('button', { name: 'Terbitkan dan selesaikan' }).click();
    await expect(page.getByRole('status')).toContainText('Surat berhasil diterbitkan');
    return (await page.getByRole('link', { name: /Unduh PDF/ }).getAttribute('href'))!;
}

export async function postForm(page: Page, url: string, data: Record<string, string> = {}) {
    const token = await page.locator('input[name="_token"]').first().inputValue();
    return page.request.post(url, { form: { ...data, _token: token }, maxRedirects: 0 });
}
