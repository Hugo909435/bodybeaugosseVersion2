<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    sessions: Array,
    weekPlan: Object,
    user:     Object,
});

const DAYS_SHORT = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
const DAYS_FULL  = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const todayIndex = (new Date().getDay() + 6) % 7;

const planState = ref(
    DAYS_SHORT.map((_, i) => ({
        day:        i,
        session_id: props.weekPlan[i]?.session_id ?? null,
    }))
);

const sessionsCount = computed(() => planState.value.filter(s => s.session_id).length);
const restCount     = computed(() => 7 - sessionsCount.value);

function sessionFor(i) {
    const sid = planState.value[i]?.session_id;
    return sid ? (props.sessions.find(s => s.id === sid) ?? null) : null;
}

const planForm = useForm({ plan: [] });

function savePlan() {
    planForm.plan = planState.value;
    planForm.post('/week-plan');
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Header ──────────────────────────────────────── -->
        <div style="margin-bottom:24px;">
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:4px;line-height:1;
                       background:linear-gradient(135deg,#fff 0%,#888 100%);
                       -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
                PLANNING
            </h1>
            <p style="color:#555;font-size:0.75rem;margin-top:4px;text-transform:uppercase;letter-spacing:1px;">
                Configure ta semaine
            </p>
        </div>

        <!-- ── Résumé visuel ───────────────────────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:24px;">
            <div style="background:#161616;border-radius:14px;padding:16px;border:1px solid #1a1a1a;text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem;color:#00C97A;line-height:1;">
                    {{ sessionsCount }}
                </div>
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-top:4px;">
                    séances
                </div>
            </div>
            <div style="background:#161616;border-radius:14px;padding:16px;border:1px solid #1a1a1a;text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem;color:#555;line-height:1;">
                    {{ restCount }}
                </div>
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#444;margin-top:4px;">
                    jours repos
                </div>
            </div>
        </div>

        <!-- ── Barre de répartition ────────────────────────── -->
        <div style="height:6px;background:#1a1a1a;border-radius:3px;overflow:hidden;margin-bottom:24px;display:flex;gap:2px;">
            <div v-for="(slot, i) in planState" :key="i"
                 style="flex:1;border-radius:2px;transition:background 0.3s;"
                 :style="`background:${sessionFor(i)?.color ?? '#1e1e1e'}`">
            </div>
        </div>

        <!-- ── Jours de la semaine ─────────────────────────── -->
        <div v-if="sessions.length > 0"
             style="background:#161616;border-radius:18px;overflow:hidden;border:1px solid #1a1a1a;margin-bottom:20px;">

            <div v-for="(slot, i) in planState" :key="i"
                 style="display:flex;align-items:center;gap:0;transition:background 0.15s;"
                 :style="{
                     borderTop: i > 0 ? '1px solid #1a1a1a' : '',
                     background: i === todayIndex ? '#ffffff04' : 'transparent'
                 }">

                <!-- Indicateur couleur -->
                <div style="width:4px;align-self:stretch;flex-shrink:0;transition:background 0.3s;"
                     :style="`background:${sessionFor(i)?.color ?? '#1e1e1e'}`">
                </div>

                <!-- Infos jour -->
                <div style="padding:14px 12px;min-width:80px;flex-shrink:0;">
                    <div style="font-weight:600;font-size:0.88rem;line-height:1;"
                         :style="i === todayIndex ? 'color:#F0F0F0' : 'color:#666'">
                        {{ DAYS_FULL[i] }}
                    </div>
                    <div v-if="i === todayIndex"
                         style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1.5px;color:#00C97A;margin-top:3px;font-weight:600;">
                        aujourd'hui
                    </div>
                    <div v-else-if="sessionFor(i)"
                         style="font-size:0.62rem;margin-top:3px;font-weight:600;"
                         :style="`color:${sessionFor(i).color}`">
                        {{ sessionFor(i).name }}
                    </div>
                    <div v-else style="font-size:0.62rem;color:#333;margin-top:3px;">Repos</div>
                </div>

                <!-- Select -->
                <div style="flex:1;padding:10px 14px 10px 0;">
                    <select v-model="slot.session_id"
                            class="plan-select"
                            :style="sessionFor(i)
                                ? `border-color:${sessionFor(i).color}44;color:#F0F0F0;`
                                : 'border-color:#222;color:#444;'">
                        <option :value="null">— Repos —</option>
                        <option v-for="s in sessions" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Pas de séances -->
        <div v-else
             style="background:#161616;border-radius:18px;padding:32px;text-align:center;border:1px solid #1a1a1a;margin-bottom:20px;">
            <div style="font-size:2rem;margin-bottom:12px;">💪</div>
            <p style="color:#555;font-size:0.85rem;margin-bottom:16px;">Crée d'abord des séances pour configurer ton planning.</p>
            <a href="/sessions/create"
               style="background:#E8372A;color:#fff;padding:12px 24px;border-radius:12px;text-decoration:none;font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;">
                Créer une séance
            </a>
        </div>

        <!-- ── Bouton sauvegarder ────────────────────────── -->
        <button v-if="sessions.length > 0"
                @click="savePlan" :disabled="planForm.processing"
                style="width:100%;background:#1A6EFF;color:#fff;border:none;padding:16px;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:2px;cursor:pointer;transition:opacity 0.2s;box-shadow:0 4px 20px rgba(26,110,255,0.25);"
                :style="planForm.processing ? 'opacity:0.5;cursor:not-allowed' : ''">
            {{ planForm.processing ? '…' : 'SAUVEGARDER' }}
        </button>

    </AppLayout>
</template>

<style>
.plan-select {
    width: 100%;
    background: #0D0D0D;
    border: 1.5px solid #222;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 15px;
    cursor: pointer;
    outline: none;
    font-family: 'DM Sans', sans-serif;
    color: #F0F0F0;
    transition: border-color 0.2s;
}
</style>
