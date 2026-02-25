<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    exercisesByCategory: Object,
    user: Object,
});

const CATEGORIES = ['Push', 'Pull', 'Legs', 'Core', 'Cardio', 'Full Body', 'Autre'];

const MUSCLES = [
    'Pectoraux', 'Pectoraux hauts', 'Pectoraux bas',
    'Dorsaux', 'Trapèzes',
    'Épaules', 'Épaules médianes', 'Épaules postérieures',
    'Biceps', 'Triceps', 'Avant-bras',
    'Quadriceps', 'Ischios', 'Fessiers', 'Mollets', 'Adducteurs',
    'Abdominaux', 'Obliques', 'Core',
    'Cardio',
];

const newForm = useForm({
    name:     '',
    muscles:  [],
    category: 'Push',
});

function toggleMuscle(muscle) {
    const idx = newForm.muscles.indexOf(muscle);
    if (idx === -1) newForm.muscles.push(muscle);
    else newForm.muscles.splice(idx, 1);
}

const showForm = ref(false);
const search   = ref('');

const filtered = (list) => {
    if (!search.value) return list;
    return list.filter(e => e.name.toLowerCase().includes(search.value.toLowerCase()));
};

function submit() {
    newForm.post('/exercises', {
        onSuccess: () => { newForm.reset(); showForm.value = false; },
    });
}

function deleteExercise(id) {
    if (confirm('Supprimer cet exercice ?')) router.delete(`/exercises/${id}`);
}

const totalExercises = Object.values(props.exercisesByCategory).flat().length;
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
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <button v-for="m in MUSCLES" :key="m" type="button"
                                    @click="toggleMuscle(m)"
                                    style="padding:6px 12px;border-radius:20px;font-size:0.75rem;cursor:pointer;transition:all 0.15s;border:1.5px solid;"
                                    :style="newForm.muscles.includes(m)
                                        ? 'background:#E8372A;color:#fff;border-color:#E8372A;font-weight:600;'
                                        : 'background:transparent;color:#555;border-color:#2a2a2a;'">
                                {{ m }}
                            </button>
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

        <!-- ── Catégories ──────────────────────────────────── -->
        <div>
            <div v-for="(exList, cat) in exercisesByCategory" :key="cat" style="margin-bottom:24px;">
                <div v-if="filtered(exList).length > 0">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                        <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:3px;color:#F0F0F0;">{{ cat }}</h2>
                        <span style="font-size:0.7rem;padding:2px 10px;border-radius:20px;background:#1e1e1e;color:#666;letter-spacing:1px;">
                            {{ filtered(exList).length }}
                        </span>
                    </div>

                    <div style="background:#161616;border-radius:14px;overflow:hidden;">
                        <div v-for="(ex, i) in filtered(exList)" :key="ex.id"
                             style="display:flex;align-items:center;justify-content:space-between;padding:14px 14px;gap:10px;"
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

                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                                <span v-if="ex.is_global"
                                      style="font-size:0.62rem;padding:2px 8px;border-radius:6px;background:rgba(0,201,122,0.08);color:#00C97A;border:1px solid rgba(0,201,122,0.15);letter-spacing:1px;text-transform:uppercase;">
                                    Global
                                </span>
                                <button v-if="!ex.is_global"
                                        @click="deleteExercise(ex.id)"
                                        style="background:rgba(232,55,42,0.08);border:1px solid rgba(232,55,42,0.15);color:#E8372A;width:36px;height:36px;border-radius:8px;cursor:pointer;font-size:0.85rem;display:flex;align-items:center;justify-content:center;">
                                    ✕
                                </button>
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
