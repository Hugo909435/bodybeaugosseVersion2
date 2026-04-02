<script setup>
import { ref, computed } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressChart from '@/Components/ProgressChart.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';

const { openConfirm } = useConfirm();
const { toast } = useToast();

const props = defineProps({
    sessions:    Array,
    weekPlan:    Object,
    user:        Object,
    supplements: Array,
});

// ── Compléments ────────────────────────────────────────────────
const exercisesLink = '/exercises';
const suppOpen = ref(true);
const suppForm = useForm({ name: '' });

function addSupplement() {
    if (!suppForm.name.trim()) return;
    suppForm.post('/supplements', { onSuccess: () => suppForm.reset('name') });
}
function toggleSupplement(s) {
    router.post(`/supplements/${s.id}/toggle`, {}, { preserveScroll: true });
}
function removeSupplement(s) {
    router.delete(`/supplements/${s.id}`, { preserveScroll: true });
}

// ── Date / planning du jour ────────────────────────────────────
const DAYS_SHORT = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
const DAYS_FULL  = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
const MONTHS     = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];

const now        = new Date();
const todayIndex = (now.getDay() + 6) % 7; // 0=Lun…6=Dim
const todayLabel = `${DAYS_FULL[todayIndex]} ${now.getDate()} ${MONTHS[now.getMonth()]}`;

const planState = ref(
    DAYS_SHORT.map((_, i) => ({
        day:        i,
        session_id: props.weekPlan[i]?.session_id ?? null,
    }))
);

const todaySession = computed(() => {
    const sid = planState.value[todayIndex]?.session_id;
    return sid ? (props.sessions.find(s => s.id === sid) ?? null) : null;
});

// ── Onglet programmes : défaut = session du jour, sinon première ──
const todaySessionId = props.weekPlan[todayIndex]?.session_id ?? null;
const activeTab = ref(
    (todaySessionId && props.sessions.find(s => s.id === todaySessionId))
        ? todaySessionId
        : (props.sessions[0]?.id ?? null)
);

const activeSession = computed(() =>
    props.sessions.find(s => s.id === activeTab.value) ?? null
);

// ── Alternatives ──────────────────────────────────────────────
const altIndexes = ref({});
function getAltIndex(seId) { return altIndexes.value[seId] ?? 0; }

function prevAlt(se) {
    const i = getAltIndex(se.id);
    if (i > 0) altIndexes.value[se.id] = i - 1;
}
function nextAlt(se) {
    const total = 1 + (se.alternatives?.length ?? 0);
    const i = getAltIndex(se.id);
    if (i < total - 1) altIndexes.value[se.id] = i + 1;
}
function currentExercise(se) {
    const i = getAltIndex(se.id);
    if (i === 0) return se.exercise;
    const alt = se.alternatives[i - 1];
    return { id: alt.exercise_id ?? alt.id, name: alt.name, muscles: [] };
}

// ── Actions ───────────────────────────────────────────────────
async function deleteSession(id) {
    const ok = await openConfirm(
        'Supprimer la séance',
        'Cette action est irréversible. La séance et tous ses exercices seront supprimés.',
        'Supprimer'
    );
    if (ok) router.delete(`/sessions/${id}`, { onSuccess: () => toast('Séance supprimée') });
}
function startSession(id) {
    router.post('/workout-logs', { session_id: id });
}

// ── Affichage muscles (groupé / détaillé) ─────────────────────
const muscleDisplay = ref('grouped'); // 'grouped' | 'detailed' | 'hidden'

function cycleMuscleDisplay() {
    const cycle = { grouped: 'detailed', detailed: 'hidden', hidden: 'grouped' };
    muscleDisplay.value = cycle[muscleDisplay.value];
}

