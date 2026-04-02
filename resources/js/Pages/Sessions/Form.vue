<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const altPickerIndex = ref(-1);
const altSearch = ref('');
const activeFormTab = ref('seance'); // 'seance' | 'bibliotheque'

const props = defineProps({
    session:   Object,
    exercises: Object,
    user:      Object,
});

const isEdit = computed(() => !!props.session);

const COLORS = [
    { label: 'Rouge',  value: '#E8372A' },
    { label: 'Bleu',   value: '#1A6EFF' },
    { label: 'Vert',   value: '#00C97A' },
    { label: 'Orange', value: '#FF8C00' },
    { label: 'Violet', value: '#9B59B6' },
    { label: 'Cyan',   value: '#00BCD4' },
];

function isTimeBased(val) { return /[sm]|min|sec/i.test(val ?? ''); }

const exercisesLink = '/exercises';

const selectedExercises = ref(
    props.session?.session_exercises?.map(se => ({
        exercise_id:  se.exercise_id,
        name:         se.exercise?.name ?? '',
        sets:         se.sets ?? '3',
        reps:         se.reps ?? '10',
        position_tip: se.position_tip ?? '',
        tip:          se.tip ?? '',
        mode:         isTimeBased(se.reps) ? 'temps' : 'reps',
        alternatives: se.alternatives ?? [],
    })) ?? []
);

const form = useForm({
    name:  props.session?.name ?? '',
    color: props.session?.color ?? '#E8372A',
});

const search = ref('');
const allExercises = computed(() => {
    const flat = Object.values(props.exercises).flat();
    if (!search.value) return flat;
    return flat.filter(e => e.name.toLowerCase().includes(search.value.toLowerCase()));
});

function addExercise(ex) {
    if (selectedExercises.value.find(s => s.exercise_id === ex.id)) return;
    selectedExercises.value.push({
        exercise_id: ex.id, name: ex.name,
        sets: '3', reps: '10', mode: 'reps',
        position_tip: '', tip: '', alternatives: [],
    });
    // Revenir à l'onglet séance pour configurer l'exercice ajouté
    activeFormTab.value = 'seance';
}

const altExercises = computed(() => {
    const flat = Object.values(props.exercises).flat();
    const q = altSearch.value.toLowerCase();
    return flat.filter(e => !q || e.name.toLowerCase().includes(q));
});

function openAltPicker(i) { altPickerIndex.value = i; altSearch.value = ''; }

function addAlternative(exIndex, ex) {
    const slot = selectedExercises.value[exIndex];
    if (ex.id === slot.exercise_id) return;
    if (slot.alternatives.find(a => a.exercise_id === ex.id)) return;
    slot.alternatives.push({ exercise_id: ex.id, name: ex.name });
    altPickerIndex.value = -1;
}

function removeAlternative(exIndex, altIdx) {
    selectedExercises.value[exIndex].alternatives.splice(altIdx, 1);
}

function removeExercise(i) { selectedExercises.value.splice(i, 1); }

function moveUp(i) {
    if (i === 0) return;
    const arr = selectedExercises.value;
    [arr[i-1], arr[i]] = [arr[i], arr[i-1]];
}
function moveDown(i) {
    const arr = selectedExercises.value;
    if (i === arr.length - 1) return;
    [arr[i], arr[i+1]] = [arr[i+1], arr[i]];
}

