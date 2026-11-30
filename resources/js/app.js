import { createIcons, icons } from 'lucide';

window.createLucideIcons = () => createIcons({ icons });
window.lucide = { createIcons: () => createIcons({ icons }) };

window.toggleSidebar = function () {
    document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    document.getElementById('sidebar-overlay')?.classList.toggle('hidden');
};

function initializeApp() {
    createIcons({ icons });

    const updateClock = () => {
        const clock = document.getElementById('live-clock');

        if (clock) {
            clock.textContent = `${new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).format(new Date())} WIB`;
        }
    };

    updateClock();
    window.setInterval(updateClock, 1000);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApp, { once: true });
} else {
    initializeApp();
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
import { initRealtimeConnectionWatcher } from './realtime';

initRealtimeConnectionWatcher();
window.dispatchEvent(new CustomEvent('klean:realtime-ready'));
