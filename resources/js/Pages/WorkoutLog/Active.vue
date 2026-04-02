<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressChart from '@/Components/ProgressChart.vue';
import BodyMap from '@/Components/BodyMap.vue';

const props = defineProps({
    log:               Object,
    user:              Object,
    prs:               Object, // { exercise_id: max_weight }
    coachHints:        Object, // { exercise_id: { weight } }
    musclesByExercise: Object, // { exercise_id: ['Pectoraux', 'Triceps', ...] }
    exercisesLookup:   Array,  // [{id,name}]
});

const STORAGE_KEY = `bbg_workout_${props.log.id}`;
const REST_KEY    = `bbg_rest_${props.log.id}`;

// Deep-clone exercises — chaque alternative a ses propres séries indépendantes
const exercises = ref(
    (props.log.exercises ?? []).map(e => {
        const baseSets = (e.sets ?? []).map(s => ({ ...s }));
        const alts     = e.alternatives ?? [];
        // _options[0] = exercice principal, _options[1..n] = alternatives
        const options  = [
            { exercise_id: e.exercise_id, exercise_name: e.exercise_name, sets: baseSets },
            ...alts.map(alt => ({
                exercise_id:   alt.exercise_id ?? alt.id,
                exercise_name: alt.name,
                // Utilise les séries pré-remplies du serveur si disponibles, sinon séries vierges
                sets: (alt.sets?.length)
                    ? alt.sets.map(s => ({ ...s }))
                    : baseSets.map(s => ({ ...s, done: false, weight: '' })),
            })),
        ];
        return {
            id:            e.id,
            exercise_id:   e.exercise_id,
            exercise_name: e.exercise_name,
            sets:          baseSets,
            position_tip:  e.position_tip,
            tip:           e.tip,
            alternatives:  alts,
            _optIdx:       0,
            _options:      options,
        };
    })
);


// ── Ajout d'exercice temporaire ─────────────────────────────
const addExerciseName = ref('');

function makeExerciseFromLookup(item) {
    const sets = [1,2,3].map(i => ({ set: i, weight: '', reps: '', done: false }));
    return {
        id:            null,
        exercise_id:   item?.id ?? null,
        exercise_name: item?.name ?? 'Exercice libre',
        sets,
        position_tip:  null,
        tip:           null,
        alternatives:  [],
        _optIdx:       0,
        _options:      [{ exercise_id: item?.id ?? null, exercise_name: item?.name ?? 'Exercice libre', sets }],
    };
}

function addExistingExercise() {
    const name = addExerciseName.value.trim();
    if (!name) return;
    const found = (props.exercisesLookup ?? []).find(e => e.name.toLowerCase() === name.toLowerCase());
    if (!found) {
        alert('Choisis un exercice existant dans la liste');
        return;
    }
    exercises.value.push(makeExerciseFromLookup(found));
    addExerciseName.value = '';
}

// ── Alternatives ───────────────────────────────────────────────
function switchAlt(ex, newIdx) {
    // Sauvegarde les séries actuelles avant de changer
    ex._options[ex._optIdx].sets = ex.sets.map(s => ({ ...s }));
    const opt        = ex._options[newIdx];
    ex._optIdx       = newIdx;
    ex.exercise_id   = opt.exercise_id;
    ex.exercise_name = opt.exercise_name;
    ex.sets          = opt.sets;
}
function prevAlt(ex) { if (ex._optIdx > 0) switchAlt(ex, ex._optIdx - 1); }
function nextAlt(ex) { if (ex._optIdx < ex._options.length - 1) switchAlt(ex, ex._optIdx + 1); }

function doneCount(ex) { return ex.sets.filter(s => s.done).length; }

// ── Onglets ────────────────────────────────────────────────────
const activeTab = ref('exercices'); // 'exercices' | 'corps'

// ── Body map — 1 point par exercice ayant au moins 1 série validée ──
const muscleIntensity = computed(() => {
    const result = {};
    exercises.value.forEach(ex => {
        if (!ex.sets.some(s => s.done)) return;
        const muscles = props.musclesByExercise?.[ex.exercise_id] ?? [];
        muscles.forEach(m => { result[m] = (result[m] ?? 0) + 1; });
    });
    return result;
});

// ── Notification nouveau PR ────────────────────────────────────
const prToast   = ref(null);
const sessionPrs = ref({}); // meilleur poids atteint dans cette séance par exercise_id
let prTimer     = null;

