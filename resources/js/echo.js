import Echo from 'laravel-echo';

import Pusher from 'pusher-js';

const resolveRealtimeStatus = () => {
    const realtimeSwitch = String(import.meta.env.VITE_LOBBY_KIT_REALTIME ?? 'auto').toLowerCase();
    const appKey = String(
        import.meta.env.VITE_REVERB_APP_KEY
            ?? import.meta.env.VITE_PUSHER_APP_KEY
            ?? ''
    ).trim();

    if (realtimeSwitch === 'false' || realtimeSwitch === '0' || realtimeSwitch === 'off') {
        return { enabled: false, reason: 'disabled by VITE_LOBBY_KIT_REALTIME' };
    }

    if (appKey === '') {
        return { enabled: false, reason: 'missing VITE_REVERB_APP_KEY/VITE_PUSHER_APP_KEY' };
    }

    return { enabled: true, reason: 'configured', appKey };
};

const createNoopChannel = () => ({
    here: () => createNoopChannel(),
    joining: () => createNoopChannel(),
    leaving: () => createNoopChannel(),
    listen: () => createNoopChannel(),
    stopListening: () => createNoopChannel(),
    subscribed: () => createNoopChannel(),
    error: () => createNoopChannel(),
    whisper: () => createNoopChannel(),
});

const createNoopEcho = () => ({
    join: () => createNoopChannel(),
    channel: () => createNoopChannel(),
    private: () => createNoopChannel(),
    leave: () => undefined,
    leaveChannel: () => undefined,
});

const publishRealtimeStatus = (status) => {
    window.LobbyKitRealtime = status;
    window.dispatchEvent(new CustomEvent('lobby-kit:realtime-status', { detail: status }));
};

const status = resolveRealtimeStatus();

if (!status.enabled) {
    window.Echo = createNoopEcho();
    publishRealtimeStatus(status);
} else {
    window.Pusher = Pusher;

    try {
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: status.appKey,
            wsHost: import.meta.env.VITE_REVERB_HOST ?? '127.0.0.1',
            wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
            wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
            forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
            enabledTransports: ['ws', 'wss'],
            authEndpoint: '/broadcasting/auth',
        });

        publishRealtimeStatus({ enabled: true, reason: 'connected' });
    } catch (error) {
        window.Echo = createNoopEcho();
        publishRealtimeStatus({
            enabled: false,
            reason: 'echo bootstrap failed',
            error: error instanceof Error ? error.message : 'unknown error',
        });
    }
}

