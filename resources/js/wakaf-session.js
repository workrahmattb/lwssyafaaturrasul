export function createWakafFetch(fetcher, context) {
    let refreshing = null;

    async function freshToken(endpoint) {
        if (!refreshing) {
            refreshing = (async () => {
                const response = await fetcher(endpoint, {
                    credentials: 'same-origin', cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: AbortSignal.timeout(8000),
                });
                if (!response.ok) throw new Error('Session refresh failed');
                const data = await response.json();
                if (typeof data.token !== 'string' || !data.token) throw new Error('Invalid session response');
                context.setToken(data.token);
                return data.token;
            })().finally(() => { refreshing = null; });
        }
        return refreshing;
    }

    return async function (input, options = {}) {
        const response = await fetcher(input, options);
        const endpoint = context.endpoint();
        if (response.status !== 419 || !endpoint || typeof input !== 'string'
            || (options.method ?? 'GET').toUpperCase() !== 'POST' || options.signal?.aborted) return response;

        const url = new URL(input, context.origin);
        const sessionUrl = new URL(endpoint, context.origin);
        if (url.origin !== context.origin || sessionUrl.origin !== context.origin
            || !url.pathname.includes('/livewire')) return response;

        // Retry only a CSRF rejection: Laravel has not executed the action yet.
        try {
            const body = JSON.parse(options.body);
            if (!Array.isArray(body.components) || !body.components.every(component => {
                const snapshot = JSON.parse(component.snapshot);
                return snapshot.memo?.name === 'donation-flow';
            })) return response;
            const token = await freshToken(sessionUrl.href);
            if (options.signal?.aborted) return response;
            body._token = token;
            const headers = new Headers(options.headers);
            headers.set('X-CSRF-TOKEN', token);
            return await fetcher(input, { ...options, headers, body: JSON.stringify(body), credentials: 'same-origin' });
        } catch {
            return response;
        }
    };
}

export function installWakafSessionRecovery() {
    const fetcher = window.fetch.bind(window);
    window.fetch = createWakafFetch(fetcher, {
        origin: window.location.origin,
        endpoint: () => document.querySelector('[data-wakaf-flow]')?.dataset.wakafSessionUrl,
        setToken: token => {
            let meta = document.querySelector('meta[name="csrf-token"]');
            if (!meta) {
                meta = document.createElement('meta');
                meta.name = 'csrf-token';
                document.head.appendChild(meta);
            }
            meta.content = token;
            if (window.livewireScriptConfig) window.livewireScriptConfig.csrf = token;
        },
    });
}
