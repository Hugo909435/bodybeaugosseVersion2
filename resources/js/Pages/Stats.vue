<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BodyMap from '@/Components/BodyMap.vue';

const props = defineProps({
    user:               Object,
    empty:              Boolean,
    sessionsByWeek:     Array,
    personalRecords:    Array,
    topExercises:       Array,
    avgDuration:        Number,
    totalSessions:      Number,
    muscleDistribution: Array,
    muscleBySession:    Array,
    comparisonData:     Object, // { week: [], month: [], year: [] }
    sessionHistory:     Array,
    bodyWeights:        Array,
    todayWeight:        Number,
});

// ── Onglets internes ──────────────────────────────────────────
const tab = ref('overview'); // overview | muscles | records | compare | history | weight

// ── Suivi poids ───────────────────────────────────────────────
const weightForm = useForm({ weight: props.todayWeight ?? '' });

function saveWeight() {
    weightForm.post('/body-weights', { preserveScroll: true });
}
function deleteWeight(id) {
    router.delete(`/body-weights/${id}`, { preserveScroll: true });
}
const deleteSessionPrompt = ref({ open: false, id: null });
function openDeleteSession(id) { deleteSessionPrompt.value = { open: true, id }; }
function cancelDeleteSession() { deleteSessionPrompt.value = { open: false, id: null }; }
function confirmDeleteSession() {
    const id = deleteSessionPrompt.value.id;
    if (!id) return;
    router.delete(`/workout-logs/${id}`, {
        preserveScroll: true,
        onFinish: () => deleteSessionPrompt.value = { open: false, id: null },
    });
}

// SVG line chart (W×H viewport = 300×100)
const CHART_W = 300;
const CHART_H = 80;
const chartPoints = computed(() => {
    const data = props.bodyWeights ?? [];
    if (data.length < 1) return { points: '', dots: [], minW: 0, maxW: 0, first: null, last: null };
    const weights = data.map(d => d.weight);
    const minW    = Math.min(...weights) - 1;
    const maxW    = Math.max(...weights) + 1;
    const n       = data.length;
    const pts     = data.map((d, i) => {
        const x = n === 1 ? CHART_W / 2 : Math.round((i / (n - 1)) * (CHART_W - 20) + 10);
        const y = Math.round(CHART_H - ((d.weight - minW) / (maxW - minW)) * (CHART_H - 16) - 8);
        return { x, y, ...d };
    });
    return {
        points: pts.map(p => `${p.x},${p.y}`).join(' '),
        dots:   pts,
        minW:   Math.min(...weights),
        maxW:   Math.max(...weights),
        first:  data[0],
        last:   data[data.length - 1],
    };
});

// ── Groupement historique par mois ────────────────────────────
const historyByMonth = computed(() => {
    const groups = {};
    for (const s of props.sessionHistory ?? []) {
        const d     = new Date(s.date);
        const key   = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        const label = d.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
        if (!groups[key]) groups[key] = { label, sessions: [] };
        groups[key].sessions.push(s);
    }
    return Object.values(groups);
});

// ── Historique: vue liste/calendrier dans le meme onglet ─────
const historyView = ref('list'); // list | calendar

function monthKeyFromDateStr(dateStr) {
    const d = new Date(dateStr);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}
function monthDateFromKey(key) {
    const [y, m] = (key ?? '').split('-').map(Number);
    if (!y || !m) return new Date();
    return new Date(y, m - 1, 1);
}

const initialHistoryMonth = (() => {
    const firstDate = props.sessionHistory?.[0]?.date;
    if (firstDate) return monthKeyFromDateStr(firstDate);
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
})();

const historyMonth = ref(initialHistoryMonth);

const historyMonthLabel = computed(() =>
    monthDateFromKey(historyMonth.value).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' })
);

