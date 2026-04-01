<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    date:  String,
    log:   Object,
    meals: Array,
    user:  Object,
});

const { toast } = useToast();
const { openConfirm } = useConfirm();

// ── Date navigation ───────────────────────────────────────────────────────────

const today = new Date().toISOString().slice(0, 10);

const prevDate = computed(() => {
    const d = new Date(props.date + 'T00:00:00');
    d.setDate(d.getDate() - 1);
    return d.toISOString().slice(0, 10);
});

const nextDate = computed(() => {
    const d = new Date(props.date + 'T00:00:00');
    d.setDate(d.getDate() + 1);
    return d.toISOString().slice(0, 10);
});

const isToday    = computed(() => props.date === today);
const isFuture   = computed(() => props.date > today);

const displayDate = computed(() => {
    if (isToday.value) return "Aujourd'hui";
    const d = new Date(props.date + 'T00:00:00');
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
});

// ── Macro helpers ─────────────────────────────────────────────────────────────

const hasTargets = computed(() =>
    props.log.calories_target !== null ||
    props.log.protein_target  !== null ||
    props.log.carbs_target    !== null ||
    props.log.fat_target      !== null
);

function pct(actual, target) {
    if (!target || target === 0) return 0;
    return Math.min(100, Math.round((actual ?? 0) / target * 100));
}

function remaining(actual, target) {
    if (target === null) return null;
    return (target ?? 0) - (actual ?? 0);
}

const calPct  = computed(() => pct(props.log.actual_calories, props.log.calories_target));
const protPct = computed(() => pct(props.log.actual_protein,  props.log.protein_target));
const carbPct = computed(() => pct(props.log.actual_carbs,    props.log.carbs_target));
const fatPct  = computed(() => pct(props.log.actual_fat,      props.log.fat_target));

const calRemaining  = computed(() => remaining(props.log.actual_calories, props.log.calories_target));
const protRemaining = computed(() => remaining(props.log.actual_protein,  props.log.protein_target));
const carbRemaining = computed(() => remaining(props.log.actual_carbs,    props.log.carbs_target));
const fatRemaining  = computed(() => remaining(props.log.actual_fat,      props.log.fat_target));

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
    name:           '',
    eaten_at:       '',
    total_calories: '',
    total_protein:  '',
    total_carbs:    '',
    total_fat:      '',
    notes:          '',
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
    mealForm.name           = meal.name;
    mealForm.eaten_at       = meal.eaten_at ?? '';
    mealForm.total_calories = meal.total_calories !== 0 ? meal.total_calories : '';
    mealForm.total_protein  = meal.total_protein  !== 0 ? meal.total_protein  : '';
    mealForm.total_carbs    = meal.total_carbs    !== 0 ? meal.total_carbs    : '';
    mealForm.total_fat      = meal.total_fat      !== 0 ? meal.total_fat      : '';
    mealForm.notes          = meal.notes ?? '';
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
                closeMealSheet();
            },
        });
    } else {
        mealForm.post('/meals', {
            preserveScroll: true,
            onSuccess: () => {
                toast('Repas ajouté');
                closeMealSheet();
            },
        });
    }
}

async function deleteMeal(meal) {
    const ok = await openConfirm(
        'Supprimer ce repas',
        `"${meal.name}" sera supprimé et les totaux du jour recalculés.`,
        'Supprimer'
    );
    if (!ok) return;

    router.delete(`/meals/${meal.id}`, {
        preserveScroll: true,
        onSuccess: () => toast('Repas supprimé', 'error'),
    });
}

function duplicateMeal(meal) {
    router.post(`/meals/${meal.id}/duplicate`, {}, {
        preserveScroll: true,
        onSuccess: () => toast('Repas dupliqué'),
    });
}

// ── Targets form ──────────────────────────────────────────────────────────────

const showTargetsSheet = ref(false);

const targetsForm = useForm({
    calories_target: props.log.calories_target ?? '',
    protein_target:  props.log.protein_target  ?? '',
    carbs_target:    props.log.carbs_target    ?? '',
    fat_target:      props.log.fat_target      ?? '',
});

