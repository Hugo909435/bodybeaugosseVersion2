<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BodyMap from '@/Components/BodyMap.vue';

const props = defineProps({
    log:               Object,
    user:              Object,
    durationMinutes:   Number,
    durationFormatted: String,
    totalVolume:       Number,
    completedSets:     Number,
    muscles:           Array,
    musclesByExercise: Object,
    personalRecords:   Array,
    trainingScore:     Object,
});

const showScoreInfo = ref(false);

// Même logique que Active.vue : nb d'exercices distincts par muscle (séries faites)
const muscleIntensity = computed(() => {
    const result = {};
    for (const ex of props.log.exercises ?? []) {
        const doneSets = countDoneSets(ex);
        if (!doneSets) continue;
        for (const muscle of props.musclesByExercise?.[ex.exercise_id] ?? []) {
            result[muscle] = (result[muscle] ?? 0) + 1;
        }
    }
    return result;
});

const sessionColor = computed(() => props.log.session?.color ?? '#00C97A');

// ── Training score helpers ──────────────────────────────────────────────────
const detail = computed(() => props.trainingScore?.detail ?? null);

function isNumeric(v) {
    return v !== null && v !== '' && !isNaN(v);
}
function isSetDone(s) {
    if (!s) return false;
    const val = s.done;
    return val === true || val === 1 || val === '1' || val === 'true';
}
function countDoneSets(ex) {
    return (ex.sets ?? []).filter(isSetDone).length;
}

// Raw points out of 30 computed from sub-scores in detail
const rawScore = computed(() => {
    const d = detail.value;
    if (!d) return null;
    return (d.execution ?? 0) + (d.volume ?? 0) + (d.intensity ?? 0) + (d.progression ?? 0) + (d.quality ?? 0);
});

const globalScoreLabel = computed(() => {
    const s = props.trainingScore?.score ?? null; // 0-100
    if (s == null) return null;
    if (s >= 85) return 'Très bonne séance';
    if (s >= 65) return 'Bonne séance';
    if (s >= 45) return 'Séance correcte';
    return 'Séance difficile';
});

const globalScoreColor = computed(() => {
    const s = props.trainingScore?.score ?? null; // 0-100
    if (s == null) return '#555';
    if (s >= 85) return '#00C97A';
    if (s >= 65) return '#A78BFA';
    if (s >= 45) return '#FF9500';
    return '#FF4444';
});

const subscores = computed(() => {
    const d = detail.value;
    if (!d) return [];
    return [
        { key: 'execution',   label: 'Séance complétée', weight: 10, score: d.execution,   interp: d.labels?.execution   ?? '' },
        { key: 'volume',      label: 'Volume atteint',   weight: 5,  score: d.volume,      interp: d.labels?.volume      ?? '' },
        { key: 'intensity',   label: 'Effort (RPE)',     weight: 5,  score: d.intensity,   interp: d.labels?.intensity   ?? '' },
        { key: 'progression', label: 'Progression',      weight: 5,  score: d.progression, interp: d.labels?.progression ?? '' },
        { key: 'quality',     label: 'Discipline',       weight: 5,  score: d.quality,     interp: d.labels?.quality     ?? '' },
    ];
});

function subscore_color(score, weight) {
    if (score == null || weight == null) return '#555';
    const pct = score / weight;
    if (pct >= 0.85) return '#00C97A';
    if (pct >= 0.65) return '#A78BFA';
    if (pct >= 0.40) return '#FF9500';
    return '#FF4444';
}

function fmtVolume(v) {
    if (!v) return '0 kg';
    if (v >= 1000) return `${(v / 1000).toFixed(2)} T`;
    return `${v} kg`;
}

const sessionDate = computed(() => {
    if (!props.log.started_at) return '';
    return new Date(props.log.started_at).toLocaleDateString('fr-FR', {
        weekday: 'long', day: '2-digit', month: 'long', year: 'numeric',
    });
});
</script>

