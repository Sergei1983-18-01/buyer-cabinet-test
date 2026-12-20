import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { execFileSync, spawn } from 'node:child_process';
import { once } from 'node:events';
import { existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { createServer } from 'node:net';
import { chromium } from 'playwright';

assert(!existsSync('public/hot'), 'Остановите Vite и выполните npm run build');
assert(existsSync('public/build/manifest.json'), 'Выполните npm run build');
const socket = createServer().listen(0, '127.0.0.1');
await once(socket, 'listening');
const host = '127.0.0.1:' + socket.address().port;
socket.close();
const baseURL = 'http://' + host;
const temp = mkdtempSync(join(tmpdir(), 'buyer-e2e-'));
const env = {
    ...process.env, APP_ENV: 'local', APP_CONFIG_CACHE: join(temp, 'config.php'),
    APP_URL: baseURL, SANCTUM_STATEFUL_DOMAINS: host, DB_CONNECTION: 'sqlite', DB_URL: '',
    DB_DATABASE: join(temp, 'db.sqlite'), LARAVEL_STORAGE_PATH: temp,
    DEMO_PASSWORD: randomBytes(16).toString('hex'),
    SESSION_DRIVER: 'database', CACHE_STORE: 'array', BCRYPT_ROUNDS: '4',
};
let server;
let browser;
try {
    for (const dir of ['framework/views', 'framework/sessions', 'framework/cache', 'logs']) {
        mkdirSync(join(temp, dir), { recursive: true });
    }
    writeFileSync(env.DB_DATABASE, '');
    // Expose the same isolated storage path to CLI and cli-server even when php.ini omits E.
    const phpOptions = ['-d', 'variables_order=EGPCS'];
    const invoices = join(temp, 'app/private/invoices');
    execFileSync('php', [...phpOptions, 'artisan', 'migrate', '--seed', '--force'], { env });
    assert.deepEqual(readdirSync(invoices), ['demo-853933.pdf']);
    server = spawn('php', [...phpOptions, '-S', host, resolve('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
        { env, cwd: 'public', stdio: ['ignore', 'ignore', 'pipe'] });
    server.stderr.on('data', chunk => {
        if (/error|failed/i.test(chunk.toString())) console.error(chunk.toString());
    });
    browser = await chromium.launch({ channel: process.env.BROWSER_CHANNEL || 'chrome' });
    const buyer = await browser.newPage({ baseURL, viewport: { width: 1440, height: 980 } });
    const staff = await browser.newPage({ baseURL, viewport: { width: 1440, height: 980 } });
    for (const page of [buyer, staff]) {
        page.setDefaultTimeout(8000);
        page.on('pageerror', error => console.error(error));
        page.on('response', response => {
            if (response.status() >= 400) console.error(response.status(), response.url());
        });
    }

    const original = join(invoices, 'demo-853933.pdf');
    const originalBytes = readFileSync(original);
    writeFileSync(original, Buffer.concat([originalBytes, Buffer.from('\n')]));
    const initialDownload = await buyer.request.get('/api/v1/buyer/order/invoice');
    assert.equal(initialDownload.status(), 200);
    assert.deepEqual(await initialDownload.body(), readFileSync(original), 'HTTP server must use temporary invoice storage');
    writeFileSync(original, originalBytes);
    await buyer.goto('/buyer?stage=fulfillment');
    await buyer.getByText('Учтено 9 из 10', { exact: false }).waitFor();
    const amount = async () => (await buyer.locator('.amount').innerText()).replace(/\s/g, '');
    assert.equal(await amount(), '131786₽');
    await buyer.locator('.status-pill').getByText('Подбираем товары').waitFor();
    await buyer.getByRole('button', { name: /Ожидают подбора/ }).click();
    assert.equal(await buyer.locator('tbody tr').count(), 1);
    await buyer.getByRole('button', { name: /Все 10/ }).click();

    await staff.goto('/login');
    await staff.getByPlaceholder('admin@example.com').fill('manager@example.com');
    await staff.locator('input[type=password]').fill(env.DEMO_PASSWORD);
    await staff.locator('button[type=submit]').click();
    await staff.getByRole('link', { name: 'Заявка покупателя' }).click();
    const row = staff.locator('details').nth(9);
    await row.locator('summary').click();
    await row.locator('select').selectOption('matched');
    await row.getByLabel('Товар поставщика').fill('Тройник DN160/110 45°');
    await row.getByLabel('Артикул').fill('DEMO-010');
    await row.getByLabel('Цена за единицу').fill('125050');
    await row.getByLabel('Срок отгрузки').fill('3 рабочих дня');
    await staff.getByLabel('Этап обработки').selectOption('proposal');
    await staff.getByRole('button', { name: 'Сохранить заявку' }).click();
    await staff.getByText('Требует обновления.', { exact: false }).waitFor();
    await buyer.reload();
    await buyer.getByText('Учтено 10 из 10', { exact: false }).waitFor();
    assert.equal(await amount(), '136788₽');
    await buyer.locator('.status-pill').getByText('Предложение готово').waitFor();
    await buyer.getByText('Заявка изменилась.', { exact: false }).waitFor();
    assert.equal((await buyer.request.get('/api/v1/buyer/order/invoice')).status(), 404);

    const invoice = readFileSync('tests/browser/invoice-10.pdf');
    await staff.locator('input[type=file]').setInputFiles('tests/browser/invoice-10.pdf');
    await staff.getByRole('button', { name: 'Загрузить PDF' }).click();
    await staff.getByText('Актуальный счёт доступен покупателю').waitFor();
    await buyer.getByRole('button', { name: 'Обновить' }).click();
    const [download] = await Promise.all([
        buyer.waitForEvent('download'),
        buyer.getByRole('link', { name: 'Скачать счёт PDF' }).click(),
    ]);
    assert.deepEqual(readFileSync(await download.path()), invoice);
    const stored = readdirSync(invoices);
    assert.equal(stored.length, 1);
    assert.deepEqual(readFileSync(join(invoices, stored[0])), invoice);
    if (process.env.SCREENSHOTS) {
        await buyer.screenshot({ path: join(process.env.SCREENSHOTS, 'buyer.png') });
        await staff.screenshot({ path: join(process.env.SCREENSHOTS, 'staff.png') });
    }
    await buyer.setViewportSize({ width: 390, height: 844 });
    if (process.env.SCREENSHOTS) await buyer.screenshot({ path: join(process.env.SCREENSHOTS, 'mobile.png') });
    assert(await buyer.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    console.log('OK · 9 → 10 · 131 786 → 136 788 ₽ · stale 404 · PDF verified');
} finally {
    await browser?.close();
    if (server && server.exitCode === null && server.kill()) await once(server, 'exit');
    rmSync(temp, { recursive: true, force: true });
}