function openTargets() {
    targetsForm.calories_target = props.log.calories_target ?? '';
    targetsForm.protein_target  = props.log.protein_target  ?? '';
    targetsForm.carbs_target    = props.log.carbs_target    ?? '';
    targetsForm.fat_target      = props.log.fat_target      ?? '';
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
                    {{ fmt(log.actual_calories) }}
                </span>
                <span v-if="log.calories_target" style="font-size:0.82rem;color:#555;">
                    / {{ fmt(log.calories_target) }} kcal
                </span>
                <span v-else style="font-size:0.82rem;color:#555;">kcal</span>
            </div>

            <!-- Progress bar -->
            <div v-if="log.calories_target" style="background:#2a2a2a;border-radius:99px;height:6px;overflow:hidden;margin-bottom:8px;">
                <div :style="`height:100%;border-radius:99px;width:${calPct}%;background:${barColor(calPct)};transition:width 0.4s ease;`"></div>
            </div>

            <div v-if="log.calories_target" style="display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:0.72rem;color:#555;">{{ calPct }}% de l'objectif</span>
                <span :style="`font-size:0.72rem;${calRemaining < 0 ? 'color:#FF4444;' : 'color:#555;'}`">
                    {{ calRemaining >= 0 ? `${fmt(calRemaining)} restants` : `${fmt(Math.abs(calRemaining))} de plus` }}
                </span>
            </div>
            <div v-else style="font-size:0.72rem;color:#555;">
                Pas d'objectif — <button @click="openTargets" style="background:none;border:none;color:#00C97A;cursor:pointer;font-size:0.72rem;font-family:'DM Sans',sans-serif;padding:0;">définir</button>
            </div>
        </div>

        <!-- ── Macros row ──────────────────────────────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:16px;">

            <!-- Protéines -->
            <div style="background:#1E1E1E;border-radius:14px;padding:12px;border:1px solid #2a2a2a;">
                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#888;margin-bottom:6px;">Protéines</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                    {{ fmt(log.actual_protein, 1) }}<span style="font-size:0.7rem;color:#555;font-family:'DM Sans',sans-serif;"> g</span>
                </div>
                <div v-if="log.protein_target" style="background:#2a2a2a;border-radius:99px;height:3px;overflow:hidden;margin-top:6px;">
                    <div :style="`height:100%;border-radius:99px;width:${protPct}%;background:${barColor(protPct)};`"></div>
                </div>
                <div v-if="log.protein_target" style="font-size:0.6rem;color:#555;margin-top:4px;">/ {{ fmt(log.protein_target, 1) }} g</div>
            </div>

            <!-- Glucides -->
            <div style="background:#1E1E1E;border-radius:14px;padding:12px;border:1px solid #2a2a2a;">
                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#888;margin-bottom:6px;">Glucides</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                    {{ fmt(log.actual_carbs, 1) }}<span style="font-size:0.7rem;color:#555;font-family:'DM Sans',sans-serif;"> g</span>
                </div>
                <div v-if="log.carbs_target" style="background:#2a2a2a;border-radius:99px;height:3px;overflow:hidden;margin-top:6px;">
                    <div :style="`height:100%;border-radius:99px;width:${carbPct}%;background:${barColor(carbPct)};`"></div>
                </div>
                <div v-if="log.carbs_target" style="font-size:0.6rem;color:#555;margin-top:4px;">/ {{ fmt(log.carbs_target, 1) }} g</div>
            </div>

            <!-- Lipides -->
            <div style="background:#1E1E1E;border-radius:14px;padding:12px;border:1px solid #2a2a2a;">
                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#888;margin-bottom:6px;">Lipides</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                    {{ fmt(log.actual_fat, 1) }}<span style="font-size:0.7rem;color:#555;font-family:'DM Sans',sans-serif;"> g</span>
                </div>
                <div v-if="log.fat_target" style="background:#2a2a2a;border-radius:99px;height:3px;overflow:hidden;margin-top:6px;">
                    <div :style="`height:100%;border-radius:99px;width:${fatPct}%;background:${barColor(fatPct)};`"></div>
                </div>
                <div v-if="log.fat_target" style="font-size:0.6rem;color:#555;margin-top:4px;">/ {{ fmt(log.fat_target, 1) }} g</div>
            </div>

        </div>

        <!-- ── Résumé restant (si objectifs définis) ───────────── -->
        <div v-if="hasTargets" style="background:#0A1A0E;border:1px solid #00C97A22;border-radius:14px;padding:12px 14px;margin-bottom:16px;">
            <div style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1.5px;color:#00C97A;margin-bottom:8px;">Restant aujourd'hui</div>
            <div style="display:flex;gap:16px;flex-wrap:wrap;">
                <span v-if="calRemaining !== null" :style="`font-size:0.78rem;${calRemaining < 0 ? 'color:#FF4444;' : 'color:#888;'}`">
                    <span style="color:#F0F0F0;font-weight:600;">{{ calRemaining >= 0 ? fmt(calRemaining) : '+' + fmt(Math.abs(calRemaining)) }}</span> kcal
                </span>
                <span v-if="protRemaining !== null" :style="`font-size:0.78rem;${protRemaining < 0 ? 'color:#FF4444;' : 'color:#888;'}`">
                    P: <span style="color:#F0F0F0;font-weight:600;">{{ protRemaining >= 0 ? fmt(protRemaining, 1) : '+' + fmt(Math.abs(protRemaining), 1) }}</span> g
                </span>
                <span v-if="carbRemaining !== null" :style="`font-size:0.78rem;${carbRemaining < 0 ? 'color:#FF4444;' : 'color:#888;'}`">
                    G: <span style="color:#F0F0F0;font-weight:600;">{{ carbRemaining >= 0 ? fmt(carbRemaining, 1) : '+' + fmt(Math.abs(carbRemaining), 1) }}</span> g
                </span>
                <span v-if="fatRemaining !== null" :style="`font-size:0.78rem;${fatRemaining < 0 ? 'color:#FF4444;' : 'color:#888;'}`">
                    L: <span style="color:#F0F0F0;font-weight:600;">{{ fatRemaining >= 0 ? fmt(fatRemaining, 1) : '+' + fmt(Math.abs(fatRemaining), 1) }}</span> g
                </span>
            </div>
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
            <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:8px;">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:600;font-size:0.9rem;color:#F0F0F0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ meal.name }}
                    </div>
                    <div v-if="meal.eaten_at" style="font-size:0.7rem;color:#555;margin-top:1px;">{{ meal.eaten_at }}</div>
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

            <!-- Macros -->
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1px;color:#F0F0F0;">
                    {{ fmt(meal.total_calories) }} kcal
                </span>
                <span style="width:1px;height:12px;background:#2a2a2a;"></span>
                <span style="font-size:0.72rem;color:#888;">P: <span style="color:#aaa;">{{ fmt(meal.total_protein, 1) }}g</span></span>
                <span style="font-size:0.72rem;color:#888;">G: <span style="color:#aaa;">{{ fmt(meal.total_carbs, 1) }}g</span></span>
                <span style="font-size:0.72rem;color:#888;">L: <span style="color:#aaa;">{{ fmt(meal.total_fat, 1) }}g</span></span>
            </div>

            <div v-if="meal.notes" style="font-size:0.72rem;color:#555;margin-top:6px;font-style:italic;">{{ meal.notes }}</div>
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

                            <!-- Nom + heure sur la même ligne -->
                            <div style="display:flex;gap:8px;margin-bottom:10px;">
                                <div style="flex:1;">
                                    <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Nom *</label>
                                    <input v-model="mealForm.name"
                                           type="text"
                                           placeholder="ex: Déjeuner"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"
                                           @keydown.enter.prevent="$event.target.blur()"/>
                                    <div v-if="mealForm.errors.name" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ mealForm.errors.name }}</div>
                                </div>
                                <div style="width:80px;">
                                    <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Heure</label>
                                    <input v-model="mealForm.eaten_at"
                                           type="time"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.85rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                            </div>

                            <!-- Calories seules, grande -->
                            <div style="margin-bottom:10px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Calories (kcal)</label>
                                <input v-model="mealForm.total_calories"
                                       type="number"
                                       inputmode="numeric"
                                       placeholder="ex: 650"
                                       min="0" max="9999"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <!-- Macros en 3 colonnes -->
                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:10px;">
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Prot. (g)</label>
                                    <input v-model="mealForm.total_protein"
                                           type="number"
                                           inputmode="decimal"
                                           placeholder="0"
                                           min="0" max="999" step="0.1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Gluc. (g)</label>
                                    <input v-model="mealForm.total_carbs"
                                           type="number"
                                           inputmode="decimal"
                                           placeholder="0"
                                           min="0" max="999" step="0.1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Lip. (g)</label>
                                    <input v-model="mealForm.total_fat"
                                           type="number"
                                           inputmode="decimal"
                                           placeholder="0"
                                           min="0" max="999" step="0.1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div style="margin-bottom:18px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Notes (optionnel)</label>
                                <textarea v-model="mealForm.notes"
                                          rows="2"
                                          placeholder="Composition, lieu, ressenti..."
                                          style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 12px;color:#F0F0F0;font-size:0.85rem;font-family:'DM Sans',sans-serif;outline:none;resize:none;"></textarea>
                            </div>

                            <!-- Actions -->
                            <div style="display:flex;gap:10px;">
                                <button @click="closeMealSheet"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitMeal"
                                        :disabled="mealForm.processing || !mealForm.name"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#00C97A;color:#000;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="(mealForm.processing || !mealForm.name) ? 'opacity:0.4;cursor:not-allowed;' : ''">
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

                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:18px;">
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Prot. (g)</label>
                                    <input v-model="targetsForm.protein_target"
                                           type="number" inputmode="decimal"
                                           placeholder="160" min="0" max="999" step="1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Gluc. (g)</label>
                                    <input v-model="targetsForm.carbs_target"
                                           type="number" inputmode="decimal"
                                           placeholder="250" min="0" max="999" step="1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Lip. (g)</label>
                                    <input v-model="targetsForm.fat_target"
                                           type="number" inputmode="decimal"
                                           placeholder="70" min="0" max="999" step="1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:10px 8px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                </div>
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
