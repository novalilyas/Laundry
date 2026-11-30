const connectionListeners = new Set();
let currentState = 'disconnected';

export function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function formatRupiah(amount) {
    return 'Rp ' + Math.round(Number(amount) || 0).toLocaleString('id-ID');
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function isConnected() {
    return currentState === 'connected';
}

export function onConnectionChange(listener) {
    connectionListeners.add(listener);
    listener(currentState);
    return () => connectionListeners.delete(listener);
}

function notifyConnectionListeners(state) {
    currentState = state;
    connectionListeners.forEach((listener) => {
        try {
            listener(state);
        } catch (err) {
            console.warn('Realtime listener error:', err);
        }
    });
}

export function initRealtimeConnectionWatcher() {
    const pusher = window.Echo?.connector?.pusher;
    if (!pusher?.connection) {
        notifyConnectionListeners('disconnected');
        return;
    }

    notifyConnectionListeners(pusher.connection.state || 'connecting');
    pusher.connection.bind('state_change', (states) => {
        notifyConnectionListeners(states?.current || 'disconnected');
    });
}

export function subscribePrivate(channelName, handlers) {
    if (!window.Echo || !channelName) {
        return null;
    }

    const channel = window.Echo.private(channelName);
    Object.entries(handlers || {}).forEach(([eventName, callback]) => {
        channel.listen(eventName, callback);
    });

    return channel;
}

window.KleanRealtime = {
    escapeHtml,
    formatRupiah,
    getCsrfToken,
    isConnected,
    onConnectionChange,
    subscribePrivate,
};
