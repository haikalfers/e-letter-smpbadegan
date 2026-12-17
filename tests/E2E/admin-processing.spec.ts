import { expect, test } from '@playwright/test';
import { image, issueRequest, postForm, processRequest, submitRequest } from './request';
import { loginAdmin, loginStudent } from './student';

test('FT-07 admin memproses, merevisi, menolak, menerbitkan dan memeriksa audit', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const applicants = await browser.newContext({ baseURL });
    try {
        const student = await applicants.newPage();
        await loginStudent(student, 'workflow');
        const revision = await submitRequest(student, 'Workflow revisi');
        const rejected = await submitRequest(student, 'Workflow penolakan');
        const cancelled = await submitRequest(student, 'Workflow pembatalan');
        await loginAdmin(page);
        await page.getByRole('navigation').getByRole('link', { name: 'Pengajuan', exact: true }).click();
        const requests = page.getByRole('row').filter({ hasText: 'Pengguna Sintetis workflow' });
        await expect(requests).toHaveCount(3);
        const listingLink = await requests.getByRole('link', { name: /^REQ-/ }).all();
        expect(await Promise.all(listingLink.map(link => link.getAttribute('href')))).toContain(revision);

        await page.goto(revision);
        for (const value of ['Workflow revisi', 'Catatan sintetis', '4', '2030-03-05', 'Cetak']) {
            await expect(page.getByText(value, { exact: true })).toBeVisible();
        }
        const attachment = await page.getByRole('link', { name: image.name }).getAttribute('href');
        const downloaded = await page.request.get(attachment!);
        expect(downloaded.ok()).toBeTruthy();
        expect(await downloaded.body()).toEqual(image.buffer);
        await processRequest(page, 'diproses');
        await expect(page.locator('main ol li').last()).toContainText('Diproses');
        await processRequest(page, 'perlu_revisi', 'Perjelas keperluan');
        await expect(page.locator('main ol li').last()).toContainText('Perlu revisi');
        await student.goto(revision);
        await expect(student.getByRole('button', { name: 'Batalkan pengajuan' })).toHaveCount(0);
        const resubmission = await postForm(student, new URL(revision).pathname + '/batal');
        expect(resubmission.status()).toBe(403);
        await student.getByRole('link', { name: 'Perbaiki pengajuan' }).click();
        await student.getByLabel(/Keperluan uji/).fill('Workflow telah direvisi');
        await student.getByRole('button', { name: 'Kirim pengajuan' }).click();
        await expect(student).toHaveURL(revision);
        await expect(student.locator('main ol li').last()).toContainText('Diajukan');
        await expect(student.getByRole('link', { name: image.name })).toBeVisible();
        await page.goto(revision);
        await processRequest(page, 'diproses');
        await issueRequest(page);
        await expect(page.locator('main ol li').last()).toContainText('Selesai');

        await page.goto(rejected);
        await processRequest(page, 'ditolak');
        await expect(page.getByRole('alert')).toContainText(/catatan|alasan/i);
        await expect(page.locator('main ol li')).toHaveCount(1);
        await processRequest(page, 'ditolak', 'Dokumen tidak sesuai');
        await expect(page.locator('main ol li').last()).toContainText('Dokumen tidak sesuai');
        const invalid = await postForm(page, '/admin/pengajuan/' + rejected.split('/').at(-1) + '/status', { status: 'diproses' });
        expect(invalid.status()).toBe(302);
        await page.reload();
        await expect(page.getByRole('alert')).toContainText('Status telah berubah atau tindakan tidak tersedia');
        await expect(page.locator('main ol li')).toHaveCount(2);

        await student.goto(cancelled);
        await student.getByRole('button', { name: 'Batalkan pengajuan' }).click();
        await student.getByRole('dialog').getByRole('button', { name: 'Batalkan pengajuan' }).click();
        await expect(student.locator('main ol li').last()).toContainText('Dibatalkan');
        await expect(student.getByRole('button', { name: 'Batalkan pengajuan' })).toHaveCount(0);

        await page.getByRole('navigation').getByRole('link', { name: 'Log aktivitas' }).click();
        await page.getByLabel('Tindakan').selectOption('request.status');
        await page.getByRole('button', { name: 'Tampilkan' }).click();
        await expect(page.getByRole('row').filter({ hasText: 'Pengguna Sintetis admin' })
            .filter({ has: page.getByRole('cell', { name: revision.split('/').at(-1), exact: true }) }).first()).toBeVisible();
    } finally {
        await applicants.close();
    }
});