<template>
    <AppLayout :user="user">

        <!-- ── En-tête ──────────────────────────────────────── -->
        <div style="text-align:center;padding:28px 0 24px;">

            <div class="check-circle"
                 style="width:72px;height:72px;border-radius:50%;margin:0 auto 18px;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:900;"
                 :style="`background:${sessionColor}22;border:2px solid ${sessionColor}55;color:${sessionColor}`">
                ✓
            </div>

            <p style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:6px;">
                Séance terminée
            </p>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:3px;line-height:1;margin-bottom:6px;">
                {{ log.session?.name ?? 'Séance' }}
            </h1>
            <p style="font-size:0.75rem;color:#444;text-transform:capitalize;">
                {{ sessionDate }}
            </p>
        </div>

        <!-- ── Stats 2×2 ──────────────────────────────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;">

            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px 16px;">
                <div style="font-size:0.57rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Durée</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;line-height:1;"
                     :style="`color:${sessionColor}`">
                    {{ durationFormatted }}
                </div>
            </div>

            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px 16px;">
                <div style="font-size:0.57rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Volume total</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;line-height:1;color:#F0F0F0;">
                    {{ fmtVolume(totalVolume) }}
                </div>
            </div>

            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px 16px;">
                <div style="font-size:0.57rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Séries faites</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;line-height:1;color:#F0F0F0;">
                    {{ completedSets }}
                </div>
            </div>

            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px 16px;">
                <div style="font-size:0.57rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Exercices</div>
                <div style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px;line-height:1;color:#F0F0F0;">
                    {{ log.exercises?.length ?? 0 }}
                </div>
            </div>
        </div>

        <!-- ── Nouveaux PRs ───────────────────────────────────── -->
        <div v-if="personalRecords.length > 0" style="margin-bottom:20px;">
            <div style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:10px;">
                Records personnels 🏆
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div v-for="pr in personalRecords" :key="pr.exercise_name"
                     style="background:#1a1400;border:1.5px solid #FFD70044;border-radius:14px;padding:14px 16px;display:flex;align-items:center;gap:12px;">

                    <div style="font-size:1.5rem;flex-shrink:0;">🏆</div>

                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ pr.exercise_name }}
                        </div>
                        <div style="font-size:0.67rem;color:#555;margin-top:2px;">
                            {{ pr.old_weight > 0 ? `Avant : ${pr.old_weight} kg` : 'Premier record !' }}
                        </div>
                    </div>

                    <div style="text-align:right;flex-shrink:0;">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:1px;color:#FFD700;line-height:1;">
                            {{ pr.new_weight }} kg
                        </div>
                        <div v-if="pr.old_weight > 0"
                             style="font-size:0.65rem;color:#00C97A;font-weight:700;">
                            +{{ (pr.new_weight - pr.old_weight).toFixed(1) }} kg
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Muscles travaillés ─────────────────────────────── -->
        <div v-if="muscles.length > 0" style="margin-bottom:20px;">
            <div style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:10px;">
                Muscles travaillés
            </div>
            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px 16px;">
                <BodyMap :muscleIntensity="muscleIntensity" />
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;">
                    <span v-for="muscle in muscles" :key="muscle"
                          style="font-size:0.7rem;font-weight:600;padding:5px 13px;border-radius:50px;text-transform:uppercase;letter-spacing:0.8px;"
                          :style="`background:${sessionColor}18;color:${sessionColor};border:1px solid ${sessionColor}33;`">
                        {{ muscle }}
                    </span>
                </div>
            </div>
        </div>

        <!-- ── Score entraînement ───────────────────────────────── -->
        <div v-if="trainingScore" style="margin-bottom:20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                <div style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;">
                    Score entraînement
                </div>
                <button @click="showScoreInfo = true"
                        style="background:none;border:1px solid #333;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;color:#555;font-size:0.65rem;cursor:pointer;padding:0;">
                    i
                </button>
            </div>

            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px 16px;">

                <!-- Score global -->
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                    <div style="width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-direction:column;flex-shrink:0;"
                         :style="`background:${globalScoreColor}15;border:2px solid ${globalScoreColor}44;`">
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;line-height:1;"
                             :style="`color:${globalScoreColor}`">
                            {{ rawScore ?? trainingScore.score }}
                        </div>
                        <div style="font-size:0.5rem;color:#555;letter-spacing:0.5px;">{{ rawScore != null ? '/30' : '/100' }}</div>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;"
                             :style="`color:${globalScoreColor}`">
                            {{ globalScoreLabel }}
                        </div>
                        <div v-if="detail?.summary_text" style="font-size:0.75rem;color:#888;line-height:1.4;">
                            {{ detail.summary_text }}
                        </div>
                    </div>
                </div>

                <!-- Points forts / Points faibles -->
                <div v-if="detail?.strengths?.length || detail?.weaknesses?.length"
                     style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;">
                    <div v-if="detail?.strengths?.length"
                         style="background:#00C97A0D;border:1px solid #00C97A22;border-radius:10px;padding:10px;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1px;color:#00C97A;margin-bottom:6px;font-weight:700;">
                            Points forts
                        </div>
                        <div v-for="s in detail.strengths" :key="s"
                             style="font-size:0.7rem;color:#ccc;margin-bottom:3px;display:flex;align-items:flex-start;gap:5px;">
                            <span style="color:#00C97A;margin-top:1px;flex-shrink:0;">✓</span>{{ s }}
                        </div>
                    </div>
                    <div v-if="detail?.weaknesses?.length"
                         style="background:#FF44440D;border:1px solid #FF444422;border-radius:10px;padding:10px;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1px;color:#FF6666;margin-bottom:6px;font-weight:700;">
                            À améliorer
                        </div>
                        <div v-for="w in detail.weaknesses" :key="w"
                             style="font-size:0.7rem;color:#ccc;margin-bottom:3px;display:flex;align-items:flex-start;gap:5px;">
                            <span style="color:#FF6666;margin-top:1px;flex-shrink:0;">↑</span>{{ w }}
                        </div>
                    </div>
                </div>

                <!-- Détail sous-scores -->
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <div v-for="sub in subscores" :key="sub.key"
                         style="display:flex;align-items:center;gap:10px;">
                        <div style="width:88px;font-size:0.62rem;color:#666;flex-shrink:0;text-align:right;">
                            {{ sub.label }}
                        </div>
                        <div style="flex:1;height:5px;background:#1e1e1e;border-radius:3px;overflow:hidden;">
                            <div style="height:100%;border-radius:3px;transition:width 0.5s ease;"
                                 :style="`width:${sub.score != null ? (sub.score / sub.weight * 100) : 0}%;background:${subscore_color(sub.score, sub.weight)};`"></div>
                        </div>
                        <div style="width:28px;text-align:right;font-size:0.62rem;font-weight:700;flex-shrink:0;"
                             :style="`color:${subscore_color(sub.score, sub.weight)}`">
                            {{ sub.score ?? '–' }}/{{ sub.weight }}
                        </div>
                        <div style="width:72px;font-size:0.6rem;color:#555;flex-shrink:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                             :title="sub.interp">
                            {{ sub.interp }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Modal info score ───────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showScoreInfo"
                 @click.self="showScoreInfo = false"
                 style="position:fixed;inset:0;background:#000000CC;z-index:1000;display:flex;align-items:flex-end;justify-content:center;">
                <div style="background:#111;border-radius:20px 20px 0 0;padding:24px 20px calc(32px + env(safe-area-inset-bottom,0px));width:100%;max-width:480px;max-height:88vh;overflow-y:auto;">

                    <!-- Poignée + titre -->
                    <div style="width:36px;height:4px;background:#333;border-radius:2px;margin:0 auto 20px;"></div>
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:6px;">
                        <div>
                            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;color:#F0F0F0;line-height:1;">
                                Le score entraînement
                            </div>
                            <div style="font-size:0.7rem;color:#555;margin-top:3px;">
                                Noté sur <strong style="color:#888;">30 points</strong> · 5 critères
                            </div>
                        </div>
                        <button @click="showScoreInfo = false"
                                style="background:none;border:none;color:#444;font-size:1.2rem;cursor:pointer;padding:0;flex-shrink:0;margin-top:2px;">✕</button>
                    </div>

                    <!-- Accroche -->
                    <div style="background:#1a1a1a;border-radius:12px;padding:13px 14px;margin:14px 0 16px;">
                        <p style="font-size:0.75rem;color:#aaa;line-height:1.6;margin:0;">
                            Ce score ne mesure pas <em>si</em> tu t'es entraîné —
                            il mesure <strong style="color:#F0F0F0;">à quel point ta séance était de qualité</strong>.
                            Un score faible n'est pas une punition : c'est une piste pour mieux cibler ce qui peut progresser.
                        </p>
                    </div>

                    <!-- 5 critères -->
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#444;margin-bottom:10px;">
                        Les 5 critères
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;">

                        <div style="display:flex;align-items:flex-start;gap:12px;background:#161616;border-radius:11px;padding:12px 13px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:#00C97A18;border:1px solid #00C97A33;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;">
                                ✓
                            </div>
                            <div>
                                <div style="font-size:0.75rem;font-weight:700;color:#F0F0F0;margin-bottom:2px;">
                                    Séance complétée
                                    <span style="font-weight:400;color:#444;font-size:0.65rem;"> — 10 pts</span>
                                </div>
                                <div style="font-size:0.68rem;color:#666;line-height:1.45;">
                                    As-tu suivi le plan prévu ? Mesure le ratio
                                    <strong style="color:#888;">séries faites / séries prévues</strong>.
                                    C'est le critère principal — le plus important des cinq.
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:flex-start;gap:12px;background:#161616;border-radius:11px;padding:12px 13px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:#A78BFA18;border:1px solid #A78BFA33;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;">
                                ▲
                            </div>
                            <div>
                                <div style="font-size:0.75rem;font-weight:700;color:#F0F0F0;margin-bottom:2px;">
                                    Volume atteint
                                    <span style="font-weight:400;color:#444;font-size:0.65rem;"> — 5 pts</span>
                                </div>
                                <div style="font-size:0.68rem;color:#666;line-height:1.45;">
                                    As-tu soulevé autant que d'habitude ? Compare la charge totale
                                    <strong style="color:#888;">(poids × reps)</strong> de cette séance
                                    à ta moyenne sur tes 3 dernières séances du même type.
                                    Tu peux avoir fait toutes tes séries et quand même avoir un volume en dessous
                                    si les charges étaient plus légères.
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:flex-start;gap:12px;background:#161616;border-radius:11px;padding:12px 13px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:#FF950018;border:1px solid #FF950033;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;">
                                🔥
                            </div>
                            <div>
                                <div style="font-size:0.75rem;font-weight:700;color:#F0F0F0;margin-bottom:2px;">
                                    Effort ressenti
                                    <span style="font-weight:400;color:#444;font-size:0.65rem;"> — 5 pts</span>
                                </div>
                                <div style="font-size:0.68rem;color:#666;line-height:1.45;">
                                    Basé sur le RPE que tu as noté à la fin de la séance (1 = très léger, 10 = maximum).
                                    C'est <strong style="color:#aaa;">ton ressenti qui compte</strong>, pas le poids soulevé.
                                    Si tu ne renseignes pas le RPE, un score partiel est attribué.
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:flex-start;gap:12px;background:#161616;border-radius:11px;padding:12px 13px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:#38BDF818;border:1px solid #38BDF833;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;">
                                📈
                            </div>
                            <div>
                                <div style="font-size:0.75rem;font-weight:700;color:#F0F0F0;margin-bottom:2px;">
                                    Progression
                                    <span style="font-weight:400;color:#444;font-size:0.65rem;"> — 5 pts</span>
                                </div>
                                <div style="font-size:0.68rem;color:#666;line-height:1.45;">
                                    Est-ce que tu as fait plus que la dernière fois (même type de séance) ?
                                    Une progression de 5 % du volume total suffit pour le score maximum.
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:flex-start;gap:12px;background:#161616;border-radius:11px;padding:12px 13px;">
                            <div style="width:32px;height:32px;border-radius:8px;background:#ffffff0a;border:1px solid #ffffff14;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;">
                                ⚖️
                            </div>
                            <div>
                                <div style="font-size:0.75rem;font-weight:700;color:#F0F0F0;margin-bottom:2px;">
                                    Discipline
                                    <span style="font-weight:400;color:#444;font-size:0.65rem;"> — 5 pts</span>
                                </div>
                                <div style="font-size:0.68rem;color:#666;line-height:1.45;">
                                    Une synthèse globale des 4 autres critères. Récompense la constance :
                                    une séance équilibrée sur tous les axes vaut plus qu'une séance
                                    excellente sur un seul point.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Note de bas -->
                    <div style="margin-top:16px;padding:12px 14px;border-radius:11px;border:1px solid #1e1e1e;text-align:center;">
                        <div style="font-size:0.65rem;color:#444;line-height:1.5;">
                            Un score faible indique ce qui a limité ta séance —
                            pas ce que tu as mal fait.<br>
                            <span style="color:#555;">Utilise-le pour progresser, pas pour te juger.</span>
                        </div>
                    </div>

                </div>
            </div>
        </Teleport>

        <!-- ── Exercices réalisés ─────────────────────────────── -->
        <div style="margin-bottom:28px;">
            <div style="font-size:0.62rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:10px;">
                Détail des exercices
            </div>
            <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;overflow:hidden;">
                <div v-for="(ex, idx) in log.exercises" :key="ex.id"
                     style="padding:14px 16px;"
                     :style="idx > 0 ? 'border-top:1px solid #1a1a1a;' : ''">

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                        <span style="font-weight:700;font-size:0.88rem;">{{ ex.exercise_name }}</span>
                        <span style="font-size:0.68rem;color:#555;">
                            {{ countDoneSets(ex) }}/{{ ex.sets?.length ?? 0 }} séries
                        </span>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <span v-for="s in (ex.sets?.filter(isSetDone) ?? [])" :key="s.set"
                               style="font-size:0.72rem;background:#111;border:1px solid #1a1a1a;border-radius:8px;padding:5px 10px;color:#888;">
                            <span v-if="s.weight" style="color:#F0F0F0;font-weight:600;">{{ s.weight }} kg</span>
                            <span style="color:#333;margin:0 2px;">×</span>
                            <span style="color:#F0F0F0;font-weight:600;">{{ s.reps }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Bouton retour ──────────────────────────────────── -->
        <Link href="/"
              style="display:block;width:100%;text-align:center;padding:16px;border-radius:16px;font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:3px;text-decoration:none;margin-bottom:16px;"
              :style="`background:${sessionColor};color:#000;box-shadow:0 6px 24px ${sessionColor}44;`">
            RETOUR À L'ACCUEIL
        </Link>

    </AppLayout>
</template>

<style scoped>
.check-circle {
    animation: checkIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}
@keyframes checkIn {
    from { transform: scale(0.4); opacity: 0; }
    to   { transform: scale(1);   opacity: 1; }
}
</style>
