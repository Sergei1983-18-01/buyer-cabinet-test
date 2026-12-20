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
    const history = buyer.locator('.stage-history');
    const progress = buyer.getByRole('progressbar', { name: 'Прогресс подбора' });
    assert.equal(await progress.evaluate(el => el.position), 0.9);
    assert.equal(await history.evaluate(el => el.open), false);
    await history.locator('summary').click();
    await history.getByText('Этап ещё не менялся.').waitFor();
    // Keep the host clipboard intact.
    await buyer.evaluate(() => {
        navigator.clipboard.writeText = async text => { window.copiedNumber = text; };
    });
    await buyer.getByRole('button', { name: 'Скопировать номер заявки' }).click();
    await buyer.getByText('Номер скопирован').waitFor();
    assert.equal(await buyer.evaluate(() => window.copiedNumber), '853933');
    await buyer.evaluate(() => document.fonts.ready);
    for (const width of [360, 390, 430, 1440]) {
        await buyer.setViewportSize({ width, height: 900 });
        assert(await buyer.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const cardsFit = await buyer.locator('tbody tr').evaluateAll(rows => rows.every(row => {
            const cells = [...row.cells];
            const [, , qty, price, total, shipping] = cells.map(cell => cell.getBoundingClientRect());
            return cells.every(cell => cell.scrollWidth <= cell.clientWidth + 1)
                && qty.top === price.top && price.top === total.top
                && (innerWidth > 760 ? shipping.top === total.top : shipping.top >= total.bottom);
        }));
        assert(cardsFit, `Unexpected positions layout at ${width}px`);
    }
    await buyer.getByRole('button', { name: /Ожидают подбора/ }).click();
    assert.equal(await buyer.locator('tbody tr').count(), 1);
    await buyer.getByRole('button', { name: /Все 10/ }).click();

    await staff.goto('/login');
    await staff.getByPlaceholder('admin@example.com').fill('manager@example.com');
    await staff.locator('input[type=password]').fill(env.DEMO_PASSWORD);
    await staff.locator('button[type=submit]').click();
    await staff.getByRole('link', { name: 'Заявка покупателя' }).click();
    const stage = staff.getByLabel('Этап обработки');
    const payment = staff.getByLabel('Статус оплаты');
    const warning = staff.getByRole('alert').filter({ hasText: 'Проверьте перед сменой этапа' });
    const save = staff.getByRole('button', { name: 'Сохранить заявку' });
    await stage.selectOption('proposal');
    assert.match(await warning.innerText(), /Ожидают подбора: 1 из 10/);
    await payment.selectOption('unbilled');
    assert.match(await warning.innerText(), /Нет актуального PDF/);
    await payment.selectOption('unpaid');
    await stage.selectOption('received');
    assert.equal(await warning.count(), 0);
    const row = staff.locator('details').nth(9);
    await row.locator('summary').click();
    await row.locator('select').selectOption('matched');
    await row.getByLabel('Товар поставщика').fill('Тройник DN160/110 45°');
    await row.getByLabel('Артикул').fill('DEMO-010');
    await row.getByLabel('Цена за единицу').fill('125050');
    await row.getByLabel('Срок отгрузки').fill('3 рабочих дня');
    await stage.selectOption('proposal');
    assert.match(await warning.innerText(), /потребуется новый PDF/);
    await save.click();
    await staff.getByText('Требует обновления.', { exact: false }).waitFor();
    await stage.selectOption('fulfillment');
    assert.match(await warning.innerText(), /Нет актуального PDF/);
    await stage.selectOption('proposal');
    await buyer.reload();
    await buyer.getByText('Учтено 10 из 10', { exact: false }).waitFor();
    assert.equal(await amount(), '136788₽');
    await buyer.locator('.status-pill').getByText('Предложение готово').waitFor();
    assert.equal(await progress.evaluate(el => el.position), 1);
    await history.locator('summary').click();
    await history.getByText('Подбираем товары → Предложение готово').waitFor();
    assert(Number.isFinite(Date.parse(await history.locator('time').getAttribute('datetime'))));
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
    await stage.selectOption('fulfillment');
    assert.equal(await warning.count(), 0);
    await stage.selectOption('sourcing');
    if (!await row.evaluate(el => el.open)) await row.locator('summary').click();
    await row.locator('select').selectOption('pending');
    await save.click();
    await staff.getByText('Требует обновления.', { exact: false }).waitFor();
    await staff.locator('input[type=file]').setInputFiles('database/seeders/fixtures/invoice-demo.pdf');
    await staff.getByRole('button', { name: 'Загрузить PDF' }).click();
    await staff.getByText('Актуальный счёт доступен покупателю').waitFor();
    await buyer.getByRole('button', { name: 'Обновить' }).click();
    await buyer.getByText('Учтено 9 из 10', { exact: false }).waitFor();
    assert.equal(await amount(), '131786₽');
    assert.equal(await history.locator('li').count(), 2);
    assert.match(await history.locator('li').first().innerText(), /Предложение готово → Подбираем товары/);
    assert.deepEqual(await (await buyer.request.get('/api/v1/buyer/order/invoice')).body(), originalBytes);
    console.log('OK · 360/390/430/1440 · progress, copy, warnings, history · 9 → 10 → 9 · stale 404 · both PDFs verified');
} finally {
    await browser?.close();
    if (server && server.exitCode === null && server.kill()) await once(server, 'exit');
    rmSync(temp, { recursive: true, force: true });
}
