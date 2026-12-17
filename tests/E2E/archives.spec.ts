import { expect, test } from '@playwright/test';
import { image, issueRequest, postForm, submitRequest } from './request';
import { loginAdmin, loginStudent } from './student';

test('FT-09 register masuk dan keluar dapat dicari, diedit dan dibatalkan dengan berkas tetap tersedia', async ({ page }) => {
    test.setTimeout(90_000);
    await loginAdmin(page);
    for (const [path, party, number] of [
        ['surat-masuk', 'Pengirim', 'ARSIP-MASUK-E2E'],
        ['surat-keluar', 'Tujuan', 'ARSIP-KELUAR-E2E'],
    ]) {
        const index = '/admin/' + path;
        await page.goto(index);
        await page.getByRole('link', { name: 'Catat surat' }).click();
        await page.getByLabel('Nomor surat', { exact: true }).fill(number);
        await page.getByLabel(party, { exact: true }).fill('TU Sintetis');
        await page.getByLabel('Perihal', { exact: true }).fill('Arsip awal');
        await page.getByLabel('Tanggal surat', { exact: true }).fill('2030-06-04');
        if (party === 'Pengirim') await page.getByLabel('Tanggal diterima').fill('2030-06-05');
        await page.getByLabel(/Pindaian surat/).setInputFiles(image);
        await page.getByRole('button', { name: 'Simpan', exact: true }).click();
        const row = page.getByRole('row').filter({ hasText: number });
        await expect(row).toContainText('Arsip awal');
        const agenda = party === 'Pengirim' ? await row.getByRole('cell').first().innerText() : undefined;
        await row.getByRole('link', { name: number }).click();
        await page.getByLabel('Perihal', { exact: true }).fill('Arsip diperbarui');
        await page.getByRole('button', { name: 'Simpan', exact: true }).click();
        await page.getByLabel(/Cari nomor, perihal/).fill('Arsip diperbarui');
        await page.getByLabel('Dari tanggal').fill('2030-06-06');
        await page.getByRole('button', { name: 'Tampilkan' }).click();
        await expect(page.getByText('Tidak ada catatan yang cocok dengan pencarian.')).toBeVisible();
        await page.getByLabel('Dari tanggal').fill('2030-06-04');
        await page.getByRole('button', { name: 'Tampilkan' }).click();
        await expect(row).toContainText('Arsip diperbarui');
        await row.getByRole('link', { name: number }).click();
        const editURL = page.url();
        const fileURL = (await page.getByRole('link', { name: 'Unduh berkas tersimpan' }).getAttribute('href'))!;
        expect(await (await page.request.get(fileURL)).body()).toEqual(image.buffer);
        await page.getByRole('button', { name: 'Batalkan surat' }).click();
        await page.getByRole('dialog').getByRole('button', { name: 'Batalkan surat' }).click();
        await expect(row).toContainText('Dibatalkan');
        if (agenda) await expect(row.getByRole('cell').first()).toHaveText(agenda);
        await page.goto(editURL);
        await page.reload();
        await expect(page.getByLabel('Perihal', { exact: true })).toBeDisabled();
        await expect(page.getByLabel('Perihal', { exact: true })).toHaveValue('Arsip diperbarui');
        expect((await postForm(page, editURL.replace(/\/edit$/, ''), {
            _method: 'PUT', letter_number: number, letter_date: '2030-06-04', received_date: '2030-06-05',
            sender: 'TU Sintetis', destination: 'TU Sintetis', subject: 'Perubahan ditolak',
        })).status()).toBe(409);
        expect(await (await page.request.get(fileURL)).body()).toEqual(image.buffer);
    }
});

test('FT-09 arsip surat terbit memuat surat selesai dan mendukung filter', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const context = await browser.newContext({ baseURL });
    try {
        const applicant = await context.newPage();
        await loginStudent(applicant, 'archive');
        const issued = await submitRequest(applicant, 'Arsip selesai E2E');
        const pending = await submitRequest(applicant, 'Arsip masih diajukan E2E');
        await loginAdmin(page);
        await page.goto(issued);
        const pdf = await issueRequest(page);
        await page.getByRole('link', { name: 'Arsip Surat Terbit', exact: true }).click();
        await page.getByLabel('Nama pemohon').fill('Pengguna Sintetis archive');
        const rows = page.getByRole('row').filter({ hasText: 'Pengguna Sintetis archive' });
        await expect(rows).toHaveCount(1);
        await expect(rows.locator('a[href="' + issued + '"]')).toHaveCount(1);
        await expect(page.locator('a[href="' + pending + '"]')).toHaveCount(0);
        await expect(rows.locator('a[href="' + pdf + '"]')).toHaveCount(1);
        await page.getByLabel('Jenis surat').selectOption({ label: 'Surat guru E2E' });
        await expect(page.getByText('Tidak ada pengajuan yang sesuai.')).toBeVisible();
        await page.getByLabel('Jenis surat').selectOption({ label: 'Surat siswa E2E' });
        await expect(rows).toHaveCount(1);
        await page.reload();
        await expect(page.locator('a[href="' + issued + '"]')).toBeVisible();
    } finally {
        await context.close();
    }
});