function shiftHistoryMonth(delta) {
    const d = monthDateFromKey(historyMonth.value);
    d.setMonth(d.getMonth() + delta);
    historyMonth.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

const historySessionsInMonth = computed(() =>
    (props.sessionHistory ?? []).filter(s => monthKeyFromDateStr(s.date) === historyMonth.value)
);

const historyDotsByDate = computed(() => {
    const map = {};
    for (const s of historySessionsInMonth.value) {
        if (!map[s.date]) map[s.date] = [];
        if (!map[s.date].includes(s.color)) map[s.date].push(s.color);
    }
    return map;
});

const historyCalendarCells = computed(() => {
    const d = monthDateFromKey(historyMonth.value);
    const year = d.getFullYear();
    const month = d.getMonth();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7; // lundi = 0

    const cells = [];
    for (let i = 0; i < firstWeekday; i++) cells.push({ key: `empty-start-${i}`, empty: true });
    for (let day = 1; day <= daysInMonth; day++) {
        const dateKey = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        cells.push({
            key: dateKey,
            empty: false,
            day,
            dots: historyDotsByDate.value[dateKey] ?? [],
        });
    }
    const trailing = (7 - (cells.length % 7)) % 7;
    for (let i = 0; i < trailing; i++) cells.push({ key: `empty-end-${i}`, empty: true });
    return cells;
});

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

const MUSCLE_GROUPS = {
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
};

const muscleViewMode = ref('group'); // 'group' | 'detail' | 'neglected'

// ── Filtre par grande catégorie musculaire ─────────────────────
const MUSCLE_CATEGORIES = {
    'Haut du corps': ['Pectoraux', 'Épaules', 'Biceps', 'Avant-bras', 'Triceps', 'Grand dorsal', 'Trapèze', 'Rhomboïdes', 'Érecteurs spinaux'],
    'Bas du corps':  ['Quadriceps', 'Ischio-jambiers', 'Fessiers', 'Adducteurs', 'Abducteurs', 'Mollets'],
    'Poitrine': ['Pectoraux'],
    'Épaules':  ['Épaules'],
    'Biceps':   ['Biceps', 'Avant-bras'],
    'Triceps':  ['Triceps'],
    'Dos':      ['Grand dorsal', 'Trapèze', 'Rhomboïdes', 'Érecteurs spinaux'],
    'Jambes':   ['Quadriceps', 'Ischio-jambiers', 'Fessiers', 'Adducteurs', 'Abducteurs', 'Mollets'],
    'Core':     ['Abdominaux', 'Core'],
};

// ── Filtre par type de séance ──────────────────────────────────
const sessionMuscleFilter = ref(new Set()); // Set vide = tout, sinon session_ids actifs

function toggleSessionMuscleFilter(sessionId) {
    const next = new Set(sessionMuscleFilter.value);
    if (next.has(sessionId)) next.delete(sessionId);
    else                     next.add(sessionId);
    sessionMuscleFilter.value = next;
}

// Distribution active selon les séances sélectionnées
const activeMuscleDistribution = computed(() => {
    if (!sessionMuscleFilter.value.size) return props.muscleDistribution ?? [];
    const agg = {};
    for (const s of props.muscleBySession ?? []) {
        if (!sessionMuscleFilter.value.has(s.session_id)) continue;
        for (const d of s.muscles) {
            agg[d.muscle] = (agg[d.muscle] ?? 0) + d.volume;
        }
    }
    const total = Object.values(agg).reduce((sum, v) => sum + v, 0);
    return Object.entries(agg)
        .map(([muscle, volume]) => ({ muscle, volume, percentage: total > 0 ? Math.round(volume / total * 100) : 0 }))
        .sort((a, b) => b.volume - a.volume);
});

const muscleFilter = ref(new Set()); // Set vide = tout, sinon catégories actives

function toggleMuscleFilter(cat) {
    const next = new Set(muscleFilter.value);
    if (next.has(cat)) next.delete(cat);
    else               next.add(cat);
    muscleFilter.value = next;
}

// Noms de groupes MUSCLE_GROUPS actifs selon le filtre
const filteredGroupNames = computed(() => {
    if (!muscleFilter.value.size) return new Set(Object.keys(MUSCLE_GROUPS));
    const groups = [...muscleFilter.value].flatMap(cat => MUSCLE_CATEGORIES[cat] ?? []);
    return new Set(groups);
});

// Sous-muscles actifs selon le filtre
const filteredSubMuscles = computed(() => {
    if (!muscleFilter.value.size) return ALL_SUBMUSCLES_SET;
    const subs = [...filteredGroupNames.value].flatMap(g => MUSCLE_GROUPS[g] ?? []);
    return new Set(subs);
});

// Mapping noms DB bruts → groupe du donut (complète MUSCLE_PARENT)
const DB_TO_GROUP = {
    'Épaules':              'Épaules',
    'Épaules médianes':     'Épaules',
    'Épaules antérieures':  'Épaules',
    'Épaules postérieures': 'Épaules',
    'Pectoraux hauts':      'Pectoraux',
    'Pectoraux bas':        'Pectoraux',
    'Pectoraux internes':   'Pectoraux',
    'Triceps longs':        'Triceps',
    'Biceps longs':         'Biceps',
    'Brachial':             'Avant-bras',
    'Fléchisseurs':         'Avant-bras',
    'Dorsaux':              'Grand dorsal',
    'Dos':                  'Grand dorsal',
    'Ischios':              'Ischio-jambiers',
    'Ischios-jambiers':     'Ischio-jambiers',
    'Quadris':              'Quadriceps',
    'Abdominaux bas':       'Abdominaux',
    'Obliques':             'Abdominaux',
    'Transverse':           'Abdominaux',
    'Core':                 'Abdominaux',
    'Soléaire':             'Mollets',
};

const groupedPieData = computed(() => {
    const raw = activeMuscleDistribution.value;
    const agg = {};
    for (const d of raw) {
        const group = DB_TO_GROUP[d.muscle]
            ?? MUSCLE_PARENT[d.muscle]
            ?? (MUSCLE_GROUPS[d.muscle] ? d.muscle : null);
        if (!group || !filteredGroupNames.value.has(group)) continue;
        agg[group] = (agg[group] ?? 0) + d.volume;
    }
    const total = Object.values(agg).reduce((s, v) => s + v, 0);
    return Object.entries(agg)
        .map(([muscle, volume]) => ({ muscle, volume, percentage: Math.round((volume / total) * 100) }))
        .sort((a, b) => b.volume - a.volume);
});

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
// Distribution expandée : anciens noms groupés → sous-muscles anatomiques (pour vue Détaillée)
const expandedDistribution = computed(() => {
    const acc = {};
    for (const d of activeMuscleDistribution.value) {
        if (!d.muscle || !d.volume) continue;
        const subs = ALL_SUBMUSCLES_SET.has(d.muscle)
            ? [d.muscle]
            : expandToSubmuscles(d.muscle);
        if (!subs.length) continue;
        const share = d.volume / subs.length;
        for (const m of subs) {
            if (!filteredSubMuscles.value.has(m)) continue;
            acc[m] = (acc[m] ?? 0) + share;
        }
    }
    const total = Object.values(acc).reduce((s, v) => s + v, 0);
    return Object.entries(acc)
        .map(([muscle, volume]) => ({
            muscle,
            volume,
            percentage: total > 0 ? Math.round(volume / total * 1000) / 10 : 0,
        }))
        .sort((a, b) => b.volume - a.volume);
});

const pieSegments = computed(() => {
    const worked = muscleViewMode.value === 'group'
        ? groupedPieData.value.slice(0, 8)
        : expandedDistribution.value;
    const total = worked.reduce((s, d) => s + d.volume, 0);

    // Muscles à 0% : tous ceux du filtre actif qui n'ont pas de volume
    // (uniquement quand un filtre est sélectionné, sinon la liste serait trop longue)
    const workedNames = new Set(worked.map(d => d.muscle));
    const zeroItems = muscleFilter.value.size > 0
        ? (muscleViewMode.value === 'group'
            ? [...filteredGroupNames.value].filter(g => !workedNames.has(g))
            : [...filteredSubMuscles.value].filter(m => !workedNames.has(m))
          ).map(name => ({ muscle: name, volume: 0, percentage: 0 }))
        : [];

    if (!total && !zeroItems.length) return [];

    let angle  = -90;
    let colIdx = 0;
    return [
        ...worked.map(d => {
            const span = (d.volume / total) * 360;
            const path = arcDonut(50, 50, 42, 24, angle, angle + span - 0.5);
            angle += span;
            return { ...d, path, color: PIE_COLORS[colIdx++ % PIE_COLORS.length] };
        }),
        ...zeroItems.map(d => ({ ...d, path: null, color: '#2a2a2a' })),
    ];
});

// ── Muscles négligés (mode Détaillé) ──────────────────────────
const ALL_SUBMUSCLES     = Object.values(MUSCLE_GROUPS).flat();
const ALL_SUBMUSCLES_SET = new Set(ALL_SUBMUSCLES);

// Reverse map: sous-muscle → groupe parent
const MUSCLE_PARENT = {};
for (const [group, muscles] of Object.entries(MUSCLE_GROUPS)) {
    for (const m of muscles) MUSCLE_PARENT[m] = group;
}

// Étend un nom de muscle DB (groupé ou anatomique) vers ses sous-muscles anatomiques
function expandToSubmuscles(muscleName) {
    if (ALL_SUBMUSCLES_SET.has(muscleName)) return [muscleName];
    if (MUSCLE_GROUPS[muscleName])          return MUSCLE_GROUPS[muscleName];
    const group = DB_TO_GROUP[muscleName];
    if (group && MUSCLE_GROUPS[group])      return MUSCLE_GROUPS[group];
    return [];
}

// Ensemble de tous les sous-muscles effectivement travaillés (noms groupés expandés)
function workedSubmusclesSet(distribution) {
    const worked = new Set();
    for (const d of distribution ?? []) {
        for (const m of expandToSubmuscles(d.muscle)) worked.add(m);
    }
    return worked;
}

const neglectedMuscles = computed(() => {
    const raw      = activeMuscleDistribution.value;
    const worked   = workedSubmusclesSet(raw);
    // Sous-muscles non travaillés dans la catégorie filtrée seulement
    const unworked = ALL_SUBMUSCLES.filter(m =>
        !worked.has(m) && filteredSubMuscles.value.has(m)
    );

    if (unworked.length > 0) {
        const byGroup = {};
        for (const m of unworked) {
            const g = MUSCLE_PARENT[m];
            if (!filteredGroupNames.value.has(g)) continue;
            if (!byGroup[g]) byGroup[g] = [];
            byGroup[g].push(m);
        }
        if (Object.keys(byGroup).length) return { type: 'none', byGroup };
    }

    // Tous travaillés dans la catégorie → 5 moins travaillés (filtrés)
    const filtered = raw.filter(d => {
        const group = DB_TO_GROUP[d.muscle] ?? MUSCLE_PARENT[d.muscle] ?? (MUSCLE_GROUPS[d.muscle] ? d.muscle : null);
        return group && filteredGroupNames.value.has(group);
    });
    const sorted = [...filtered].sort((a, b) => a.volume - b.volume).slice(0, 5);
    return { type: 'least', muscles: sorted };
});

// Volume agrégé par groupe musculaire — MAX par groupe pour éviter l'inflation
// (un exercice cible N sous-muscles du même groupe, chacun à 100% du volume → on prend le max, pas la somme)
function groupVolumes(distribution) {
    const gv = {};
    for (const d of distribution ?? []) {
        if (!d.muscle || !d.volume) continue;
        const subs = expandToSubmuscles(d.muscle);
        if (!subs.length) continue;
        const group = MUSCLE_PARENT[subs[0]] ?? subs[0];
        gv[group] = Math.max(gv[group] ?? 0, d.volume);
    }
    return gv;
}

// ── Body map travaillés : intensité = volume relatif par groupe ──
// Pas de "completionRatio" — l'intensité reflète uniquement COMBIEN tu as travaillé ce groupe
// (pas combien de sous-muscles tu as couverts). Règle : si tu as touché la zone → elle s'allume.
// Le détail sous-musculaire est disponible dans le donut "Détaillé".
const bodyMapMuscles = computed(() => {
    // Utilise directement groupedPieData (même agrégation SUM + même filtre que le donut)
    // → garantit que deux muscles à X% dans le donut ont la même intensité dans le SVG.
    const data = groupedPieData.value;
    if (!data.length) return {};

    const volumes = data.map(d => d.volume);
    const maxVol  = Math.max(...volumes);
    const minVol  = Math.min(...volumes);
    const range   = maxVol - minVol;

    // Normalisation min-max : groupe le plus travaillé = 5, le moins travaillé = 1.
    function toIntensity(vol) {
        if (range === 0) return 5;
        return Math.max(1, Math.min(5, Math.ceil(((vol - minVol) / range) * 5)));
    }

    const worked = workedSubmusclesSet(activeMuscleDistribution.value);

    const result = {};
    for (const { muscle: group, volume } of data) {
        const muscles   = MUSCLE_GROUPS[group] ?? [];
        const intensity = toIntensity(volume);
        for (const m of muscles) {
            if (worked.has(m)) result[m] = intensity;
        }
    }
    return result;
});

// Miroir du MUSCLE_MAP de BodyMap.vue — zones visuelles par sous-muscle anatomique.
// Permet de détecter les collisions : ex. Grand dorsal ET Rhomboïdes → même zone UPPER_BACK.
// Sans ce filtre, un muscle travaillé et un non travaillé peuvent allumer la même zone dans les deux SVGs.
const SUBMUSCLE_ZONES = {
    'Pectoraux (chef claviculaire)': ['chest'],
    'Pectoraux (chef sternal)':      ['chest'],
    'Pectoraux (chef costal)':       ['chest'],
    'Deltoïde antérieur':            ['front_deltoids'],
    'Deltoïde médian':               ['front_deltoids', 'back_deltoids'],
    'Deltoïde postérieur':           ['back_deltoids'],
    'Triceps (chef long)':           ['triceps'],
    'Triceps (chef latéral)':        ['triceps'],
    'Triceps (chef médial)':         ['triceps'],
    'Biceps (chef long)':            ['biceps'],
    'Biceps (chef court)':           ['biceps'],
    'Avant-bras (fléchisseurs)':     ['forearm'],
    'Avant-bras (extenseurs)':       ['forearm'],
    'Brachial':                      ['biceps'],       // ← collision avec Biceps
    'Grand dorsal':                  ['upper_back'],
    'Trapèze (supérieur)':           ['trapezius'],
    'Trapèze (moyen)':               ['trapezius'],
    'Trapèze (inférieur)':           ['trapezius'],
    'Rhomboïdes':                    ['upper_back'],   // ← collision avec Grand dorsal
    'Érecteurs spinaux':             ['lower_back'],
    'Abdominaux (droit)':            ['abs'],
    'Obliques (internes)':           ['obliques'],
    'Obliques (externes)':           ['obliques'],
    'Transverse':                    ['abs'],
    'Core (stabilisateurs)':         ['abs', 'obliques'], // ← collision avec Abdominaux + Obliques
    'Quadriceps (droit fémoral)':    ['quadriceps'],
    'Quadriceps (vaste latéral)':    ['quadriceps'],
    'Quadriceps (vaste médial)':     ['quadriceps'],
    'Ischio-jambiers (biceps fémoral)':  ['hamstring'],
    'Ischio-jambiers (semi-tendineux)':  ['hamstring'],
    'Ischio-jambiers (semi-membraneux)': ['hamstring'],
    'Grand fessier':                 ['gluteal'],
    'Moyen fessier':                 ['gluteal'],
    'Petit fessier':                 ['gluteal'],
    'Adducteurs (long)':             ['abductor'],
    'Adducteurs (court)':            ['abductor'],
    'Gracile':                       ['abductor'],
    'Abducteurs':                    ['abductors'],
    'Gastrocnémien (chef médial)':   ['calves'],
    'Gastrocnémien (chef latéral)':  ['calves'],
    'Soléaire':                      ['soleus'],
};

// ── Body map Non travaillés ──
// Règle claire : une zone SVG s'affiche ici UNIQUEMENT si aucun sous-muscle du groupe n'a
// été travaillé ET si sa zone visuelle n'est pas déjà couverte par un autre groupe travaillé.
// → Les deux SVGs sont mutuellement exclusifs : une zone ne peut pas être dans les deux.
const unworkedBodyMapMuscles = computed(() => {
    const worked = workedSubmusclesSet(activeMuscleDistribution.value);

    // Zones visuelles déjà couvertes par les sous-muscles travaillés
    const workedZones = new Set();
    for (const m of worked) {
        for (const z of SUBMUSCLE_ZONES[m] ?? []) workedZones.add(z);
    }

    const result = {};
    for (const [group, muscles] of Object.entries(MUSCLE_GROUPS)) {
        if (!filteredGroupNames.value.has(group)) continue;
        // Si le groupe a le moindre sous-muscle travaillé → exclu (sa zone est dans "travaillés")
        if (muscles.some(m => worked.has(m))) continue;

        // Sous-muscles dont la zone n'est pas déjà couverte par un autre groupe travaillé
        const visible = muscles.filter(m => {
            const zones = SUBMUSCLE_ZONES[m] ?? [];
            return zones.length === 0 || zones.some(z => !workedZones.has(z));
        });
        if (!visible.length) continue;

        for (const m of visible) result[m] = 5; // intensité max : groupe totalement négligé
    }
    return result;
});

// ── Comparaison ───────────────────────────────────────────────
const comparePeriod = ref('month'); // 'week' | 'month' | 'year'

const PERIOD_LABELS = {
    week:  { current: 'Cette semaine', previous: 'Sem. précédente (même période)', vs: 'vs même période sem. précédente' },
    month: { current: 'Ce mois',       previous: 'Mois précédent (même période)',  vs: 'vs même période mois précédent'  },
    year:  { current: 'Cette année',   previous: 'Année précédente (même période)', vs: 'vs même période année précédente' },
};

const currentCompData = computed(() => props.comparisonData?.[comparePeriod.value] ?? []);

const compareFilter = ref(''); // '' = tout
const filteredCompData = computed(() => {
    if (!compareFilter.value || compareFilter.value === 'exo') return currentCompData.value;
    const allowed = new Set(MUSCLE_CATEGORIES[compareFilter.value] ?? []);
    return currentCompData.value.filter(d =>
        (d.muscles ?? []).some(m => {
            const group = DB_TO_GROUP[m] ?? MUSCLE_PARENT[m] ?? (MUSCLE_GROUPS[m] ? m : null);
            return group !== null && allowed.has(group);
        })
    );
});

const compareId = ref(filteredCompData.value[0]?.exercise_id ?? null);
watch([comparePeriod, compareFilter], () => { compareId.value = currentCompData.value[0]?.exercise_id ?? null; });

const compareEx = computed(() => {
    if (compareFilter.value === 'exo') {
        return filteredCompData.value.find(d => d.exercise_id === compareId.value) ?? null;
    }
    const data = filteredCompData.value;
    if (!data.length) return null;
    return {
        name:     compareFilter.value || 'Tous les muscles',
        current:  data.reduce((s, d) => s + d.current,  0),
        previous: data.reduce((s, d) => s + d.previous, 0),
    };
});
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
                    { key:'history',  label:'Historique' },
                    { key:'weight',   label:'Poids' },
                ]" :key="t.key"
                    @click="tab = t.key"
                    style="white-space:nowrap;padding:8px 16px;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                    :style="tab === t.key
                        ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                        : 'background:transparent;border-color:#222;color:#555;'">
                    {{ t.label }}
                </button>
            </div>

            <Transition name="tab-fade" mode="out-in">
            <div :key="tab">

            <!-- ════════════════════════════════════════════════
                 ONGLET : VUE D'ENSEMBLE
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'overview' && empty"
                 style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:40vh;gap:16px;text-align:center;">
                <div style="font-size:3rem;">📊</div>
                <p style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;">Pas encore de données</p>
                <p style="color:#555;font-size:0.85rem;max-width:260px;line-height:1.6;">
                    Effectue et termine une première séance pour voir tes statistiques.
                </p>
            </div>
            <div v-else-if="tab === 'overview'">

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
                    <div style="display:flex;align-items:flex-end;gap:5px;padding-top:14px;min-height:86px;">
                        <div v-for="w in sessionsByWeek" :key="w.label"
                             :title="`${w.count} séance${w.count > 1 ? 's' : ''}`"
                             style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                            <div style="position:relative;width:100%;display:flex;justify-content:center;">
                                <span :style="`position:absolute;top:-12px;font-size:0.58rem;font-weight:700;line-height:1;color:${w.count ? '#F0F0F0' : '#444'};`">
                                    {{ w.count }}
                                </span>
                                <div style="width:100%;border-radius:4px 4px 0 0;min-height:3px;transition:height 0.4s;"
                                     :style="`height:${maxWeekCount > 0 ? Math.max(3, Math.round((w.count/maxWeekCount)*56)) : 3}px;background:${w.count ? '#00C97A' : '#1e1e1e'};`">
                                </div>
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

                <!-- Filtre par type de séance -->
                <div style="display:flex;gap:6px;margin-bottom:14px;overflow-x:auto;padding-bottom:2px;">
                    <button @click="sessionMuscleFilter = new Set()"
                            style="white-space:nowrap;padding:5px 13px;border-radius:50px;font-size:0.72rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="!sessionMuscleFilter.size
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Toutes
                    </button>
                    <button v-for="s in (muscleBySession ?? [])" :key="s.session_id"
                            @click="toggleSessionMuscleFilter(s.session_id)"
                            style="white-space:nowrap;padding:5px 13px;border-radius:50px;font-size:0.72rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="sessionMuscleFilter.has(s.session_id)
                                ? `background:${s.color};border-color:${s.color};color:#fff;`
                                : 'background:transparent;border-color:#222;color:#555;'">
                        {{ s.name }}
                    </button>
                </div>

                <!-- Toggle Groupe / Détaillé / Non travaillés -->
                <div style="display:flex;gap:6px;margin-bottom:14px;overflow-x:auto;">
                    <button @click="muscleViewMode = 'group'"
                            style="white-space:nowrap;padding:7px 16px;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="muscleViewMode === 'group'
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Groupe
                    </button>
                    <button @click="muscleViewMode = 'detail'"
                            style="white-space:nowrap;padding:7px 16px;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="muscleViewMode === 'detail'
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Détaillé
                    </button>
                    <button @click="muscleViewMode = 'neglected'"
                            style="white-space:nowrap;padding:7px 16px;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="muscleViewMode === 'neglected'
                                ? 'background:#E8372A;border-color:#E8372A;color:#fff;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Non travaillés
                    </button>
                </div>

                <!-- Filtre par groupe musculaire (multi-sélection) -->
                <div style="display:flex;gap:6px;margin-bottom:14px;overflow-x:auto;padding-bottom:2px;">
                    <button @click="muscleFilter = new Set()"
                            style="white-space:nowrap;padding:5px 13px;border-radius:50px;font-size:0.72rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="!muscleFilter.size
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Tout
                    </button>
                    <button v-for="cat in Object.keys(MUSCLE_CATEGORIES)" :key="cat"
                            @click="toggleMuscleFilter(cat)"
                            style="white-space:nowrap;padding:5px 13px;border-radius:50px;font-size:0.72rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="muscleFilter.has(cat)
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        {{ cat }}
                    </button>
                </div>

                <!-- Donut pie (masqué en mode Non travaillés) -->
                <div v-if="muscleViewMode !== 'neglected'" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Répartition musculaire</div>
                    <div v-if="!pieSegments.length" style="color:#444;font-size:0.78rem;">Aucune donnée (ajoute des muscles à tes exercices).</div>
                    <div v-else style="display:flex;align-items:flex-start;gap:16px;">
                        <!-- Donut SVG (seulement les segments > 0%) -->
                        <svg viewBox="0 0 100 100" style="width:120px;height:120px;flex-shrink:0;">
                            <template v-for="seg in pieSegments" :key="seg.muscle">
                                <path v-if="seg.volume > 0" :d="seg.path" :fill="seg.color"/>
                            </template>
                            <circle cx="50" cy="50" r="22" fill="#161616"/>
                        </svg>
                        <!-- Légende (tous les muscles du filtre, y compris 0%) -->
                        <div style="flex:1;display:flex;flex-direction:column;gap:7px;min-width:0;max-height:200px;overflow-y:auto;">
                            <div v-for="seg in pieSegments" :key="seg.muscle"
                                 style="display:flex;align-items:center;gap:8px;">
                                <div style="width:8px;height:8px;border-radius:2px;flex-shrink:0;"
                                     :style="`background:${seg.color}`"></div>
                                <span style="font-size:0.75rem;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                      :style="seg.volume === 0 ? 'color:#444;' : ''">{{ seg.muscle }}</span>
                                <span style="font-size:0.72rem;flex-shrink:0;"
                                      :style="seg.volume === 0 ? 'color:#333;' : 'color:#555;'">{{ seg.percentage }}%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Vue corps globale (Groupe + Détaillé) ─────── -->
                <div v-if="muscleViewMode !== 'neglected' && Object.keys(bodyMapMuscles).length"
                     style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Zones musculaires travaillées</div>
                    <BodyMap :muscleIntensity="bodyMapMuscles" />
                </div>

                <!-- ── Onglet Non travaillés ──────────────────────── -->
                <template v-if="muscleViewMode === 'neglected'">

                    <!-- SVG corps — muscles non travaillés en orange -->
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                        <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:6px;">Zones non travaillées</div>
                        <div v-if="!Object.keys(unworkedBodyMapMuscles).length"
                             style="text-align:center;padding:24px 0;color:#444;font-size:0.82rem;">
                            Tous les muscles ont été travaillés 💪
                        </div>
                        <BodyMap v-else :muscleIntensity="unworkedBodyMapMuscles"
                                 :highlightedColors="['#FFF2E6','#FFE5CC','#FFD9B3','#FFCC99','#FFC080','#FFB366','#FFA64D','#FF8C00','#CC6600','#993300']" />
                    </div>

                    <!-- Liste groupée -->
                    <div v-if="neglectedMuscles" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;">

                        <!-- Cas 1 : muscles non travaillés -->
                        <template v-if="neglectedMuscles.type === 'none'">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
                                <div style="width:8px;height:8px;border-radius:50%;background:#E8372A;flex-shrink:0;"></div>
                                <span style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;">Muscles non travaillés</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:12px;">
                                <div v-for="(muscles, group) in neglectedMuscles.byGroup" :key="group">
                                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#333;margin-bottom:6px;">{{ group }}</div>
                                    <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                        <span v-for="m in muscles" :key="m"
                                              style="font-size:0.72rem;padding:4px 10px;border-radius:20px;background:#1a1a1a;color:#444;border:1px solid #222;">
                                            {{ m }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Cas 2 : tous travaillés → 5 moins travaillés -->
                        <template v-else-if="neglectedMuscles.type === 'least'">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
                                <div style="width:8px;height:8px;border-radius:50%;background:#FF8C00;flex-shrink:0;"></div>
                                <span style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;">Muscles les moins travaillés</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                <div v-for="(d, i) in neglectedMuscles.muscles" :key="d.muscle"
                                     style="display:flex;align-items:center;gap:10px;">
                                    <span style="font-family:'Bebas Neue',sans-serif;font-size:1rem;color:#2a2a2a;min-width:16px;">{{ i + 1 }}</span>
                                    <span style="font-size:0.8rem;flex:1;color:#555;">{{ d.muscle }}</span>
                                    <span style="font-size:0.72rem;color:#333;">{{ d.percentage }}%</span>
                                </div>
                            </div>
                        </template>

                    </div>
                </template>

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

                <!-- Sélecteur de période -->
                <div style="display:flex;gap:6px;margin-bottom:16px;">
                    <button v-for="p in ['week','month','year']" :key="p"
                            @click="comparePeriod = p"
                            style="flex:1;padding:8px 0;border-radius:50px;font-size:0.78rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="comparePeriod === p
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        {{ p === 'week' ? 'Semaine' : p === 'month' ? 'Mois' : 'Année' }}
                    </button>
                </div>

                <div v-if="!currentCompData.length" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:24px;text-align:center;">
                    <p style="color:#444;font-size:0.82rem;">Pas encore assez de données pour cette période.</p>
                </div>

                <template v-else>
                    <!-- Filtre par zone -->
                    <div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
                        <button v-for="cat in ['Tout', 'Haut du corps', 'Bas du corps', 'Par exercice']" :key="cat"
                                @click="compareFilter = cat === 'Tout' ? '' : cat === 'Par exercice' ? 'exo' : cat"
                                style="flex:1;padding:7px 0;border-radius:50px;font-size:0.72rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;white-space:nowrap;"
                                :style="(cat === 'Tout' ? compareFilter === '' : cat === 'Par exercice' ? compareFilter === 'exo' : compareFilter === cat)
                                    ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                    : 'background:transparent;border-color:#222;color:#555;'">
                            {{ cat }}
                        </button>
                    </div>

                    <!-- Sélecteur exercice (mode Par exercice uniquement) -->
                    <select v-if="compareFilter === 'exo'" v-model="compareId"
                            style="width:100%;background:#161616;border:1.5px solid #2a2a2a;border-radius:12px;padding:13px 14px;font-size:15px;color:#F0F0F0;margin-bottom:16px;outline:none;cursor:pointer;">
                        <option v-for="d in currentCompData" :key="d.exercise_id" :value="d.exercise_id">{{ d.name }}</option>
                    </select>


                    <!-- Comparaison barres -->
                    <div v-if="compareEx" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:20px;">

                        <!-- Delta badge -->
                        <div v-if="pctDelta()" style="text-align:center;margin-bottom:20px;">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;"
                                  :style="(compareEx.current >= compareEx.previous) ? 'color:#00C97A' : 'color:#E8372A'">
                                {{ pctDelta() }}
                            </span>
                            <span style="font-size:0.72rem;color:#555;margin-left:6px;">{{ PERIOD_LABELS[comparePeriod].vs }}</span>
                        </div>

                        <!-- Barres côte à côte -->
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <!-- Période actuelle -->
                            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
                                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;">{{ PERIOD_LABELS[comparePeriod].current }}</div>
                                <div style="width:100%;height:120px;background:#111;border-radius:8px;display:flex;align-items:flex-end;padding:4px;overflow:hidden;">
                                    <div style="width:100%;border-radius:6px;transition:height 0.6s;background:#00C97A;"
                                         :style="`height:${Math.round((compareEx.current/compareMax)*100)}%;min-height:${compareEx.current?4:0}px;`"></div>
                                </div>
                                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;letter-spacing:1px;color:#00C97A;">{{ fmtVol(compareEx.current) }}</div>
                            </div>
                            <!-- Période précédente -->
                            <div style="display:flex;flex-direction:column;align-items:center;gap:8px;">
                                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;">{{ PERIOD_LABELS[comparePeriod].previous }}</div>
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
                            <span style="color:#00C97A;">{{ fmtVol(compareEx.current) }}</span>
                            {{ PERIOD_LABELS[comparePeriod].current.toLowerCase() }} vs
                            <span style="color:#888;">{{ fmtVol(compareEx.previous) }}</span>
                            {{ PERIOD_LABELS[comparePeriod].previous.toLowerCase() }}
                        </div>
                    </div>
                </template>
            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : HISTORIQUE
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'history'">
                <div style="display:flex;gap:6px;margin-bottom:12px;">
                    <button @click="historyView = 'list'"
                            style="padding:7px 14px;border-radius:50px;font-size:0.76rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="historyView === 'list'
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Liste
                    </button>
                    <button @click="historyView = 'calendar'"
                            style="padding:7px 14px;border-radius:50px;font-size:0.76rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all 0.18s;"
                            :style="historyView === 'calendar'
                                ? 'background:#F0F0F0;border-color:#F0F0F0;color:#0D0D0D;'
                                : 'background:transparent;border-color:#222;color:#555;'">
                        Calendrier
                    </button>
                </div>

                <div v-if="!sessionHistory?.length" style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:32px;text-align:center;">
                    <div style="font-size:2rem;margin-bottom:10px;">📋</div>
                    <p style="color:#444;font-size:0.82rem;">Aucune séance terminée pour l'instant.</p>
                </div>

                <div v-else-if="historyView === 'list'" style="display:flex;flex-direction:column;gap:20px;">
                    <div v-for="group in historyByMonth" :key="group.label">

                        <!-- En-tête mois -->
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:2px;color:#F0F0F0;text-transform:capitalize;">
                                {{ group.label }}
                            </span>
                            <span style="font-size:0.68rem;padding:2px 8px;border-radius:10px;background:#1e1e1e;color:#555;">
                                {{ group.sessions.length }} séance{{ group.sessions.length > 1 ? 's' : '' }}
                            </span>
                        </div>

                        <!-- Liste séances du mois -->
                        <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;overflow:hidden;">
                            <div v-for="(s, i) in group.sessions" :key="s.id"
                                 style="display:flex;align-items:center;gap:12px;padding:14px 16px;transition:background 0.15s;"
                                 :style="i > 0 ? 'border-top:1px solid #1a1a1a' : ''">

                                <!-- Pastille couleur -->
                                <div style="width:10px;height:10px;border-radius:50%;flex-shrink:0;"
                                     :style="`background:${s.color}`"></div>

                                <!-- Date + heure -->
                                <div style="flex-shrink:0;min-width:64px;">
                                    <div style="font-size:0.82rem;font-weight:600;color:#F0F0F0;">
                                        {{ new Date(s.date).toLocaleDateString('fr-FR', { day:'2-digit', month:'2-digit' }) }}
                                    </div>
                                    <div style="font-size:0.65rem;color:#444;">{{ s.started_at }}</div>
                                </div>

                                <!-- Nom séance -->
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:0.88rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ s.session }}
                                </div>
                                <div style="font-size:0.68rem;color:#555;margin-top:1px;">
                                    {{ s.exercises }} exercice{{ s.exercises > 1 ? 's' : '' }}
                                </div>
                            </div>

                            <!-- Actions -->
                            <div style="display:flex;align-items:center;gap:8px;">
                                <button @click="openDeleteSession(s.id)"
                                        style="background:none;border:1px solid #2a2a2a;color:#aa4444;padding:6px 8px;border-radius:10px;font-size:0.72rem;font-weight:700;cursor:pointer;">
                                    Supprimer
                                </button>
                            </div>

                            <!-- Durée -->
                            <div v-if="s.duration" style="flex-shrink:0;text-align:right;">
                                <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:1px;color:#00C97A;line-height:1;">
                                    {{ s.duration }}
                                </div>
                                    <div style="font-size:0.6rem;color:#444;text-transform:uppercase;letter-spacing:1px;">min</div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div v-else style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:14px;">
                    <div style="display:grid;grid-template-columns:30px 1fr 30px;align-items:center;gap:8px;margin-bottom:10px;">
                        <button @click="shiftHistoryMonth(-1)"
                                style="width:30px;height:30px;border-radius:8px;border:1px solid #222;background:#111;color:#F0F0F0;cursor:pointer;">
                            ‹
                        </button>
                        <div style="text-align:center;font-size:0.85rem;font-weight:700;text-transform:capitalize;">
                            {{ historyMonthLabel }}
                        </div>
                        <button @click="shiftHistoryMonth(1)"
                                style="width:30px;height:30px;border-radius:8px;border:1px solid #222;background:#111;color:#F0F0F0;cursor:pointer;">
                            ›
                        </button>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;margin-bottom:6px;">
                        <div v-for="(d, idx) in ['L','M','M','J','V','S','D']" :key="`${d}-${idx}`"
                             style="text-align:center;font-size:0.55rem;color:#555;letter-spacing:0.5px;padding:2px 0;">
                            {{ d }}
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;">
                        <div v-for="cell in historyCalendarCells"
                             :key="cell.key"
                             style="min-height:46px;border-radius:8px;border:1px solid #1f1f1f;background:#121212;padding:5px;position:relative;">
                            <template v-if="!cell.empty">
                                <div style="font-size:0.68rem;font-weight:600;color:#999;line-height:1;">
                                    {{ cell.day }}
                                </div>
                                <div style="position:absolute;left:5px;right:5px;bottom:5px;display:flex;align-items:center;gap:3px;flex-wrap:wrap;">
                                    <span v-for="(color, idx) in cell.dots.slice(0, 4)"
                                          :key="`${cell.key}-${idx}`"
                                          style="width:6px;height:6px;border-radius:50%;display:inline-block;"
                                          :style="`background:${color}`"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ════════════════════════════════════════════════
                 ONGLET : POIDS
            ═════════════════════════════════════════════════ -->
            <div v-if="tab === 'weight'">

                <!-- Saisie du jour -->
                <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">
                        Poids aujourd'hui
                    </div>
                    <form @submit.prevent="saveWeight" style="display:flex;gap:10px;align-items:center;">
                        <div style="position:relative;flex:1;">
                            <input v-model="weightForm.weight"
                                   type="number" step="0.1" min="20" max="300"
                                   placeholder="Ex: 78.5"
                                   style="width:100%;background:#111;border:1px solid #222;border-radius:10px;padding:12px 40px 12px 14px;color:#F0F0F0;font-size:1rem;outline:none;"
                                   @focus="$event.target.style.borderColor='#00C97A44'"
                                   @blur="$event.target.style.borderColor='#222'">
                            <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:0.78rem;color:#555;">kg</span>
                        </div>
                        <button type="submit"
                                :disabled="weightForm.processing || !weightForm.weight"
                                style="background:#00C97A;color:#000;border:none;border-radius:10px;padding:12px 18px;font-weight:700;font-size:0.9rem;cursor:pointer;white-space:nowrap;transition:opacity 0.15s;"
                                :style="(!weightForm.weight || weightForm.processing) ? 'opacity:0.35;cursor:not-allowed;' : ''">
                            Enregistrer
                        </button>
                    </form>
                </div>

                <!-- Stats rapides -->
                <div v-if="(bodyWeights?.length ?? 0) >= 2"
                     style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:16px;">
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px;text-align:center;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:4px;">Actuel</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;color:#F0F0F0;line-height:1;">{{ chartPoints.last?.weight }}<span style="font-size:0.7rem;color:#555;"> kg</span></div>
                    </div>
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px;text-align:center;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:4px;">Mini</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;color:#1A6EFF;line-height:1;">{{ chartPoints.minW }}<span style="font-size:0.7rem;color:#555;"> kg</span></div>
                    </div>
                    <div style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px;text-align:center;">
                        <div style="font-size:0.55rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:4px;">Maxi</div>
                        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;color:#E8372A;line-height:1;">{{ chartPoints.maxW }}<span style="font-size:0.7rem;color:#555;"> kg</span></div>
                    </div>
                </div>

                <!-- Graphe -->
                <div v-if="(bodyWeights?.length ?? 0) >= 2"
                     style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:16px;">
                    <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;margin-bottom:14px;">Évolution du poids</div>
                    <svg :viewBox="`0 0 ${CHART_W} ${CHART_H}`" style="width:100%;display:block;overflow:visible;">
                        <!-- Grille -->
                        <line x1="0" :y1="CHART_H" :x2="CHART_W" :y2="CHART_H" stroke="#1e1e1e" stroke-width="1"/>
                        <!-- Aire sous la courbe -->
                        <defs>
                            <linearGradient id="wGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#00C97A" stop-opacity="0.25"/>
                                <stop offset="100%" stop-color="#00C97A" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <polygon v-if="chartPoints.dots.length >= 2"
                                 :points="`${chartPoints.dots[0].x},${CHART_H} ${chartPoints.points} ${chartPoints.dots[chartPoints.dots.length-1].x},${CHART_H}`"
                                 fill="url(#wGrad)"/>
                        <!-- Ligne -->
                        <polyline :points="chartPoints.points"
                                  fill="none" stroke="#00C97A" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                        <!-- Points -->
                        <circle v-for="d in chartPoints.dots" :key="d.id"
                                :cx="d.x" :cy="d.y" r="3.5"
                                fill="#00C97A" stroke="#161616" stroke-width="2"/>
                        <!-- Label premier + dernier -->
                        <text v-if="chartPoints.dots.length"
                              :x="chartPoints.dots[0].x" :y="chartPoints.dots[0].y - 8"
                              fill="#555" font-size="9" text-anchor="middle">
                            {{ chartPoints.first?.weight }} kg
                        </text>
                        <text v-if="chartPoints.dots.length >= 2"
                              :x="chartPoints.dots[chartPoints.dots.length-1].x"
                              :y="chartPoints.dots[chartPoints.dots.length-1].y - 8"
                              fill="#00C97A" font-size="9" text-anchor="middle">
                            {{ chartPoints.last?.weight }} kg
                        </text>
                    </svg>
                    <!-- Evolution totale -->
                    <div v-if="chartPoints.first && chartPoints.last" style="margin-top:10px;padding-top:10px;border-top:1px solid #1a1a1a;font-size:0.75rem;color:#555;text-align:center;">
                        Depuis le {{ fmtDate(chartPoints.first.recorded_on) }} :
                        <span :style="(chartPoints.last.weight - chartPoints.first.weight) <= 0 ? 'color:#00C97A' : 'color:#E8372A'">
                            {{ chartPoints.last.weight - chartPoints.first.weight >= 0 ? '+' : '' }}{{ (chartPoints.last.weight - chartPoints.first.weight).toFixed(1) }} kg
                        </span>
                    </div>
                </div>

                <!-- Historique liste -->
                <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;overflow:hidden;">
                    <div style="padding:14px 16px;border-bottom:1px solid #1a1a1a;">
                        <span style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;">Historique</span>
                    </div>
                    <div v-if="!bodyWeights?.length" style="padding:24px;text-align:center;color:#444;font-size:0.82rem;">
                        Aucune entrée — enregistre ton poids aujourd'hui.
                    </div>
                    <div v-else>
                        <div v-for="(bw, i) in [...(bodyWeights ?? [])].reverse()" :key="bw.id"
                             style="display:flex;align-items:center;gap:12px;padding:13px 16px;transition:background 0.15s;"
                             :style="i > 0 ? 'border-top:1px solid #1a1a1a;' : ''">
                            <div style="flex:1;">
                                <div style="font-size:0.85rem;font-weight:600;">{{ fmtDate(bw.recorded_on) }}</div>
                            </div>
                            <span style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px;color:#F0F0F0;">
                                {{ bw.weight }} <span style="font-size:0.75rem;color:#555;">kg</span>
                            </span>
                            <button @click="deleteWeight(bw.id)"
                                    style="background:none;border:none;color:#2a2a2a;cursor:pointer;padding:4px;display:flex;align-items:center;border-radius:6px;transition:color 0.15s;"
                                    @mouseenter="$event.currentTarget.style.color='#ff4444'"
                                    @mouseleave="$event.currentTarget.style.color='#2a2a2a'">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/>
                                    <path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        </Transition>

        <!-- Pop-up confirmation suppression séance -->
        <transition name="fade">
            <div v-if="deleteSessionPrompt.open"
                 style="position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:80;display:flex;align-items:center;justify-content:center;padding:20px;">
                <div style="background:#111;border:1px solid #2a2a2a;border-radius:16px;padding:18px;max-width:320px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,0.35);">
                    <div style="font-weight:700;font-size:1rem;margin-bottom:6px;">Supprimer cette séance ?</div>
                    <p style="font-size:0.85rem;color:#ccc;line-height:1.5;margin-bottom:14px;">
                        Elle sera retirée de l'historique et des statistiques.
                    </p>
                    <div style="display:flex;gap:10px;justify-content:flex-end;">
                        <button @click="cancelDeleteSession"
                                style="background:transparent;border:1px solid #2a2a2a;color:#ccc;padding:9px 12px;border-radius:10px;font-weight:700;cursor:pointer;">
                            Annuler
                        </button>
                        <button @click="confirmDeleteSession"
                                style="background:#3a1313;border:1px solid #5a1b1b;color:#ff7777;padding:9px 12px;border-radius:10px;font-weight:700;cursor:pointer;">
                            Supprimer
                        </button>
                    </div>
                </div>
            </div>
        </transition>

    </AppLayout>
</template>

<style scoped>
@keyframes prGlow {
    0%, 100% { box-shadow: 0 0 6px rgba(255,215,0,0.2), 0 0 0 1px #2a2000; }
    50%       { box-shadow: 0 0 18px rgba(255,215,0,0.5), 0 0 0 1px #554400; }
}
.pr-card { animation: prGlow 2.5s ease-in-out infinite; }
select option { background: #161616; }

.tab-fade-enter-active { transition: opacity 0.18s ease, transform 0.18s ease; }
.tab-fade-leave-active { transition: opacity 0.12s ease, transform 0.12s ease; }
.tab-fade-enter-from { opacity: 0; transform: translateY(6px); }
.tab-fade-leave-to { opacity: 0; transform: translateY(-4px); }
</style>