function submit() {
    const data = { name: form.name, color: form.color, exercises: selectedExercises.value };
    if (isEdit.value) {
        form.transform(() => data).put(`/sessions/${props.session.id}`);
    } else {
        form.transform(() => data).post('/sessions');
    }
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Header ──────────────────────────────────────── -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
            <Link href="/"
                  style="background:#1e1e1e;border:1px solid #2a2a2a;color:#888;width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:1.2rem;flex-shrink:0;">
                ←
            </Link>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:3px;line-height:1;">
                {{ isEdit ? 'Modifier' : 'Nouvelle séance' }}
            </h1>
            <Link :href="exercisesLink"
                  style="margin-left:auto;border:1px solid #2a2a2a;background:#111;color:#00C97A;padding:8px 12px;border-radius:10px;font-size:0.85rem;text-decoration:none;white-space:nowrap;">
                📚 Aller aux exercices
            </Link>
        </div>

        <!-- ── Onglets ─────────────────────────────────────── -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;background:#111;border-radius:14px;padding:4px;margin-bottom:20px;">
            <button type="button" @click="activeFormTab = 'seance'"
                    style="padding:10px;border:none;border-radius:10px;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1.5px;transition:all 0.2s;"
                    :style="activeFormTab === 'seance'
                        ? `background:${form.color};color:#fff;`
                        : 'background:transparent;color:#555;'">
                Ma séance
                <span v-if="selectedExercises.length > 0"
                      style="font-family:'DM Sans',sans-serif;font-size:0.7rem;font-weight:700;margin-left:4px;">
                    ({{ selectedExercises.length }})
                </span>
            </button>
            <button type="button" @click="activeFormTab = 'bibliotheque'"
                    style="padding:10px;border:none;border-radius:10px;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1.5px;transition:all 0.2s;"
                    :style="activeFormTab === 'bibliotheque'
                        ? `background:${form.color};color:#fff;`
                        : 'background:transparent;color:#555;'">
                Bibliothèque
            </button>
        </div>

        <form @submit.prevent="submit">

            <!-- ══ ONGLET MA SÉANCE ════════════════════════ -->
            <div v-if="activeFormTab === 'seance'">

                <!-- Nom + couleur -->
                <div style="background:#161616;border-radius:14px;padding:16px;margin-bottom:16px;">
                    <label style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">
                        Nom de la séance
                    </label>
                    <input v-model="form.name" required placeholder="Ex: Push A, Chest Day..."
                           style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:13px 14px;font-size:16px;outline:none;transition:border 0.2s;"
                           @focus="$event.target.style.borderColor=form.color"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />

                    <label style="display:block;font-size:0.68rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-top:16px;margin-bottom:10px;">
                        Couleur
                    </label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;">
                        <button v-for="c in COLORS" :key="c.value" type="button"
                                @click="form.color = c.value"
                                style="width:40px;height:40px;border-radius:50%;cursor:pointer;transition:all 0.2s;flex-shrink:0;"
                                :style="{
                                    background: c.value,
                                    border: form.color === c.value ? `3px solid #F0F0F0` : '3px solid transparent',
                                    transform: form.color === c.value ? 'scale(1.15)' : 'scale(1)'
                                }"
                                :title="c.label">
                        </button>
                    </div>
                </div>

                <!-- Exercices sélectionnés -->
                <div v-if="selectedExercises.length === 0"
                     style="background:rgba(26,110,255,0.07);border:1px dashed rgba(26,110,255,0.25);border-radius:14px;padding:20px;text-align:center;margin-bottom:16px;">
                    <p style="color:#7fb3ff;font-size:0.88rem;margin-bottom:12px;">Aucun exercice ajouté</p>
                    <button type="button" @click="activeFormTab = 'bibliotheque'"
                            style="background:#1A6EFF22;border:1px solid #1A6EFF44;color:#1A6EFF;padding:10px 20px;border-radius:10px;cursor:pointer;font-size:0.88rem;letter-spacing:0.5px;">
                        Ouvrir la bibliothèque →
                    </button>
                </div>

                <div v-for="(ex, i) in selectedExercises" :key="i"
                     style="background:#161616;border-radius:14px;padding:14px;margin-bottom:12px;"
                     :style="`border-left:4px solid ${form.color}`">

                    <!-- Nom + actions -->
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                        <span style="font-weight:600;font-size:0.95rem;flex:1;line-height:1.3;">{{ ex.name }}</span>
                        <span v-if="ex.alternatives.length > 0"
                              style="font-size:0.62rem;padding:2px 7px;border-radius:8px;background:#222;color:#666;white-space:nowrap;flex-shrink:0;">
                            +{{ ex.alternatives.length }} alt
                        </span>
                    </div>

                    <!-- Boutons ordonner + supprimer -->
                    <div style="display:flex;gap:6px;margin-bottom:12px;">
                        <button type="button" @click="moveUp(i)"
                                style="background:#1e1e1e;border:1px solid #2a2a2a;color:#777;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:0.85rem;flex:1;">
                            ↑ Monter
                        </button>
                        <button type="button" @click="moveDown(i)"
                                style="background:#1e1e1e;border:1px solid #2a2a2a;color:#777;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:0.85rem;flex:1;">
                            ↓ Descendre
                        </button>
                        <button type="button" @click="removeExercise(i)"
                                style="background:rgba(232,55,42,0.1);border:1px solid rgba(232,55,42,0.2);color:#E8372A;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:0.85rem;">
                            ✕
                        </button>
                    </div>

                    <!-- Alternatives -->
                    <div v-if="ex.alternatives.length > 0" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                        <span v-for="(alt, ai) in ex.alternatives" :key="ai"
                              style="display:flex;align-items:center;gap:4px;background:#1a1a1a;border:1px solid #2a2a2a;border-radius:8px;padding:4px 10px;font-size:0.78rem;color:#aaa;">
                            {{ alt.name }}
                            <button type="button" @click="removeAlternative(i, ai)"
                                    style="background:none;border:none;color:#555;cursor:pointer;font-size:0.7rem;padding:0;margin-left:2px;line-height:1;">✕</button>
                        </span>
                    </div>

                    <!-- Bouton ajouter alternative -->
                    <button type="button" @click="openAltPicker(i)"
                            style="font-size:0.78rem;padding:6px 12px;border-radius:8px;border:1px dashed #333;background:transparent;color:#666;cursor:pointer;margin-bottom:12px;letter-spacing:0.5px;">
                        + Alternative
                    </button>

                    <!-- Mini-picker alternatives inline -->
                    <div v-if="altPickerIndex === i"
                         style="background:#0a0a0a;border:1px solid #2a2a2a;border-radius:12px;padding:12px;margin-bottom:12px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:0.68rem;color:#666;text-transform:uppercase;letter-spacing:1px;">Choisir une alternative</span>
                            <button type="button" @click="altPickerIndex = -1"
                                    style="background:none;border:none;color:#555;cursor:pointer;font-size:1rem;padding:4px;">✕</button>
                        </div>
                        <input v-model="altSearch" placeholder="Rechercher..."
                               style="width:100%;background:#161616;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:8px;padding:8px 12px;font-size:16px;outline:none;margin-bottom:8px;" />
                        <div style="max-height:200px;overflow-y:auto;-webkit-overflow-scrolling:touch;">
                            <div v-for="ae in altExercises" :key="ae.id"
                                 @click="addAlternative(i, ae)"
                                 style="padding:10px 8px;border-radius:8px;cursor:pointer;font-size:0.85rem;transition:background 0.1s;"
                                 :style="ae.id === ex.exercise_id || ex.alternatives.find(a=>a.exercise_id===ae.id)
                                     ? 'color:#444;cursor:default;'
                                     : 'color:#ccc;'">
                                {{ ae.name }}
                                <span v-if="ae.id === ex.exercise_id" style="color:#444;font-size:0.7rem;"> (principal)</span>
                                <span v-else-if="ex.alternatives.find(a=>a.exercise_id===ae.id)" style="color:#444;font-size:0.7rem;"> ✓</span>
                            </div>
                        </div>
                    </div>

                    <!-- Mode Reps / Temps -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:10px;">
                        <button type="button" @click="ex.mode='reps'; ex.reps='10'"
                                style="padding:8px;border-radius:8px;border:none;font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;cursor:pointer;transition:all 0.2s;"
                                :style="ex.mode==='reps' ? `background:${form.color};color:#fff;` : 'background:#1e1e1e;color:#666;'">
                            Reps
                        </button>
                        <button type="button" @click="ex.mode='temps'; ex.reps='45s'"
                                style="padding:8px;border-radius:8px;border:none;font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;cursor:pointer;transition:all 0.2s;"
                                :style="ex.mode==='temps' ? `background:${form.color};color:#fff;` : 'background:#1e1e1e;color:#666;'">
                            Temps
                        </button>
                    </div>

                    <!-- Séries / Reps -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                        <div>
                            <label style="font-size:0.65rem;color:#666;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:4px;">Séries</label>
                            <input v-model="ex.sets" placeholder="3"
                                   style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:8px;padding:10px 12px;font-size:16px;outline:none;" />
                        </div>
                        <div>
                            <label style="font-size:0.65rem;color:#666;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:4px;">
                                {{ ex.mode === 'temps' ? 'Durée' : 'Répétitions' }}
                            </label>
                            <input v-model="ex.reps"
                                   :placeholder="ex.mode === 'temps' ? '45s, 1min...' : '8-12'"
                                   style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:8px;padding:10px 12px;font-size:16px;outline:none;" />
                        </div>
                    </div>

                    <!-- Tips -->
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <input v-model="ex.position_tip" placeholder="📍 Position (optionnel)"
                               style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:8px;padding:10px 12px;font-size:16px;outline:none;" />
                        <input v-model="ex.tip" placeholder="💡 Astuce (optionnel)"
                               style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:8px;padding:10px 12px;font-size:16px;outline:none;" />
                    </div>
                </div>

                <!-- Bouton ajouter depuis biblio -->
                <button type="button" @click="activeFormTab = 'bibliotheque'"
                        style="width:100%;padding:14px;border:1.5px dashed #2a2a2a;border-radius:14px;background:transparent;color:#555;cursor:pointer;font-size:0.85rem;letter-spacing:0.5px;margin-bottom:16px;"
                        :style="selectedExercises.length > 0 ? '' : 'display:none'">
                    + Ajouter un exercice
                </button>

                <!-- Soumettre -->
                <button type="submit" :disabled="form.processing || !form.name"
                        style="width:100%;padding:16px;border:none;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.4rem;letter-spacing:2px;cursor:pointer;transition:opacity 0.2s;"
                        :style="{
                            background: form.color,
                            color: '#fff',
                            opacity: (form.processing || !form.name) ? 0.5 : 1,
                            cursor: (form.processing || !form.name) ? 'not-allowed' : 'pointer'
                        }">
                    {{ isEdit ? 'SAUVEGARDER' : 'CRÉER LA SÉANCE' }}
                </button>
            </div>

            <!-- ══ ONGLET BIBLIOTHÈQUE ═════════════════════ -->
            <div v-if="activeFormTab === 'bibliotheque'">

                <!-- Recherche sticky -->
                <div style="position:sticky;top:52px;z-index:10;background:#0D0D0D;padding:0 0 12px;">
                    <input v-model="search" placeholder="🔍  Rechercher un exercice..."
                           style="width:100%;background:#161616;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:13px 16px;font-size:16px;outline:none;" />
                </div>

                <!-- Résultats de recherche -->
                <div v-if="search">
                    <div v-for="ex in allExercises" :key="ex.id"
                         @click="addExercise(ex)"
                         style="display:flex;align-items:center;justify-content:space-between;padding:14px 14px;border-radius:12px;cursor:pointer;margin-bottom:6px;transition:background 0.15s;"
                         :style="selectedExercises.find(s=>s.exercise_id===ex.id)
                             ? 'background:#0f2a1a;border:1px solid #00C97A22;'
                             : 'background:#161616;border:1px solid #1e1e1e;'">
                        <div>
                            <div style="font-weight:500;font-size:0.92rem;">{{ ex.name }}</div>
                            <div style="font-size:0.7rem;color:#666;margin-top:2px;">{{ ex.muscles?.join(', ') }}</div>
                        </div>
                        <span v-if="selectedExercises.find(s=>s.exercise_id===ex.id)"
                              style="color:#00C97A;font-size:1.2rem;flex-shrink:0;">✓</span>
                        <span v-else style="color:#333;font-size:1.4rem;flex-shrink:0;">+</span>
                    </div>
                </div>

                <!-- Groupé par catégorie -->
                <div v-else>
                    <div v-for="(exList, cat) in exercises" :key="cat" style="margin-bottom:20px;">
                        <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:8px;padding-left:4px;">
                            {{ cat }}
                        </div>
                        <div style="background:#161616;border-radius:14px;overflow:hidden;">
                            <div v-for="(ex, idx) in exList" :key="ex.id"
                                 @click="addExercise(ex)"
                                 style="display:flex;align-items:center;justify-content:space-between;padding:14px 14px;cursor:pointer;transition:background 0.12s;gap:12px;"
                                 :style="{
                                     borderTop: idx > 0 ? '1px solid #1a1a1a' : '',
                                     background: selectedExercises.find(s=>s.exercise_id===ex.id) ? '#0f2a1a' : 'transparent'
                                 }">
                                <div style="flex:1;min-width:0;">
                                    <div style="font-weight:500;font-size:0.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ ex.name }}</div>
                                    <div style="font-size:0.7rem;color:#555;margin-top:2px;">{{ ex.muscles?.join(', ') }}</div>
                                </div>
                                <span v-if="selectedExercises.find(s=>s.exercise_id===ex.id)"
                                      style="color:#00C97A;font-size:1.2rem;flex-shrink:0;">✓</span>
                                <span v-else style="color:#2a2a2a;font-size:1.4rem;flex-shrink:0;">+</span>
                            </div>
                        </div>
                    </div>

                    <!-- Gérer bibliothèque -->
                    <div style="text-align:center;padding:8px 0 4px;">
                        <Link href="/exercises"
                              style="color:#444;font-size:0.78rem;text-decoration:none;text-transform:uppercase;letter-spacing:1px;">
                            Gérer la bibliothèque →
                        </Link>
                    </div>
                </div>
            </div>

        </form>
    </AppLayout>
</template>

<style>
@keyframes fadeUp {
    from { opacity:0; transform:translateY(16px); }
    to   { opacity:1; transform:translateY(0); }
}
input, textarea, select { font-family:'DM Sans',sans-serif; }
input::placeholder, textarea::placeholder { color:#555; }
</style>
