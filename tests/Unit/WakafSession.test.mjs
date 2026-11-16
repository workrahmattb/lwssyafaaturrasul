import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createWakafFetch } from '../../resources/js/wakaf-session.js';

const options = { method: 'POST', body: JSON.stringify({ _token: 'old', components: [{ snapshot: JSON.stringify({ memo: { name: 'donation-flow' } }) }] }) };
const context = () => ({ origin: 'https://lws.test', endpoint: () => '/wakaf/sesi', setToken: () => {} });

test('refreshes session once and retries rejected wakaf request with fresh token and original input', async () => {
    const calls = [];
    const wrapper = createWakafFetch(async (url, options) => {
        calls.push({ url, options });
        if (calls.length === 1) return new Response('', { status: 419 });
        if (calls.length === 2) return Response.json({ token: 'fresh' });
        return Response.json({ success: true });
    }, context());
    const result = await wrapper('https://lws.test/livewire/update', options);
    assert.equal(result.status, 200);
    assert.equal(calls.length, 3);
    assert.equal(JSON.parse(calls[2].options.body)._token, 'fresh');
    assert.deepEqual(JSON.parse(calls[2].options.body).components, JSON.parse(options.body).components);
});

test('does not loop when retry still returns 419', async () => {
    let calls = 0;
    const wrapper = createWakafFetch(async () => {
        calls++;
        return calls === 2 ? Response.json({ token: 'fresh' }) : new Response('', { status: 419 });
    }, context());
    assert.equal((await wrapper('/livewire/update', options)).status, 419);
    assert.equal(calls, 3);
});

test('does not retry server failures, other components or external requests', async () => {
    for (const [status, url, body] of [[500, '/livewire/update', options.body], [419, 'https://other.test/livewire/update', options.body], [419, '/livewire/update', JSON.stringify({ components: [{ snapshot: JSON.stringify({ memo: { name: 'admin-dashboard' } }) }] })]]) {
        let calls = 0;
        const wrapper = createWakafFetch(async () => { calls++; return new Response('', { status }); }, context());
        await wrapper(url, { ...options, body });
        assert.equal(calls, 1);
    }
});

test('preserves original response when token renewal fails, without retrying the action', async () => {
    let calls = 0;
    const wrapper = createWakafFetch(async () => {
        calls++;
        return new Response('', { status: calls === 1 ? 419 : 503 });
    }, context());
    assert.equal((await wrapper('/livewire/update', options)).status, 419);
    assert.equal(calls, 2);
});
