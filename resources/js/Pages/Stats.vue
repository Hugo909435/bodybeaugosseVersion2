<script setup>
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:               Object,
    empty:              Boolean,
    sessionsByWeek:     Array,
    personalRecords:    Array,
    topExercises:       Array,
    avgDuration:        Number,
    totalSessions:      Number,
    muscleDistribution: Array,
    comparisonData:     Array,
});

// ── Onglets internes ──────────────────────────────────────────
const tab = ref('overview'); // overview | muscles | records | compare

// ── Helpers formatage ─────────────────────────────────────────
function fmtVol(v) {
    if (!v) return '0 kg';
    if (v >= 1000000) return `${(v / 1000000).toFixed(1)} MT`;
    if (v >= 1000)    return `${(v / 1000).toFixed(1)} T`;
    return `${Math.round(v)} kg`;
}
function fmtDate(d) {
    if (!d) return '';
    return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}
function thisMonthLabel() {
    return new Date().toLocaleDateString('fr-FR', { month: 'long' });
}
function lastMonthLabel() {
    const d = new Date(); d.setMonth(d.getMonth() - 1);
    return d.toLocaleDateString('fr-FR', { month: 'long' });
}

// ── Sessions/semaine ──────────────────────────────────────────
const maxWeekCount = computed(() => Math.max(...(props.sessionsByWeek ?? []).map(w => w.count), 1));

// ── Donut musculaire ──────────────────────────────────────────
const PIE_COLORS = ['#E8372A','#1A6EFF','#00C97A','#FF8C00','#9B59B6','#00BCD4','#FFD700','#FF69B4'];

function polarXY(cx, cy, r, deg) {
    const rad = deg * Math.PI / 180;
    return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
}
function arcDonut(cx, cy, ro, ri, a1, a2) {
    if (a2 - a1 >= 360) a2 = a1 + 359.9;
    const s  = polarXY(cx, cy, ro, a1), e  = polarXY(cx, cy, ro, a2);
    const si = polarXY(cx, cy, ri, a1), ei = polarXY(cx, cy, ri, a2);
    const lg = (a2 - a1 > 180) ? 1 : 0;
    return [
        `M${s.x.toFixed(2)} ${s.y.toFixed(2)}`,
        `A${ro} ${ro} 0 ${lg} 1 ${e.x.toFixed(2)} ${e.y.toFixed(2)}`,
        `L${ei.x.toFixed(2)} ${ei.y.toFixed(2)}`,
        `A${ri} ${ri} 0 ${lg} 0 ${si.x.toFixed(2)} ${si.y.toFixed(2)} Z`,
    ].join(' ');
}
const pieSegments = computed(() => {
    const data  = (props.muscleDistribution ?? []).slice(0, 8);
    const total = data.reduce((s, d) => s + d.volume, 0);
    if (!total) return [];
    let angle = -90;
    return data.map((d, i) => {
        const span = (d.volume / total) * 360;
        const path = arcDonut(50, 50, 42, 24, angle, angle + span - 0.5);
        angle += span;
        return { ...d, path, color: PIE_COLORS[i % PIE_COLORS.length] };
    });
});

