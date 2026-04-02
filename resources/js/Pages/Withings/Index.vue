<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:    Object,
    account: Object,
    flash:   Object,
});

const syncForm       = useForm({});
const disconnectForm = useForm({});

const connected = computed(() => props.account?.connected === true);

const lastSyncLabel = computed(() => {
    if (!props.account?.last_sync_at) return null;
    const d = new Date(props.account.last_sync_at);
    return d.toLocaleDateString('fr-FR', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    });
});

function sync() {
    syncForm.post('/withings/sync');
}

function disconnect() {
    if (!confirm('Déconnecter Withings ? Les données déjà synchronisées sont conservées.')) return;
    disconnectForm.delete('/withings/disconnect');
}
</script>

<template>
    <AppLayout :user="user">

        <!-- Header -->
        <div style="margin-bottom:28px;">
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:3px;line-height:1;">
                WITHINGS
            </h1>
            <p style="font-size:0.78rem;color:#666;margin-top:6px;">Balance connectée</p>
        </div>

        <!-- Flash success -->
        <div v-if="flash?.success"
             style="background:#0A2A1A;border:1px solid #00C97A44;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:0.82rem;color:#00C97A;display:flex;align-items:center;gap:8px;">
            <span>✓</span> {{ flash.success }}
        </div>

        <!-- Flash error -->
        <div v-if="flash?.error"
             style="background:#2A0A0A;border:1px solid #FF444444;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:0.82rem;color:#FF4444;display:flex;align-items:center;gap:8px;">
            <span>✕</span> {{ flash.error }}
        </div>

        <!-- Carte statut -->
        <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;margin-bottom:12px;">

            <div style="padding:18px 16px;display:flex;align-items:center;gap:14px;">
                <!-- Icône -->
                <div :style="connected
                    ? 'width:42px;height:42px;border-radius:12px;background:#0a1a16;border:1px solid #00C97A33;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;'
                    : 'width:42px;height:42px;border-radius:12px;background:#1a1a1a;border:1px solid #2a2a2a;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;'">
                    ⚖️
                </div>

                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">Balance Withings</div>
                    <div style="font-size:0.72rem;color:#666;line-height:1.5;">
                        <template v-if="connected">
                            <span v-if="lastSyncLabel">Dernière synchro : {{ lastSyncLabel }}</span>
                            <span v-else>Jamais synchronisé — lance une synchro manuelle.</span>
                        </template>
                        <template v-else>
                            Connecte ta balance pour importer automatiquement le poids,
                            la masse grasse et la masse musculaire.
                        </template>
                    </div>
                </div>
            </div>

            <!-- Badge statut -->
            <div style="padding:10px 16px 14px;border-top:1px solid #1a1a1a;">
                <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1.5px;"
                      :style="connected ? 'color:#00C97A;' : 'color:#444;'">
                    {{ connected ? '● Connecté' : '○ Non connecté' }}
                </span>
            </div>
        </div>

        <!-- Actions -->
        <div style="display:flex;flex-direction:column;gap:10px;">

            <!-- Bouton Connecter -->
            <a v-if="!connected"
               href="/withings/redirect"
               style="display:block;text-align:center;padding:14px;border-radius:14px;background:#00C97A;color:#fff;font-size:0.9rem;font-weight:700;cursor:pointer;text-decoration:none;letter-spacing:0.5px;">
                Connecter Withings
            </a>

            <!-- Bouton Synchroniser -->
            <button v-if="connected"
                    @click="sync"
                    :disabled="syncForm.processing"
                    style="width:100%;padding:14px;border-radius:14px;border:none;background:#00C97A;color:#fff;font-size:0.9rem;font-weight:700;cursor:pointer;letter-spacing:0.5px;transition:opacity 0.2s;"
                    :style="syncForm.processing ? 'opacity:0.5;cursor:default;' : ''">
                {{ syncForm.processing ? 'Synchronisation…' : 'Synchroniser maintenant' }}
            </button>

            <!-- Bouton Déconnecter -->
            <button v-if="connected"
                    @click="disconnect"
                    :disabled="disconnectForm.processing"
                    style="width:100%;padding:13px;border-radius:14px;border:1px solid #FF444444;background:transparent;color:#FF4444;font-size:0.85rem;cursor:pointer;transition:opacity 0.2s;"
                    :style="disconnectForm.processing ? 'opacity:0.5;cursor:default;' : ''">
                Déconnecter Withings
            </button>

        </div>

        <!-- Note informative -->
        <div style="margin-top:24px;padding:14px 16px;background:#111;border-radius:12px;border:1px solid #1a1a1a;">
            <div style="font-size:0.7rem;color:#555;line-height:1.7;">
                <div style="margin-bottom:6px;color:#444;font-weight:600;text-transform:uppercase;letter-spacing:1px;font-size:0.62rem;">Données récupérées</div>
                <div>● Poids (kg)</div>
                <div>● Masse grasse (% — si disponible sur ta balance)</div>
                <div>● Masse musculaire (% dérivé — si disponible sur ta balance)</div>
            </div>
        </div>

    </AppLayout>
</template>
