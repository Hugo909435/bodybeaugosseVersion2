<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    date:             String,
    log:              Object,
    meals:            Array,
    user:             Object,
    week_cheat_count: Number,
});

const { toast } = useToast();
const { openConfirm } = useConfirm();

// ── Date navigation ───────────────────────────────────────────────────────────

function localDateString(d) {
    const y  = d.getFullYear();
    const m  = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${dd}`;
}

const now   = new Date();
const today = localDateString(now);

const prevDate = computed(() => {
    const [y, m, d] = props.date.split('-').map(Number);
    return localDateString(new Date(y, m - 1, d - 1));
});

const nextDate = computed(() => {
    const [y, m, d] = props.date.split('-').map(Number);
    return localDateString(new Date(y, m - 1, d + 1));
});

const isToday    = computed(() => props.date === today);
const isFuture   = computed(() => props.date > today);

const displayDate = computed(() => {
    if (isToday.value) return "Aujourd'hui";
    const [y, m, d] = props.date.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
});

// ── Macro helpers ─────────────────────────────────────────────────────────────

const hasTargets = computed(() =>
    props.log.calories_target !== null ||
    props.log.protein_target  !== null ||
    props.log.water_target_ml !== null
);

function pct(actual, target) {
    if (!target || target === 0) return 0;
    return Math.min(100, Math.round((actual ?? 0) / target * 100));
}

function remaining(actual, target) {
    if (target === null) return null;
    return (target ?? 0) - (actual ?? 0);
}

const calPct  = computed(() => props.log.cheat_meal ? 100 : pct(props.log.actual_calories, props.log.calories_target));
const protPct = computed(() => props.log.cheat_meal ? 100 : pct(props.log.actual_protein,  props.log.protein_target));

const calRemaining  = computed(() => props.log.cheat_meal ? 0 : remaining(props.log.actual_calories, props.log.calories_target));
const protRemaining = computed(() => props.log.cheat_meal ? 0 : remaining(props.log.actual_protein,  props.log.protein_target));


// Couleurs fixes par macro
const CAL_COLOR  = '#FF9500';   // orange  — Calories
const PROT_COLOR = '#A78BFA';   // violet  — Protéines
const EAU_COLOR  = '#38BDF8';   // bleu    — Eau

function overflowColor(color) {
    return '#FF4444';
}

function barColor(pct) {
    if (pct > 110) return '#FF4444';
    if (pct >= 90) return '#00C97A';
    if (pct >= 70) return '#FFD700';
    return '#FF9500';
}

function fmt(n, decimals = 0) {
    if (n === null || n === undefined) return '—';
    return decimals > 0 ? Number(n).toFixed(decimals) : Math.round(n);
}

// ── Meal form (add + edit) ────────────────────────────────────────────────────

const showMealSheet  = ref(false);
const editingMeal    = ref(null);
const mealFormLoading = ref(false);

const mealForm = useForm({
    date:           props.date,
    total_calories: '',
    total_protein:  '',
});

function openAddMeal() {
    editingMeal.value = null;
    mealForm.reset();
    mealForm.date = props.date;
    showMealSheet.value = true;
}

function openEditMeal(meal) {
    editingMeal.value = meal;
    mealForm.date           = props.date;
    mealForm.total_calories = meal.total_calories !== 0 ? meal.total_calories : '';
    mealForm.total_protein  = meal.total_protein  !== 0 ? meal.total_protein  : '';
    showMealSheet.value = true;
}

function closeMealSheet() {
    showMealSheet.value = false;
    editingMeal.value   = null;
    mealForm.reset();
    mealForm.clearErrors();
}

function submitMeal() {
    if (editingMeal.value) {
        mealForm.put(`/meals/${editingMeal.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast('Repas modifié');
                router.reload({ only: ['log', 'meals', 'week_cheat_count'] });
                closeMealSheet();
            },
        });
    } else {
        mealForm.post('/meals', {
            preserveScroll: true,
            onSuccess: () => {
                toast('Repas ajouté');
                router.reload({ only: ['log', 'meals', 'week_cheat_count'] });
                closeMealSheet();
            },
        });
    }
}

