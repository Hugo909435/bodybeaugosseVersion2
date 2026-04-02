<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:     Object,
    withings: Object,
});

const coachForm = useForm({});
const suppForm  = useForm({});

function toggleCoach() {
    coachForm.post('/settings?field=coach_enabled');
}
function toggleSupplements() {
    suppForm.post('/settings?field=supplements_enabled');
}

// Toggle notifications (stocké localement — par appareil)
const pushEnabled    = ref(localStorage.getItem('bbg_push_enabled') !== 'false');
const pushPermission = ref(typeof Notification !== 'undefined' ? Notification.permission : 'default');
const hasSubscription = ref(false);

// Vérifie si OneSignal a un abonnement actif
window.OneSignalDeferred = window.OneSignalDeferred || [];
window.OneSignalDeferred.push((OneSignal) => {
    hasSubscription.value = !!OneSignal.User.PushSubscription.id;
});

const needsActivation = computed(() =>
    pushEnabled.value && (pushPermission.value !== 'granted' || !hasSubscription.value)
);
const activating = ref(false);

function togglePush() {
    pushEnabled.value = !pushEnabled.value;
    localStorage.setItem('bbg_push_enabled', pushEnabled.value ? 'true' : 'false');
    if (pushEnabled.value) requestPushPermission();
}

async function requestPushPermission() {
    activating.value = true;
    try {
        await new Promise((resolve) => {
            window.OneSignalDeferred = window.OneSignalDeferred || [];
            window.OneSignalDeferred.push(async (OneSignal) => {
                try {
                    await OneSignal.User.PushSubscription.optIn();
                    await new Promise(r => setTimeout(r, 2000));
                    pushPermission.value  = Notification.permission;
                    hasSubscription.value = !!OneSignal.User.PushSubscription.id;
                } catch (e) {
                    console.error('OneSignal optIn error:', e);
                } finally {
                    resolve();
                }
            });
        });
    } finally {
        activating.value = false;
    }
}
</script>

