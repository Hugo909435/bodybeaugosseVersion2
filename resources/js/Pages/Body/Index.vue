<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    date:     String,
    metric:   Object,   // null si aucune saisie ce jour
    recovery: Object,   // null si aucune saisie ce jour
    prev:     Object,   // valeurs de la veille pour les deltas
    trends:   Object,   // { metrics[], recovery[], avg_weight, avg_sleep }
    user:     Object,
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

// ── Formatage ─────────────────────────────────────────────────────────────────

function fmtNum(n, decimals = 1) {
    if (n === null || n === undefined) return '—';
    return decimals > 0 ? Number(n).toFixed(decimals) : Math.round(n);
}

function fmtSleep(min) {
    if (!min && min !== 0) return '—';
    const h = Math.floor(min / 60);
    const m = min % 60;
    return m > 0 ? `${h}h ${String(m).padStart(2, '0')}` : `${h}h`;
}

function fmtDelta(current, prev, inverse = false) {
    if (current === null || current === undefined || prev === null || prev === undefined) return null;
    const d = Number((current - prev).toFixed(2));
    if (d === 0) return { val: '=', color: '#555' };
    const positive = d > 0;
    // inverse = true → hausse = mauvais (ex: body fat)
    const good = inverse ? !positive : positive;
    return {
        val:   (positive ? '+' : '') + (Number.isInteger(d) ? d : d.toFixed(1)),
        color: good ? '#00C97A' : '#FF4444',
    };
}

// Deltas vs la veille
const deltaWeight  = computed(() => fmtDelta(props.metric?.weight_kg,           props.prev?.weight_kg,           false));
const deltaFat     = computed(() => fmtDelta(props.metric?.body_fat_percentage,  props.prev?.body_fat_percentage,  true));
const deltaMuscle  = computed(() => fmtDelta(props.metric?.muscle_percentage,    props.prev?.muscle_percentage,    false));
const deltaSleep   = computed(() => fmtDelta(props.recovery?.sleep_minutes,      props.prev?.sleep_minutes,        false));

// ── Graphiques SVG (algorithme identique à Stats.vue) ────────────────────────

const CHART_W = 300;
const CHART_H = 56;

function buildChart(dataArray, key) {
    const valid = dataArray.filter(d => d[key] !== null && d[key] !== undefined);
    if (valid.length < 2) return null;

    const values = valid.map(d => d[key]);
    const minV   = Math.min(...values) - (key === 'sleep_minutes' ? 15 : 0.3);
    const maxV   = Math.max(...values) + (key === 'sleep_minutes' ? 15 : 0.3);
    const n      = valid.length;

    const pts = valid.map((d, i) => {
        const x = n === 1 ? CHART_W / 2 : Math.round((i / (n - 1)) * (CHART_W - 20) + 10);
        const y = Math.round(CHART_H - ((d[key] - minV) / (maxV - minV)) * (CHART_H - 16) - 8);
        return { x, y, value: d[key], date: d.date };
    });

    return {
        points: pts.map(p => `${p.x},${p.y}`).join(' '),
        dots:   pts,
        min:    Math.min(...values),
        max:    Math.max(...values),
        last:   pts[pts.length - 1],
    };
}

const chartWeight = computed(() => buildChart(props.trends.metrics,  'weight_kg'));
const chartFat    = computed(() => buildChart(props.trends.metrics,  'body_fat'));
const chartMuscle = computed(() => buildChart(props.trends.metrics,  'muscle'));
const chartSleep  = computed(() => buildChart(props.trends.recovery, 'sleep_minutes'));

// ── Form : métriques corporelles ──────────────────────────────────────────────

const showMetricSheet = ref(false);

const metricForm = useForm({
    weight_kg:           props.metric?.weight_kg           ?? '',
    body_fat_percentage: props.metric?.body_fat_percentage ?? '',
    muscle_percentage:   props.metric?.muscle_percentage   ?? '',
});

function openMetricSheet() {
    metricForm.weight_kg           = props.metric?.weight_kg           ?? '';
    metricForm.body_fat_percentage = props.metric?.body_fat_percentage ?? '';
    metricForm.muscle_percentage   = props.metric?.muscle_percentage   ?? '';
    metricForm.clearErrors();
    showMetricSheet.value = true;
}

function submitMetric() {
    metricForm.post(`/body/${props.date}/metric`, {
        preserveScroll: true,
        onSuccess: () => {
            toast('Métriques enregistrées');
            showMetricSheet.value = false;
        },
    });
}

