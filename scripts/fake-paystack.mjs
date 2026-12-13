import http from 'node:http';
import { URL } from 'node:url';

const host = process.env.FAKE_PAYSTACK_HOST || '127.0.0.1';
const port = Number(process.env.FAKE_PAYSTACK_PORT || 8081);
const expectedToken = process.env.PAYSTACK_SECRET_KEY || 'sk_test_local_functional_fake';
const transactions = new Map();

function sendJson(response, status, payload) {
    response.writeHead(status, {
        'content-type': 'application/json; charset=utf-8',
        'cache-control': 'no-store',
    });
    response.end(JSON.stringify(payload));
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
}

async function readJson(request) {
    const chunks = [];
    for await (const chunk of request) chunks.push(chunk);
    return JSON.parse(Buffer.concat(chunks).toString('utf8') || '{}');
}

const server = http.createServer(async (request, response) => {
    const url = new URL(request.url || '/', `http://${host}:${port}`);

    if (request.method === 'GET' && url.pathname === '/health') {
        return sendJson(response, 200, { status: 'ok', gateway: 'local-paystack-simulator' });
    }

    if (request.method === 'POST' && url.pathname === '/transaction/initialize') {
        if (request.headers.authorization !== `Bearer ${expectedToken}`) {
            return sendJson(response, 401, { status: false, message: 'Unauthorised test gateway request.' });
        }

        try {
            const payload = await readJson(request);
            if (!payload.reference || !Number.isInteger(Number(payload.amount)) || !payload.callback_url || !payload.email) {
                return sendJson(response, 422, { status: false, message: 'Invalid test transaction payload.' });
            }

            const transaction = {
                reference: String(payload.reference),
                amount: Number(payload.amount),
                currency: String(payload.currency || 'NGN'),
                email: String(payload.email),
                callbackUrl: String(payload.callback_url),
                createdAt: new Date().toISOString(),
            };
            transactions.set(transaction.reference, transaction);

            const authorizationUrl = new URL('/checkout', `http://${host}:${port}`);
            authorizationUrl.searchParams.set('reference', transaction.reference);
            authorizationUrl.searchParams.set('callback_url', transaction.callbackUrl);
            authorizationUrl.searchParams.set('amount', String(transaction.amount));

            return sendJson(response, 200, {
                status: true,
                message: 'Authorization URL created',
                data: {
                    authorization_url: authorizationUrl.toString(),
                    access_code: `QA-${transaction.reference}`,
                    reference: transaction.reference,
                },
            });
        } catch (error) {
            return sendJson(response, 400, { status: false, message: `Invalid JSON: ${error.message}` });
        }
    }

    if (request.method === 'GET' && url.pathname.startsWith('/transaction/verify/')) {
        const reference = decodeURIComponent(url.pathname.split('/').pop() || '');
        const transaction = transactions.get(reference);
        if (!transaction) return sendJson(response, 404, { status: false, message: 'Test transaction not found.' });

        return sendJson(response, 200, {
            status: true,
            message: 'Verification successful',
            data: {
                id: Number.parseInt(reference.replace(/\D/g, '').slice(-8) || '12345678', 10),
                status: 'success',
                reference: transaction.reference,
                amount: transaction.amount,
                currency: transaction.currency,
                channel: 'card',
                paid_at: new Date().toISOString(),
                gateway_response: 'Successful (local functional test gateway)',
            },
        });
    }

    if (request.method === 'GET' && url.pathname === '/checkout') {
        const reference = url.searchParams.get('reference') || '';
        const transaction = transactions.get(reference);
        if (!transaction) {
            response.writeHead(404, { 'content-type': 'text/plain; charset=utf-8' });
            return response.end('Test transaction not found.');
        }

        const callback = new URL(transaction.callbackUrl);
        callback.searchParams.set('reference', transaction.reference);
        const safeCallback = escapeHtml(callback.toString());
        response.writeHead(200, {
            'content-type': 'text/html; charset=utf-8',
            'cache-control': 'no-store',
        });
        return response.end(`<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Paystack Test Checkout</title></head>
<body style="font-family:Arial,sans-serif;max-width:640px;margin:48px auto;padding:24px;line-height:1.5">
<h1>Paystack test checkout simulator</h1>
<p>This isolated gateway is used only by the GitHub Actions functional test environment.</p>
<p><strong>Reference:</strong> ${escapeHtml(transaction.reference)}</p>
<p><strong>Amount:</strong> ${(transaction.amount / 100).toFixed(2)} ${escapeHtml(transaction.currency)}</p>
<a id="complete-test-payment" href="${safeCallback}" style="display:inline-block;background:#173d35;color:#fff;padding:12px 18px;border-radius:8px;text-decoration:none">Complete test payment</a>
</body></html>`);
    }

    return sendJson(response, 404, { status: false, message: 'Unknown local test gateway endpoint.' });
});

server.listen(port, host, () => {
    process.stdout.write(`Local Paystack simulator listening at http://${host}:${port}\n`);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.on(signal, () => server.close(() => process.exit(0)));
}
