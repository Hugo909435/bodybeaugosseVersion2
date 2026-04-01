<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:      Object,
    today:     String,
    score:     Object,   // { global, type, summary, nutrition, recovery, habit, training, activity, yesterday, avg7, avg30 }
    nutrition: Object,   // nullable
    activity:  Object,   // nullable
    sleep:     Object,   // { sleep_minutes, sleep_target }
    body:      Object,   // nullable
    habits:    Object,   // { total, done, points_earned, points_possible }
    workout:   Object,   // { today, last, week_count }
    weakness:  Object,   // nullable { key, label, score, message, href }
    trends:    Object,   // { scores[], weights[], sleep[] }
});

// ─── Helpers ──────────────────────────────────────────────────────────────────

const fmt = (n, decimals = 0) => (n === null || n === undefined) ? '—' : Number(n).toFixed(decimals);

const fmtSleep = (minutes) => {
    if (!minutes && minutes !== 0) return '—';
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return m > 0 ? `${h}h${String(m).padStart(2, '0')}` : `${h}h`;
};

const fmtSteps = (n) => {
    if (n === null || n === undefined) return '—';
    return Number(n).toLocaleString('fr-FR');
};

const pct = (actual, target) => {
    if (!target || target <= 0) return 0;
    return Math.min(100, Math.round((actual ?? 0) / target * 100));
};

const remaining = (actual, target) => {
    if (!target) return null;
    const r = target - (actual ?? 0);
    return r > 0 ? r : 0;
};

// ─── Couleurs score ───────────────────────────────────────────────────────────

const scoreColor = (s) => {
    if (s === null || s === undefined) return '#444';
    if (s >= 80) return '#00C97A';
    if (s >= 65) return '#FFD700';
    return '#FF4444';
};

const scoreBg = (s) => {
    if (s === null || s === undefined) return '#1E1E1E';
    if (s >= 80) return '#071A10';
    if (s >= 65) return '#1A1500';
    return '#1A0707';
};

const scoreBorder = (s) => {
    if (s === null || s === undefined) return '#2A2A2A';
    if (s >= 80) return '#00C97A44';
    if (s >= 65) return '#FFD70044';
    return '#FF444444';
};

// ─── Computed ─────────────────────────────────────────────────────────────────

const scoreDelta = computed(() => {
    if (props.score.yesterday == null || props.score.global == null) return null;
    return props.score.global - props.score.yesterday;
});

const todayLabel = computed(() => {
    const d = new Date(props.today + 'T12:00:00');
    return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
});

const isTrainingDay = computed(() => props.score.type === 'training_day');

const calRestant = computed(() => {
    if (!props.nutrition?.calories_target) return null;
    return Math.max(0, props.nutrition.calories_target - (props.nutrition.calories_actual ?? 0));
});

// ─── SVG Charts ───────────────────────────────────────────────────────────────

const CHART_W = 300;
const CHART_H = 48;

function buildChart(data) {
    const valid = data.filter(d => d.v !== null && d.v !== undefined);
    if (valid.length < 2) return null;

    const vals = valid.map(d => d.v);
    const min  = Math.min(...vals);
    const max  = Math.max(...vals);
    const range = max - min || 1;

    const points = valid.map((d, i) => {
        const x = (i / (valid.length - 1)) * CHART_W;
        const y = CHART_H - ((d.v - min) / range) * CHART_H * 0.8 - CHART_H * 0.1;
        return `${x.toFixed(1)},${y.toFixed(1)}`;
    });

    const last  = valid[valid.length - 1];
    const lastX = CHART_W;
    const lastY = CHART_H - ((last.v - min) / range) * CHART_H * 0.8 - CHART_H * 0.1;

    return { points: points.join(' '), lastX, lastY, min: Math.round(min * 10) / 10, max: Math.round(max * 10) / 10 };
}

const chartScore   = computed(() => buildChart(props.trends.scores));
const chartWeight  = computed(() => buildChart(props.trends.weights));
const chartSleep   = computed(() => buildChart(props.trends.sleep));

const hasTrends = computed(() => chartScore.value || chartWeight.value || chartSleep.value);
</script>

