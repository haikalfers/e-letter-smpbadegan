import { expect, test } from '@playwright/test';
import { image, issueRequest, postForm, submitRequest } from './request';
import { fillLogin, loginAdmin, loginStudent } from './student';

test('FT-11 tamu diarahkan ke login pada URL terlindungi', async ({ page }) => {
    for (const url of ['/admin', '/profil', '/pengajuan', '/pengajuan/baru', '/admin/arsip', '/admin/rekap']) {
        const response = await page.request.get(url, { maxRedirects: 0 });
        expect(response.status(), url).toBe(302);
        expect(new URL(response.headers().location).pathname).toBe('/login');
    }
});

test('FT-11 role, kepemilikan, lampiran, PDF dan operasi langsung', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const ownerContext = await browser.newContext({ baseURL });
    const otherContext = await browser.newContext({ baseURL });
    const teacherContext = await browser.newContext({ baseURL });
    try {
        const owner = await ownerContext.newPage();
        const other = await otherContext.newPage();
        const teacher = await teacherContext.newPage();
        await loginStudent(owner, 'owner');
        await loginStudent(other, 'other');
        await loginStudent(teacher, 'other-teacher');
        const pending = await submitRequest(owner, 'Pengajuan privat menunggu');
        const issued = await submitRequest(owner, 'Pengajuan privat terbit');
        const attachment = (await owner.getByRole('link', { name: image.name }).getAttribute('href'))!;
        const ownOther = await submitRequest(other, 'Pengajuan milik pemohon lain');
        const id = pending.split('/').at(-1)!;
        const issuedId = issued.split('/').at(-1)!;
        await loginAdmin(page);
        await page.goto(issued);
        const pdf = await issueRequest(page);
        expect((await owner.request.get(pdf)).status()).toBe(200);
        expect((await owner.request.get(attachment)).status()).toBe(200);

        for (const requester of [other, teacher]) {
            await requester.goto('/pengajuan');
            for (const privateRequest of [pending, issued]) {
                await expect(requester.locator(`.request-list a[href="${privateRequest}"]`)).toHaveCount(0);
            }
            for (const url of ['/admin', '/admin/users', '/admin/types', '/admin/arsip', '/admin/surat-masuk',
                '/admin/surat-keluar', '/admin/rekap', '/admin/pengaturan', '/admin/log',
                pending, issued, attachment, pdf, '/admin/surat/' + id + '/pratinjau']) {
                expect((await requester.request.get(url, { maxRedirects: 0 })).status(), url).toBe(403);
            }
            expect((await postForm(requester, '/pengajuan/' + id + '/batal')).status()).toBe(403);
            expect((await postForm(requester, '/pengajuan/' + id, { _method: 'PUT' })).status()).toBe(403);
            expect((await postForm(requester, '/admin/pengajuan/' + id + '/status', { status: 'diproses' })).status()).toBe(403);
            expect((await postForm(requester, '/admin/surat/' + issuedId + '/terbit-ulang')).status()).toBe(403);
        }
        const manipulated = new URL(ownOther);
        manipulated.pathname = '/pengajuan/' + id;
        await expect(other.goto(manipulated.toString()).then(r => r?.status())).resolves.toBe(403);
        await owner.goto(pending);
        await expect(owner.locator('main ol li')).toHaveCount(1);
        await expect(owner.locator('main ol li')).toContainText('Diajukan');
    } finally {
        await Promise.all([ownerContext.close(), otherContext.close(), teacherContext.close()]);
    }
});

for (const scenario of ['inactive', 'deleted']) {
    test('FT-11 akun ' + scenario + ' tidak memperoleh sesi pemohon', async ({ page }) => {
        await fillLogin(page, scenario);
        await expect(page.getByRole('alert')).toBeVisible();
        expect((await page.request.get('/pengajuan', { maxRedirects: 0 })).status()).toBe(302);
        await expect(page).toHaveURL(/\/login$/);
    });
}