async function deleteMeal(meal) {
    const ok = await openConfirm(
        'Supprimer ce repas',
        `Ce repas sera supprimé et les totaux du jour recalculés.`,
        'Supprimer'
    );
    if (!ok) return;

    router.delete(`/meals/${meal.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toast('Repas supprimé', 'error');
            router.reload({ only: ['log', 'meals', 'week_cheat_count'] });
        },
    });
}

function duplicateMeal(meal) {
    router.post(`/meals/${meal.id}/duplicate`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            toast('Repas dupliqué');
            router.reload({ only: ['log', 'meals', 'week_cheat_count'] });
        },
    });
}

// ── Cheat meal ────────────────────────────────────────────────────────────────

const cheatForm = useForm({});

function toggleCheatMeal() {
    cheatForm.post(`/nutrition/${props.date}/cheat-meal`, {
        preserveScroll: true,
        onSuccess: () => {
            toast(props.log.cheat_meal ? 'Repas plaisir retiré' : 'Repas plaisir activé');
            closeMealSheet();
        },
    });
}

const cheatWeekLabel = computed(() => {
    const count = props.week_cheat_count ?? 0;
    if (count === 0) return 'offert cette semaine';
    if (count === 1) return '2e = -50pts';
    return `${count + 1}e = -90pts`;
});

// ── Water form ───────────────────────────────────────────────────────────────

const waterForm = useForm({ actual_water_ml: '' });

function addWater(ml) {
    waterForm.actual_water_ml = (props.log.actual_water_ml ?? 0) + ml;
    waterForm.post(`/nutrition/${props.date}/water`, { preserveScroll: true });
}

function setWater(ml) {
    waterForm.actual_water_ml = ml;
    waterForm.post(`/nutrition/${props.date}/water`, { preserveScroll: true });
}

// ── Targets form ──────────────────────────────────────────────────────────────

const showTargetsSheet = ref(false);

const targetsForm = useForm({
    calories_target: props.log.calories_target ?? '',
    protein_target:  props.log.protein_target  ?? '',
    water_target_ml: props.log.water_target_ml ?? '',
});

function openTargets() {
    targetsForm.calories_target = props.log.calories_target ?? '';
    targetsForm.protein_target  = props.log.protein_target  ?? '';
    targetsForm.water_target_ml = props.log.water_target_ml ?? '';
    showTargetsSheet.value = true;
}

function submitTargets() {
    targetsForm.post(`/nutrition/${props.date}/targets`, {
        preserveScroll: true,
        onSuccess: () => {
            toast('Objectifs mis à jour');
            showTargetsSheet.value = false;
        },
    });
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Date navigation ─────────────────────────────────── -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <Link :href="`/nutrition/${prevDate}`"
                  style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;color:#888;text-decoration:none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            </Link>

            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;color:#F0F0F0;text-transform:capitalize;">
                    {{ displayDate }}
                </div>
                <Link v-if="!isToday"
                      href="/nutrition"
                      style="font-size:0.68rem;color:#00C97A;text-decoration:none;letter-spacing:0.5px;">
                    Aujourd'hui →
                </Link>
            </div>

            <Link :href="isFuture ? '#' : `/nutrition/${nextDate}`"
                  :style="`display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;text-decoration:none;${isFuture ? 'color:#333;pointer-events:none;' : 'color:#888;'}`">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
            </Link>
        </div>

        <!-- ── Calories card ───────────────────────────────────── -->
        <div style="background:#1E1E1E;border-radius:16px;padding:16px;margin-bottom:12px;border:1px solid #2a2a2a;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">CALORIES</span>
                <button @click="openTargets"
                        style="background:transparent;border:1px solid #2a2a2a;color:#888;padding:4px 10px;border-radius:8px;cursor:pointer;font-size:0.68rem;font-family:'DM Sans',sans-serif;letter-spacing:0.5px;">
                    ⚙ Objectifs
                </button>
            </div>

            <div style="display:flex;align-items:baseline;gap:6px;margin-bottom:10px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:2.4rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                    {{ log.cheat_meal && log.calories_target ? fmt(log.calories_target) : fmt(log.actual_calories) }}
                </span>
                <span v-if="log.calories_target" style="font-size:0.82rem;color:#555;">
                    / {{ fmt(log.calories_target) }} kcal
                </span>
                <span v-else style="font-size:0.82rem;color:#555;">kcal</span>
            </div>

            <!-- Progress bar -->
            <div v-if="log.calories_target" style="background:#2a2a2a;border-radius:99px;height:6px;overflow:hidden;margin-bottom:8px;">
                <div :style="`height:100%;border-radius:99px;width:${calPct}%;background:${calRemaining < 0 ? '#FF4444' : CAL_COLOR};transition:width 0.4s ease;`"></div>
            </div>

            <div v-if="log.calories_target" style="display:flex;justify-content:space-between;align-items:center;">
                <span :style="`font-size:0.72rem;color:${CAL_COLOR};`">{{ calPct }}% de l'objectif</span>
                <span :style="`font-size:0.72rem;${calRemaining < 0 ? 'color:#FF4444;' : 'color:#555;'}`">
                    {{ calRemaining >= 0 ? `${fmt(calRemaining)} restants` : `${fmt(Math.abs(calRemaining))} de plus` }}
                </span>
            </div>
            <div v-else style="font-size:0.72rem;color:#555;">
                Pas d'objectif — <button @click="openTargets" style="background:none;border:none;color:#00C97A;cursor:pointer;font-size:0.72rem;font-family:'DM Sans',sans-serif;padding:0;">définir</button>
            </div>
        </div>

        <!-- ── Macros row ──────────────────────────────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;">

            <!-- Protéines -->
            <div style="background:#1E1E1E;border-radius:14px;padding:12px;border:1px solid #2a2a2a;">
                <div :style="`font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:${PROT_COLOR};margin-bottom:6px;`">Protéines</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                    {{ log.cheat_meal && log.protein_target ? fmt(log.protein_target, 1) : fmt(log.actual_protein, 1) }}<span style="font-size:0.7rem;color:#555;font-family:'DM Sans',sans-serif;"> g</span>
                </div>
                <div v-if="log.protein_target" style="background:#2a2a2a;border-radius:99px;height:3px;overflow:hidden;margin-top:6px;">
                    <div :style="`height:100%;border-radius:99px;width:${protPct}%;background:${PROT_COLOR};`"></div>
                </div>
                <div v-if="log.protein_target" :style="`font-size:0.6rem;color:${PROT_COLOR};margin-top:4px;opacity:0.6;`">/ {{ fmt(log.protein_target, 1) }} g</div>
            </div>

            <!-- Eau -->
            <div style="background:#1E1E1E;border-radius:14px;padding:12px;border:1px solid #2a2a2a;">
                <div :style="`font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:${EAU_COLOR};margin-bottom:6px;`">Eau</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                    {{ fmt(log.actual_water_ml) }}<span style="font-size:0.7rem;color:#555;font-family:'DM Sans',sans-serif;"> ml</span>
                </div>
                <div v-if="log.water_target_ml" style="background:#2a2a2a;border-radius:99px;height:3px;overflow:hidden;margin-top:6px;">
                    <div :style="`height:100%;border-radius:99px;width:${pct(log.actual_water_ml, log.water_target_ml)}%;background:${EAU_COLOR};`"></div>
                </div>
                <div v-if="log.water_target_ml" :style="`font-size:0.6rem;color:${EAU_COLOR};margin-top:4px;opacity:0.6;`">/ {{ fmt(log.water_target_ml) }} ml</div>
                <!-- Boutons rapides -->
                <div style="display:flex;gap:4px;margin-top:8px;">
                    <button @click="addWater(250)" :disabled="waterForm.processing"
                            :style="`flex:1;padding:5px 0;border-radius:8px;border:1px solid #2a2a2a;background:#161616;color:${EAU_COLOR};font-size:0.65rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;`">
                        +250
                    </button>
                    <button @click="addWater(500)" :disabled="waterForm.processing"
                            :style="`flex:1;padding:5px 0;border-radius:8px;border:1px solid #2a2a2a;background:#161616;color:${EAU_COLOR};font-size:0.65rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;`">
                        +500
                    </button>
                    <button v-if="log.actual_water_ml > 0" @click="setWater(0)" :disabled="waterForm.processing"
                            style="padding:5px 8px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#444;font-size:0.65rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                        ✕
                    </button>
                </div>
            </div>

        </div>

        <!-- ── Anneaux restant ─────────────────────────────────── -->
        <div v-if="hasTargets" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;">

            <!-- Calories -->
            <div v-if="calRemaining !== null"
                 style="background:#1E1E1E;border:1px solid #2a2a2a;border-radius:16px;padding:16px 12px;text-align:center;">
                <div :style="`font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:${CAL_COLOR};margin-bottom:10px;`">Calories</div>
                <div style="position:relative;width:88px;height:88px;margin:0 auto 10px;">
                    <svg width="88" height="88" viewBox="0 0 88 88" style="transform:rotate(-90deg);">
                        <circle cx="44" cy="44" r="36" fill="none" stroke="#2a2a2a" stroke-width="6"/>
                        <circle cx="44" cy="44" r="36" fill="none"
                                :stroke="calRemaining < 0 ? '#FF4444' : CAL_COLOR"
                                stroke-width="6"
                                stroke-linecap="round"
                                :stroke-dasharray="226"
                                :stroke-dashoffset="226 * (1 - Math.min(calPct, 100) / 100)"
                                style="transition:stroke-dashoffset 0.5s ease;"/>
                    </svg>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;">
                        <span :style="`font-family:'Bebas Neue',sans-serif;font-size:${calRemaining < 0 ? '0.95rem' : '1.2rem'};letter-spacing:1px;line-height:1;color:${calRemaining < 0 ? '#FF4444' : '#F0F0F0'};`">
                            {{ calRemaining >= 0 ? fmt(calRemaining) : '+' + fmt(Math.abs(calRemaining)) }}
                        </span>
                        <span style="font-size:0.52rem;color:#555;text-transform:uppercase;letter-spacing:0.5px;">kcal</span>
                    </div>
                </div>
                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#555;">
                    {{ calRemaining >= 0 ? 'Restantes' : 'Surplus' }}
                </div>
            </div>

            <!-- Protéines -->
            <div v-if="protRemaining !== null"
                 style="background:#1E1E1E;border:1px solid #2a2a2a;border-radius:16px;padding:16px 12px;text-align:center;">
                <div :style="`font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:${PROT_COLOR};margin-bottom:10px;`">Protéines</div>
                <div style="position:relative;width:88px;height:88px;margin:0 auto 10px;">
                    <svg width="88" height="88" viewBox="0 0 88 88" style="transform:rotate(-90deg);">
                        <circle cx="44" cy="44" r="36" fill="none" stroke="#2a2a2a" stroke-width="6"/>
                        <circle cx="44" cy="44" r="36" fill="none"
                                :stroke="protRemaining < 0 ? '#FF4444' : PROT_COLOR"
                                stroke-width="6"
                                stroke-linecap="round"
                                :stroke-dasharray="226"
                                :stroke-dashoffset="226 * (1 - Math.min(protPct, 100) / 100)"
                                style="transition:stroke-dashoffset 0.5s ease;"/>
                    </svg>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;">
                        <span :style="`font-family:'Bebas Neue',sans-serif;font-size:${protRemaining < 0 ? '0.95rem' : '1.2rem'};letter-spacing:1px;line-height:1;color:${protRemaining < 0 ? '#FF4444' : '#F0F0F0'};`">
                            {{ protRemaining >= 0 ? fmt(protRemaining, 1) : '+' + fmt(Math.abs(protRemaining), 1) }}
                        </span>
                        <span style="font-size:0.52rem;color:#555;text-transform:uppercase;letter-spacing:0.5px;">grammes</span>
                    </div>
                </div>
                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#555;">
                    {{ protRemaining >= 0 ? 'Restantes' : 'Surplus' }}
                </div>
            </div>

        </div>

        <!-- ── Repas plaisir badge ────────────────────────────── -->
        <div v-if="log.cheat_meal" style="display:flex;align-items:center;gap:12px;background:#1a1000;border:1px solid #FFD70044;border-radius:12px;padding:10px 14px;margin-bottom:12px;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span style="font-size:1rem;">🍕</span>
                <span style="font-size:0.8rem;color:#FFD700;font-weight:600;">Repas plaisir actif ce jour</span>
            </div>
            <button @click="toggleCheatMeal"
                    :disabled="cheatForm.processing"
                    style="padding:8px 12px;border-radius:10px;border:1px solid #FFD70066;background:transparent;color:#FFD700;cursor:pointer;font-size:0.78rem;font-weight:700;">
                Retirer
            </button>
        </div>

        <!-- ── Liste des repas ─────────────────────────────────── -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
            <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">
                REPAS DU JOUR
                <span v-if="meals.length" style="color:#555;font-size:0.75rem;"> ({{ meals.length }})</span>
            </span>
            <button @click="openAddMeal"
                    style="display:flex;align-items:center;gap:5px;background:#00C97A;color:#000;border:none;padding:7px 13px;border-radius:10px;cursor:pointer;font-size:0.78rem;font-weight:700;font-family:'DM Sans',sans-serif;letter-spacing:0.3px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Repas
            </button>
        </div>

        <!-- Empty state -->
        <div v-if="meals.length === 0"
             style="background:#1E1E1E;border-radius:14px;padding:32px 16px;text-align:center;border:1px dashed #2a2a2a;margin-bottom:12px;">
            <div style="font-size:1.5rem;margin-bottom:8px;">🍽</div>
            <div style="font-size:0.85rem;color:#555;margin-bottom:12px;">Aucun repas enregistré</div>
            <button @click="openAddMeal"
                    style="background:transparent;border:1px solid #2a2a2a;color:#888;padding:8px 16px;border-radius:10px;cursor:pointer;font-size:0.78rem;font-family:'DM Sans',sans-serif;">
                + Ajouter le premier repas
            </button>
        </div>

        <!-- Meal cards -->
        <div v-for="meal in meals" :key="meal.id"
             style="background:#1E1E1E;border-radius:14px;padding:14px;margin-bottom:8px;border:1px solid #2a2a2a;">

            <!-- Header -->
            <div style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex:1;min-width:0;">
                    <span style="font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1px;color:#F0F0F0;">
                        {{ fmt(meal.total_calories) }} kcal
                    </span>
                    <span style="width:1px;height:12px;background:#2a2a2a;"></span>
                    <span style="font-size:0.72rem;color:#888;">P: <span style="color:#aaa;">{{ fmt(meal.total_protein, 1) }}g</span></span>
                </div>
                <div style="display:flex;align-items:center;gap:4px;margin-left:8px;flex-shrink:0;">
                    <button @click="duplicateMeal(meal)" title="Dupliquer"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#555;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                        </svg>
                    </button>
                    <button @click="openEditMeal(meal)" title="Modifier"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#888;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button @click="deleteMeal(meal)" title="Supprimer"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#FF4444;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                        </svg>
                    </button>
                </div>
            </div>

        </div>

        <!-- ── Navigation croisée (même journée) ──────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;margin-bottom:4px;">
            <Link :href="`/body/${date}`"
                  style="display:flex;align-items:center;justify-content:center;gap:6px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:10px;text-decoration:none;color:#555;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="5" r="2"/><path d="M12 7v6"/><path d="M9 22l3-7 3 7"/><path d="M9 13H7l-2 3"/><path d="M15 13h2l2 3"/>
                </svg>
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:0.8px;font-weight:600;">Corps & Sommeil</span>
            </Link>
            <Link :href="`/habits/${date}`"
                  style="display:flex;align-items:center;justify-content:center;gap:6px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:10px;text-decoration:none;color:#555;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:0.8px;font-weight:600;">Habitudes</span>
            </Link>
        </div>

        <!-- ── Bottom sheet — Ajouter / Modifier repas ─────────── -->
        <Teleport to="body">
            <Transition name="bbg-fade">
                <div v-if="showMealSheet"
                     style="position:fixed;inset:0;z-index:9990;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);"
                     @click.self="closeMealSheet">
                    <Transition name="bbg-slide-up">
                        <div v-if="showMealSheet"
                             style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:20px 20px calc(20px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;max-height:92vh;overflow-y:auto;">

                            <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 18px;"></div>

                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:16px;">
                                {{ editingMeal ? 'Modifier le repas' : 'Nouveau repas' }}
                            </div>

                            <!-- Repas Plaisir (ajout seulement) -->
                            <div v-if="!editingMeal" style="margin-bottom:16px;">
                                    <button @click="toggleCheatMeal"
                                            :disabled="cheatForm.processing"
                                            style="width:100%;padding:13px 16px;border-radius:12px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;font-family:'DM Sans',sans-serif;font-size:0.88rem;font-weight:700;transition:all 0.2s;"
                                            :style="log.cheat_meal
                                            ? 'background:#1a1000;border:1px solid #FFD70066;color:#FFD700;'
                                            : 'background:#1a1000;border:1px solid #FFD70044;color:#FFD700;'">
                                    <span>{{ log.cheat_meal ? '❌ Retirer le repas plaisir' : '🍕 Repas Plaisir' }}</span>
                                    <span style="font-size:0.68rem;color:#997700;">{{ log.cheat_meal ? 'Actif' : cheatWeekLabel }}</span>
                                </button>
                                <div style="display:flex;align-items:center;gap:8px;margin:12px 0;">
                                    <div style="flex:1;height:1px;background:#2a2a2a;"></div>
                                    <span style="font-size:0.65rem;color:#444;text-transform:uppercase;letter-spacing:1px;">ou</span>
                                    <div style="flex:1;height:1px;background:#2a2a2a;"></div>
                                </div>
                            </div>

                            <!-- Calories -->
                            <div style="margin-bottom:10px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Calories (kcal)</label>
                                <input v-model="mealForm.total_calories"
                                       type="number"
                                       inputmode="numeric"
                                       placeholder="ex: 650"
                                       min="0" max="9999"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <!-- Protéines -->
                            <div style="margin-bottom:18px;">
                                <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Protéines (g)</label>
                                <input v-model="mealForm.total_protein"
                                       type="number"
                                       inputmode="decimal"
                                       placeholder="0"
                                       min="0" max="999" step="0.1"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <!-- Actions -->
                            <div style="display:flex;gap:10px;">
                                <button @click="closeMealSheet"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitMeal"
                                        :disabled="mealForm.processing"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#00C97A;color:#000;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="mealForm.processing ? 'opacity:0.4;cursor:not-allowed;' : ''">
                                    {{ mealForm.processing ? '...' : (editingMeal ? 'Enregistrer' : 'Ajouter') }}
                                </button>
                            </div>

                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>

        <!-- ── Bottom sheet — Objectifs ───────────────────────── -->
        <Teleport to="body">
            <Transition name="bbg-fade">
                <div v-if="showTargetsSheet"
                     style="position:fixed;inset:0;z-index:9990;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);"
                     @click.self="showTargetsSheet = false">
                    <Transition name="bbg-slide-up">
                        <div v-if="showTargetsSheet"
                             style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:20px 20px calc(20px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;">

                            <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 18px;"></div>

                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:4px;">Objectifs du jour</div>
                            <div style="font-size:0.75rem;color:#555;margin-bottom:16px;">Définis pour le {{ date }}</div>

                            <div style="margin-bottom:10px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Calories (kcal)</label>
                                <input v-model="targetsForm.calories_target"
                                       type="number"
                                       inputmode="numeric"
                                       placeholder="ex: 2200"
                                       min="0" max="9999"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <div style="margin-bottom:18px;">
                                <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Protéines (g)</label>
                                <input v-model="targetsForm.protein_target"
                                       type="number" inputmode="decimal"
                                       placeholder="160" min="0" max="999" step="1"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <div style="margin-bottom:18px;">
                                <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Eau (ml)</label>
                                <input v-model="targetsForm.water_target_ml"
                                       type="number" inputmode="numeric"
                                       placeholder="ex: 2500" min="0" max="9999" step="50"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <div style="display:flex;gap:10px;">
                                <button @click="showTargetsSheet = false"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitTargets"
                                        :disabled="targetsForm.processing"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#00C97A;color:#000;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="targetsForm.processing ? 'opacity:0.4;' : ''">
                                    {{ targetsForm.processing ? '...' : 'Enregistrer' }}
                                </button>
                            </div>

                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>

    </AppLayout>
</template>

<style scoped>
.bbg-fade-enter-active, .bbg-fade-leave-active { transition: opacity 0.2s ease; }
.bbg-fade-enter-from,  .bbg-fade-leave-to      { opacity: 0; }

.bbg-slide-up-enter-active { transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1); }
.bbg-slide-up-leave-active { transition: transform 0.2s ease; }
.bbg-slide-up-enter-from,
.bbg-slide-up-leave-to     { transform: translateY(100%); }
</style>
