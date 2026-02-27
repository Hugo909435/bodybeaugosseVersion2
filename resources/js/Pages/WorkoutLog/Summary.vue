<script setup>
import { computed } from 'vue';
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
});

// Même logique que Active.vue : nb d'exercices distincts par muscle (séries faites)
const muscleIntensity = computed(() => {
    const result = {};
    for (const ex of props.log.exercises ?? []) {
        const doneSets = (ex.sets ?? []).filter(s => s.done).length;
        if (!doneSets) continue;
        for (const muscle of props.musclesByExercise?.[ex.exercise_id] ?? []) {
            result[muscle] = (result[muscle] ?? 0) + 1;
        }
    }
    return result;
});

const sessionColor = computed(() => props.log.session?.color ?? '#00C97A');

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
                            {{ ex.sets?.filter(s => s.done).length ?? 0 }}/{{ ex.sets?.length ?? 0 }} séries
                        </span>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <span v-for="s in (ex.sets?.filter(s => s.done) ?? [])" :key="s.set"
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
