<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';

defineProps({
    user: Object,
});

const page = usePage();
const activeWorkout = computed(() => page.props.activeWorkout);
const showWorkoutBanner = computed(() =>
    activeWorkout.value && !page.url.startsWith('/workout-logs/')
);

const bannerElapsed      = ref('00:00');
const bannerRestRemaining = ref(0);
let bannerTimer = null;

function updateBannerTimer() {
    if (!activeWorkout.value?.started_at) return;
    const diff = Math.floor((Date.now() - new Date(activeWorkout.value.started_at).getTime()) / 1000);
    const m = String(Math.floor(diff / 60)).padStart(2, '0');
    const s = String(diff % 60).padStart(2, '0');
    bannerElapsed.value = `${m}:${s}`;
    // Timer de repos
    try {
        const saved = localStorage.getItem(`bbg_rest_${activeWorkout.value.id}`);
        if (saved) {
            const remaining = Math.ceil((parseInt(saved) - Date.now()) / 1000);
            bannerRestRemaining.value = remaining > 0 ? remaining : 0;
            if (remaining <= 0) localStorage.removeItem(`bbg_rest_${activeWorkout.value.id}`);
        } else {
            bannerRestRemaining.value = 0;
        }
    } catch (e) { bannerRestRemaining.value = 0; }
}

function bannerRestDisplay(s) {
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

onMounted(() => {
    updateBannerTimer();
    bannerTimer = setInterval(updateBannerTimer, 1000);
    document.addEventListener('visibilitychange', updateBannerTimer);
});
onUnmounted(() => {
    clearInterval(bannerTimer);
    document.removeEventListener('visibilitychange', updateBannerTimer);
});
</script>

<template>
    <div style="background:#0D0D0D;min-height:100vh;color:#F0F0F0;font-family:'DM Sans',sans-serif;">

        <component :is="'style'">
            *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
            html, body { background:#0D0D0D; overscroll-behavior-y:none; }
            input, select, textarea, button { font-family:'DM Sans',sans-serif; }
            input, select, textarea { font-size:16px; }
            input::placeholder, textarea::placeholder { color:#555; }
            ::-webkit-scrollbar { display:none; }
            * { -webkit-tap-highlight-color: transparent; }
        </component>

        <!-- ── Top bar ─────────────────────────────────────── -->
        <header style="position:sticky;top:0;z-index:30;background:#161616;border-bottom:1px solid #2a2a2a;min-height:52px;display:flex;align-items:center;padding:0 16px;padding-top:env(safe-area-inset-top,0);justify-content:space-between;">
            <Link href="/" style="display:flex;align-items:center;gap:8px;text-decoration:none;">
                <img src="/assets/colored-logo.png" alt="BBG" style="height:30px;width:auto;"/>
                <span style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:#F0F0F0;letter-spacing:3px;">Body Beau Gosse</span>
            </Link>
            <div style="display:flex;align-items:center;gap:8px;">
                <Link href="/settings"
                      style="display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;border:1px solid #2a2a2a;color:#888;text-decoration:none;transition:color 0.15s;"
                      :style="$page.url.startsWith('/settings') ? 'color:#F0F0F0;border-color:#444;' : ''"
                      title="Paramètres">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                </Link>
                <Link href="/logout" method="post" as="button"
                      style="background:transparent;border:1px solid #2a2a2a;color:#888;padding:7px 14px;border-radius:8px;cursor:pointer;font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;">
                    Quitter
                </Link>
            </div>
        </header>

        <!-- ── Bannière séance en cours ────────────────────── -->
        <Link v-if="showWorkoutBanner"
              :href="`/workout-logs/${activeWorkout.id}`"
              style="display:flex;align-items:center;gap:10px;padding:9px 16px;background:#0A1A0E;border-bottom:1px solid #00C97A33;text-decoration:none;">
            <span class="bbg-pulse-dot"></span>
            <span style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1.5px;color:#00C97A;flex:1;">Séance en cours</span>
            <span v-if="bannerRestRemaining > 0"
                  style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;color:#FFD700;">
                ⏱ {{ bannerRestDisplay(bannerRestRemaining) }}
            </span>
            <span style="font-size:0.68rem;color:#00C97A66;">Reprendre →</span>
        </Link>

        <!-- ── Content ─────────────────────────────────────── -->
        <div style="padding:16px 14px calc(82px + env(safe-area-inset-bottom, 0px)) 14px;">
            <slot />
        </div>

        <!-- ── Bottom tab bar ──────────────────────────────── -->
        <nav style="position:fixed;bottom:0;left:0;right:0;z-index:30;background:#161616;border-top:1px solid #2a2a2a;display:flex;align-items:stretch;padding-bottom:env(safe-area-inset-bottom,0px);">

            <Link href="/"
                  style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none;gap:3px;padding:10px 0;transition:color 0.15s;min-width:0;"
                  :style="$page.url === '/' ? 'color:#F0F0F0' : 'color:#444'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;">Accueil</span>
            </Link>

            <Link href="/friends"
                  style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none;gap:3px;padding:10px 0;transition:color 0.15s;min-width:0;"
                  :style="$page.url.startsWith('/friends') ? 'color:#F0F0F0' : 'color:#444'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;">Amis</span>
            </Link>

            <Link href="/sessions/create"
                  style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none;gap:3px;padding:10px 0;transition:color 0.15s;min-width:0;"
                  :style="$page.url.startsWith('/sessions') ? 'color:#F0F0F0' : 'color:#444'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>
                </svg>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;">Séances</span>
            </Link>

            <Link href="/exercises"
                  style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none;gap:3px;padding:10px 0;transition:color 0.15s;min-width:0;"
                  :style="$page.url.startsWith('/exercises') ? 'color:#F0F0F0' : 'color:#444'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
                </svg>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;">Exercices</span>
            </Link>

            <Link href="/stats"
                  style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-decoration:none;gap:3px;padding:10px 0;transition:color 0.15s;min-width:0;"
                  :style="$page.url.startsWith('/stats') ? 'color:#F0F0F0' : 'color:#444'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;font-weight:600;">Stats</span>
            </Link>
        </nav>

    </div>
</template>

<style scoped>
.bbg-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #00C97A;
    flex-shrink: 0;
    animation: bbg-pulse 2s infinite;
}
@keyframes bbg-pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.5; transform: scale(0.8); }
}
</style>