function toggleDone(ex, s) {
    s.done = !s.done;
    if (s.done) startRest();
    if (s.done && s.weight && parseFloat(s.weight) > 0) {
        const w           = parseFloat(s.weight);
        const historicalPr = props.prs?.[ex.exercise_id] ?? 0;
        const sessionPr   = sessionPrs.value[ex.exercise_id] ?? 0;
        const currentPr   = Math.max(historicalPr, sessionPr);
        if (w > currentPr) {
            sessionPrs.value[ex.exercise_id] = w;
            clearTimeout(prTimer);
            prToast.value = { name: ex.exercise_name, weight: w };
            prTimer = setTimeout(() => { prToast.value = null; }, 3500);
        }
    }
}

// ── Timer séance ───────────────────────────────────────────────
const elapsed = ref('00:00');
let timerInterval = null;
function updateTimer() {
    const diff = Math.floor((Date.now() - new Date(props.log.started_at).getTime()) / 1000);
    const m = String(Math.floor(diff / 60)).padStart(2, '0');
    const s = String(diff % 60).padStart(2, '0');
    elapsed.value = `${m}:${s}`;
}
// ── Notifications OneSignal ────────────────────────────────────
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

async function getOneSignalSubscriptionId() {
    // La queue OneSignalDeferred garantit que le SDK est initialisé avant la lecture de l'id.
    await new Promise((resolve) => {
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        window.OneSignalDeferred.push(() => resolve());
    });

    for (let i = 0; i < 20; i++) {
        const id = window.OneSignal?.User?.PushSubscription?.id;
        if (id) return id;
        await new Promise(r => setTimeout(r, 500));
    }
    return null;
}

async function requestPushPermission() {
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    window.OneSignalDeferred.push(async (OneSignal) => {
        try {
            await OneSignal.User.PushSubscription.optIn();
        } catch (e) { /* ignore — refus utilisateur ou Safari non-PWA */ }
    });
}

const pendingPushId = ref(null);

async function cancelServerPush() {
    if (!pendingPushId.value) return;
    try {
        await fetch('/push/cancel', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
            body:    JSON.stringify({ notification_id: pendingPushId.value }),
        });
    } catch (e) { /* ignore */ }
    pendingPushId.value = null;
}

async function scheduleServerPush(seconds) {
    if (localStorage.getItem('bbg_push_enabled') === 'false') return;
    try {
        const subscriptionId = await getOneSignalSubscriptionId();
        if (!subscriptionId) {
            console.error('[BBG] Aucun subscription_id OneSignal. Vérifie permission + abonnement actif.');
            return;
        }
        const res = await fetch('/push/rest-timer', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': getCsrfToken() },
            body:    JSON.stringify({ seconds, subscription_id: subscriptionId }),
        });
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            console.error('[BBG] scheduleServerPush API error', err);
            return;
        }
        const data = await res.json();
        if (!data.ok) {
            console.error('[BBG] scheduleServerPush rejected', data);
            return;
        }
        pendingPushId.value = data.notification_id ?? null;
    } catch (e) {
        console.error('[BBG] scheduleServerPush FAIL', e?.message);
    }
}

onMounted(() => {
    requestPushPermission();
    // Restaurer la progression depuis localStorage si disponible
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) exercises.value = JSON.parse(saved);
    } catch (e) { /* ignore */ }
    // Restaurer le timer de repos si encore actif
    try {
        const savedRest = localStorage.getItem(REST_KEY);
        if (savedRest) {
            const endTime = parseInt(savedRest);
            if (endTime > Date.now()) {
                restEndTime = endTime;
                restActive.value = true;
                restRemaining.value = Math.ceil((endTime - Date.now()) / 1000);
                restInterval = setInterval(updateRestTimer, 500);
            } else {
                localStorage.removeItem(REST_KEY);
            }
        }
    } catch (e) { /* ignore */ }
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
    document.addEventListener('visibilitychange', handleVisibilityChange);
});
onUnmounted(() => {
    // Sauvegarder la progression en quittant la page
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(exercises.value)); } catch (e) { /* ignore */ }
    // Sauvegarder le timer de repos si encore actif
    if (restActive.value && restEndTime) {
        try { localStorage.setItem(REST_KEY, String(restEndTime)); } catch (e) { /* ignore */ }
    }
    clearInterval(timerInterval);
    clearInterval(restInterval);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
});