const MUSCLE_PARENT = {};
for (const [group, subs] of Object.entries({
    'Pectoraux':         ['Pectoraux (chef claviculaire)', 'Pectoraux (chef sternal)', 'Pectoraux (chef costal)'],
    'Épaules':           ['Deltoïde antérieur', 'Deltoïde médian', 'Deltoïde postérieur'],
    'Triceps':           ['Triceps (chef long)', 'Triceps (chef latéral)', 'Triceps (chef médial)'],
    'Biceps':            ['Biceps (chef long)', 'Biceps (chef court)'],
    'Avant-bras':        ['Avant-bras (fléchisseurs)', 'Avant-bras (extenseurs)', 'Brachial'],
    'Grand dorsal':      ['Grand dorsal'],
    'Trapèze':           ['Trapèze (supérieur)', 'Trapèze (moyen)', 'Trapèze (inférieur)'],
    'Rhomboïdes':        ['Rhomboïdes'],
    'Érecteurs spinaux': ['Érecteurs spinaux'],
    'Quadriceps':        ['Quadriceps (droit fémoral)', 'Quadriceps (vaste latéral)', 'Quadriceps (vaste médial)'],
    'Ischio-jambiers':   ['Ischio-jambiers (biceps fémoral)', 'Ischio-jambiers (semi-tendineux)', 'Ischio-jambiers (semi-membraneux)'],
    'Fessiers':          ['Grand fessier', 'Moyen fessier', 'Petit fessier'],
    'Adducteurs':        ['Adducteurs (long)', 'Adducteurs (court)', 'Gracile'],
    'Abducteurs':        ['Abducteurs'],
    'Mollets':           ['Gastrocnémien (chef médial)', 'Gastrocnémien (chef latéral)', 'Soléaire'],
    'Abdominaux':        ['Abdominaux (droit)', 'Obliques (internes)', 'Obliques (externes)', 'Transverse'],
    'Core':              ['Core (stabilisateurs)'],
})) {
    for (const m of subs) MUSCLE_PARENT[m] = group;
}

function displayMuscles(muscles) {
    if (!muscles?.length || muscleDisplay.value === 'hidden') return [];
    if (muscleDisplay.value === 'detailed') return muscles;
    const seen = new Set();
    const result = [];
    for (const m of muscles) {
        const parent = MUSCLE_PARENT[m] ?? m;
        if (!seen.has(parent)) { seen.add(parent); result.push(parent); }
    }
    return result;
}

// ── Historique bottom sheet ───────────────────────────────────
const historyPanel = ref({ open: false, exerciseName: '', data: [], loading: false });