// ── Comparaison ───────────────────────────────────────────────
const compareId = ref(props.comparisonData?.[0]?.exercise_id ?? null);
const compareEx = computed(() => (props.comparisonData ?? []).find(d => d.exercise_id === compareId.value));
const compareMax = computed(() => Math.max(compareEx.value?.current ?? 0, compareEx.value?.previous ?? 0, 1));
function pctDelta() {
    if (!compareEx.value) return null;
    const { current, previous } = compareEx.value;
    if (!previous) return current > 0 ? '+∞' : null;
    const d = Math.round((current - previous) / previous * 100);
    return d >= 0 ? `+${d}%` : `${d}%`;
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ══════════ EMPTY STATE ══════════ -->
        <div v-if="empty" style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:60vh;gap:16px;text-align:center;">
            <div style="font-size:3rem;">📊</div>
            <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;">Pas encore de données</p>
            <p style="color:#555;font-size:0.85rem;max-width:260px;line-height:1.6;">
                Effectue et termine une première séance pour voir tes statistiques.
            </p>
        </div>

        <!-- ══════════ CONTENT ══════════ -->
        <template v-else>

            <!-- Titre page -->
            <div style="margin-bottom:20px;">
                <p style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:4px;">Progression</p>
                <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:3px;line-height:1;">STATISTIQUES</h1>
            </div>

            <!-- ── Onglets internes ────────────────────────────── -->
            <div style="display:flex;gap:6px;margin-bottom:20px;overflow-x:auto;-webkit-overflow-scrolling:touch;">
                <button v-for="t in [
                    { key:'overview', label:'Vue d\'ensemble' },
                    { key:'muscles',  label:'Muscles' },
                    { key:'records',  label:'Records' },
                    { key:'compare',  label:'Comparer' },
                ]" :key="t.key"
                    @click="tab = t.key"
                    style="white-space:nowrap;padding:8px 16px;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                    :style="tab === t.key
                        ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                        : 'background:transparent;border-color:#222;color:#555;'">
                    {{ t.label }}
                </button>
            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : VUE D'ENSEMBLE
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'overview'">

                <!-- Chips quick stats -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;">
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px;">
                        <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Séances totales</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;color:#F0F0F0;">{{ totalSessions }}</div>
                    </div>
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px;">
                        <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Durée moyenne</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;color:#F0F0F0;">{{ avgDuration }}<span style="font-size:0.9rem;margin-left:3px;color:#888;">min</span></div>
                    </div>
                </div>

                <!-- ── Séances par semaine ────────────────────── -->
                <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Séances / semaine (12 semaines)</div>
                    <div style="display:flex;align-items:flex-end;gap:5px;height:72px;">
                        <div v-for="w in sessionsByWeek" :key="w.label"
                             style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                            <div style="width:100%;border-radius:4px 4px 0 0;min-height:3px;transition:height 0.4s;"
                                 :style="`height:${maxWeekCount > 0 ? Math.max(3, Math.round((w.count/maxWeekCount)*56)) : 3}px;background:${w.count ? '#00C97A' : '#1e1e1e'};`">
                            </div>
                            <span style="font-size:0.48rem;color:#444;white-space:nowrap;">{{ w.label }}</span>
                        </div>
                    </div>
                </div>

                <!-- ── Top 5 exercices ───────────────────────── -->
                <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Top 5 exercices</div>
                    <div v-if="!topExercises?.length" style="color:#444;font-size:0.78rem;">Aucune donnée.</div>
                    <div v-else style="display:flex;flex-direction:column;gap:10px;">
                        <div v-for="(ex, i) in topExercises" :key="i">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <span style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#333;min-width:16px;">{{ i + 1 }}</span>
                                    <span style="font-size:0.85rem;font-weight:600;">{{ ex.name }}</span>
                                </div>
                                <span style="font-size:0.72rem;color:#555;">{{ ex.count }}×</span>
                            </div>
                            <div style="height:5px;background:#1a1a1a;border-radius:3px;overflow:hidden;">
                                <div style="height:100%;border-radius:3px;transition:width 0.6s;"
                                     :style="`width:${Math.round(ex.count/topExercises[0].count*100)}%;background:${PIE_COLORS[i]}`">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : MUSCLES
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'muscles'">

                <!-- Donut pie -->
                <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Répartition musculaire</div>
                    <div v-if="!pieSegments.length" style="color:#444;font-size:0.78rem;">Aucune donnée (ajoute des muscles à tes exercices).</div>
                    <div v-else style="display:flex;align-items:center;gap:16px;">
                        <!-- Donut SVG -->
                        <svg viewBox="0 0 100 100" style="width:120px;height:120px;flex-shrink:0;">
                            <path v-for="seg in pieSegments" :key="seg.muscle"
                                  :d="seg.path" :fill="seg.color"/>
                            <circle cx="50" cy="50" r="22" fill="#161616"/>
                        </svg>
                        <!-- Légende -->
                        <div style="flex:1;display:flex;flex-direction:column;gap:7px;min-width:0;">
                            <div v-for="seg in pieSegments" :key="seg.muscle"
                                 style="display:flex;align-items:center;gap:8px;">
                                <div style="width:8px;height:8px;border-radius:2px;flex-shrink:0;"
                                     :style="`background:${seg.color}`"></div>
                                <span style="font-size:0.78rem;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ seg.muscle }}</span>
                                <span style="font-size:0.72rem;color:#555;flex-shrink:0;">{{ seg.percentage }}%</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : RECORDS
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'records'">
                <div style="margin-bottom:14px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:4px;">Records personnels</div>
                    <p style="font-size:0.78rem;color:#444;">Meilleur poids jamais soulevé pour chaque exercice.</p>
                </div>

                <div v-if="!personalRecords?.length" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:24px;text-align:center;">
                    <div style="font-size:2rem;margin-bottom:10px;">🏆</div>
                    <p style="color:#444;font-size:0.82rem;">Aucun record pour l'instant.</p>
                </div>

                <div v-else style="display:flex;flex-direction:column;gap:10px;">
                    <div v-for="pr in personalRecords" :key="pr.exercise_id"
                         class="pr-card"
                         style="background:#161616;border:1px solid #2a2000;border-radius:14px;padding:16px;display:flex;align-items:center;gap:14px;">
                        <!-- Trophée -->
                        <div style="font-size:1.8rem;flex-shrink:0;">🏆</div>
                        <!-- Infos -->
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:0.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ pr.name }}</div>
                            <div style="font-size:0.72rem;color:#555;margin-top:2px;">{{ fmtDate(pr.date) }}</div>
                        </div>
                        <!-- PR valeur -->
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:1px;color:#FFD700;line-height:1;">{{ pr.weight }} kg</div>
                            <div style="font-size:0.68rem;color:#555;">× {{ pr.reps }} reps</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : COMPARER
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'compare'">
                <div style="margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:4px;">Comparaison de périodes</div>
                    <p style="font-size:0.78rem;color:#444;">Volume réalisé ce mois-ci vs le mois dernier.</p>
                </div>

                <div v-if="!comparisonData?.length" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:24px;text-align:center;">
                    <p style="color:#444;font-size:0.82rem;">Pas encore assez de données pour comparer.</p>
                </div>

                <template v-else>
                    <!-- Sélecteur exercice -->
                    <select v-model="compareId"
                            style="width:100%;background:#161616;border:1.5px solid #2a2a2a;border-radius:12px;padding:13px 14px;font-size:15px;color:#F0F0F0;margin-bottom:16px;outline:none;cursor:pointer;">
                        <option v-for="d in comparisonData" :key="d.exercise_id" :value="d.exercise_id">{{ d.name }}</option>
                    </select>

                    <!-- Comparaison barres -->
                    <div v-if="compareEx" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:20px;">

                        <!-- Delta badge -->
                        <div v-if="pctDelta()" style="text-align:center;margin-bottom:20px;">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;"
                                  :style="(compareEx.current >= compareEx.previous) ? 'color:#00C97A' : 'color:#E8372A'">
                                {{ pctDelta() }}
                            </span>
                            <span style="font-size:0.72rem;color:#555;margin-left:6px;">vs mois précédent</span>
                        </div>

                        <!-- Barres côte à côte -->
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <!-- Ce mois -->
                            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
                                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;">{{ thisMonthLabel() }}</div>
                                <div style="width:100%;height:120px;background:#111;border-radius:8px;display:flex;align-items:flex-end;padding:4px;overflow:hidden;">
                                    <div style="width:100%;border-radius:6px;transition:height 0.6s;background:#00C97A;"
                                         :style="`height:${Math.round((compareEx.current/compareMax)*100)}%;min-height:${compareEx.current?4:0}px;`"></div>
                                </div>
                                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:1px;color:#00C97A;">{{ fmtVol(compareEx.current) }}</div>
                            </div>
                            <!-- Mois dernier -->
                            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
                                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;">{{ lastMonthLabel() }}</div>
                                <div style="width:100%;height:120px;background:#111;border-radius:8px;display:flex;align-items:flex-end;padding:4px;overflow:hidden;">
                                    <div style="width:100%;border-radius:6px;transition:height 0.6s;background:#444;"
                                         :style="`height:${Math.round((compareEx.previous/compareMax)*100)}%;min-height:${compareEx.previous?4:0}px;`"></div>
                                </div>
                                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:1px;color:#888;">{{ fmtVol(compareEx.previous) }}</div>
                            </div>
                        </div>

                        <!-- Détail texte -->
                        <div style="margin-top:14px;padding-top:12px;border-top:1px solid #1a1a1a;font-size:0.78rem;color:#555;text-align:center;line-height:1.6;">
                            <span style="color:#F0F0F0;">{{ compareEx.name }}</span> —
                            <span style="color:#00C97A;">{{ fmtVol(compareEx.current) }}</span> ce mois vs
                            <span style="color:#888;">{{ fmtVol(compareEx.previous) }}</span> le mois dernier
                        </div>
                    </div>
                </template>
            </div>

        </template>

    </AppLayout>
</template>

<style scoped>
@keyframes prGlow {
    0%, 100% { box-shadow: 0 0 6px rgba(255,215,0,0.2), 0 0 0 1px #2a2000; }
    50%       { box-shadow: 0 0 18px rgba(255,215,0,0.5), 0 0 0 1px #554400; }
}
.pr-card { animation: prGlow 2.5s ease-in-out infinite; }
select option { background: #161616; }
</style>