// ── Timer de repos ─────────────────────────────────────────────
const REST_OPTIONS = [45, 60, 90, 120, 180];
const restDuration = ref(90); // secondes par défaut
const restRemaining = ref(0);
const restActive = ref(false);
let restInterval = null;
let restEndTime = null; // timestamp absolu de fin

function updateRestTimer() {
    if (!restActive.value || !restEndTime) return;
    const remaining = Math.ceil((restEndTime - Date.now()) / 1000);
    if (remaining <= 0) {
        restRemaining.value = 0;
        restActive.value = false;
        restEndTime = null;
        clearInterval(restInterval);
        try { localStorage.removeItem(REST_KEY); } catch (e) {}
    } else {
        restRemaining.value = remaining;
    }
}

async function startRest() {
    await cancelServerPush();
    clearInterval(restInterval);
    restEndTime = Date.now() + restDuration.value * 1000;
    restRemaining.value = restDuration.value;
    restActive.value = true;
    restInterval = setInterval(updateRestTimer, 500);
    try { localStorage.setItem(REST_KEY, String(restEndTime)); } catch (e) {}
    scheduleServerPush(restDuration.value);
}
function dismissRest() {
    cancelServerPush();
    clearInterval(restInterval);
    restActive.value = false;
    restRemaining.value = 0;
    restEndTime = null;
    try { localStorage.removeItem(REST_KEY); } catch (e) {}
}
function restDisplay(s) {
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

// ── Recalcul au retour de veille ───────────────────────────────
function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        updateTimer();
        updateRestTimer();
    }
}

// ── Finish + RPE ─────────────────────────────────────────────
const form        = useForm({});
const showRpeModal = ref(false);
const selectedRpe  = ref(null);

const rpeOptions = [
    { value: 1,  label: '1',  group: 'Très léger', color: '#4CAF50' },
    { value: 2,  label: '2',  group: 'Très léger', color: '#4CAF50' },
    { value: 3,  label: '3',  group: 'Léger',      color: '#8BC34A' },
    { value: 4,  label: '4',  group: 'Léger',      color: '#8BC34A' },
    { value: 5,  label: '5',  group: 'Modéré',     color: '#FFD700' },
    { value: 6,  label: '6',  group: 'Modéré',     color: '#FFD700' },
    { value: 7,  label: '7',  group: 'Difficile',  color: '#FF9500' },
    { value: 8,  label: '8',  group: 'Difficile',  color: '#FF9500' },
    { value: 9,  label: '9',  group: 'Maximum',    color: '#FF4444' },
    { value: 10, label: '10', group: 'Maximum',    color: '#FF4444' },
];

function askRpe() {
    showRpeModal.value = true;
}

function submitWithRpe(rpe) {
    selectedRpe.value  = rpe;
    showRpeModal.value = false;
    try { localStorage.removeItem(STORAGE_KEY); } catch (e) { /* ignore */ }
    try { localStorage.removeItem(REST_KEY); } catch (e) { /* ignore */ }
    form.transform(() => ({
        rpe,
        exercises: exercises.value.map(e => ({
            id:            e.id,
            exercise_id:   e.exercise_id,
            exercise_name: e.exercise_name,
            sets:          e.sets,
        })),
    })).patch(`/workout-logs/${props.log.id}/finish`);
}

function finish() {
    askRpe();
}

const deletePrompt = ref(false);
function askDelete() { deletePrompt.value = true; }
function cancelDelete() { deletePrompt.value = false; }
function confirmDelete() {
    try { localStorage.removeItem(STORAGE_KEY); } catch (e) { /* ignore */ }
    try { localStorage.removeItem(REST_KEY); } catch (e) { /* ignore */ }
    deletePrompt.value = false;
    router.delete(`/workout-logs/${props.log.id}`, { preserveScroll: true });
}

const sessionColor = computed(() => props.log.session?.color ?? '#00C97A');

// ── Historique bottom sheet ───────────────────────────────────
const historyPanel = ref({ open: false, exerciseName: '', exerciseId: null, data: [], loading: false });

async function openHistory(ex) {
    historyPanel.value = { open: true, exerciseName: ex.exercise_name, exerciseId: ex.exercise_id, data: [], loading: true };
    try {
        const res = await fetch(`/exercises/${ex.exercise_id}/history`);
        historyPanel.value.data = await res.json();
    } finally {
        historyPanel.value.loading = false;
    }
}
function closeHistory() { historyPanel.value.open = false; }

function formatDate(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('fr-FR', { day:'2-digit', month:'2-digit', year:'numeric' });
}


</script>

