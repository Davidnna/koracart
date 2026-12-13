const baseUrl = process.env.KORACART_BASE_URL || 'https://koracart.onrender.com';
const expectedCommit = (process.env.EXPECTED_COMMIT || '').trim().toLowerCase();
const timeoutSeconds = Number(process.env.PRODUCTION_WAIT_TIMEOUT_SECONDS || 900);
const intervalSeconds = Number(process.env.PRODUCTION_WAIT_INTERVAL_SECONDS || 20);

const parsedBase = new URL(baseUrl);
if (parsedBase.protocol !== 'https:' && parsedBase.hostname !== 'localhost' && parsedBase.hostname !== '127.0.0.1') {
    throw new Error('Production smoke tests require an HTTPS base URL.');
}

const healthUrl = new URL('/up', parsedBase);
const releaseUrl = new URL('/health/release', parsedBase);
const deadline = Date.now() + timeoutSeconds * 1000;

console.log(`Waiting for KoraCart production at ${parsedBase.origin}`);
if (expectedCommit) console.log(`Expected deployed commit: ${expectedCommit}`);

while (Date.now() < deadline) {
    try {
        const healthResponse = await fetch(healthUrl, {
            headers: { 'cache-control': 'no-cache' },
            signal: AbortSignal.timeout(15_000),
        });

        if (!healthResponse.ok) {
            console.log(`Health endpoint returned HTTP ${healthResponse.status}; retrying.`);
        } else if (!expectedCommit) {
            console.log('KoraCart health endpoint is responding.');
            process.exit(0);
        } else {
            const releaseResponse = await fetch(releaseUrl, {
                headers: { 'cache-control': 'no-cache' },
                signal: AbortSignal.timeout(15_000),
            });

            if (releaseResponse.ok) {
                const release = await releaseResponse.json();
                const deployedCommit = String(release.commit || '').toLowerCase();
                if (release.status === 'ok' && deployedCommit === expectedCommit) {
                    console.log(`Confirmed deployed release ${deployedCommit}.`);
                    process.exit(0);
                }
                console.log(`Service is healthy but still reports ${deployedCommit || 'no release SHA'}; waiting for Render.`);
            } else {
                console.log(`Release endpoint returned HTTP ${releaseResponse.status}; retrying.`);
            }
        }
    } catch (error) {
        console.log(`Production is not ready yet: ${error.message}`);
    }
    await new Promise(resolve => setTimeout(resolve, intervalSeconds * 1000));
}

throw new Error(`KoraCart did not become ready${expectedCommit ? ` on commit ${expectedCommit}` : ''} within ${timeoutSeconds} seconds.`);
