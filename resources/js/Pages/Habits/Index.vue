<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    date:   String,
    habits: Array,  // toutes les habitudes (actives + inactives)
    logs:   Array,  // IDs des habitudes cochées pour la date
    user:   Object,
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

const isToday  = computed(() => props.date === today);
const isFuture = computed(() => props.date > today);

const displayDate = computed(() => {
    if (isToday.value) return "Aujourd'hui";
    const d = new Date(props.date + 'T00:00:00');
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
});

// ── Données calculées ─────────────────────────────────────────────────────────

const loggedIds = computed(() => new Set(props.logs));

const activeHabits = computed(() => props.habits.filter(h => h.is_active));
const inactiveHabits = computed(() => props.habits.filter(h => !h.is_active));

function isLogged(habitId) {
    return loggedIds.value.has(habitId);
}

// Groupement par catégorie pour l'affichage journalier
const habitsByCategory = computed(() => {
    const groups = {};
    for (const h of activeHabits.value) {
        const cat = h.category ?? 'Général';
        if (!groups[cat]) groups[cat] = [];
        groups[cat].push(h);
    }
    return groups;
});

const hasCategories = computed(() =>
    activeHabits.value.some(h => h.category)
);

// Calculs du score (réutilisables dans DailyScore)
const pointsEarned = computed(() =>
    activeHabits.value
        .filter(h => loggedIds.value.has(h.id))
        .reduce((sum, h) => sum + h.points_value, 0)
);

const pointsPossible = computed(() =>
    activeHabits.value.reduce((sum, h) => sum + h.points_value, 0)
);

const completionPct = computed(() =>
    pointsPossible.value > 0
        ? Math.round(pointsEarned.value / pointsPossible.value * 100)
        : 0
);

const allChecked = computed(() =>
    activeHabits.value.length > 0 &&
    activeHabits.value.every(h => loggedIds.value.has(h.id))
);

// ── Toggle log d'une habitude ─────────────────────────────────────────────────

function toggleHabit(habit) {
    router.post(`/habits/${habit.id}/log`, { date: props.date }, { preserveScroll: true });
}

function checkAll() {
    router.post('/habits/log/check-all', { date: props.date }, { preserveScroll: true });
}

function uncheckAll() {
    router.post('/habits/log/uncheck-all', { date: props.date }, { preserveScroll: true });
}

// ── Toggle is_active ──────────────────────────────────────────────────────────

function toggleActive(habit) {
    router.post(`/habits/${habit.id}/active`, {}, {
        preserveScroll: true,
        onSuccess: () => toast(habit.is_active ? 'Habitude mise en pause' : 'Habitude réactivée', 'info'),
    });
}

// ── Suppression d'une habitude ────────────────────────────────────────────────

async function deleteHabit(habit) {
    const ok = await openConfirm(
        'Supprimer cette habitude',
        `"${habit.name}" et tout son historique seront supprimés définitivement.`,
        'Supprimer'
    );
    if (!ok) return;

    router.delete(`/habits/${habit.id}`, {
        preserveScroll: true,
        onSuccess: () => toast('Habitude supprimée', 'error'),
    });
}

// ── Formulaire ajouter / modifier ────────────────────────────────────────────

const showHabitSheet = ref(false);
const editingHabit   = ref(null);

const habitForm = useForm({
    name:         '',
    category:     '',
    points_value: 1,
});

function openAddHabit() {
    editingHabit.value = null;
    habitForm.reset();
    habitForm.points_value = 1;
    showHabitSheet.value = true;
}

function openEditHabit(habit) {
    editingHabit.value = habit;
    habitForm.name         = habit.name;
    habitForm.category     = habit.category ?? '';
    habitForm.points_value = habit.points_value;
    habitForm.clearErrors();
    showHabitSheet.value = true;
}

