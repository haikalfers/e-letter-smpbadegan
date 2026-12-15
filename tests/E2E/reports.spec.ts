import { readFile } from 'node:fs/promises';
import { expect, test } from '@playwright/test';
import { loginAdmin, loginStudent } from './student';

test('FT-10 rekap deterministik, kombinasi filter dan ekspor CSV', async ({ page }) => {
    await loginAdmin(page);
    await page.getByRole('link', { name: 'Rekap Laporan', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Rekap pengajuan' })).toBeVisible();
    const from = page.getByLabel('Dari tanggal');
    const until = page.getByLabel('Sampai tanggal');
    const show = page.getByRole('button', { name: 'Tampilkan' });
    const rows = page.getByRole('rowgroup').last().getByRole('row');
    await from.fill('2033-06-07');
    await until.fill('2033-06-07');
    await show.click();
    await expect(rows).toHaveCount(3);
    await expect(rows.filter({ hasText: 'Surat bersama E2E' })).toContainText('Diajukan');
    await page.getByLabel('Jenis surat').selectOption({ label: 'Surat siswa E2E' });
    await page.getByLabel('Status').selectOption('diajukan');
    await show.click();
    await expect(rows).toHaveCount(1);
    await expect(rows.first().getByRole('cell')).toHaveText(['2033-06-07', 'Surat siswa E2E', 'Diajukan', '2']);
    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Ekspor CSV' }).click();
    const file = await download;
    expect(file.suggestedFilename()).toBe('rekap-surat.csv');
    const csv = await readFile((await file.path())!, 'utf8');
    expect(csv.charCodeAt(0)).toBe(0xfeff);
    expect(csv.slice(1).trim().split(/\r?\n/)).toEqual([
        'Tanggal;"Jenis surat";Status;Jumlah',
        '2033-06-07;"Surat siswa E2E";diajukan;2',
    ]);
    await from.fill('2033-06-09');
    await until.fill('2033-06-09');
    await show.click();
    await expect(page.getByText('Belum ada pengajuan dalam periode ini.')).toBeVisible();
});

test('FT-10 laporan dan ekspor hanya dapat diakses admin', async ({ page }) => {
    await loginStudent(page, 'report');
    for (const url of ['/admin/rekap', '/admin/rekap/csv']) {
        expect((await page.request.get(url, { maxRedirects: 0 })).status()).toBe(403);
    }
});
