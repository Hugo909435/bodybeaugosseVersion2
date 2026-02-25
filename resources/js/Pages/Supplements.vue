<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:        Object,
    supplements: Array,
    today:       String,
});

const addForm = useForm({ name: '' });

function add() {
    if (!addForm.name.trim()) return;
    addForm.post('/supplements', {
        onSuccess: () => { addForm.reset('name'); },
    });
}

function toggle(supplement) {
    router.post(`/supplements/${supplement.id}/toggle`, {}, { preserveScroll: true });
}

function remove(supplement) {
    router.delete(`/supplements/${supplement.id}`, { preserveScroll: true });
}

// Format date FR
function formatToday() {
    return new Date(props.today + 'T00:00:00').toLocaleDateString('fr-FR', {
        weekday: 'long', day: 'numeric', month: 'long',
    });
}
</script>

<template>
    <AppLayout :user="user">

        <!-- Header -->
        <div style="margin-bottom:24px;">
            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#555;margin-bottom:6px;">
                {{ formatToday() }}
            </p>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:3px;line-height:1;">
                Compléments
            </h1>
            <p style="font-size:0.78rem;color:#555;margin-top:6px;">
                Coche tes compléments pris aujourd'hui
            </p>
        </div>

        <!-- Liste des compléments -->
        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:32px;">

            <div v-if="supplements.length === 0"
                 style="text-align:center;padding:40px 0;color:#333;">
                <div style="font-size:2.5rem;margin-bottom:10px;">💊</div>
                <p style="font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:#444;">
                    Aucun complément ajouté
                </p>
                <p style="font-size:0.72rem;color:#333;margin-top:6px;">
                    Ajoute tes compléments ci-dessous
                </p>
            </div>

            <div v-for="s in supplements" :key="s.id"
                 style="display:flex;align-items:center;gap:14px;background:#161616;border-radius:16px;padding:16px 18px;"
                 :style="s.taken_today ? 'border:1px solid #00C97A33;' : 'border:1px solid #1e1e1e;'">

                <!-- Checkbox -->
                <button @click="toggle(s)"
                        style="width:28px;height:28px;border-radius:8px;border:none;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all 0.15s;"
                        :style="s.taken_today
                            ? 'background:#00C97A;color:#000;'
                            : 'background:#1e1e1e;border:2px solid #2a2a2a;color:#333;'">
                    <svg v-if="s.taken_today" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </button>

                <!-- Nom -->
                <span style="flex:1;font-weight:600;font-size:0.95rem;transition:color 0.15s;"
                      :style="s.taken_today ? 'color:#F0F0F0;' : 'color:#777;'">
                    {{ s.name }}
                </span>

                <!-- Badge pris -->
                <span v-if="s.taken_today"
                      style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1px;padding:3px 10px;border-radius:20px;background:#00C97A15;color:#00C97A;border:1px solid #00C97A33;">
                    Pris ✓
                </span>

                <!-- Supprimer -->
                <button @click="remove(s)"
                        style="background:none;border:none;color:#333;cursor:pointer;padding:4px;display:flex;align-items:center;justify-content:center;border-radius:6px;transition:color 0.15s;"
                        @mouseenter="$event.currentTarget.style.color='#ff4444'"
                        @mouseleave="$event.currentTarget.style.color='#333'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14H6L5 6"/>
                        <path d="M10 11v6M14 11v6"/>
                        <path d="M9 6V4h6v2"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Résumé du jour -->
        <div v-if="supplements.length > 0"
             style="background:#161616;border-radius:16px;padding:16px 18px;margin-bottom:32px;border:1px solid #1e1e1e;display:flex;align-items:center;gap:16px;">
            <div style="font-size:1.8rem;">{{ supplements.filter(s => s.taken_today).length === supplements.length && supplements.length > 0 ? '🏆' : '💊' }}</div>
            <div>
                <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:2px;">Aujourd'hui</div>
                <div style="font-weight:700;font-size:1rem;">
                    {{ supplements.filter(s => s.taken_today).length }}
                    <span style="color:#555;font-weight:400;font-size:0.85rem;">/ {{ supplements.length }} pris</span>
                </div>
                <div v-if="supplements.filter(s => s.taken_today).length === supplements.length && supplements.length > 0"
                     style="font-size:0.7rem;color:#00C97A;margin-top:2px;">
                    Tous tes compléments pris !
                </div>
            </div>
        </div>

        <!-- Formulaire ajout -->
        <div style="background:#161616;border-radius:16px;padding:18px;border:1px solid #1e1e1e;">
            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:14px;">
                Ajouter un complément
            </p>
            <form @submit.prevent="add" style="display:flex;gap:10px;">
                <input v-model="addForm.name"
                       type="text"
                       placeholder="Ex: Créatine, Whey, Vitamine D…"
                       style="flex:1;background:#111;border:1px solid #222;border-radius:10px;padding:12px 14px;color:#F0F0F0;font-size:0.9rem;outline:none;"
                       @focus="$event.target.style.borderColor='#00C97A44'"
                       @blur="$event.target.style.borderColor='#222'">
                <button type="submit"
                        :disabled="addForm.processing || !addForm.name.trim()"
                        style="background:#00C97A;color:#000;border:none;border-radius:10px;padding:12px 18px;font-weight:700;font-size:0.9rem;cursor:pointer;white-space:nowrap;transition:opacity 0.15s;"
                        :style="(!addForm.name.trim() || addForm.processing) ? 'opacity:0.4;cursor:not-allowed;' : ''">
                    + Ajouter
                </button>
            </form>
            <p v-if="addForm.errors.name" style="color:#ff4444;font-size:0.75rem;margin-top:8px;">
                {{ addForm.errors.name }}
            </p>
        </div>

    </AppLayout>
</template>
