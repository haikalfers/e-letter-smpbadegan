import { inflateSync } from 'node:zlib';
import { expect, test, type Page } from '@playwright/test';
import { issueRequest, postForm, submitRequest } from './request';
import { loginAdmin, loginStudent } from './student';

async function downloadPdf(page: Page, url: string) {
    const response = await page.request.get(url);
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toMatch(/^application\/pdf\b/);
    const pdf = (await response.body()).toString('latin1');
    expect(pdf).toMatch(/^%PDF-\d+\.\d+/);
    expect(pdf.trimEnd()).toMatch(/%%EOF$/);
    // DomPDF compresses page streams. Inspect text content without comparing PDF metadata.
    return Array.from(pdf.matchAll(/stream\r?\n([\s\S]*?)\r?\nendstream/g), ([, stream]) => {
        let decoded: string;
        try { decoded = inflateSync(Buffer.from(stream, 'latin1')).toString('latin1'); }
        catch { decoded = stream; }
        // The synthetic markers are ASCII. DomPDF encodes them as two-byte glyph codes.
        return Array.from(decoded.matchAll(/\bBT\b([^\r\n]*?)\bET\b/g), ([, operation]) =>
            Array.from(operation.matchAll(/\(([^)]*)\)/g), ([, literal]) =>
                literal.replace(/\x00/g, '')).join('')).join('\n');
    }).filter(Boolean).join('\n');
}

test('FT-08 nomor unik dan tetap, PDF milik pemohon serta snapshot historis', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const owner = await browser.newContext({ baseURL });
    const stranger = await browser.newContext({ baseURL });
    try {
        const student = await owner.newPage();
        await loginStudent(student, 'issuer');
        const first = await submitRequest(student, 'SnapshotHistorisUji');
        const second = await submitRequest(student, 'Surat kedua uji');
        await expect(student.getByRole('link', { name: /Unduh PDF/ })).toHaveCount(0);

        await loginAdmin(page);
        await page.goto(first);
        await expect(page.getByRole('link', { name: /Unduh PDF/ })).toHaveCount(0);
        await page.getByRole('link', { name: 'Pratinjau penerbitan' }).click();
        await expect(page.locator('article')).toContainText('Nomor saat terbit');
        await expect(page.locator('article')).toContainText('SnapshotHistorisUji');
        await page.goBack();
        const firstPdf = await issueRequest(page);
        const number = await page.getByRole('link', { name: /Unduh PDF/ }).innerText();
        expect(number).toMatch(/E2E\/\d+\//);
        const original = await downloadPdf(student, firstPdf);
        expect(original).toContain('SnapshotHistorisUji');
        expect(original).toContain(number.match(/E2E\/\d+\/.+$/)![0]);
        expect(original).toContain('Pengguna Sintetis issuer');

        await page.goto(second);
        await issueRequest(page);
        const secondNumber = await page.getByRole('link', { name: /Unduh PDF/ }).innerText();
        expect(secondNumber).toMatch(/E2E\/\d+\//);
        expect(secondNumber).not.toBe(number);

        await student.getByLabel('Menu akun').click();
        await student.getByRole('link', { name: 'Profil saya' }).click();
        await student.getByLabel('Nama', { exact: true }).fill('NamaBaruSesudahTerbit');
        await student.getByRole('button', { name: 'Simpan profil' }).click();
        await expect(student.getByRole('status')).toContainText('Profil berhasil disimpan');
        await page.goto(first);
        const issuePath = '/admin/surat/' + first.split('/').at(-1) + '/terbit';
        expect((await postForm(page, issuePath, { confirmed: '1' })).status()).toBe(302);
        await page.reload();
        await expect(page.getByRole('alert')).toContainText('Status telah berubah atau tindakan tidak tersedia');
        await page.getByRole('button', { name: 'Terbitkan ulang PDF' }).click();
        await expect(page.getByRole('status')).toContainText('PDF diterbitkan ulang');
        await expect(page.getByRole('link', { name: /Unduh PDF/ })).toHaveText(number);
        const reissued = await downloadPdf(student, firstPdf);
        expect(reissued).toContain('SnapshotHistorisUji');
        expect(reissued).toContain('Pengguna Sintetis issuer');
        expect(reissued).not.toContain('NamaBaruSesudahTerbit');

        const other = await stranger.newPage();
        await loginStudent(other, 'other');
        expect((await other.request.get(firstPdf)).status()).toBe(403);
    } finally {
        await owner.close();
        await stranger.close();
    }
});
