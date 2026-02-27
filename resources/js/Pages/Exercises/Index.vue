<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';

const { openConfirm } = useConfirm();
const { toast } = useToast();

const props = defineProps({
    exercisesByCategory: Object,
    user: Object,
});

const CATEGORIES = ['Push', 'Pull', 'Legs', 'Core', 'Cardio', 'Full Body', 'Autre'];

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

const newForm = useForm({
    name:     '',
    muscles:  [],
    category: 'Push',
});

function toggleMuscle(muscle) {
    if (newForm.muscles.includes(muscle)) {
        newForm.muscles = newForm.muscles.filter(m => m !== muscle);
    } else {
        newForm.muscles = [...newForm.muscles, muscle];
    }
}

// ── Édition exercice custom ────────────────────────────────────
const editingExercise = ref(null);
const editForm = useForm({ name: '', muscles: [], category: 'Push' });

function startEdit(ex) {
    editingExercise.value = ex;
    editForm.name     = ex.name;
    editForm.muscles  = [...ex.muscles];
    editForm.category = ex.category;
}

function toggleEditMuscle(muscle) {
    if (editForm.muscles.includes(muscle)) {
        editForm.muscles = editForm.muscles.filter(m => m !== muscle);
    } else {
        editForm.muscles = [...editForm.muscles, muscle];
    }
}

const showForm = ref(false);
const search   = ref('');

const allExercises = computed(() => Object.values(props.exercisesByCategory ?? {}).flat());
const myExercises  = computed(() => allExercises.value.filter(e => !e.is_global));
const totalExercises = computed(() => allExercises.value.length);

const filtered = (list) => {
    if (!search.value) return list;
    return list.filter(e => e.name.toLowerCase().includes(search.value.toLowerCase()));
};

const filteredGlobal = computed(() => {
    const result = {};
    for (const [cat, list] of Object.entries(props.exercisesByCategory)) {
        const globalList = list.filter(e => e.is_global);
        const f = filtered(globalList);
        if (f.length > 0) result[cat] = f;
    }
    return result;
});

function submit() {
    newForm.post('/exercises', {
        onSuccess: () => {
            newForm.reset();
            showForm.value = false;
            toast('Exercice créé');
        },
    });
}

function submitEdit() {
    editForm.put(`/exercises/${editingExercise.value.id}`, {
        onSuccess: () => {
            editingExercise.value = null;
            toast('Exercice mis à jour');
        },
    });
}

async function deleteExercise(id) {
    const ok = await openConfirm(
        'Supprimer l\'exercice',
        'Cet exercice sera supprimé définitivement.',
        'Supprimer'
    );
    if (ok) router.delete(`/exercises/${id}`, { onSuccess: () => toast('Exercice supprimé') });
}
</script>