<template>
    <AppLayout :user="user">

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── En-tête ─────────────────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:18px;">
            <div>
                <p style="font-size:0.65rem;color:#555;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:2px;">Today</p>
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:1.65rem;letter-spacing:3px;color:#F0F0F0;text-transform:capitalize;line-height:1;">
                    {{ todayLabel }}
                </h1>
            </div>
            <span :style="`font-size:0.58rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;padding:4px 10px;border-radius:20px;border:1px solid ${isTrainingDay ? '#00C97A44' : '#55555544'};color:${isTrainingDay ? '#00C97A' : '#666'};`">
                {{ isTrainingDay ? 'Training' : 'Repos' }}
            </span>
        </div>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC A — Score du jour ───────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div :style="`background:${scoreBg(score.global)};border:1px solid ${scoreBorder(score.global)};border-radius:18px;padding:18px 16px;margin-bottom:12px;`">

            <!-- Ligne titre + moyennes -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;">Score du jour</span>
                <div style="display:flex;gap:10px;">
                    <div v-if="score.avg7 !== null" style="text-align:center;">
                        <div style="font-size:0.55rem;color:#444;text-transform:uppercase;letter-spacing:0.8px;">Moy 7j</div>
                        <div :style="`font-family:'Bebas Neue',sans-serif;font-size:0.95rem;letter-spacing:1px;color:${scoreColor(score.avg7)};`">{{ score.avg7 }}</div>
                    </div>
                    <div v-if="score.avg30 !== null" style="text-align:center;">
                        <div style="font-size:0.55rem;color:#444;text-transform:uppercase;letter-spacing:0.8px;">Moy 30j</div>
                        <div :style="`font-family:'Bebas Neue',sans-serif;font-size:0.95rem;letter-spacing:1px;color:${scoreColor(score.avg30)};`">{{ score.avg30 }}</div>
                    </div>
                </div>
            </div>

            <!-- Grand score + delta -->
            <div style="display:flex;align-items:flex-end;gap:10px;margin-bottom:10px;">
                <span :style="`font-family:'Bebas Neue',sans-serif;font-size:4.5rem;letter-spacing:2px;line-height:1;color:${scoreColor(score.global)};`">
                    {{ score.global ?? '—' }}
                </span>
                <div style="display:flex;flex-direction:column;padding-bottom:6px;gap:2px;">
                    <span style="font-size:0.75rem;color:#444;">/100</span>
                    <span v-if="scoreDelta !== null"
                          :style="`font-size:0.72rem;font-weight:700;color:${scoreDelta >= 0 ? '#00C97A' : '#FF4444'};`">
                        {{ scoreDelta >= 0 ? '+' : '' }}{{ scoreDelta }} vs hier
                    </span>
                </div>
            </div>

            <!-- Barre de progression globale -->
            <div style="background:#1A1A1A;border-radius:6px;height:5px;margin-bottom:16px;overflow:hidden;">
                <div :style="`width:${score.global ?? 0}%;height:100%;background:${scoreColor(score.global)};border-radius:6px;transition:width 0.6s ease;`"></div>
            </div>

            <!-- 5 sous-scores -->
            <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:5px;margin-bottom:14px;">
                <div v-for="item in [
                    { key:'training',  label:'Train.', val: score.training },
                    { key:'nutrition', label:'Nutri.',  val: score.nutrition },
                    { key:'recovery',  label:'Sommeil', val: score.recovery },
                    { key:'activity',  label:'Activité',val: score.activity },
                    { key:'habit',     label:'Habits',  val: score.habit },
                ]" :key="item.key"
                     :style="`background:#111;border-radius:8px;padding:7px 5px;text-align:center;border:1px solid ${weakness && weakness.key === item.key ? scoreColor(item.val) + '55' : '#1E1E1E'};`">
                    <div style="font-size:0.5rem;color:#555;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:3px;">{{ item.label }}</div>
                    <div :style="`font-family:'Bebas Neue',sans-serif;font-size:1.15rem;letter-spacing:1px;color:${scoreColor(item.val)};`">
                        {{ item.val ?? '—' }}
                    </div>
                </div>
            </div>

            <!-- Alerte point faible -->
            <div v-if="weakness"
                 style="display:flex;align-items:flex-start;gap:10px;background:#0D0D0D;border:1px solid #FF440033;border-radius:10px;padding:10px 12px;margin-bottom:12px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#FF9500" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px;">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <div style="flex:1;min-width:0;">
                    <span style="font-size:0.62rem;color:#FF9500;text-transform:uppercase;letter-spacing:1px;font-weight:700;">À améliorer · {{ weakness.label }}</span>
                    <p style="font-size:0.75rem;color:#999;margin-top:3px;line-height:1.4;">{{ weakness.message }}</p>
                </div>
                <Link :href="weakness.href" style="font-size:0.62rem;color:#FF9500;text-decoration:none;flex-shrink:0;margin-top:1px;">→</Link>
            </div>

            <!-- Résumé automatique -->
            <p v-if="score.summary" style="font-size:0.78rem;color:#888;line-height:1.5;border-top:1px solid #1E1E1E;padding-top:12px;">
                {{ score.summary }}
            </p>
        </div>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC B — Nutrition ───────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <Link :href="`/nutrition/${today}`" style="display:block;text-decoration:none;margin-bottom:12px;">
            <div :style="`background:#1E1E1E;border:1px solid ${weakness?.key === 'nutrition' ? '#FF444433' : '#2A2A2A'};border-radius:18px;padding:16px;`">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;">Nutrition</span>
                    <span style="font-size:0.62rem;color:#333;">Voir →</span>
                </div>

                <template v-if="nutrition && nutrition.calories_target">
                    <!-- Calories prominentes -->
                    <div style="display:flex;align-items:baseline;justify-content:space-between;margin-bottom:5px;">
                        <div style="display:flex;align-items:baseline;gap:5px;">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:2px;color:#F0F0F0;">
                                {{ fmt(nutrition.calories_actual) }}
                            </span>
                            <span style="font-size:0.72rem;color:#555;">/ {{ fmt(nutrition.calories_target) }} kcal</span>
                        </div>
                        <span v-if="calRestant > 0" style="font-size:0.72rem;color:#00C97A;">−{{ calRestant }} restant</span>
                        <span v-else-if="calRestant === 0" style="font-size:0.72rem;color:#00C97A;">✓ Objectif atteint</span>
                    </div>
                    <!-- Barre calories -->
                    <div style="background:#2A2A2A;border-radius:4px;height:5px;margin-bottom:14px;overflow:hidden;">
                        <div :style="`width:${pct(nutrition.calories_actual, nutrition.calories_target)}%;height:100%;background:#00C97A;border-radius:4px;`"></div>
                    </div>

                    <!-- 4 macros + eau -->
                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;">
                        <div v-for="macro in [
                            { label:'Prot.',   actual: nutrition.protein_actual, target: nutrition.protein_target, color:'#007AFF', unit:'g' },
                            { label:'Glu.',    actual: nutrition.carbs_actual,   target: nutrition.carbs_target,   color:'#FF9500', unit:'g' },
                            { label:'Lip.',    actual: nutrition.fat_actual,     target: nutrition.fat_target,     color:'#FF4444', unit:'g' },
                            { label:'Eau',     actual: nutrition.water_actual,   target: nutrition.water_target,   color:'#5AC8FA', unit:'ml' },
                        ]" :key="macro.label" v-show="macro.label !== 'Eau' || nutrition.water_target">
                            <div>
                                <p style="font-size:0.55rem;color:#555;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:3px;">{{ macro.label }}</p>
                                <p :style="`font-family:'Bebas Neue',sans-serif;font-size:1.05rem;letter-spacing:1px;color:${macro.color};line-height:1;`">
                                    {{ fmt(macro.actual, 0) }}<span style="font-size:0.55rem;color:#333;">{{ macro.unit }}</span>
                                </p>
                                <div v-if="macro.target" style="background:#2A2A2A;border-radius:2px;height:2px;margin-top:4px;overflow:hidden;">
                                    <div :style="`width:${pct(macro.actual, macro.target)}%;height:100%;background:${macro.color};border-radius:2px;`"></div>
                                </div>
                                <p v-if="macro.target" style="font-size:0.5rem;color:#444;margin-top:2px;">/ {{ fmt(macro.target, 0) }}{{ macro.unit }}</p>
                            </div>
                        </div>
                    </div>
                </template>
                <div v-else style="display:flex;align-items:center;justify-content:space-between;">
                    <span style="color:#444;font-size:0.78rem;">Aucun repas enregistré</span>
                    <span style="font-size:0.68rem;color:#00C97A;">+ Ajouter →</span>
                </div>
            </div>
        </Link>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC C — Activité & Récupération ─────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">

            <!-- Pas -->
            <Link :href="`/body/${today}`" style="display:block;text-decoration:none;">
                <div :style="`background:#1E1E1E;border:1px solid ${weakness?.key === 'activity' ? '#FF444433' : '#2A2A2A'};border-radius:16px;padding:14px 13px;height:100%;`">
                    <p style="font-size:0.58rem;text-transform:uppercase;letter-spacing:1.2px;color:#666;margin-bottom:8px;">Activité</p>
                    <div v-if="activity && activity.steps_target">
                        <p style="font-family:'Bebas Neue',sans-serif;font-size:1.55rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                            {{ fmtSteps(activity.steps_actual) }}
                        </p>
                        <p style="font-size:0.58rem;color:#555;margin-top:2px;">/ {{ fmtSteps(activity.steps_target) }} pas</p>
                        <div style="background:#2A2A2A;border-radius:3px;height:3px;margin-top:8px;overflow:hidden;">
                            <div :style="`width:${pct(activity.steps_actual, activity.steps_target)}%;height:100%;background:#FFD700;border-radius:3px;`"></div>
                        </div>
                        <p style="font-size:0.55rem;color:#444;margin-top:3px;">{{ pct(activity.steps_actual, activity.steps_target) }}%</p>
                    </div>
                    <div v-else style="color:#444;font-size:0.72rem;">
                        <span v-if="activity && activity.steps_actual > 0">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;color:#F0F0F0;">{{ fmtSteps(activity.steps_actual) }}</span>
                            <span style="font-size:0.6rem;color:#555;display:block;">pas · pas d'objectif</span>
                        </span>
                        <span v-else>Pas d'objectif</span>
                    </div>
                </div>
            </Link>

            <!-- Sommeil -->
            <Link :href="`/body/${today}`" style="display:block;text-decoration:none;">
                <div :style="`background:#1E1E1E;border:1px solid ${weakness?.key === 'recovery' ? '#FF444433' : '#2A2A2A'};border-radius:16px;padding:14px 13px;height:100%;`">
                    <p style="font-size:0.58rem;text-transform:uppercase;letter-spacing:1.2px;color:#666;margin-bottom:8px;">Sommeil</p>
                    <div v-if="sleep.sleep_minutes !== null">
                        <p style="font-family:'Bebas Neue',sans-serif;font-size:1.55rem;letter-spacing:2px;color:#9B59B6;line-height:1;">
                            {{ fmtSleep(sleep.sleep_minutes) }}
                        </p>
                        <p style="font-size:0.58rem;color:#555;margin-top:2px;">/ {{ fmtSleep(sleep.sleep_target) }}</p>
                        <div style="background:#2A2A2A;border-radius:3px;height:3px;margin-top:8px;overflow:hidden;">
                            <div :style="`width:${pct(sleep.sleep_minutes, sleep.sleep_target)}%;height:100%;background:#9B59B6;border-radius:3px;`"></div>
                        </div>
                        <p style="font-size:0.55rem;color:#444;margin-top:3px;">{{ pct(sleep.sleep_minutes, sleep.sleep_target) }}%</p>
                    </div>
                    <div v-else>
                        <span style="color:#444;font-size:0.72rem;">Non enregistré</span>
                        <p style="font-size:0.58rem;color:#333;margin-top:6px;">obj. {{ fmtSleep(sleep.sleep_target) }}</p>
                    </div>
                </div>
            </Link>
        </div>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC D — Corps ───────────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <Link :href="`/body/${today}`" style="display:block;text-decoration:none;margin-bottom:12px;">
            <div style="background:#1E1E1E;border:1px solid #2A2A2A;border-radius:18px;padding:15px 16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;">Corps</span>
                    <span v-if="body && !body.is_today" style="font-size:0.58rem;color:#444;">Dernière mesure : {{ body.date }}</span>
                    <span v-else-if="!body" style="font-size:0.62rem;color:#333;">Ajouter →</span>
                    <span v-else style="font-size:0.58rem;color:#00C97A;">Aujourd'hui</span>
                </div>
                <div v-if="body" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
                    <div>
                        <p style="font-size:0.55rem;color:#555;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px;">Poids</p>
                        <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                            {{ fmt(body.weight_kg, 1) }}<span style="font-size:0.65rem;color:#555;font-family:'DM Sans',sans-serif;letter-spacing:0;"> kg</span>
                        </p>
                    </div>
                    <div>
                        <p style="font-size:0.55rem;color:#555;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px;">Masse grasse</p>
                        <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;color:#FF9500;line-height:1;">
                            {{ fmt(body.body_fat_percentage, 1) }}<span style="font-size:0.65rem;color:#555;font-family:'DM Sans',sans-serif;letter-spacing:0;">%</span>
                        </p>
                    </div>
                    <div>
                        <p style="font-size:0.55rem;color:#555;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:4px;">Masse musc.</p>
                        <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;color:#007AFF;line-height:1;">
                            {{ fmt(body.muscle_percentage, 1) }}<span style="font-size:0.65rem;color:#555;font-family:'DM Sans',sans-serif;letter-spacing:0;">%</span>
                        </p>
                    </div>
                </div>
                <div v-else style="color:#444;font-size:0.78rem;">Aucune mesure enregistrée</div>
            </div>
        </Link>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC E — Tendances 7 jours ───────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div v-if="hasTrends" style="background:#1E1E1E;border:1px solid #2A2A2A;border-radius:18px;padding:15px 16px;margin-bottom:12px;">
            <p style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;margin-bottom:14px;">Tendances — 7 jours</p>

            <div style="display:flex;flex-direction:column;gap:14px;">

                <!-- Score -->
                <div v-if="chartScore">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                        <span style="font-size:0.6rem;color:#555;text-transform:uppercase;letter-spacing:0.8px;">Score global</span>
                        <span style="font-size:0.6rem;color:#444;">{{ chartScore.min }} → {{ chartScore.max }}</span>
                    </div>
                    <svg viewBox="0 0 300 48" style="width:100%;height:48px;overflow:visible;">
                        <polyline :points="chartScore.points" fill="none" stroke="#00C97A" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
                        <circle :cx="chartScore.lastX" :cy="chartScore.lastY" r="3.5" fill="#00C97A"/>
                    </svg>
                </div>

                <!-- Poids -->
                <div v-if="chartWeight">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                        <span style="font-size:0.6rem;color:#555;text-transform:uppercase;letter-spacing:0.8px;">Poids (kg)</span>
                        <span style="font-size:0.6rem;color:#444;">{{ chartWeight.min }} → {{ chartWeight.max }}</span>
                    </div>
                    <svg viewBox="0 0 300 48" style="width:100%;height:48px;overflow:visible;">
                        <polyline :points="chartWeight.points" fill="none" stroke="#FF9500" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
                        <circle :cx="chartWeight.lastX" :cy="chartWeight.lastY" r="3.5" fill="#FF9500"/>
                    </svg>
                </div>

                <!-- Sommeil -->
                <div v-if="chartSleep">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                        <span style="font-size:0.6rem;color:#555;text-transform:uppercase;letter-spacing:0.8px;">Sommeil</span>
                        <span style="font-size:0.6rem;color:#444;">{{ fmtSleep(chartSleep.min) }} → {{ fmtSleep(chartSleep.max) }}</span>
                    </div>
                    <svg viewBox="0 0 300 48" style="width:100%;height:48px;overflow:visible;">
                        <polyline :points="chartSleep.points" fill="none" stroke="#9B59B6" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
                        <circle :cx="chartSleep.lastX" :cy="chartSleep.lastY" r="3.5" fill="#9B59B6"/>
                    </svg>
                </div>

            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC F — Habitudes ────────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <Link :href="`/habits/${today}`" style="display:block;text-decoration:none;margin-bottom:12px;">
            <div :style="`background:#1E1E1E;border:1px solid ${weakness?.key === 'habit' ? '#FF444433' : '#2A2A2A'};border-radius:18px;padding:15px 16px;`">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;">Habitudes</span>
                    <span style="font-size:0.62rem;color:#333;">Voir →</span>
                </div>
                <template v-if="habits.total > 0">
                    <div style="display:flex;align-items:baseline;gap:8px;margin-bottom:7px;">
                        <span style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;color:#00C97A;">{{ habits.points_earned }}</span>
                        <span style="font-size:0.78rem;color:#444;">/ {{ habits.points_possible }} pts</span>
                        <span style="font-size:0.68rem;color:#555;margin-left:auto;">{{ habits.done }}/{{ habits.total }} cochées</span>
                    </div>
                    <div style="background:#2A2A2A;border-radius:4px;height:4px;overflow:hidden;">
                        <div :style="`width:${habits.points_possible > 0 ? Math.round(habits.points_earned / habits.points_possible * 100) : 0}%;height:100%;background:#00C97A;border-radius:4px;`"></div>
                    </div>
                </template>
                <span v-else style="font-size:0.78rem;color:#444;">Aucune habitude définie</span>
            </div>
        </Link>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── BLOC G — Entraînement ─────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div :style="`background:#1E1E1E;border:1px solid ${weakness?.key === 'training' ? '#FF444433' : '#2A2A2A'};border-radius:18px;padding:15px 16px;margin-bottom:12px;`">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:1.5px;color:#666;">Entraînement</span>
                <span style="font-size:0.62rem;color:#555;">{{ workout.week_count }} séance{{ workout.week_count !== 1 ? 's' : '' }} cette semaine</span>
            </div>

            <!-- Séance du jour -->
            <template v-if="workout.today">
                <Link :href="`/workout-logs/${workout.today.id}`" style="display:flex;align-items:center;gap:10px;text-decoration:none;margin-bottom:8px;">
                    <div :style="`width:9px;height:9px;border-radius:50%;background:${workout.today.color};flex-shrink:0;`"></div>
                    <div style="flex:1;">
                        <span style="font-family:'Bebas Neue',sans-serif;font-size:1.15rem;letter-spacing:2px;color:#F0F0F0;">{{ workout.today.session }}</span>
                        <p style="font-size:0.65rem;color:#555;margin-top:2px;">
                            {{ workout.today.started_at }}
                            <span v-if="workout.today.finished_at"> → {{ workout.today.finished_at }}</span>
                            <span v-if="workout.today.duration"> · {{ workout.today.duration }} min</span>
                        </p>
                    </div>
                    <div v-if="workout.today.is_active"
                         style="background:#071A10;border:1px solid #00C97A33;border-radius:20px;padding:3px 9px;display:flex;align-items:center;gap:5px;">
                        <span class="bbg-pulse-dot"></span>
                        <span style="font-size:0.58rem;color:#00C97A;text-transform:uppercase;letter-spacing:0.8px;">En cours</span>
                    </div>
                    <span v-else style="font-size:0.65rem;color:#00C97A;">✓</span>
                </Link>
            </template>
            <template v-else>
                <Link href="/" style="display:inline-flex;align-items:center;gap:8px;background:#0A1A0E;border:1px solid #00C97A22;border-radius:10px;padding:9px 13px;text-decoration:none;margin-bottom:8px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#00C97A" stroke-width="2.5" stroke-linecap="round">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span style="font-size:0.75rem;color:#00C97A;font-weight:600;">Démarrer une séance</span>
                </Link>
            </template>

            <!-- Dernière séance (si pas aujourd'hui) -->
            <div v-if="workout.last" style="border-top:1px solid #1A1A1A;padding-top:8px;">
                <p style="font-size:0.58rem;color:#444;margin-bottom:3px;text-transform:uppercase;letter-spacing:0.8px;">Dernière séance</p>
                <div style="display:flex;align-items:center;gap:8px;">
                    <div :style="`width:7px;height:7px;border-radius:50%;background:${workout.last.color};`"></div>
                    <span style="font-size:0.75rem;color:#777;">{{ workout.last.session }}</span>
                    <span style="font-size:0.65rem;color:#444;margin-left:auto;">{{ workout.last.date }}</span>
                    <span v-if="workout.last.duration" style="font-size:0.65rem;color:#444;">· {{ workout.last.duration }} min</span>
                </div>
            </div>
        </div>

        <!-- ══════════════════════════════════════════════════════ -->
        <!-- ── Raccourcis rapides ────────────────────────────────── -->
        <!-- ══════════════════════════════════════════════════════ -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;">
            <Link v-for="link in [
                { href: `/nutrition/${today}`, label:'Nutri',  color:'#00C97A' },
                { href: `/body/${today}`,      label:'Corps',  color:'#FF9500' },
                { href: `/habits/${today}`,    label:'Habits', color:'#9B59B6' },
                { href: '/stats',              label:'Stats',  color:'#007AFF' },
            ]" :key="link.href" :href="link.href"
                 style="display:flex;flex-direction:column;align-items:center;gap:4px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:11px 4px;text-decoration:none;">
                <div :style="`width:22px;height:3px;border-radius:2px;background:${link.color};`"></div>
                <span style="font-size:0.55rem;text-transform:uppercase;letter-spacing:0.6px;color:#555;font-weight:600;margin-top:2px;">{{ link.label }}</span>
            </Link>
        </div>

    </AppLayout>
</template>

<style scoped>
.bbg-pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #00C97A;
    flex-shrink: 0;
    animation: bbg-pulse 2s infinite;
}
@keyframes bbg-pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.4; transform: scale(0.75); }
}
</style>
