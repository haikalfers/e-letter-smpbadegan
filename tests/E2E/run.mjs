import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { cpSync, copyFileSync, mkdirSync, mkdtempSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const stage = mkdtempSync(join(tmpdir(), 'esurat-e2e-'));
const php = process.env.E2E_PHP || 'php';
const mysql = process.env.E2E_MYSQL_BIN ? resolve(process.env.E2E_MYSQL_BIN) : 'mysqld';
const children = [];
let shutdownDatabase;
const env = Object.fromEntries(Object.entries(process.env).filter(([key]) =>
    !/^(APP_|DB_|DATABASE_|SESSION_|CACHE_|REDIS_|QUEUE_|MAIL_|AWS_|FILESYSTEM_|LOG_|VIEW_|BROADCAST_|MYSQL_|PLAYWRIGHT_E2E_URL$)/i.test(key),
));

function run(command, args, cwd = stage) {
    const result = spawnSync(command, args, { cwd, env, stdio: 'inherit' });
    if (result.error || result.status !== 0) throw result.error ?? new Error(command + ' failed');
}

function start(command, args, cwd = stage) {
    const child = spawn(command, args, { cwd, env, stdio: 'ignore', windowsHide: true });
    child.on('error', () => {});
    children.push(child);
    return child;
}

async function port() {
    const server = createServer();
    await new Promise((ok, fail) => server.once('error', fail).listen(0, '127.0.0.1', ok));
    const value = server.address().port;
    await new Promise(ok => server.close(ok));
    return value;
}

async function waitFor(child, check) {
    for (let attempt = 0; attempt < 80; attempt++) {
        if (child.exitCode !== null || !child.pid) throw new Error('Isolated server exited before becoming ready.');
        if (await check()) return;
        await delay(250);
    }
    throw new Error('Isolated server did not become ready.');
}

async function cleanup() {
    const database = shutdownDatabase?.();
    for (const child of [...children].reverse()) {
        if (child.exitCode !== null || child.signalCode !== null || !child.pid) continue;
        const closed = new Promise(ok => child.once('exit', ok));
        if (database === child) {
            await Promise.race([closed, delay(8000, undefined, { ref: false })]);
        }
        if (child.exitCode === null && child.signalCode === null) child.kill();
        await closed;
    }
    await delay(750);
    rmSync(stage, { recursive: true, force: true, maxRetries: 20, retryDelay: 250 });
}

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.once(signal, () => void cleanup().finally(() => process.exit(130)));
}

try {
    for (const directory of ['app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'public', 'vendor']) {
        cpSync(join(root, directory), join(stage, directory), {
            recursive: true,
            filter: source => !['bootstrap/cache', 'public/build', 'public/hot', 'public/storage', 'database/database.sqlite']
                .some(path => resolve(source) === resolve(root, path)) && !source.endsWith('.sqlite'),
        });
    }
    for (const file of ['artisan', 'composer.json', 'package.json', 'vite.config.js', 'postcss.config.js', 'tailwind.config.js']) {
        copyFileSync(join(root, file), join(stage, file));
    }
    copyFileSync(join(root, 'tests/E2E/prepare.php'), join(stage, 'prepare.php'));
    for (const path of ['bootstrap/cache', 'storage/app/private', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views']) {
        mkdirSync(join(stage, path), { recursive: true });
    }
    symlinkSync(join(root, 'node_modules'), join(stage, 'node_modules'), 'junction');

    const dbPort = await port();
    let appPort = await port();
    while (appPort === dbPort) appPort = await port();
    const baseURL = 'http://127.0.0.1:' + appPort;
    Object.assign(env, {
        APP_ENV: 'testing', APP_DEBUG: 'false', APP_URL: baseURL,
        APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
        DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_PORT: String(dbPort),
        DB_DATABASE: 'esurat_playwright', DB_USERNAME: 'root', DB_PASSWORD: randomBytes(20).toString('hex'),
        SESSION_DRIVER: 'file', SESSION_COOKIE: 'esurat_e2e', CACHE_STORE: 'array',
        QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'array', BROADCAST_CONNECTION: 'null',
        FILESYSTEM_DISK: 'local', LOG_CHANNEL: 'single', E2E_PASSWORD: randomBytes(20).toString('hex'),
        PLAYWRIGHT_E2E_URL: baseURL,
    });
    run(process.execPath, [join(root, 'node_modules/vite/bin/vite.js'), 'build']);

    const data = join(stage, 'mysql-data').replaceAll('\\', '/');
    const init = join(stage, 'mysql-init.sql').replaceAll('\\', '/');
    writeFileSync(init, "ALTER USER 'root'@'localhost' IDENTIFIED BY '" + env.DB_PASSWORD + "';\nCREATE DATABASE esurat_playwright;\n", { mode: 0o600 });
    run(mysql, ['--no-defaults', '--initialize-insecure', '--skip-networking', '--mysqlx=0', '--datadir=' + data]);
    const database = start(mysql, ['--no-defaults', '--bind-address=127.0.0.1', '--mysqlx=0', '--port=' + dbPort,
        '--datadir=' + data, '--init-file=' + init, '--innodb-buffer-pool-size=32M',
        ...(process.platform === 'win32' ? ['--no-monitor'] : [])]);
    await waitFor(database, async () => spawnSync(php, ['-r',
        'try {new PDO("mysql:host=127.0.0.1;port=".getenv("DB_PORT"), "root", getenv("DB_PASSWORD"));} catch (Throwable) {exit(1);}'],
    { env, stdio: 'ignore' }).status === 0);
    rmSync(init);
    run(php, ['prepare.php']);
    shutdownDatabase = () => {
        const mysqladmin = process.env.E2E_MYSQL_BIN
            ? join(dirname(mysql), process.platform === 'win32' ? 'mysqladmin.exe' : 'mysqladmin')
            : 'mysqladmin';
        const result = spawnSync(mysqladmin, ['--no-defaults', '--protocol=TCP', '--host=127.0.0.1',
            '--port=' + dbPort, '--user=root', 'shutdown'], {
            env: { ...env, MYSQL_PWD: env.DB_PASSWORD }, stdio: 'ignore', timeout: 12000,
        });
        return result.status === 0 ? database : undefined;
    };

    const app = start(php, ['-d', 'upload_max_filesize=8M', '-d', 'post_max_size=10M', '-S', '127.0.0.1:' + appPort,
        join(stage, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], join(stage, 'public'));
    await waitFor(app, async () => {
        try { return (await fetch(baseURL + '/up', { signal: AbortSignal.timeout(1000) })).ok; }
        catch { return false; }
    });
    const playwright = spawn(process.execPath, [join(root, 'node_modules/@playwright/test/cli.js'), 'test', ...process.argv.slice(2)],
        { cwd: root, env, stdio: 'inherit' });
    children.push(playwright);
    process.exitCode = await new Promise((ok, fail) => {
        playwright.once('error', fail);
        playwright.once('exit', code => ok(code ?? 1));
    });
} finally {
    await cleanup();
}