async function deleteMetric() {
    const ok = await openConfirm('Supprimer les métriques', 'Supprimer les données corporelles de ce jour ?', 'Supprimer');
    if (!ok) return;
    router.delete(`/body/${props.date}/metric`, {
        preserveScroll: true,
        onSuccess: () => { toast('Données supprimées', 'error'); showMetricSheet.value = false; },
    });
}

// ── Form : sommeil ────────────────────────────────────────────────────────────

const showSleepSheet = ref(false);

// Décomposer sleep_minutes en heures + minutes pour la saisie
const initialH = props.recovery?.sleep_minutes ? Math.floor(props.recovery.sleep_minutes / 60) : '';
const initialM = props.recovery?.sleep_minutes ? props.recovery.sleep_minutes % 60               : '';

const sleepForm = useForm({
    sleep_hours:   initialH,
    sleep_minutes: initialM,
});

function openSleepSheet() {
    sleepForm.sleep_hours   = props.recovery?.sleep_minutes ? Math.floor(props.recovery.sleep_minutes / 60) : '';
    sleepForm.sleep_minutes = props.recovery?.sleep_minutes ? props.recovery.sleep_minutes % 60               : '';
    sleepForm.clearErrors();
    showSleepSheet.value = true;
}

function submitSleep() {
    sleepForm.post(`/body/${props.date}/recovery`, {
        preserveScroll: true,
        onSuccess: () => {
            toast('Sommeil enregistré');
            showSleepSheet.value = false;
        },
    });
}

