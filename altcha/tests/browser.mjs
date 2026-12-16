import { chromium } from 'playwright';
import assert from 'node:assert/strict';
const origin = 'http://127.0.0.1:8765';
const browser = await chromium.launch({headless:true});
try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const external = [];
    await context.route('**/*', async route => {
        if (!route.request().url().startsWith(origin + '/')) {
            external.push(new URL(route.request().url()).origin);
            await route.abort();
        } else await route.continue();
    });
    page.on('pageerror', e => console.error('Browser error:', e.message));
    await page.goto(origin + '/');
    await page.locator('.altcha-checkbox input').click({timeout:30000});
    await page.waitForFunction(() => !!document.querySelector('input[name="altcha"]')?.value, { }, {timeout:90000});
    assert.equal(await page.locator('.altcha-checkbox input').isChecked(), true);
    const payload = await page.locator('input[name="altcha"]').inputValue();
    const other = await browser.newContext();
    assert.equal((await other.request.post(origin+'/verify',{form:{altcha:payload}})).status(),403);
    await other.close();
    const response = await Promise.all([
        page.waitForResponse(r => r.url() === origin+'/verify'),
        page.getByRole('button',{name:'Submit',exact:true}).click()
    ]);
    assert.equal(response[0].status(),200);
    assert.equal(await response[0].text(),'verified');
    assert.equal((await context.request.post(origin+'/verify',{form:{altcha:payload}})).status(),403);
    assert.deepEqual(external,[]);
    console.log('PASS: real browser widget, signed PHP solution, session binding, replay rejection, no external requests');
} finally { await browser.close(); }