function submitHabit() {
    if (editingHabit.value) {
        habitForm.put(`/habits/${editingHabit.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast('Habitude modifiée');
                closeHabitSheet();
            },
        });
    } else {
        habitForm.post('/habits', {
            preserveScroll: true,
            onSuccess: () => {
                toast('Habitude créée');
                closeHabitSheet();
            },
        });
    }
}

function closeHabitSheet() {
    showHabitSheet.value = false;
    editingHabit.value   = null;
    habitForm.reset();
    habitForm.clearErrors();
}

// Points presets pour saisie rapide
const POINT_OPTIONS = [1, 2, 3, 5, 10];
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Date navigation ─────────────────────────────────── -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <Link :href="`/habits/${prevDate}`"
                  style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;color:#888;text-decoration:none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            </Link>

            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;color:#F0F0F0;text-transform:capitalize;">
                    {{ displayDate }}
                </div>
                <Link v-if="!isToday" href="/habits"
                      style="font-size:0.68rem;color:#00C97A;text-decoration:none;">
                    Aujourd'hui →
                </Link>
            </div>

            <Link :href="isFuture ? '#' : `/habits/${nextDate}`"
                  :style="`display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;text-decoration:none;${isFuture ? 'color:#333;pointer-events:none;' : 'color:#888;'}`">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
            </Link>
        </div>

        <!-- ══ BLOC A — Checklist du jour ════════════════════════ -->

        <!-- Score card -->
        <div style="background:#1E1E1E;border-radius:16px;padding:16px;margin-bottom:12px;border:1px solid #2a2a2a;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">SCORE DU JOUR</span>
                <span style="font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1px;"
                      :style="completionPct >= 80 ? 'color:#00C97A;' : completionPct >= 50 ? 'color:#FFD700;' : 'color:#888;'">
                    {{ completionPct }}%
                </span>
            </div>

            <div style="display:flex;align-items:baseline;gap:6px;margin-bottom:10px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:2.4rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                    {{ pointsEarned }}
                </span>
                <span style="font-size:0.85rem;color:#555;">/ {{ pointsPossible }} pts</span>
            </div>

            <div style="background:#2a2a2a;border-radius:99px;height:6px;overflow:hidden;margin-bottom:12px;">
                <div :style="`height:100%;border-radius:99px;width:${completionPct}%;transition:width 0.4s ease;${completionPct >= 80 ? 'background:#00C97A;' : completionPct >= 50 ? 'background:#FFD700;' : 'background:#444;'}`"></div>
            </div>

            <!-- Boutons tout cocher / tout décocher -->
            <div v-if="activeHabits.length > 0" style="display:flex;gap:8px;">
                <button @click="checkAll"
                        :disabled="allChecked"
                        style="flex:1;padding:8px;border-radius:10px;border:1px solid #2a2a2a;background:transparent;font-size:0.75rem;font-family:'DM Sans',sans-serif;cursor:pointer;"
                        :style="allChecked ? 'color:#444;cursor:not-allowed;' : 'color:#00C97A;'">
                    ✓ Tout cocher
                </button>
                <button @click="uncheckAll"
                        :disabled="logs.length === 0"
                        style="flex:1;padding:8px;border-radius:10px;border:1px solid #2a2a2a;background:transparent;font-size:0.75rem;font-family:'DM Sans',sans-serif;cursor:pointer;"
                        :style="logs.length === 0 ? 'color:#444;cursor:not-allowed;' : 'color:#888;'">
                    ✕ Tout décocher
                </button>
            </div>
        </div>

        <!-- Liste des habitudes actives -->
        <div v-if="activeHabits.length === 0"
             style="background:#1E1E1E;border-radius:14px;padding:28px 16px;text-align:center;border:1px dashed #2a2a2a;margin-bottom:16px;">
            <div style="font-size:1.5rem;margin-bottom:8px;">✓</div>
            <div style="font-size:0.82rem;color:#555;margin-bottom:12px;">Aucune habitude active</div>
            <button @click="openAddHabit"
                    style="background:transparent;border:1px solid #2a2a2a;color:#888;padding:8px 16px;border-radius:10px;cursor:pointer;font-size:0.78rem;font-family:'DM Sans',sans-serif;">
                + Créer ma première habitude
            </button>
        </div>

        <!-- Habitudes groupées par catégorie (si catégories définies) -->
        <template v-else>
            <template v-if="hasCategories">
                <div v-for="(group, cat) in habitsByCategory" :key="cat" style="margin-bottom:4px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;padding:8px 2px 6px;">
                        {{ cat }}
                    </div>
                    <div v-for="habit in group" :key="habit.id"
                         style="margin-bottom:4px;">
                        <button @click="toggleHabit(habit)"
                                :style="`
                                    width:100%;display:flex;align-items:center;gap:14px;
                                    padding:14px;border-radius:14px;border:1px solid;
                                    cursor:pointer;text-align:left;font-family:'DM Sans',sans-serif;
                                    transition:background 0.15s;
                                    ${isLogged(habit.id)
                                        ? 'background:#0A2A1A;border-color:#00C97A33;'
                                        : 'background:#1E1E1E;border-color:#2a2a2a;'}
                                `">
                            <!-- Checkbox visuelle -->
                            <div :style="`
                                width:26px;height:26px;border-radius:8px;flex-shrink:0;
                                display:flex;align-items:center;justify-content:center;
                                transition:all 0.15s;
                                ${isLogged(habit.id)
                                    ? 'background:#00C97A;border:2px solid #00C97A;'
                                    : 'background:transparent;border:2px solid #2a2a2a;'}
                            `">
                                <svg v-if="isLogged(habit.id)"
                                     width="14" height="14" viewBox="0 0 24 24"
                                     fill="none" stroke="#000" stroke-width="3"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </div>
                            <!-- Nom + points -->
                            <span style="flex:1;min-width:0;">
                                <span :style="`font-size:0.9rem;font-weight:500;${isLogged(habit.id) ? 'color:#00C97A;' : 'color:#F0F0F0;'}`">
                                    {{ habit.name }}
                                </span>
                            </span>
                            <span :style="`font-family:'Bebas Neue',sans-serif;font-size:0.9rem;letter-spacing:1px;flex-shrink:0;${isLogged(habit.id) ? 'color:#00C97A;' : 'color:#555;'}`">
                                {{ habit.points_value }}pt{{ habit.points_value > 1 ? 's' : '' }}
                            </span>
                        </button>
                    </div>
                </div>
            </template>

            <!-- Sans catégories : liste flat -->
            <template v-else>
                <div v-for="habit in activeHabits" :key="habit.id" style="margin-bottom:4px;">
                    <button @click="toggleHabit(habit)"
                            :style="`
                                width:100%;display:flex;align-items:center;gap:14px;
                                padding:14px;border-radius:14px;border:1px solid;
                                cursor:pointer;text-align:left;font-family:'DM Sans',sans-serif;
                                transition:background 0.15s;
                                ${isLogged(habit.id)
                                    ? 'background:#0A2A1A;border-color:#00C97A33;'
                                    : 'background:#1E1E1E;border-color:#2a2a2a;'}
                            `">
                        <div :style="`
                            width:26px;height:26px;border-radius:8px;flex-shrink:0;
                            display:flex;align-items:center;justify-content:center;
                            ${isLogged(habit.id)
                                ? 'background:#00C97A;border:2px solid #00C97A;'
                                : 'background:transparent;border:2px solid #2a2a2a;'}
                        `">
                            <svg v-if="isLogged(habit.id)"
                                 width="14" height="14" viewBox="0 0 24 24"
                                 fill="none" stroke="#000" stroke-width="3"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </div>
                        <span style="flex:1;">
                            <span :style="`font-size:0.9rem;font-weight:500;${isLogged(habit.id) ? 'color:#00C97A;' : 'color:#F0F0F0;'}`">
                                {{ habit.name }}
                            </span>
                        </span>
                        <span :style="`font-family:'Bebas Neue',sans-serif;font-size:0.9rem;letter-spacing:1px;flex-shrink:0;${isLogged(habit.id) ? 'color:#00C97A;' : 'color:#555;'}`">
                            {{ habit.points_value }}pt{{ habit.points_value > 1 ? 's' : '' }}
                        </span>
                    </button>
                </div>
            </template>
        </template>

        <!-- ══ BLOC B — Gestion des habitudes ════════════════════ -->
        <div style="margin-top:24px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;">
            <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">
                MES HABITUDES
                <span v-if="habits.length" style="color:#555;font-size:0.75rem;"> ({{ habits.length }})</span>
            </span>
            <button @click="openAddHabit"
                    style="display:flex;align-items:center;gap:5px;background:#00C97A;color:#000;border:none;padding:7px 13px;border-radius:10px;cursor:pointer;font-size:0.78rem;font-weight:700;font-family:'DM Sans',sans-serif;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Ajouter
            </button>
        </div>

        <!-- Actives -->
        <div v-if="activeHabits.length > 0" style="margin-bottom:4px;">
            <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#00C97A;padding:4px 2px 8px;">
                Actives ({{ activeHabits.length }})
            </div>
            <div v-for="habit in activeHabits" :key="habit.id"
                 style="background:#1E1E1E;border-radius:12px;padding:12px 14px;margin-bottom:6px;border:1px solid #2a2a2a;display:flex;align-items:center;gap:10px;">
                <div style="flex:1;min-width:0;">
                    <div style="font-size:0.88rem;font-weight:500;color:#F0F0F0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ habit.name }}
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
                        <span v-if="habit.category"
                              style="font-size:0.6rem;text-transform:uppercase;letter-spacing:0.8px;color:#555;background:#2a2a2a;padding:2px 6px;border-radius:4px;">
                            {{ habit.category }}
                        </span>
                        <span style="font-size:0.7rem;color:#555;">{{ habit.points_value }}pt{{ habit.points_value > 1 ? 's' : '' }}</span>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">
                    <button @click="openEditHabit(habit)" title="Modifier"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#888;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button @click="toggleActive(habit)" title="Mettre en pause"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#555;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Inactives -->
        <div v-if="inactiveHabits.length > 0">
            <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;padding:12px 2px 8px;">
                En pause ({{ inactiveHabits.length }})
            </div>
            <div v-for="habit in inactiveHabits" :key="habit.id"
                 style="background:#161616;border-radius:12px;padding:12px 14px;margin-bottom:6px;border:1px solid #222;display:flex;align-items:center;gap:10px;opacity:0.7;">
                <div style="flex:1;min-width:0;">
                    <div style="font-size:0.85rem;color:#555;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        {{ habit.name }}
                    </div>
                    <span style="font-size:0.7rem;color:#444;">{{ habit.points_value }}pt{{ habit.points_value > 1 ? 's' : '' }}</span>
                </div>
                <div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">
                    <button @click="toggleActive(habit)" title="Réactiver"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#00C97A;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    </button>
                    <button @click="deleteHabit(habit)" title="Supprimer"
                            style="display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#FF4444;cursor:pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ── Navigation croisée (même journée) ──────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;margin-bottom:4px;">
            <Link :href="`/nutrition/${date}`"
                  style="display:flex;align-items:center;justify-content:center;gap:6px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:10px;text-decoration:none;color:#555;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M5 8h11v9a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4V8z"/><line x1="10" y1="3" x2="10" y2="8"/><line x1="14" y1="3" x2="14" y2="8"/>
                </svg>
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:0.8px;font-weight:600;">Nutrition</span>
            </Link>
            <Link :href="`/body/${date}`"
                  style="display:flex;align-items:center;justify-content:center;gap:6px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:10px;text-decoration:none;color:#555;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="5" r="2"/><path d="M12 7v6"/><path d="M9 22l3-7 3 7"/><path d="M9 13H7l-2 3"/><path d="M15 13h2l2 3"/>
                </svg>
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:0.8px;font-weight:600;">Corps & Sommeil</span>
            </Link>
        </div>

        <!-- ── Bottom sheet — Ajouter / Modifier habitude ─────── -->
        <Teleport to="body">
            <Transition name="bbg-fade">
                <div v-if="showHabitSheet"
                     style="position:fixed;inset:0;z-index:9990;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);"
                     @click.self="closeHabitSheet">
                    <Transition name="bbg-slide-up">
                        <div v-if="showHabitSheet"
                             style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:20px 20px calc(20px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;">

                            <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 18px;"></div>

                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:16px;">
                                {{ editingHabit ? 'Modifier l\'habitude' : 'Nouvelle habitude' }}
                            </div>

                            <!-- Nom -->
                            <div style="margin-bottom:10px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Nom *</label>
                                <input v-model="habitForm.name"
                                       type="text"
                                       placeholder="ex: Se peser le matin"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:11px 12px;color:#F0F0F0;font-size:0.9rem;font-family:'DM Sans',sans-serif;outline:none;"
                                       @keydown.enter.prevent />
                                <div v-if="habitForm.errors.name" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ habitForm.errors.name }}</div>
                            </div>

                            <!-- Catégorie -->
                            <div style="margin-bottom:14px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Catégorie (optionnel)</label>
                                <input v-model="habitForm.category"
                                       type="text"
                                       placeholder="ex: nutrition, santé, sport..."
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:11px 12px;color:#F0F0F0;font-size:0.85rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                            </div>

                            <!-- Points -->
                            <div style="margin-bottom:20px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:8px;">
                                    Points — actuellement : <span style="color:#F0F0F0;font-weight:600;">{{ habitForm.points_value }}</span>
                                </label>
                                <!-- Sélection rapide -->
                                <div style="display:flex;gap:6px;">
                                    <button v-for="pt in POINT_OPTIONS" :key="pt"
                                            type="button"
                                            @click="habitForm.points_value = pt"
                                            :style="`
                                                flex:1;padding:10px 0;border-radius:10px;border:1px solid;cursor:pointer;
                                                font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1px;
                                                transition:all 0.15s;
                                                ${habitForm.points_value === pt
                                                    ? 'background:#00C97A;border-color:#00C97A;color:#000;'
                                                    : 'background:transparent;border-color:#2a2a2a;color:#888;'}
                                            `">
                                        {{ pt }}
                                    </button>
                                </div>
                                <div v-if="habitForm.errors.points_value" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ habitForm.errors.points_value }}</div>
                            </div>

                            <div style="display:flex;gap:10px;">
                                <button @click="closeHabitSheet"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitHabit"
                                        :disabled="habitForm.processing || !habitForm.name.trim()"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#00C97A;color:#000;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="(habitForm.processing || !habitForm.name.trim()) ? 'opacity:0.4;cursor:not-allowed;' : ''">
                                    {{ habitForm.processing ? '...' : (editingHabit ? 'Enregistrer' : 'Créer') }}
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