async function deleteSleep() {
    const ok = await openConfirm('Supprimer le sommeil', 'Supprimer les données de sommeil de ce jour ?', 'Supprimer');
    if (!ok) return;
    router.delete(`/body/${props.date}/recovery`, {
        preserveScroll: true,
        onSuccess: () => { toast('Données supprimées', 'error'); showSleepSheet.value = false; },
    });
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Date navigation ─────────────────────────────────── -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <Link :href="`/body/${prevDate}`"
                  style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;color:#888;text-decoration:none;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
            </Link>

            <div style="text-align:center;">
                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;color:#F0F0F0;text-transform:capitalize;">
                    {{ displayDate }}
                </div>
                <Link v-if="!isToday" href="/body"
                      style="font-size:0.68rem;color:#00C97A;text-decoration:none;letter-spacing:0.5px;">
                    Aujourd'hui →
                </Link>
            </div>

            <Link :href="isFuture ? '#' : `/body/${nextDate}`"
                  :style="`display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;border:1px solid #2a2a2a;text-decoration:none;${isFuture ? 'color:#333;pointer-events:none;' : 'color:#888;'}`">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
            </Link>
        </div>

        <!-- ── Bloc Corps ──────────────────────────────────────── -->
        <div style="background:#1E1E1E;border-radius:16px;padding:16px;margin-bottom:10px;border:1px solid #2a2a2a;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">CORPS</span>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button v-if="metric" @click="deleteMetric"
                            style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#FF4444;cursor:pointer;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
                    <button @click="openMetricSheet"
                            style="display:flex;align-items:center;gap:5px;background:transparent;border:1px solid #2a2a2a;color:#888;padding:5px 11px;border-radius:9px;cursor:pointer;font-size:0.72rem;font-family:'DM Sans',sans-serif;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        {{ metric ? 'Modifier' : 'Saisir' }}
                    </button>
                </div>
            </div>

            <!-- Poids -->
            <div style="display:flex;align-items:baseline;gap:8px;margin-bottom:12px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:2.8rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                    {{ metric?.weight_kg !== null && metric?.weight_kg !== undefined ? fmtNum(metric.weight_kg, 1) : '—' }}
                </span>
                <span style="font-size:0.9rem;color:#555;">kg</span>
                <span v-if="deltaWeight"
                      :style="`font-size:0.75rem;font-weight:600;color:${deltaWeight.color};`">
                    {{ deltaWeight.val }}
                </span>
            </div>

            <!-- Composition en ligne -->
            <div style="display:flex;gap:0;border-top:1px solid #2a2a2a;padding-top:12px;">
                <div style="flex:1;text-align:center;padding-right:12px;border-right:1px solid #2a2a2a;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:4px;">Masse grasse</div>
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                        {{ metric?.body_fat_percentage !== null && metric?.body_fat_percentage !== undefined ? fmtNum(metric.body_fat_percentage, 1) : '—' }}<span style="font-size:0.75rem;color:#555;font-family:'DM Sans',sans-serif;"> %</span>
                    </div>
                    <span v-if="deltaFat" :style="`font-size:0.68rem;font-weight:600;color:${deltaFat.color};`">{{ deltaFat.val }}</span>
                </div>
                <div style="flex:1;text-align:center;padding-left:12px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:4px;">Masse musculaire</div>
                    <div style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:1px;color:#F0F0F0;line-height:1;">
                        {{ metric?.muscle_percentage !== null && metric?.muscle_percentage !== undefined ? fmtNum(metric.muscle_percentage, 1) : '—' }}<span style="font-size:0.75rem;color:#555;font-family:'DM Sans',sans-serif;"> %</span>
                    </div>
                    <span v-if="deltaMuscle" :style="`font-size:0.68rem;font-weight:600;color:${deltaMuscle.color};`">{{ deltaMuscle.val }}</span>
                </div>
            </div>

            <!-- Empty hint -->
            <div v-if="!metric" style="text-align:center;padding-top:4px;">
                <span style="font-size:0.75rem;color:#555;">Aucune donnée pour ce jour</span>
            </div>
        </div>

        <!-- ── Bloc Sommeil ────────────────────────────────────── -->
        <div style="background:#1E1E1E;border-radius:16px;padding:16px;margin-bottom:16px;border:1px solid #2a2a2a;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">SOMMEIL</span>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button v-if="recovery" @click="deleteSleep"
                            style="display:flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;border:1px solid #2a2a2a;background:transparent;color:#FF4444;cursor:pointer;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
                    <button @click="openSleepSheet"
                            style="display:flex;align-items:center;gap:5px;background:transparent;border:1px solid #2a2a2a;color:#888;padding:5px 11px;border-radius:9px;cursor:pointer;font-size:0.72rem;font-family:'DM Sans',sans-serif;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        {{ recovery ? 'Modifier' : 'Saisir' }}
                    </button>
                </div>
            </div>

            <div style="display:flex;align-items:baseline;gap:10px;">
                <span style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                    {{ fmtSleep(recovery?.sleep_minutes) }}
                </span>
                <span v-if="deltaSleep" :style="`font-size:0.75rem;font-weight:600;color:${deltaSleep.color};`">
                    {{ deltaSleep.val }} min
                </span>
            </div>

            <div v-if="trends.avg_sleep" style="font-size:0.72rem;color:#555;margin-top:6px;">
                Moy. 7j : {{ fmtSleep(trends.avg_sleep) }}
            </div>
            <div v-else-if="!recovery" style="font-size:0.72rem;color:#555;margin-top:4px;">
                Aucune donnée pour ce jour
            </div>
        </div>

        <!-- ── Tendances 7 jours ───────────────────────────────── -->
        <div style="margin-bottom:6px;">
            <span style="font-family:'Bebas Neue',sans-serif;font-size:0.85rem;letter-spacing:2px;color:#888;">TENDANCES — 7 JOURS</span>
        </div>

        <!-- Poids -->
        <div v-if="chartWeight"
             style="background:#1E1E1E;border-radius:14px;padding:14px 14px 10px;margin-bottom:8px;border:1px solid #2a2a2a;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span style="font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:#555;">Poids</span>
                <span style="font-size:0.72rem;color:#888;">
                    {{ fmtNum(chartWeight.min, 1) }} — {{ fmtNum(chartWeight.max, 1) }} kg
                </span>
            </div>
            <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`" style="width:100%;height:48px;overflow:visible;">
                <polyline :points="chartWeight.points"
                          fill="none" stroke="#00C97A" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                <circle v-for="d in chartWeight.dots" :key="d.date"
                        :cx="d.x" :cy="d.y" r="3"
                        :fill="d.date === props.date ? '#00C97A' : '#1E1E1E'"
                        stroke="#00C97A" stroke-width="1.5"/>
            </svg>
            <div v-if="trends.avg_weight" style="font-size:0.68rem;color:#555;margin-top:2px;text-align:right;">
                Moy. {{ fmtNum(trends.avg_weight, 1) }} kg
            </div>
        </div>
        <div v-else style="background:#1E1E1E;border-radius:14px;padding:14px;margin-bottom:8px;border:1px dashed #2a2a2a;text-align:center;">
            <span style="font-size:0.75rem;color:#555;">Poids · pas assez de données</span>
        </div>

        <!-- Body fat -->
        <div v-if="chartFat"
             style="background:#1E1E1E;border-radius:14px;padding:14px 14px 10px;margin-bottom:8px;border:1px solid #2a2a2a;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span style="font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:#555;">Masse grasse</span>
                <span style="font-size:0.72rem;color:#888;">
                    {{ fmtNum(chartFat.min, 1) }} — {{ fmtNum(chartFat.max, 1) }} %
                </span>
            </div>
            <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`" style="width:100%;height:48px;overflow:visible;">
                <polyline :points="chartFat.points"
                          fill="none" stroke="#FF9500" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                <circle v-for="d in chartFat.dots" :key="d.date"
                        :cx="d.x" :cy="d.y" r="3"
                        :fill="d.date === props.date ? '#FF9500' : '#1E1E1E'"
                        stroke="#FF9500" stroke-width="1.5"/>
            </svg>
        </div>

        <!-- Muscle % -->
        <div v-if="chartMuscle"
             style="background:#1E1E1E;border-radius:14px;padding:14px 14px 10px;margin-bottom:8px;border:1px solid #2a2a2a;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span style="font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:#555;">Masse musculaire</span>
                <span style="font-size:0.72rem;color:#888;">
                    {{ fmtNum(chartMuscle.min, 1) }} — {{ fmtNum(chartMuscle.max, 1) }} %
                </span>
            </div>
            <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`" style="width:100%;height:48px;overflow:visible;">
                <polyline :points="chartMuscle.points"
                          fill="none" stroke="#007AFF" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                <circle v-for="d in chartMuscle.dots" :key="d.date"
                        :cx="d.x" :cy="d.y" r="3"
                        :fill="d.date === props.date ? '#007AFF' : '#1E1E1E'"
                        stroke="#007AFF" stroke-width="1.5"/>
            </svg>
        </div>

        <!-- Sommeil -->
        <div v-if="chartSleep"
             style="background:#1E1E1E;border-radius:14px;padding:14px 14px 10px;margin-bottom:8px;border:1px solid #2a2a2a;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <span style="font-size:0.72rem;text-transform:uppercase;letter-spacing:1px;color:#555;">Sommeil</span>
                <span style="font-size:0.72rem;color:#888;">
                    {{ fmtSleep(chartSleep.min) }} — {{ fmtSleep(chartSleep.max) }}
                </span>
            </div>
            <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`" style="width:100%;height:48px;overflow:visible;">
                <polyline :points="chartSleep.points"
                          fill="none" stroke="#9B59B6" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round"/>
                <circle v-for="d in chartSleep.dots" :key="d.date"
                        :cx="d.x" :cy="d.y" r="3"
                        :fill="d.date === props.date ? '#9B59B6' : '#1E1E1E'"
                        stroke="#9B59B6" stroke-width="1.5"/>
            </svg>
        </div>

        <!-- Hint si aucune tendance du tout -->
        <div v-if="!chartWeight && !chartFat && !chartMuscle && !chartSleep"
             style="background:#1E1E1E;border-radius:14px;padding:24px;text-align:center;border:1px dashed #2a2a2a;">
            <div style="font-size:1.2rem;margin-bottom:6px;">📈</div>
            <div style="font-size:0.8rem;color:#555;">Les graphiques apparaîtront après 2 jours de saisie</div>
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
            <Link :href="`/habits/${date}`"
                  style="display:flex;align-items:center;justify-content:center;gap:6px;background:#161616;border:1px solid #1E1E1E;border-radius:12px;padding:10px;text-decoration:none;color:#555;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
                <span style="font-size:0.62rem;text-transform:uppercase;letter-spacing:0.8px;font-weight:600;">Habitudes</span>
            </Link>
        </div>

        <!-- ── Bottom sheet — Métriques corporelles ────────────── -->
        <Teleport to="body">
            <Transition name="bbg-fade">
                <div v-if="showMetricSheet"
                     style="position:fixed;inset:0;z-index:9990;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);"
                     @click.self="showMetricSheet = false">
                    <Transition name="bbg-slide-up">
                        <div v-if="showMetricSheet"
                             style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:20px 20px calc(20px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;">

                            <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 18px;"></div>
                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:16px;">Métriques corporelles</div>

                            <!-- Poids -->
                            <div style="margin-bottom:10px;">
                                <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Poids (kg)</label>
                                <input v-model="metricForm.weight_kg"
                                       type="number" inputmode="decimal"
                                       placeholder="ex: 70.5"
                                       min="20" max="300" step="0.1"
                                       style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:12px;color:#F0F0F0;font-size:1.1rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                <div v-if="metricForm.errors.weight_kg" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ metricForm.errors.weight_kg }}</div>
                            </div>

                            <!-- Composition en deux colonnes -->
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:18px;">
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Masse grasse (%)</label>
                                    <input v-model="metricForm.body_fat_percentage"
                                           type="number" inputmode="decimal"
                                           placeholder="ex: 15.0"
                                           min="0" max="100" step="0.1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:11px 10px;color:#F0F0F0;font-size:0.95rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                    <div v-if="metricForm.errors.body_fat_percentage" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ metricForm.errors.body_fat_percentage }}</div>
                                </div>
                                <div>
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Masse musculaire (%)</label>
                                    <input v-model="metricForm.muscle_percentage"
                                           type="number" inputmode="decimal"
                                           placeholder="ex: 42.0"
                                           min="0" max="100" step="0.1"
                                           style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:11px 10px;color:#F0F0F0;font-size:0.95rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                    <div v-if="metricForm.errors.muscle_percentage" style="font-size:0.7rem;color:#FF4444;margin-top:3px;">{{ metricForm.errors.muscle_percentage }}</div>
                                </div>
                            </div>

                            <div style="display:flex;gap:10px;">
                                <button @click="showMetricSheet = false"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitMetric"
                                        :disabled="metricForm.processing"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#00C97A;color:#000;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="metricForm.processing ? 'opacity:0.4;' : ''">
                                    {{ metricForm.processing ? '...' : 'Enregistrer' }}
                                </button>
                            </div>

                        </div>
                    </Transition>
                </div>
            </Transition>
        </Teleport>

        <!-- ── Bottom sheet — Sommeil ──────────────────────────── -->
        <Teleport to="body">
            <Transition name="bbg-fade">
                <div v-if="showSleepSheet"
                     style="position:fixed;inset:0;z-index:9990;display:flex;align-items:flex-end;justify-content:center;background:rgba(0,0,0,0.7);backdrop-filter:blur(4px);"
                     @click.self="showSleepSheet = false">
                    <Transition name="bbg-slide-up">
                        <div v-if="showSleepSheet"
                             style="background:#1E1E1E;border-radius:20px 20px 0 0;width:100%;max-width:480px;padding:20px 20px calc(20px + env(safe-area-inset-bottom,0px));border-top:1px solid #2a2a2a;">

                            <div style="width:36px;height:4px;background:#444;border-radius:2px;margin:0 auto 18px;"></div>
                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:2px;color:#F0F0F0;margin-bottom:6px;">Sommeil</div>
                            <div style="font-size:0.75rem;color:#555;margin-bottom:18px;">Durée de sommeil de la nuit passée</div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
                                <div>
                                    <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Heures</label>
                                    <div style="position:relative;">
                                        <input v-model="sleepForm.sleep_hours"
                                               type="number" inputmode="numeric"
                                               placeholder="7"
                                               min="0" max="23"
                                               style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:14px 36px 14px 14px;color:#F0F0F0;font-size:1.3rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:0.8rem;color:#555;">h</span>
                                    </div>
                                </div>
                                <div>
                                    <label style="font-size:0.68rem;text-transform:uppercase;letter-spacing:1px;color:#888;display:block;margin-bottom:4px;">Minutes</label>
                                    <div style="position:relative;">
                                        <input v-model="sleepForm.sleep_minutes"
                                               type="number" inputmode="numeric"
                                               placeholder="30"
                                               min="0" max="59"
                                               style="width:100%;background:#2A2A2A;border:1px solid #3a3a3a;border-radius:10px;padding:14px 36px 14px 14px;color:#F0F0F0;font-size:1.3rem;font-family:'DM Sans',sans-serif;outline:none;"/>
                                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:0.8rem;color:#555;">min</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Aperçu -->
                            <div v-if="sleepForm.sleep_hours || sleepForm.sleep_minutes"
                                 style="text-align:center;padding:10px;background:#2A2A2A;border-radius:10px;margin-bottom:16px;">
                                <span style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:2px;color:#9B59B6;">
                                    {{ fmtSleep((parseInt(sleepForm.sleep_hours) || 0) * 60 + (parseInt(sleepForm.sleep_minutes) || 0)) }}
                                </span>
                            </div>

                            <div style="display:flex;gap:10px;">
                                <button @click="showSleepSheet = false"
                                        style="flex:1;padding:13px;border-radius:12px;border:1px solid #2a2a2a;background:transparent;color:#888;font-size:0.85rem;cursor:pointer;font-family:'DM Sans',sans-serif;">
                                    Annuler
                                </button>
                                <button @click="submitSleep"
                                        :disabled="sleepForm.processing || (!sleepForm.sleep_hours && !sleepForm.sleep_minutes)"
                                        style="flex:2;padding:13px;border-radius:12px;border:none;background:#9B59B6;color:#fff;font-size:0.9rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif;"
                                        :style="(sleepForm.processing || (!sleepForm.sleep_hours && !sleepForm.sleep_minutes)) ? 'opacity:0.4;' : ''">
                                    {{ sleepForm.processing ? '...' : 'Enregistrer' }}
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