<template>
    <AppLayout :user="user">

        <!-- ── Header ──────────────────────────────────────── -->
        <div style="margin-bottom:20px;">
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.2rem;letter-spacing:4px;
                       background:linear-gradient(135deg,#fff 0%,#888 100%);
                       -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1;">
                BIBLIOTHÈQUE
            </h1>
            <p style="color:#666;font-size:0.8rem;margin-top:4px;">
                {{ totalExercises }} exercices disponibles
            </p>
        </div>

        <!-- ── Formulaire ajout (panneau dépliable) ────────── -->
        <div v-if="showForm"
             style="background:#161616;border-radius:16px;padding:16px;margin-bottom:20px;border-left:4px solid #E8372A;">
            <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:2px;margin-bottom:14px;">
                Nouvel exercice
            </h2>
            <form @submit.prevent="submit">
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;margin-bottom:6px;">Nom *</label>
                        <input v-model="newForm.name" required placeholder="Ex: Curl biceps câble"
                               style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:12px 14px;font-size:16px;outline:none;" />
                    </div>
                    <div>
                        <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;margin-bottom:8px;">
                            Muscles *
                            <span v-if="newForm.muscles.length" style="color:#E8372A;margin-left:6px;">{{ newForm.muscles.length }} sélectionné{{ newForm.muscles.length > 1 ? 's' : '' }}</span>
                        </label>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <div v-for="(subMuscles, group) in MUSCLE_GROUPS" :key="group">
                                <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#444;margin-bottom:5px;">{{ group }}</div>
                                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                    <button v-for="m in subMuscles" :key="m" type="button"
                                            @click="toggleMuscle(m)"
                                            style="padding:5px 11px;border-radius:20px;font-size:0.73rem;cursor:pointer;transition:all 0.15s;border:1.5px solid;"
                                            :style="newForm.muscles.includes(m)
                                                ? 'background:#E8372A;color:#fff;border-color:#E8372A;font-weight:600;'
                                                : 'background:transparent;color:#555;border-color:#2a2a2a;'">
                                        {{ m }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p v-if="newForm.errors.muscles" style="color:#E8372A;font-size:0.78rem;margin-top:6px;">{{ newForm.errors.muscles }}</p>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;margin-bottom:6px;">Catégorie</label>
                        <select v-model="newForm.category"
                                style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:12px 14px;font-size:16px;outline:none;">
                            <option v-for="cat in CATEGORIES" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <p v-if="newForm.errors.name" style="color:#E8372A;font-size:0.8rem;">{{ newForm.errors.name }}</p>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:4px;">
                        <button type="button" @click="showForm = false"
                                style="padding:13px;border:1px solid #2a2a2a;border-radius:12px;background:transparent;color:#666;cursor:pointer;font-size:0.85rem;">
                            Annuler
                        </button>
                        <button type="submit" :disabled="newForm.processing"
                                style="padding:13px;border:none;border-radius:12px;background:#E8372A;color:#fff;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:1px;">
                            AJOUTER
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ── Recherche ───────────────────────────────────── -->
        <div style="position:sticky;top:52px;z-index:10;background:#0D0D0D;padding:0 0 12px;">
            <input v-model="search" placeholder="🔍  Rechercher un exercice..."
                   style="width:100%;background:#161616;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:13px 16px;font-size:16px;outline:none;" />
        </div>

        <!-- ── Mes exercices (custom) ──────────────────────── -->
        <div v-if="filtered(myExercises).length > 0" style="margin-bottom:28px;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:3px;color:#E8372A;">Mes exercices</h2>
                <span style="font-size:0.7rem;padding:2px 10px;border-radius:20px;background:rgba(232,55,42,0.1);color:#E8372A;letter-spacing:1px;border:1px solid rgba(232,55,42,0.2);">
                    {{ filtered(myExercises).length }}
                </span>
            </div>
            <div style="background:#161616;border-radius:14px;overflow:hidden;border-left:3px solid #E8372A;">
                <div v-for="(ex, i) in filtered(myExercises)" :key="ex.id"
                     style="display:flex;align-items:center;justify-content:space-between;padding:14px;gap:10px;"
                     :style="i > 0 ? 'border-top:1px solid #1a1a1a' : ''">
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:600;font-size:0.92rem;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ ex.name }}</div>
                        <div style="display:flex;flex-wrap:wrap;gap:4px;">
                            <span v-for="m in ex.muscles" :key="m"
                                  style="font-size:0.62rem;padding:2px 6px;border-radius:5px;background:#222;color:#666;text-transform:uppercase;letter-spacing:1px;">
                                {{ m }}
                            </span>
                        </div>
                    </div>
                    <div style="display:flex;gap:6px;flex-shrink:0;">
                        <button @click="startEdit(ex)"
                                style="background:rgba(255,255,255,0.04);border:1px solid #2a2a2a;color:#888;width:36px;height:36px;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                            </svg>
                        </button>
                        <button @click="deleteExercise(ex.id)"
                                style="background:rgba(232,55,42,0.08);border:1px solid rgba(232,55,42,0.15);color:#E8372A;width:36px;height:36px;border-radius:8px;cursor:pointer;font-size:0.85rem;display:flex;align-items:center;justify-content:center;">
                            ✕
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Bibliothèque globale ────────────────────────── -->
        <div>
            <div v-for="(exList, cat) in filteredGlobal" :key="cat" style="margin-bottom:24px;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:3px;color:#F0F0F0;">{{ cat }}</h2>
                    <span style="font-size:0.7rem;padding:2px 10px;border-radius:20px;background:#1e1e1e;color:#666;letter-spacing:1px;">
                        {{ exList.length }}
                    </span>
                </div>
                <div style="background:#161616;border-radius:14px;overflow:hidden;">
                    <div v-for="(ex, i) in exList" :key="ex.id"
                         style="display:flex;align-items:center;justify-content:space-between;padding:14px;gap:10px;"
                         :style="i > 0 ? 'border-top:1px solid #1a1a1a' : ''">
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:500;font-size:0.92rem;margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ ex.name }}</div>
                            <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                <span v-for="m in ex.muscles" :key="m"
                                      style="font-size:0.62rem;padding:2px 6px;border-radius:5px;background:#222;color:#666;text-transform:uppercase;letter-spacing:1px;">
                                    {{ m }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Espace pour le FAB -->
        <div style="height:20px;"></div>

        <!-- ── FAB Ajouter ──────────────────────────────────── -->
        <button v-if="!showForm"
                @click="showForm = true"
                style="position:fixed;bottom:74px;right:16px;background:#E8372A;color:#fff;border:none;width:56px;height:56px;border-radius:50%;font-size:1.8rem;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(232,55,42,0.4);z-index:20;line-height:1;">
            +
        </button>

        <!-- ── Modal édition exercice ──────────────────────── -->
        <Teleport to="body">
            <div v-if="editingExercise"
                 style="position:fixed;inset:0;z-index:50;display:flex;flex-direction:column;justify-content:flex-end;">
                <!-- Backdrop -->
                <div @click="editingExercise = null"
                     style="position:absolute;inset:0;background:rgba(0,0,0,0.7);backdrop-filter:blur(2px);"></div>
                <!-- Sheet -->
                <div style="position:relative;background:#111;border-radius:20px 20px 0 0;padding:20px 16px 32px;max-height:88vh;overflow-y:auto;">
                    <!-- Handle -->
                    <div style="width:40px;height:4px;background:#2a2a2a;border-radius:2px;margin:0 auto 18px;"></div>

                    <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:2px;margin-bottom:16px;color:#F0F0F0;">
                        Modifier l'exercice
                    </h2>

                    <form @submit.prevent="submitEdit">
                        <div style="display:flex;flex-direction:column;gap:14px;">

                            <!-- Nom -->
                            <div>
                                <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;margin-bottom:6px;">Nom *</label>
                                <input v-model="editForm.name" required
                                       style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:12px 14px;font-size:16px;outline:none;" />
                                <p v-if="editForm.errors.name" style="color:#E8372A;font-size:0.78rem;margin-top:4px;">{{ editForm.errors.name }}</p>
                            </div>

                            <!-- Catégorie -->
                            <div>
                                <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;margin-bottom:6px;">Catégorie</label>
                                <select v-model="editForm.category"
                                        style="width:100%;background:#0D0D0D;border:1px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:12px 14px;font-size:16px;outline:none;">
                                    <option v-for="cat in CATEGORIES" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </div>

                            <!-- Muscles -->
                            <div>
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                                    <label style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#666;">
                                        Muscles *
                                        <span v-if="editForm.muscles.length" style="color:#E8372A;margin-left:6px;">
                                            {{ editForm.muscles.length }} sélectionné{{ editForm.muscles.length > 1 ? 's' : '' }}
                                        </span>
                                    </label>
                                    <button v-if="editForm.muscles.length" type="button"
                                            @click="editForm.muscles = []"
                                            style="font-size:0.68rem;color:#555;background:transparent;border:1px solid #2a2a2a;border-radius:6px;padding:3px 8px;cursor:pointer;">
                                        Réinitialiser
                                    </button>
                                </div>

                                <!-- Chips des muscles actuellement sélectionnés -->
                                <div v-if="editForm.muscles.length" style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:12px;padding:10px;background:#0D0D0D;border-radius:10px;border:1px solid #1e1e1e;">
                                    <span v-for="m in editForm.muscles" :key="m"
                                          style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:0.72rem;background:#222;color:#ccc;border:1px solid #333;">
                                        {{ m }}
                                        <button type="button" @click="toggleEditMuscle(m)"
                                                style="background:none;border:none;color:#666;cursor:pointer;font-size:0.85rem;line-height:1;padding:0;display:flex;align-items:center;">✕</button>
                                    </span>
                                </div>

                                <!-- Sélecteur groupé -->
                                <div style="display:flex;flex-direction:column;gap:10px;">
                                    <div v-for="(subMuscles, group) in MUSCLE_GROUPS" :key="group">
                                        <div style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;color:#444;margin-bottom:5px;">{{ group }}</div>
                                        <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                            <button v-for="m in subMuscles" :key="m" type="button"
                                                    @click="toggleEditMuscle(m)"
                                                    style="padding:5px 11px;border-radius:20px;font-size:0.73rem;cursor:pointer;transition:all 0.15s;border:1.5px solid;"
                                                    :style="editForm.muscles.includes(m)
                                                        ? 'background:#E8372A;color:#fff;border-color:#E8372A;font-weight:600;'
                                                        : 'background:transparent;color:#555;border-color:#2a2a2a;'">
                                                {{ m }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <p v-if="editForm.errors.muscles" style="color:#E8372A;font-size:0.78rem;margin-top:6px;">{{ editForm.errors.muscles }}</p>
                            </div>

                            <!-- Boutons -->
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:4px;">
                                <button type="button" @click="editingExercise = null"
                                        style="padding:13px;border:1px solid #2a2a2a;border-radius:12px;background:transparent;color:#666;cursor:pointer;font-size:0.85rem;">
                                    Annuler
                                </button>
                                <button type="submit" :disabled="editForm.processing"
                                        style="padding:13px;border:none;border-radius:12px;background:#E8372A;color:#fff;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1.1rem;letter-spacing:1px;">
                                    ENREGISTRER
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

    </AppLayout>
</template>

<style>
@keyframes fadeUp {
    from { opacity:0; transform:translateY(16px); }
    to   { opacity:1; transform:translateY(0); }
}
select option { background:#161616; }
input::placeholder { color:#555; }
input:focus, select:focus { border-color:#E8372A !important; outline:none; }
</style>