async function openHistory(exercise) {
    if (!exercise?.id) return;
    historyPanel.value = { open: true, exerciseName: exercise.name, data: [], loading: true };
    try {
        const res = await fetch(`/exercises/${exercise.id}/history`);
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

        <!-- ═══════════════════════════════════════════════
             BLOC AUJOURD'HUI
        ════════════════════════════════════════════════ -->
        <section style="margin-bottom:28px;">

            <!-- Date -->
            <p style="font-size:0.72rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:12px;">
                {{ todayLabel }}
            </p>

            <!-- Séance du jour planifiée -->
            <div v-if="todaySession"
                 style="border-radius:20px;padding:22px;position:relative;overflow:hidden;"
                 :style="`background:linear-gradient(135deg, ${todaySession.color}22 0%, ${todaySession.color}0A 100%); border:1px solid ${todaySession.color}33`">

                <!-- Glow décoratif -->
                <div style="position:absolute;top:-30px;right:-30px;width:120px;height:120px;border-radius:50%;opacity:0.12;"
                     :style="`background:${todaySession.color}`"></div>

                <div style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;margin-bottom:6px;"
                     :style="`color:${todaySession.color}`">
                    Séance du jour
                </div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2.4rem;letter-spacing:3px;line-height:1;margin-bottom:4px;">
                    {{ todaySession.name }}
                </div>
                <div style="font-size:0.78rem;color:#888;margin-bottom:18px;">
                    {{ todaySession.session_exercises?.length ?? 0 }} exercices
                </div>
                <button @click="startSession(todaySession.id)"
                        style="width:100%;border:none;padding:15px;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:3px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;"
                        :style="`background:${todaySession.color};color:#000;box-shadow:0 6px 24px ${todaySession.color}55`">
                    DÉMARRER
                </button>
            </div>

            <!-- Repos -->
            <div v-else-if="sessions.length > 0"
                 style="border-radius:20px;padding:22px;background:#161616;border:1px solid #1e1e1e;display:flex;align-items:center;gap:16px;">
                <div style="font-size:2rem;line-height:1;">😴</div>
                <div>
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;color:#888;">Repos aujourd'hui</div>
                    <div style="font-size:0.75rem;color:#444;margin-top:2px;">Configure ton planning ↓</div>
                </div>
            </div>

            <!-- Aucune séance -->
            <div v-else style="text-align:center;padding:40px 16px;">
                <div style="font-size:2.5rem;margin-bottom:12px;">💪</div>
                <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;margin-bottom:6px;">Prêt à commencer ?</p>
                <p style="color:#555;font-size:0.85rem;margin-bottom:20px;">Crée ta première séance.</p>
                <Link href="/sessions/create"
                      style="background:#E8372A;color:#fff;padding:14px 28px;border-radius:14px;text-decoration:none;font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;">
                    CRÉER UNE SÉANCE
                </Link>
            </div>
        </section>

        <!-- ═══════════════════════════════════════════════
             MES PROGRAMMES
        ════════════════════════════════════════════════ -->
        <section v-if="sessions.length > 0">

            <!-- Titre section -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#555;font-weight:600;">
                    Mes programmes
                </span>
                <Link href="/sessions/create"
                      style="font-size:0.7rem;color:#444;text-decoration:none;text-transform:uppercase;letter-spacing:1px;">
                    + Ajouter
                </Link>
            </div>

            <!-- Chips sessions (scroll horizontal) -->
            <div style="overflow-x:auto;-webkit-overflow-scrolling:touch;margin:0 -14px;padding:0 14px 14px;">
                <div style="display:flex;gap:8px;min-width:max-content;">
                    <button v-for="s in sessions" :key="s.id"
                            @click="activeTab = s.id"
                            style="font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1.5px;border-radius:50px;padding:8px 18px;border:2px solid;cursor:pointer;transition:all 0.18s;white-space:nowrap;"
                            :style="activeTab === s.id
                                ? `background:${s.color};border-color:${s.color};color:#fff;`
                                : `background:transparent;border-color:#222;color:#555;`">
                        {{ s.name }}
                    </button>
                </div>
            </div>

            <!-- Détail session active -->
            <Transition name="tab-fade" mode="out-in">
            <div v-if="activeSession" :key="activeTab">

                <!-- Header avec actions -->
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;gap:8px;">
                    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                        <div style="width:8px;height:8px;border-radius:50%;flex-shrink:0;"
                             :style="`background:${activeSession.color}`"></div>
                        <span style="font-weight:600;font-size:0.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ activeSession.name }}</span>
                        <span style="font-size:0.7rem;color:#555;white-space:nowrap;">
                            {{ activeSession.session_exercises?.length ?? 0 }} exos
                        </span>
                    </div>
                    <div style="display:flex;gap:6px;flex-shrink:0;">
                        <!-- Lancer cette séance (si différente du jour) -->
                        <button v-if="activeSession.session_exercises?.length && activeSession.id !== todaySession?.id"
                                @click="startSession(activeSession.id)"
                                style="background:#00C97A18;border:1px solid #00C97A44;color:#00C97A;height:34px;padding:0 12px;border-radius:8px;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:1px;white-space:nowrap;">
                            Lancer
                        </button>
                        <!-- Toggle muscles groupé / détaillé / masqué -->
                        <button @click="cycleMuscleDisplay"
                                style="height:34px;padding:0 10px;border-radius:8px;cursor:pointer;font-size:0.65rem;font-weight:700;letter-spacing:0.5px;border:1px solid;transition:all 0.15s;white-space:nowrap;"
                                :style="muscleDisplay === 'detailed'
                                    ? 'background:#1A6EFF18;border-color:#1A6EFF55;color:#1A6EFF;'
                                    : muscleDisplay === 'hidden'
                                        ? 'background:#1a1a1a;border-color:#1a1a1a;color:#2a2a2a;'
                                        : 'background:#1a1a1a;border-color:#222;color:#444;'">
                            {{ muscleDisplay === 'detailed' ? 'Détaillé' : muscleDisplay === 'hidden' ? 'Masqué' : 'Groupé' }}
                        </button>
                        <Link :href="`/sessions/${activeSession.id}/edit`"
                              style="background:#1a1a1a;border:1px solid #222;color:#666;width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:0.85rem;">
                            ✏️
                        </Link>
                        <button @click="deleteSession(activeSession.id)"
                                style="background:rgba(232,55,42,0.08);border:1px solid rgba(232,55,42,0.15);color:#E8372A;width:34px;height:34px;border-radius:8px;cursor:pointer;font-size:0.85rem;">
                            🗑
                        </button>
                    </div>
                </div>

                <!-- Message si vide -->
                <div v-if="!activeSession.session_exercises?.length"
                     style="background:#0D0D0D;border:1px dashed #222;border-radius:14px;padding:20px;text-align:center;">
                    <p style="color:#444;font-size:0.85rem;margin-bottom:12px;">Aucun exercice dans cette séance</p>
                    <Link :href="`/sessions/${activeSession.id}/edit`"
                          style="color:#1A6EFF;font-size:0.82rem;text-decoration:none;">
                        Ajouter des exercices →
                    </Link>
                </div>

                <!-- Liste des exercices (compact rows dans une card) -->
                <div v-else
                     style="background:#161616;border-radius:16px;overflow:hidden;margin-bottom:16px;border:1px solid #1e1e1e;">

                    <div v-for="(se, idx) in activeSession.session_exercises" :key="se.id">

                        <div style="display:flex;align-items:center;gap:12px;padding:14px;"
                             :style="idx > 0 ? 'border-top:1px solid #1a1a1a' : ''">

                            <!-- Numéro -->
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1rem;width:20px;text-align:center;flex-shrink:0;"
                                  :style="`color:${activeSession.color}88`">
                                {{ idx + 1 }}
                            </span>

                            <!-- Nom + muscles + alts -->
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:600;font-size:0.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ currentExercise(se)?.name }}
                                </div>
                                <div style="display:flex;align-items:center;gap:6px;margin-top:3px;flex-wrap:wrap;">
                                    <span v-for="m in displayMuscles(currentExercise(se)?.muscles)" :key="m"
                                          style="font-size:0.6rem;color:#555;text-transform:uppercase;letter-spacing:0.8px;">
                                        {{ m }}
                                    </span>
                                    <!-- Navigation alternatives inline -->
                                    <div v-if="se.alternatives?.length > 0"
                                         style="display:flex;align-items:center;gap:4px;"
                                         @click.stop>
                                        <button @click="prevAlt(se)" :disabled="getAltIndex(se.id) === 0"
                                                style="background:#222;border:none;color:#888;width:22px;height:22px;border-radius:5px;cursor:pointer;font-size:0.85rem;display:flex;align-items:center;justify-content:center;padding:0;"
                                                :style="getAltIndex(se.id) === 0 ? 'opacity:0.2;' : ''">‹</button>
                                        <span style="font-size:0.6rem;color:#444;white-space:nowrap;">
                                            alt {{ getAltIndex(se.id) + 1 }}/{{ 1 + se.alternatives.length }}
                                        </span>
                                        <button @click="nextAlt(se)" :disabled="getAltIndex(se.id) === se.alternatives.length"
                                                style="background:#222;border:none;color:#888;width:22px;height:22px;border-radius:5px;cursor:pointer;font-size:0.85rem;display:flex;align-items:center;justify-content:center;padding:0;"
                                                :style="getAltIndex(se.id) === se.alternatives.length ? 'opacity:0.2;' : ''">›</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Sets×Reps + bouton historique -->
                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                                <span style="font-family:'Bebas Neue',sans-serif;font-size:0.95rem;letter-spacing:1px;"
                                      :style="`color:${activeSession.color}`">
                                    {{ se.sets }}×{{ se.reps }}
                                </span>
                                <button @click="openHistory(currentExercise(se))"
                                        style="background:#1a1a1a;border:1px solid #222;color:#555;width:32px;height:32px;border-radius:8px;cursor:pointer;font-size:0.8rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                                        title="Voir l'historique">
                                    📊
                                </button>
                            </div>
                        </div>

                        <!-- Tips (compacts, uniquement si présents) -->
                        <div v-if="se.position_tip || se.tip"
                             style="padding:0 14px 10px 46px;font-size:0.72rem;color:#555;line-height:1.5;"
                             :style="idx > 0 ? '' : ''">
                            <span v-if="se.position_tip">📍 {{ se.position_tip }}</span>
                            <span v-if="se.position_tip && se.tip"> · </span>
                            <span v-if="se.tip">💡 {{ se.tip }}</span>
                        </div>
                    </div>
                </div>

            </div>
            </Transition>
        </section>

        <!-- Lien vers la page planning -->
        <div v-if="sessions.length > 0" style="margin-top:20px;">
            <a href="/planning"
               style="display:flex;align-items:center;justify-content:space-between;background:#161616;border:1px solid #1a1a1a;border-radius:14px;padding:14px 16px;text-decoration:none;color:#F0F0F0;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="display:flex;gap:3px;">
                        <div v-for="(slot, i) in planState" :key="i"
                             style="width:6px;height:24px;border-radius:3px;"
                             :style="`background:${slot.session_id ? (sessions.find(s=>s.id===slot.session_id)?.color ?? '#2a2a2a') : '#222'}`">
                        </div>
                    </div>
                    <div>
                        <div style="font-size:0.88rem;font-weight:600;">Planning de la semaine</div>
                        <div style="font-size:0.7rem;color:#555;margin-top:2px;">
                            {{ planState.filter(s => s.session_id).length }} séances configurées
                        </div>
                    </div>
                </div>
                <span style="color:#444;font-size:1.1rem;">›</span>
            </a>
        </div>

        <!-- ═══════════════════════════════════════════════
             COMPLÉMENTS
        ════════════════════════════════════════════════ -->
        <section v-if="user.supplements_enabled" style="margin-top:28px;">

            <!-- En-tête cliquable -->
            <button @click="suppOpen = !suppOpen"
                    style="width:100%;display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;background:none;border:none;cursor:pointer;padding:0;">
                <span style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#555;font-weight:600;">
                    Compléments du jour
                </span>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span v-if="supplements.length > 0" style="font-size:0.7rem;color:#555;">
                        {{ supplements.filter(s => s.taken_today).length }}/{{ supplements.length }}
                    </span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                         style="transition:transform 0.25s;"
                         :style="suppOpen ? 'transform:rotate(0deg)' : 'transform:rotate(-90deg)'">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>
            </button>

            <!-- Contenu pliable -->
            <div v-show="suppOpen" style="overflow:hidden;">

            <!-- Liste -->
            <div style="background:#161616;border-radius:16px;overflow:hidden;border:1px solid #1e1e1e;margin-bottom:10px;">

                <!-- Vide -->
                <div v-if="supplements.length === 0"
                     style="padding:20px 18px;display:flex;align-items:center;gap:12px;">
                    <span style="font-size:1.4rem;">💊</span>
                    <span style="font-size:0.8rem;color:#444;">Aucun complément — ajoute-en ci-dessous</span>
                </div>

                <!-- Lignes -->
                <div v-for="(s, idx) in supplements" :key="s.id"
                     style="display:flex;align-items:center;gap:12px;padding:14px 16px;transition:background 0.15s;"
                     :style="[idx > 0 ? 'border-top:1px solid #1a1a1a;' : '', s.taken_today ? 'background:#00C97A06;' : '']">

                    <!-- Checkbox -->
                    <button @click="toggleSupplement(s)"
                            style="width:26px;height:26px;border-radius:7px;border:none;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all 0.15s;"
                            :style="s.taken_today ? 'background:#00C97A;' : 'background:#1e1e1e;border:2px solid #2a2a2a;'">
                        <svg v-if="s.taken_today" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </button>

                    <!-- Nom -->
                    <span style="flex:1;font-size:0.92rem;font-weight:600;transition:color 0.15s;"
                          :style="s.taken_today ? 'color:#F0F0F0;' : 'color:#666;'">
                        {{ s.name }}
                    </span>

                    <!-- Supprimer -->
                    <button @click="removeSupplement(s)"
                            style="background:none;border:none;color:#2a2a2a;cursor:pointer;padding:4px;display:flex;align-items:center;border-radius:6px;transition:color 0.15s;"
                            @mouseenter="$event.currentTarget.style.color='#ff4444'"
                            @mouseleave="$event.currentTarget.style.color='#2a2a2a'">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Ajout rapide -->
            <form @submit.prevent="addSupplement" style="display:flex;gap:8px;">
                <input v-model="suppForm.name"
                       type="text"
                       placeholder="Ajouter un complément…"
                       style="flex:1;background:#161616;border:1px solid #222;border-radius:12px;padding:12px 14px;color:#F0F0F0;font-size:0.9rem;outline:none;"
                       @focus="$event.target.style.borderColor='#00C97A44'"
                       @blur="$event.target.style.borderColor='#222'">
                <button type="submit"
                        :disabled="suppForm.processing || !suppForm.name.trim()"
                        style="background:#00C97A;color:#000;border:none;border-radius:12px;padding:12px 16px;font-weight:700;font-size:0.9rem;cursor:pointer;white-space:nowrap;transition:opacity 0.15s;"
                        :style="(!suppForm.name.trim() || suppForm.processing) ? 'opacity:0.35;cursor:not-allowed;' : ''">
                    +
                </button>
            </form>

            </div><!-- fin contenu pliable -->
        </section>

        <!-- ═══════════════════════════════════════════════
             OVERLAY + BOTTOM SHEET HISTORIQUE
        ════════════════════════════════════════════════ -->
        <transition name="fade">
            <div v-if="historyPanel.open"
                 style="position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:40;"
                 @click="closeHistory"></div>
        </transition>

        <transition name="sheet">
            <div v-if="historyPanel.open"
                 style="position:fixed;bottom:0;left:0;right:0;z-index:50;background:#111;border-radius:24px 24px 0 0;max-height:78vh;display:flex;flex-direction:column;padding-bottom:env(safe-area-inset-bottom,0px);">

                <!-- Handle -->
                <div style="padding:14px 0 6px;display:flex;justify-content:center;flex-shrink:0;">
                    <div style="width:36px;height:4px;background:#2a2a2a;border-radius:2px;"></div>
                </div>

                <!-- Header -->
                <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 20px 14px;border-bottom:1px solid #1a1a1a;flex-shrink:0;">
                    <div>
                        <div style="font-size:0.58rem;text-transform:uppercase;letter-spacing:2px;color:#444;margin-bottom:4px;">Historique</div>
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
                <div style="flex:1;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:16px 20px;">

                    <div v-if="historyPanel.loading"
                         style="display:flex;flex-direction:column;align-items:center;gap:10px;padding:36px 0;">
                        <div class="spinner"></div>
                        <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:1px;color:#444;">Chargement…</span>
                    </div>

                    <div v-else-if="historyPanel.data.length === 0"
                         style="text-align:center;padding:36px 0;">
                        <div style="font-size:2rem;margin-bottom:10px;">📊</div>
                        <p style="font-size:0.8rem;color:#444;text-transform:uppercase;letter-spacing:1px;">Pas encore de données</p>
                        <p style="font-size:0.72rem;color:#333;margin-top:6px;">Effectue une séance pour voir l'historique ici.</p>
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

                            <div v-if="entry.sets?.filter(s => s.done).length" style="display:flex;flex-direction:column;gap:4px;">
                                <div v-for="s in entry.sets.filter(s => s.done)" :key="s.set"
                                     style="display:flex;align-items:center;gap:10px;">
                                    <span style="font-size:0.65rem;font-weight:700;color:#00C97A;min-width:16px;text-align:right;">{{ s.set }}</span>
                                    <div style="flex:1;display:flex;align-items:center;gap:4px;font-size:0.85rem;">
                                        <span v-if="s.weight" style="color:#F0F0F0;font-weight:600;">{{ s.weight }} kg</span>
                                        <span v-else style="color:#3a3a3a;">— kg</span>
                                        <span style="color:#333;">×</span>
                                        <span style="color:#F0F0F0;font-weight:600;">{{ s.reps }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Bouton exercices -->
        <div style="padding:14px 0;margin-top:12px;">
            <Link :href="exercisesLink"
                  style="width:100%;display:block;text-align:center;padding:12px;border-radius:12px;background:#111;border:1px solid #2a2a2a;color:#F0F0F0;font-weight:700;text-decoration:none;letter-spacing:0.5px;">
                Aller aux exercices
            </Link>
        </div>

    </AppLayout>
</template>

<style>
select option { background:#161616; }

.plan-select {
    width:100%;
    background:#0D0D0D;
    border:1.5px solid #222;
    border-radius:10px;
    padding:10px 12px;
    font-size:15px;
    cursor:pointer;
    outline:none;
    font-family:'DM Sans',sans-serif;
    transition: border-color 0.2s;
}

.fade-enter-active, .fade-leave-active { transition:opacity 0.22s; }
.fade-enter-from, .fade-leave-to { opacity:0; }

.tab-fade-enter-active { transition: opacity 0.18s ease, transform 0.18s ease; }
.tab-fade-leave-active { transition: opacity 0.12s ease, transform 0.12s ease; }
.tab-fade-enter-from { opacity: 0; transform: translateY(6px); }
.tab-fade-leave-to { opacity: 0; transform: translateY(-4px); }

.sheet-enter-active, .sheet-leave-active { transition:transform 0.3s cubic-bezier(0.32,0.72,0,1); }
.sheet-enter-from, .sheet-leave-to { transform:translateY(100%); }

.spinner {
    width:26px; height:26px;
    border:2.5px solid #1e1e1e;
    border-top-color:#00C97A;
    border-radius:50%;
    animation:spin 0.7s linear infinite;
}
@keyframes spin { to { transform:rotate(360deg); } }
</style>