<template>
    <AppLayout :user="user">

        <!-- Header -->
        <div style="margin-bottom:28px;">
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:3px;line-height:1;">
                PARAMÈTRES
            </h1>
        </div>

        <div style="display:flex;flex-direction:column;gap:12px;">

            <!-- ── Mode Coach ── -->
            <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;">

                <div style="padding:18px 16px;display:flex;align-items:center;gap:14px;">
                    <div style="width:42px;height:42px;border-radius:12px;background:#1a1400;border:1px solid #FFD70033;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                        💡
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">Mode Coach</div>
                        <div style="font-size:0.72rem;color:#666;line-height:1.5;">
                            Te conseille d'augmenter la charge quand tu stagnes sur un exercice depuis 3 séances
                        </div>
                    </div>
                    <button @click="toggleCoach" :disabled="coachForm.processing"
                            style="flex-shrink:0;width:52px;height:30px;border-radius:15px;border:none;cursor:pointer;position:relative;transition:background 0.2s;"
                            :style="user.coach_enabled ? 'background:#FFD700;' : 'background:#2a2a2a;'">
                        <span style="position:absolute;top:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:left 0.2s;box-shadow:0 1px 4px rgba(0,0,0,0.4);"
                              :style="user.coach_enabled ? 'left:25px;' : 'left:3px;'"></span>
                    </button>
                </div>

                <div style="padding:10px 16px 14px;border-top:1px solid #1a1a1a;">
                    <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1.5px;"
                          :style="user.coach_enabled ? 'color:#FFD700;' : 'color:#444;'">
                        {{ user.coach_enabled ? '● Actif' : '○ Inactif' }}
                    </span>
                </div>
            </div>

            <!-- ── Compléments ── -->
            <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;">

                <div style="padding:18px 16px;display:flex;align-items:center;gap:14px;">
                    <div style="width:42px;height:42px;border-radius:12px;background:#0a1a16;border:1px solid #00C97A33;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                        💊
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">Compléments</div>
                        <div style="font-size:0.72rem;color:#666;line-height:1.5;">
                            Affiche la section "Compléments du jour" sur l'accueil pour suivre ta prise quotidienne
                        </div>
                    </div>
                    <button @click="toggleSupplements" :disabled="suppForm.processing"
                            style="flex-shrink:0;width:52px;height:30px;border-radius:15px;border:none;cursor:pointer;position:relative;transition:background 0.2s;"
                            :style="user.supplements_enabled ? 'background:#00C97A;' : 'background:#2a2a2a;'">
                        <span style="position:absolute;top:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:left 0.2s;box-shadow:0 1px 4px rgba(0,0,0,0.4);"
                              :style="user.supplements_enabled ? 'left:25px;' : 'left:3px;'"></span>
                    </button>
                </div>

                <div style="padding:10px 16px 14px;border-top:1px solid #1a1a1a;">
                    <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1.5px;"
                          :style="user.supplements_enabled ? 'color:#00C97A;' : 'color:#444;'">
                        {{ user.supplements_enabled ? '● Actif' : '○ Inactif' }}
                    </span>
                </div>
            </div>

            <!-- ── Notifications récupération ── -->
            <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;">

                <div style="padding:18px 16px;display:flex;align-items:center;gap:14px;">
                    <div style="width:42px;height:42px;border-radius:12px;background:#0d0d1a;border:1px solid #6C63FF33;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                        🔔
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">Notifications récupération</div>
                        <div style="font-size:0.72rem;color:#666;line-height:1.5;">
                            Reçois une notification quand ton timer de repos est terminé, même écran verrouillé
                        </div>
                    </div>
                    <button @click="togglePush"
                            style="flex-shrink:0;width:52px;height:30px;border-radius:15px;border:none;cursor:pointer;position:relative;transition:background 0.2s;"
                            :style="pushEnabled ? 'background:#6C63FF;' : 'background:#2a2a2a;'">
                        <span style="position:absolute;top:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:left 0.2s;box-shadow:0 1px 4px rgba(0,0,0,0.4);"
                              :style="pushEnabled ? 'left:25px;' : 'left:3px;'"></span>
                    </button>
                </div>

                <div style="padding:10px 16px 14px;border-top:1px solid #1a1a1a;display:flex;flex-direction:column;gap:8px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                        <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1.5px;"
                              :style="pushEnabled && hasSubscription ? 'color:#6C63FF;' : 'color:#444;'">
                            {{ pushEnabled && hasSubscription ? '● Actif' : '○ Inactif' }}
                        </span>
                        <button v-if="pushEnabled"
                                @click="requestPushPermission"
                                :disabled="activating"
                                style="font-size:0.7rem;padding:6px 14px;border-radius:8px;border:1px solid #6C63FF;color:#6C63FF;background:transparent;cursor:pointer;white-space:nowrap;transition:opacity 0.2s;"
                                :style="activating ? 'opacity:0.5' : ''">
                            {{ activating ? 'Activation…' : hasSubscription ? 'Réactiver' : pushPermission === 'denied' ? 'Autoriser dans les réglages' : 'Activer les notifications' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── Withings ── -->
            <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;">

                <div style="padding:18px 16px;display:flex;align-items:center;gap:14px;">
                    <div :style="withings?.connected
                        ? 'width:42px;height:42px;border-radius:12px;background:#0a1a16;border:1px solid #00C97A33;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;'
                        : 'width:42px;height:42px;border-radius:12px;background:#1a1a1a;border:1px solid #2a2a2a;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;'">
                        ⚖️
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">Balance Withings</div>
                        <div style="font-size:0.72rem;color:#666;line-height:1.5;">
                            {{ withings?.connected
                                ? 'Synchronise automatiquement le poids et la composition corporelle'
                                : 'Connecte ta balance pour importer automatiquement tes mesures' }}
                        </div>
                    </div>
                    <Link href="/withings"
                          style="flex-shrink:0;padding:7px 14px;border-radius:10px;font-size:0.75rem;font-weight:600;text-decoration:none;white-space:nowrap;"
                          :style="withings?.connected
                            ? 'background:#0a1a16;border:1px solid #00C97A44;color:#00C97A;'
                            : 'background:#00C97A;color:#fff;'">
                        {{ withings?.connected ? 'Gérer' : 'Connecter' }}
                    </Link>
                </div>

                <div style="padding:10px 16px 14px;border-top:1px solid #1a1a1a;">
                    <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1.5px;"
                          :style="withings?.connected ? 'color:#00C97A;' : 'color:#444;'">
                        {{ withings?.connected ? '● Connecté' : '○ Non connecté' }}
                    </span>
                </div>
            </div>

        </div>

    </AppLayout>
</template>
