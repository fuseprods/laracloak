import { spawn, spawnSync } from 'node:child_process';
import { openSync } from 'node:fs';
import { createServer } from 'node:net';

export default async function prepare() {
    // Own the PHP process directly so Windows cleanup needs neither a shell nor WMI.
    const probe = createServer();
    await new Promise((resolve, reject) => {
        probe.once('error', reject);
        probe.listen(8765, '127.0.0.1', () => probe.close(resolve));
    });
    const result = spawnSync(process.env.PHP_BINARY || 'php', ['tests/Browser/prepare.php'], { stdio: 'inherit' });
    if (result.status !== 0) throw new Error('Isolated browser fixture setup failed. See docs/testing.md.');
    const server = spawn(process.env.PHP_BINARY || 'php', ['-S', '127.0.0.1:8765', '-t', 'public', 'tests/Browser/router.php'], {
        stdio: ['ignore', 'ignore', openSync('storage/logs/browser-test-server.log', 'w')],
    });
    let failure;
    server.on('error', error => { failure = error; });
    const stop = () => {
        if (server.exitCode === null) server.kill();
    };
    process.once('exit', stop);
    for (let attempt = 0; attempt < 150; attempt++) {
        if (failure || server.exitCode !== null) throw failure || new Error('PHP server exited. See storage/logs/browser-test-server.log.');
        try {
            if ((await fetch('http://127.0.0.1:8765/up')).ok) return async () => {
                process.removeListener('exit', stop);
                stop();
                if (server.exitCode === null) await new Promise(resolve => server.once('exit', resolve));
            };
        } catch { /* Wait for the loopback server to bind. */ }
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    stop();
    throw new Error('PHP test server did not become ready. See storage/logs/browser-test-server.log.');
}
