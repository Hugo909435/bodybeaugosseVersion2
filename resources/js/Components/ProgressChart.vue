<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    data: { type: Array, default: () => [] },
});

const W     = 300;
const H     = 80;
const PAD_X = 14;
const PAD_Y = 14;

const mode = ref('all'); // 'max' | 'all'

// Poids max par séance
const pointsMax = computed(() => {
    return [...props.data]
        .reverse()
        .filter(entry => entry.sets?.some(s => s.done && s.weight !== '' && s.weight != null))
        .map(entry => ({
            date:   entry.log?.started_at ?? '',
            weight: Math.max(
                ...entry.sets
                    .filter(s => s.done && s.weight !== '' && s.weight != null)
                    .map(s => parseFloat(s.weight))
            ),
            label: null,
        }));
});

// Toutes les séries (une par set)
const pointsAll = computed(() => {
    const pts = [];
    [...props.data].reverse().forEach(entry => {
        const date = entry.log?.started_at ?? '';
        (entry.sets ?? []).forEach(s => {
            if (!s.done || s.weight === '' || s.weight == null) return;
            pts.push({
                date,
                weight: parseFloat(s.weight),
                reps:   s.reps ?? '',
            });
        });
    });
    return pts;
});

const points = computed(() => mode.value === 'all' ? pointsAll.value : pointsMax.value);

const chartData = computed(() => {
    const pts = points.value;
    if (pts.length < 2) return null;

    const weights = pts.map(p => p.weight);
    const minW    = Math.min(...weights);
    const maxW    = Math.max(...weights);
    const range   = maxW - minW || 1;
    const n       = pts.length;

    const dots = pts.map((p, i) => {
        const x = Math.round(PAD_X + (i / (n - 1)) * (W - PAD_X * 2));
        const y = Math.round(PAD_Y + (1 - (p.weight - minW) / range) * (H - PAD_Y - 8));
        return { x, y, ...p };
    });

    return {
        polylinePoints: dots.map(d => `${d.x},${d.y}`).join(' '),
        areaPoints:     `${dots[0].x},${H} ${dots.map(d => `${d.x},${d.y}`).join(' ')} ${dots[n - 1].x},${H}`,
        dots,
        minW,
        maxW,
        first: dots[0],
        last:  dots[n - 1],
    };
});

function fmtDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return `${d.getDate()}/${d.getMonth() + 1}`;
}
</script>

<template>
    <!-- Pas assez de données -->
    <div v-if="!chartData"
         style="text-align:center;padding:16px 0 4px;color:#2a2a2a;font-size:0.7rem;text-transform:uppercase;letter-spacing:1px;">
        {{ points.length === 0 ? 'Aucune donnée' : 'Effectue encore une séance pour voir ta progression' }}
    </div>

    <!-- Graphe -->
    <div v-else style="margin-bottom:4px;">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <!-- Toggle -->
            <div style="display:flex;gap:4px;">
                <button @click="mode = 'max'"
                        style="font-size:0.55rem;padding:3px 7px;border-radius:6px;border:1px solid;cursor:pointer;transition:all 0.15s;text-transform:uppercase;letter-spacing:0.8px;"
                        :style="mode === 'max'
                            ? 'background:#00C97A;border-color:#00C97A;color:#000;font-weight:700;'
                            : 'background:transparent;border-color:#1e3a26;color:#00C97A88;'">
                    Poids max
                </button>
                <button @click="mode = 'all'"
                        style="font-size:0.55rem;padding:3px 7px;border-radius:6px;border:1px solid;cursor:pointer;transition:all 0.15s;text-transform:uppercase;letter-spacing:0.8px;"
                        :style="mode === 'all'
                            ? 'background:#00C97A;border-color:#00C97A;color:#000;font-weight:700;'
                            : 'background:transparent;border-color:#1e3a26;color:#00C97A88;'">
                    Toutes les séries
                </button>
            </div>
            <!-- Min / Max -->
            <div style="display:flex;gap:10px;">
                <span style="font-size:0.62rem;color:#555;">
                    Min <span style="color:#888;font-weight:600;">{{ chartData.minW }} kg</span>
                </span>
                <span style="font-size:0.62rem;color:#555;">
                    Max <span style="color:#00C97A;font-weight:600;">{{ chartData.maxW }} kg</span>
                </span>
            </div>
        </div>

        <svg :viewBox="`0 0 ${W} ${H}`" style="width:100%;display:block;overflow:visible;">
            <defs>
                <linearGradient id="pgGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"   stop-color="#00C97A" stop-opacity="0.2"/>
                    <stop offset="100%" stop-color="#00C97A" stop-opacity="0"/>
                </linearGradient>
            </defs>

            <!-- Ligne de base -->
            <line x1="0" :y1="H - 2" :x2="W" :y2="H - 2" stroke="#1e1e1e" stroke-width="1"/>

            <!-- Aire -->
            <polygon :points="chartData.areaPoints" fill="url(#pgGrad)"/>

            <!-- Courbe -->
            <polyline :points="chartData.polylinePoints"
                      fill="none" stroke="#00C97A" stroke-width="2"
                      stroke-linejoin="round" stroke-linecap="round"/>

            <!-- Points -->
            <circle v-for="(d, i) in chartData.dots" :key="i"
                    :cx="d.x" :cy="d.y" r="3"
                    fill="#00C97A" stroke="#111" stroke-width="2"/>

            <!-- Label dernier point -->
            <text :x="chartData.last.x" :y="chartData.last.y - 7"
                  fill="#00C97A" font-size="9" font-weight="bold" text-anchor="middle">
                {{ chartData.last.weight }} kg<tspan v-if="mode === 'all' && chartData.last.reps"> × {{ chartData.last.reps }}</tspan>
            </text>

            <!-- Dates premier / dernier -->
            <text :x="chartData.first.x" :y="H + 1"
                  fill="#333" font-size="8" text-anchor="middle" dominant-baseline="hanging">
                {{ fmtDate(chartData.first.date) }}
            </text>
            <text :x="chartData.last.x" :y="H + 1"
                  fill="#555" font-size="8" text-anchor="middle" dominant-baseline="hanging">
                {{ fmtDate(chartData.last.date) }}
            </text>
        </svg>
    </div>
</template>