<template>
    <AppLayout :user="user">

        <!-- ── Header compact ─────────────────────────────── -->
        <div style="margin-bottom:16px;display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                    <div style="width:10px;height:10px;border-radius:50%;animation:pulse 2s infinite;" :style="`background:${sessionColor}`"></div>
                    <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:2px;color:#666;">En cours</span>
                </div>
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:3px;line-height:1;">
                    {{ log.session?.name ?? 'Séance' }}
                </h1>
            </div>
            <button @click="askDelete"
                    style="background:transparent;border:1px solid #442222;color:#ff6666;padding:7px 10px;border-radius:9px;font-weight:700;letter-spacing:0.3px;cursor:pointer;min-width:92px;font-size:0.78rem;line-height:1;align-self:flex-start;">
                Supprimer
            </button>
        </div>

        <!-- ── Onglets ────────────────────────────────────────── -->
        <div style="display:flex;gap:6px;margin-bottom:18px;background:#111;border-radius:14px;padding:4px;">
            <button @click="activeTab = 'exercices'"
                    style="flex:1;padding:9px;border-radius:10px;border:none;cursor:pointer;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;transition:all 0.18s;"
                    :style="activeTab === 'exercices'
                        ? `background:${sessionColor};color:#000;`
                        : 'background:transparent;color:#555;'">
                Exercices
            </button>
            <button @click="activeTab = 'corps'"
                    style="flex:1;padding:9px;border-radius:10px;border:none;cursor:pointer;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;transition:all 0.18s;"
                    :style="activeTab === 'corps'
                        ? `background:${sessionColor};color:#000;`
                        : 'background:transparent;color:#555;'">
                Corps
            </button>
        </div>

        <!-- ── Vue Corps ───────────────────────────────────────── -->
        <div v-if="activeTab === 'corps'" style="margin-bottom:160px;">
            <BodyMap :muscleIntensity="muscleIntensity" />
        </div>

        <!-- Ajout d'un exercice existant -->
        <div v-if="activeTab === 'exercices'" style="margin-bottom:12px;display:flex;gap:10px;align-items:center;">
            <input v-model="addExerciseName"
                   list="exercise-options"
                   placeholder="Ajouter un exercice existant"
                   style="flex:1;background:#111;border:1px solid #222;color:#f0f0f0;border-radius:12px;padding:10px 12px;font-size:0.9rem;" />
            <datalist id="exercise-options">
                <option v-for="ex in props.exercisesLookup" :key="ex.id" :value="ex.name"></option>
            </datalist>
            <button @click="addExistingExercise"
                    style="background:#00C97A;color:#000;border:none;padding:10px 14px;border-radius:12px;font-weight:800;letter-spacing:1px;cursor:pointer;">
                + Exercice
            </button>
        </div>

        <!-- ── Exercices ───────────────────────────────────── -->
        <div v-if="activeTab === 'exercices'" style="display:flex;flex-direction:column;gap:14px;margin-bottom:160px;">
            <div v-for="ex in exercises" :key="ex.id"
                 style="background:#161616;border-radius:16px;overflow:hidden;"
                 :style="`border-left:4px solid ${sessionColor}`">

                <!-- Card header -->
                <div style="padding:14px 14px 10px;display:flex;align-items:center;gap:8px;">
                    <span style="font-weight:700;font-size:1rem;flex:1;line-height:1.3;">
                        {{ ex.exercise_name }}
                    </span>
                    <!-- Badge séries -->
                    <span style="font-size:0.72rem;font-weight:700;padding:4px 10px;border-radius:20px;white-space:nowrap;flex-shrink:0;"
                          :style="`background:${sessionColor}22;color:${sessionColor};border:1px solid ${sessionColor}44`">
                        {{ doneCount(ex) }}/{{ ex.sets.length }}
                    </span>
                    <!-- Bouton historique -->
                    <button @click="openHistory(ex)"
                            style="background:#1a1a1a;border:1px solid #222;color:#888;width:36px;height:36px;border-radius:10px;cursor:pointer;font-size:0.85rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                            title="Voir l'historique">
                        📊
                    </button>
                </div>

                <!-- Coach hint -->
                <div v-if="coachHints?.[ex.exercise_id]"
                     style="margin:0 14px 10px;background:rgba(255,215,0,0.08);border:1px solid rgba(255,215,0,0.2);border-radius:8px;padding:8px 12px;font-size:0.75rem;color:#FFD700;line-height:1.4;">
                    💡 Tu stagnes à {{ coachHints[ex.exercise_id].weight }}kg depuis 3 séances — essaie d'augmenter !
                </div>

                <!-- Alternatives navigation -->
                <div v-if="ex._options.length > 1"
                     style="display:flex;align-items:center;gap:8px;padding:0 14px 10px;">
                    <button @click="prevAlt(ex)"
                            :disabled="ex._optIdx === 0"
                            style="background:#222;border:none;color:#ccc;width:36px;height:36px;border-radius:8px;cursor:pointer;font-size:1.2rem;display:flex;align-items:center;justify-content:center;"
                            :style="ex._optIdx === 0 ? 'opacity:0.2;' : ''">‹</button>
                    <span style="font-size:0.7rem;color:#666;flex:1;text-align:center;">
                        Alt {{ ex._optIdx + 1 }} / {{ ex._options.length }}
                    </span>
                    <button @click="nextAlt(ex)"
                            :disabled="ex._optIdx === ex._options.length - 1"
                            style="background:#222;border:none;color:#ccc;width:36px;height:36px;border-radius:8px;cursor:pointer;font-size:1.2rem;display:flex;align-items:center;justify-content:center;"
                            :style="ex._optIdx === ex._options.length - 1 ? 'opacity:0.2;' : ''">›</button>
                </div>

                <!-- En-tête tableau séries -->
                <div style="display:grid;grid-template-columns:28px 1fr 1fr 52px;gap:6px;padding:0 14px 8px;font-size:0.62rem;text-transform:uppercase;letter-spacing:1px;color:#444;">
                    <span style="text-align:center;">#</span>
                    <span>Poids</span>
                    <span>Reps</span>
                    <span style="text-align:center;">OK</span>
                </div>

                <!-- Séries -->
                <div v-for="s in ex.sets" :key="s.set"
                     style="display:grid;grid-template-columns:28px 1fr 1fr 52px;gap:6px;align-items:center;padding:8px 14px;border-top:1px solid #1a1a1a;transition:background 0.15s;"
                     :style="s.done ? 'background:#00C97A0D;' : ''">

                    <span style="font-size:0.8rem;font-weight:700;text-align:center;"
                          :style="s.done ? 'color:#00C97A' : 'color:#444'">{{ s.set }}</span>

                    <input v-model="s.weight"
                           type="number" min="0" step="0.5" placeholder="kg"
                           style="background:#111;border-radius:8px;padding:10px 8px;color:#F0F0F0;font-size:16px;width:100%;outline:none;text-align:center;"
                           :style="s.done ? 'border:1.5px solid #00C97A44;background:#00C97A0A;' : 'border:1px solid #222;'">

                    <input v-model="s.reps"
                           type="text" placeholder="reps"
                           style="background:#111;border-radius:8px;padding:10px 8px;color:#F0F0F0;font-size:16px;width:100%;outline:none;text-align:center;"
                           :style="s.done ? 'border:1.5px solid #00C97A44;background:#00C97A0A;' : 'border:1px solid #222;'">

                    <button @click="toggleDone(ex, s)"
                            style="width:44px;height:44px;border-radius:10px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;margin:0 auto;transition:all 0.15s;font-size:1.1rem;"
                            :style="s.done ? 'background:#00C97A;color:#000;' : 'background:#1e1e1e;color:#444;border:1.5px solid #2a2a2a;'">
                        ✓
                    </button>
                </div>

                <!-- Tips -->
                <div v-if="ex.position_tip || ex.tip"
                     style="padding:10px 14px 14px;font-size:0.78rem;color:#666;line-height:1.6;border-top:1px solid #1a1a1a;">
                    <div v-if="ex.position_tip">📍 <span style="color:#999;">{{ ex.position_tip }}</span></div>
                    <div v-if="ex.tip" :style="ex.position_tip ? 'margin-top:3px' : ''">💡 <span style="color:#999;">{{ ex.tip }}</span></div>
                </div>
            </div>
        </div>

        <!-- ── Timer de repos ──────────────────────────────── -->
        <transition name="rest-slide">
            <div v-if="restActive"
                 style="position:fixed;bottom:0;left:0;right:0;z-index:21;padding-bottom:calc(140px + env(safe-area-inset-bottom,0px));">
                <div style="margin:0 14px;background:#0D1A12;border:1.5px solid #00C97A44;border-radius:16px;padding:14px 18px;display:flex;align-items:center;gap:14px;backdrop-filter:blur(12px);">

                    <!-- Countdown -->
                    <div style="flex:1;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1.5px;color:#00C97A66;margin-bottom:2px;">Temps de repos</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:3px;color:#00C97A;line-height:1;">
                            {{ restDisplay(restRemaining) }}
                        </div>
                        <!-- Barre de progression -->
                        <div style="height:3px;background:#1a2a1e;border-radius:2px;margin-top:8px;overflow:hidden;">
                            <div style="height:100%;background:#00C97A;border-radius:2px;transition:width 1s linear;"
                                 :style="`width:${Math.round((restRemaining / restDuration) * 100)}%`"></div>
                        </div>
                    </div>

                    <!-- Durée rapide -->
                    <div style="display:flex;flex-direction:column;gap:5px;align-items:flex-end;">
                        <div style="display:flex;gap:5px;">
                            <button v-for="d in REST_OPTIONS" :key="d"
                                    @click="restDuration = d; startRest()"
                                    style="font-size:0.65rem;padding:4px 8px;border-radius:8px;border:1px solid;cursor:pointer;transition:all 0.15s;"
                                    :style="restDuration === d
                                        ? 'background:#00C97A;border-color:#00C97A;color:#000;font-weight:700;'
                                        : 'background:transparent;border-color:#1e3a26;color:#00C97A88;'">
                                {{ d >= 60 ? `${d/60}'` : `${d}"` }}
                            </button>
                        </div>
                        <button @click="dismissRest"
                                style="font-size:0.7rem;color:#555;background:none;border:none;cursor:pointer;text-decoration:underline;padding:2px 0;">
                            Ignorer
                        </button>
                    </div>

                </div>
            </div>
        </transition>

                <!-- ── Barre sticky bas ────────────────────────────── -->
        <div style="position:fixed;bottom:calc(56px + env(safe-area-inset-bottom,0px));left:0;right:0;padding:10px 14px;background:rgba(13,13,13,0.96);border-top:1px solid #1e1e1e;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);display:flex;align-items:center;gap:10px;flex-wrap:wrap;z-index:40;">
            <div style="background:#161616;border:1px solid #2a2a2a;border-radius:10px;padding:8px 12px;display:flex;flex-direction:column;align-items:center;flex-shrink:0;min-width:86px;">
                <span style="font-size:0.5rem;text-transform:uppercase;letter-spacing:1px;color:#777;">Durée</span>
                <span style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:1.5px;color:#F0F0F0;line-height:1;">{{ elapsed }}</span>
            </div>
            <div style="display:flex;gap:8px;flex:1;justify-content:flex-end;align-items:center;flex-wrap:wrap;">
                <button @click="finish" :disabled="form.processing"
                        style="flex:1;background:#00C97A;color:#000;border:none;padding:12px;border-radius:12px;font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:1.8px;cursor:pointer;transition:opacity 0.2s;box-shadow:0 0 16px rgba(0,201,122,0.3);min-width:160px;"
                        :style="form.processing ? 'opacity:0.5;cursor:not-allowed' : ''">
                    TERMINER ✓
                </button>
            </div>
        </div>

        <!-- ── Modal RPE ──────────────────────────────────── -->
        <transition name="fade">
            <div v-if="showRpeModal"
                 style="position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:90;display:flex;align-items:flex-end;justify-content:center;"
                 @click.self="showRpeModal = false">
                <div style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:24px 20px calc(24px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;">
                    <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 20px;"></div>

                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:4px;">
                        Comment était l'effort ?
                    </div>
                    <div style="font-size:0.75rem;color:#888;line-height:1.5;margin-bottom:6px;">
                        <span style="color:#F0F0F0;font-weight:700;">RPE</span> — Rate of Perceived Exertion :
                        c'est une note de <strong style="color:#F0F0F0;">ressenti d'effort</strong> de 1 à 10.
                    </div>
                    <div style="display:flex;gap:6px;margin-bottom:16px;">
                        <div style="flex:1;background:#00C97A18;border:1px solid #00C97A33;border-radius:8px;padding:7px 8px;font-size:0.62rem;color:#00C97A;line-height:1.4;">
                            <strong>1–4</strong><br>Léger, récupération
                        </div>
                        <div style="flex:1;background:#FF950018;border:1px solid #FF950033;border-radius:8px;padding:7px 8px;font-size:0.62rem;color:#FF9500;line-height:1.4;">
                            <strong>5–7</strong><br>Modéré à intense
                        </div>
                        <div style="flex:1;background:#FF444418;border:1px solid #FF444433;border-radius:8px;padding:7px 8px;font-size:0.62rem;color:#FF4444;line-height:1.4;">
                            <strong>8–10</strong><br>Très dur, max
                        </div>
                    </div>

                    <!-- Grille 5×2 -->
                    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:16px;">
                        <button v-for="opt in rpeOptions" :key="opt.value"
                                @click="submitWithRpe(opt.value)"
                                style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:10px 4px;border-radius:12px;border:1.5px solid transparent;cursor:pointer;transition:all 0.15s;"
                                :style="`background:${opt.color}15;border-color:${opt.color}44;`">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;line-height:1;"
                                  :style="`color:${opt.color};`">{{ opt.label }}</span>
                            <span style="font-size:0.5rem;text-transform:uppercase;letter-spacing:0.5px;margin-top:3px;"
                                  :style="`color:${opt.color};opacity:0.7;`">{{ opt.group }}</span>
                        </button>
                    </div>

                    <button @click="submitWithRpe(null)"
                            style="width:100%;padding:12px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#444;font-size:0.8rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                        Passer sans noter
                    </button>
                </div>
            </div>
        </transition>

        <!-- Pop-up confirmation suppression -->
        <transition name="fade">
            <div v-if="deletePrompt"
                 style="position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:80;display:flex;align-items:center;justify-content:center;padding:20px;">
                <div style="background:#111;border:1px solid #2a2a2a;border-radius:16px;padding:18px;max-width:320px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,0.35);">
                    <div style="font-weight:700;font-size:1rem;margin-bottom:6px;">Supprimer la séance ?</div>
                    <p style="font-size:0.85rem;color:#ccc;line-height:1.5;margin-bottom:14px;">
                        Elle sera retirée de tes stats et du score du jour.
                    </p>
                    <div style="display:flex;gap:10px;justify-content:flex-end;">
                        <button @click="cancelDelete"
                                style="background:transparent;border:1px solid #2a2a2a;color:#ccc;padding:9px 12px;border-radius:10px;font-weight:700;cursor:pointer;">
                            Annuler
                        </button>
                        <button @click="confirmDelete"
                                style="background:#3a1313;border:1px solid #5a1b1b;color:#ff7777;padding:9px 12px;border-radius:10px;font-weight:700;cursor:pointer;">
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- ── Overlay historique ──────────────────────────── -->
        <transition name="fade">
            <div v-if="historyPanel.open"
                 style="position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:40;"
                 @click="closeHistory"></div>
        </transition>

        <!-- ── Bottom sheet historique ────────────────────── -->
        <transition name="sheet">
            <div v-if="historyPanel.open"
                 style="position:fixed;bottom:0;left:0;right:0;z-index:50;background:#111;border-radius:24px 24px 0 0;max-height:75vh;display:flex;flex-direction:column;">

                <!-- Handle -->
                <div style="padding:14px 0 6px;display:flex;justify-content:center;flex-shrink:0;">
                    <div style="width:36px;height:4px;background:#2a2a2a;border-radius:2px;"></div>
                </div>

                <!-- Header -->
                <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 20px 14px;border-bottom:1px solid #1a1a1a;flex-shrink:0;">
                    <div>
                        <div style="font-size:0.58rem;text-transform:uppercase;letter-spacing:2px;color:#444;margin-bottom:4px;">Mes performances</div>
                        <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.35rem;letter-spacing:2px;line-height:1.1;">
                            {{ historyPanel.exerciseName }}
                        </h3>
                    </div>
                    <button @click="closeHistory"
                            style="background:#1a1a1a;border:none;color:#777;width:34px;height:34px;border-radius:10px;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">
                        ✕
                    </button>
                </div>

                <!-- Body -->
                <div style="flex:1;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:16px 20px;padding-bottom:calc(16px + env(safe-area-inset-bottom,0px));">

                    <div v-if="historyPanel.loading"
                         style="display:flex;flex-direction:column;align-items:center;gap:10px;padding:36px 0;">
                        <div class="spinner"></div>
                        <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:1px;color:#444;">Chargement…</span>
                    </div>

                    <div v-else-if="historyPanel.data.length === 0"
                         style="text-align:center;padding:36px 0;">
                        <div style="font-size:2.5rem;margin-bottom:10px;">📊</div>
                        <p style="font-size:0.82rem;color:#444;text-transform:uppercase;letter-spacing:1px;">Première fois ici</p>
                        <p style="font-size:0.75rem;color:#333;margin-top:6px;">Termine la séance pour enregistrer tes perfs !</p>
                    </div>

                    <div v-else style="display:flex;flex-direction:column;gap:10px;">

                        <!-- Graphe de progression -->
                        <ProgressChart :data="historyPanel.data" />
                        <div style="border-top:1px solid #1a1a1a;margin:2px 0 4px;"></div>

                        <div v-for="entry in historyPanel.data.filter(e => e.sets?.some(s => s.done))" :key="entry.id"
                             style="background:#161616;border-radius:12px;padding:14px;border:1px solid #1a1a1a;">

                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:10px;">
                                <div style="display:flex;flex-direction:column;gap:4px;">
                                    <span style="font-weight:600;font-size:0.88rem;">{{ formatDate(entry.log?.started_at) }}</span>
                                    <span style="font-size:0.62rem;padding:2px 8px;border-radius:6px;background:#1a1a1a;color:#666;text-transform:uppercase;letter-spacing:1px;">
                                        {{ entry.log?.session?.name ?? '—' }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="entry.sets?.filter(s => s.done).length" style="display:flex;flex-direction:column;gap:6px;">
                                <div v-for="s in entry.sets.filter(s => s.done)" :key="s.set"
                                     style="display:flex;align-items:center;gap:10px;background:#0D0D0D;border-radius:8px;padding:8px 10px;">
                                    <span style="font-size:0.65rem;font-weight:700;color:#00C97A;min-width:16px;">{{ s.set }}</span>
                                    <span style="flex:1;font-size:0.9rem;">
                                        <span v-if="s.weight" style="color:#F0F0F0;font-weight:600;">{{ s.weight }} kg</span>
                                        <span v-else style="color:#3a3a3a;">— kg</span>
                                        <span style="color:#333;margin:0 4px;">×</span>
                                        <span style="color:#F0F0F0;font-weight:600;">{{ s.reps }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </transition>

        <!-- ── Toast nouveau PR ───────────────────────── -->
        <transition name="pr-slide">
            <div v-if="prToast"
                 style="position:fixed;top:64px;left:50%;transform:translateX(-50%);z-index:100;background:#1a1400;border:1.5px solid #FFD700;border-radius:14px;padding:12px 20px;display:flex;align-items:center;gap:10px;white-space:nowrap;box-shadow:0 0 30px rgba(255,215,0,0.3);">
                <span style="font-size:1.4rem;">🏆</span>
                <div>
                    <div style="font-size:0.58rem;text-transform:uppercase;letter-spacing:2px;color:#FFD700;margin-bottom:1px;">Nouveau record !</div>
                    <div style="font-weight:700;font-size:0.9rem;">{{ prToast.weight }} kg — {{ prToast.name }}</div>
                </div>
            </div>
        </transition>

    </AppLayout>
</template>

<style scoped>
@keyframes pulse {
    0%, 100% { opacity:1; transform:scale(1); }
    50%       { opacity:0.5; transform:scale(0.8); }
}
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button { opacity:1; }

.fade-enter-active, .fade-leave-active { transition:opacity 0.22s; }
.fade-enter-from, .fade-leave-to { opacity:0; }

.pr-slide-enter-active { animation: prIn 0.35s cubic-bezier(0.34,1.56,0.64,1); }
.pr-slide-leave-active { animation: prOut 0.3s ease-in forwards; }
@keyframes prIn  { from { opacity:0; transform:translateX(-50%) translateY(-16px) scale(0.9); } to { opacity:1; transform:translateX(-50%) translateY(0) scale(1); } }
@keyframes prOut { from { opacity:1; } to { opacity:0; transform:translateX(-50%) translateY(-8px); } }

.sheet-enter-active, .sheet-leave-active { transition:transform 0.3s cubic-bezier(0.32,0.72,0,1); }
.sheet-enter-from, .sheet-leave-to { transform:translateY(100%); }

.rest-slide-enter-active { animation: restIn 0.3s cubic-bezier(0.34,1.3,0.64,1); }
.rest-slide-leave-active { animation: restOut 0.2s ease-in forwards; }
@keyframes restIn  { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
@keyframes restOut { from { opacity:1; } to { opacity:0; transform:translateY(10px); } }

.spinner {
    width:26px; height:26px;
    border:2.5px solid #1e1e1e;
    border-top-color:#00C97A;
    border-radius:50%;
    animation:spin 0.7s linear infinite;
}
@keyframes spin { to { transform:rotate(360deg); } }
</style>



