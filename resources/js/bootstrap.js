import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * SIDMS-PRO v2 — WebSocket Setup
 * Supports both Laravel Reverb (local) and Pusher (cloud).
 * Configured via .env VITE_BROADCAST_* variables.
 */
window.Pusher = Pusher;

const broadcaster = import.meta.env.VITE_BROADCAST_DRIVER ?? 'reverb';

if (broadcaster === 'reverb') {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key:         import.meta.env.VITE_REVERB_APP_KEY,
        wsHost:      import.meta.env.VITE_REVERB_HOST      ?? window.location.hostname,
        wsPort:      import.meta.env.VITE_REVERB_PORT      ?? 8080,
        wssPort:     import.meta.env.VITE_REVERB_PORT      ?? 8080,
        forceTLS:    (import.meta.env.VITE_REVERB_SCHEME   ?? 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
    });
} else {
    window.Echo = new Echo({
        broadcaster:  'pusher',
        key:          import.meta.env.VITE_PUSHER_APP_KEY,
        cluster:      import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
        wsHost:       import.meta.env.VITE_PUSHER_HOST        ?? `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
        wsPort:       import.meta.env.VITE_PUSHER_PORT        ?? 80,
        wssPort:      import.meta.env.VITE_PUSHER_PORT        ?? 443,
        forceTLS:     (import.meta.env.VITE_PUSHER_SCHEME     ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

export default window.Echo;
