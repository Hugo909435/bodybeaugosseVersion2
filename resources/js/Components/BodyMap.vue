<script setup>
import { onMounted, onUnmounted, watch, ref } from 'vue';
import createBodyHighlighter, { MuscleType } from 'body-highlighter';

const props = defineProps({
    muscleIntensity:   { type: Object, default: () => ({}) },
    flat:              { type: Boolean, default: false },
    flatColor:         { type: String, default: '#E8372A' },
    highlightedColors: { type: Array, default: null },
});

// Mapping noms DB (seeder anatomique) → tableau de MuscleType
const MUSCLE_MAP = {
    // ── Pectoraux ──
    'Pectoraux (chef claviculaire)': [MuscleType.CHEST],
    'Pectoraux (chef sternal)':      [MuscleType.CHEST],
    'Pectoraux (chef costal)':       [MuscleType.CHEST],
    // ── Épaules ──
    'Deltoïde antérieur':            [MuscleType.FRONT_DELTOIDS],
    'Deltoïde médian':               [MuscleType.FRONT_DELTOIDS, MuscleType.BACK_DELTOIDS],
    'Deltoïde postérieur':           [MuscleType.BACK_DELTOIDS],
    // ── Bras ──
    'Triceps (chef long)':           [MuscleType.TRICEPS],
    'Triceps (chef latéral)':        [MuscleType.TRICEPS],
    'Triceps (chef médial)':         [MuscleType.TRICEPS],
    'Biceps (chef long)':            [MuscleType.BICEPS],
    'Biceps (chef court)':           [MuscleType.BICEPS],
    'Avant-bras (fléchisseurs)':     [MuscleType.FOREARM],
    'Avant-bras (extenseurs)':       [MuscleType.FOREARM],
    'Brachial':                      [MuscleType.BICEPS],
    // ── Dos ──
    'Grand dorsal':                  [MuscleType.UPPER_BACK],
    'Trapèze (supérieur)':           [MuscleType.TRAPEZIUS],
    'Trapèze (moyen)':               [MuscleType.TRAPEZIUS],
    'Trapèze (inférieur)':           [MuscleType.TRAPEZIUS],
    'Rhomboïdes':                    [MuscleType.UPPER_BACK],
    'Érecteurs spinaux':             [MuscleType.LOWER_BACK],
    // ── Abdos / Core ──
    'Abdominaux (droit)':            [MuscleType.ABS],
    'Obliques (internes)':           [MuscleType.OBLIQUES],
    'Obliques (externes)':           [MuscleType.OBLIQUES],
    'Transverse':                    [MuscleType.ABS],
    'Core (stabilisateurs)':         [MuscleType.ABS, MuscleType.OBLIQUES],
    // ── Jambes ──
    'Quadriceps (droit fémoral)':    [MuscleType.QUADRICEPS],
    'Quadriceps (vaste latéral)':    [MuscleType.QUADRICEPS],
    'Quadriceps (vaste médial)':     [MuscleType.QUADRICEPS],
    'Ischio-jambiers (biceps fémoral)':   [MuscleType.HAMSTRING],
    'Ischio-jambiers (semi-tendineux)':   [MuscleType.HAMSTRING],
    'Ischio-jambiers (semi-membraneux)':  [MuscleType.HAMSTRING],
    'Grand fessier':                 [MuscleType.GLUTEAL],
    'Moyen fessier':                 [MuscleType.GLUTEAL],
    'Petit fessier':                 [MuscleType.GLUTEAL],
    'Adducteurs (long)':             [MuscleType.ABDUCTOR],
    'Adducteurs (court)':            [MuscleType.ABDUCTOR],
    'Gracile':                       [MuscleType.ABDUCTOR],
    'Abducteurs':                    [MuscleType.ABDUCTORS],
    'Gastrocnémien (chef médial)':   [MuscleType.CALVES],
    'Gastrocnémien (chef latéral)':  [MuscleType.CALVES],
    'Soléaire':                      [MuscleType.LEFT_SOLEUS, MuscleType.RIGHT_SOLEUS],
};

const frontRef = ref(null);
const backRef  = ref(null);
let frontHL = null;
let backHL  = null;

function buildExerciseData() {
    return Object.entries(props.muscleIntensity).map(([muscle, frequency]) => ({
        name: muscle,
        muscles: MUSCLE_MAP[muscle] ?? [],
        frequency,
    })).filter(e => e.muscles.length > 0);
}

onMounted(() => {
    const data = buildExerciseData();

    const colors = props.highlightedColors
        ?? (props.flat ? Array(5).fill(props.flatColor) : ['#ffaaaa','#ff5555','#dd1111','#990000','#550000']);

    const commonOpts = {
        data,
        highlightedColors: colors,
        bodyColor: '#2e2e2e',
        style: { width: '100%' },
    };

    frontHL = createBodyHighlighter({ ...commonOpts, container: frontRef.value, type: 'anterior' });
    backHL  = createBodyHighlighter({ ...commonOpts, container: backRef.value,  type: 'posterior' });
});

watch(() => props.muscleIntensity, () => {
    const data = buildExerciseData();
    const colors = props.highlightedColors
        ?? (props.flat ? Array(5).fill(props.flatColor) : ['#ffaaaa','#ff5555','#dd1111','#990000','#550000']);
    frontHL?.update({ data, highlightedColors: colors });
    backHL?.update({ data, highlightedColors: colors });
}, { deep: true });

onUnmounted(() => {
    frontHL?.destroy();
    backHL?.destroy();
});
</script>

<template>
    <div style="display:flex;gap:8px;justify-content:center;align-items:flex-start;padding:4px 0;">
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <span style="font-size:0.52rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;">Face</span>
            <div ref="frontRef" />
        </div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <span style="font-size:0.52rem;text-transform:uppercase;letter-spacing:1.5px;color:#555;">Dos</span>
            <div ref="backRef" />
        </div>
    </div>

    <!-- Légende intensité (masquée en mode flat) -->
    <div v-if="!flat" style="display:flex;align-items:center;justify-content:center;gap:6px;margin-top:6px;">
        <span style="font-size:0.5rem;color:#555;text-transform:uppercase;letter-spacing:1px;">Intensité</span>
        <div v-for="(color, i) in (highlightedColors ?? ['#ffaaaa','#ff5555','#dd1111','#990000','#550000'])" :key="i"
             :style="`width:14px;height:8px;border-radius:2px;background:${color}`"/>
    </div>
</template>
