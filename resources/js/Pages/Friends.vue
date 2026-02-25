<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    user:             Object,
    friends:          Array,
    pending_requests: Array,
});

const days   = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
const addForm = useForm({ email: '' });

const sendRequest = () => {
    addForm.post('/friends', {
        onSuccess: () => addForm.reset(),
    });
};

const accept = (id) => router.post(`/friends/${id}/accept`);
const decline = (id) => router.delete(`/friends/${id}`);
const remove  = (id) => router.delete(`/friends/${id}`);
</script>

<template>
    <AppLayout :user="user">

        <h2 style="font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:3px;color:#F0F0F0;margin-bottom:20px;">
            Amis
        </h2>

        <!-- ── Ajouter un ami ─────────────────────────────── -->
        <div style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:18px;margin-bottom:24px;">
            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:12px;">Ajouter par email</p>
            <form @submit.prevent="sendRequest" style="display:flex;gap:8px;">
                <input v-model="addForm.email" type="email" placeholder="ami@exemple.fr" required
                       style="flex:1;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:10px;padding:12px 14px;font-size:15px;outline:none;transition:border-color 0.2s;"
                       @focus="$event.target.style.borderColor='#E8372A'"
                       @blur="$event.target.style.borderColor='#2a2a2a'" />
                <button type="submit" :disabled="addForm.processing"
                        style="background:#E8372A;color:#fff;border:none;padding:12px 18px;border-radius:10px;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:1px;white-space:nowrap;"
                        :style="addForm.processing ? 'opacity:0.6' : ''">
                    Envoyer
                </button>
            </form>
            <p v-if="addForm.errors.email" style="color:#ff9a94;font-size:0.8rem;margin-top:8px;">
                {{ addForm.errors.email }}
            </p>
        </div>

        <!-- ── Demandes reçues ────────────────────────────── -->
        <div v-if="pending_requests.length > 0" style="margin-bottom:24px;">
            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:12px;">
                Demandes reçues
                <span style="background:#E8372A;color:#fff;border-radius:20px;padding:1px 7px;font-size:0.6rem;margin-left:6px;">{{ pending_requests.length }}</span>
            </p>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <div v-for="req in pending_requests" :key="req.id"
                     style="background:#161616;border:1px solid #1e1e1e;border-radius:14px;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <div>
                        <p style="font-weight:600;color:#F0F0F0;font-size:0.95rem;">{{ req.requester.name }}</p>
                        <p style="color:#555;font-size:0.78rem;">{{ req.requester.email }}</p>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button @click="accept(req.id)"
                                style="background:#22c55e;color:#fff;border:none;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:0.8rem;font-weight:600;">
                            Accepter
                        </button>
                        <button @click="decline(req.id)"
                                style="background:#1e1e1e;color:#888;border:1px solid #2a2a2a;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:0.8rem;">
                            Refuser
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Liste d'amis ───────────────────────────────── -->
        <div v-if="friends.length === 0" style="text-align:center;padding:48px 0;color:#444;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 12px;display:block;">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <p style="font-size:0.85rem;text-transform:uppercase;letter-spacing:1px;">Aucun ami pour l'instant</p>
        </div>

        <div v-else style="display:flex;flex-direction:column;gap:14px;">
            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:4px;">
                Semaine passée
            </p>

            <div v-for="friend in friends" :key="friend.id"
                 style="background:#161616;border:1px solid #1e1e1e;border-radius:16px;padding:16px;">

                <!-- En-tête ami -->
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <!-- Avatar initiale -->
                        <div style="width:38px;height:38px;border-radius:50%;background:#E8372A;display:flex;align-items:center;justify-content:center;font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:#fff;flex-shrink:0;">
                            {{ friend.name.charAt(0).toUpperCase() }}
                        </div>
                        <div>
                            <p style="font-weight:600;color:#F0F0F0;font-size:0.95rem;line-height:1.2;">{{ friend.name }}</p>
                            <p style="color:#555;font-size:0.75rem;">
                                {{ friend.sessions_count }} séance{{ friend.sessions_count > 1 ? 's' : '' }} la semaine passée
                            </p>
                        </div>
                    </div>
                    <button @click="remove(friend.id)"
                            style="background:transparent;border:none;color:#333;cursor:pointer;padding:4px;font-size:1rem;line-height:1;">
                        ✕
                    </button>
                </div>

                <!-- Jours de la semaine -->
                <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;margin-bottom:14px;">
                    <div v-for="(count, i) in friend.sessions_by_day" :key="i"
                         style="display:flex;flex-direction:column;align-items:center;gap:4px;">
                        <span style="font-size:0.6rem;color:#444;text-transform:uppercase;letter-spacing:0.5px;">{{ days[i] }}</span>
                        <div :style="`width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700;
                            ${count > 0
                                ? 'background:#E8372A;color:#fff;'
                                : 'background:#1a1a1a;color:#333;border:1px solid #222;'}`">
                            {{ count > 0 ? count : '·' }}
                        </div>
                    </div>
                </div>

                <!-- PRs -->
                <div v-if="friend.prs.length > 0">
                    <p style="font-size:0.6rem;text-transform:uppercase;letter-spacing:1.5px;color:#f59e0b;margin-bottom:8px;display:flex;align-items:center;gap:5px;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="#f59e0b"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        Nouveaux records
                    </p>
                    <div style="display:flex;flex-direction:column;gap:6px;">
                        <div v-for="pr in friend.prs" :key="pr.exercise"
                             style="background:#1a1500;border:1px solid #2a2000;border-radius:10px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;">
                            <span style="color:#F0F0F0;font-size:0.85rem;font-weight:500;">{{ pr.exercise }}</span>
                            <div style="text-align:right;">
                                <span style="color:#f59e0b;font-weight:700;font-size:0.9rem;">{{ pr.weight }} kg</span>
                                <span v-if="pr.previous" style="color:#555;font-size:0.72rem;display:block;">
                                    avant : {{ pr.previous }} kg
                                </span>
                                <span v-else style="color:#555;font-size:0.72rem;display:block;">
                                    1er record
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <p v-else-if="friend.sessions_count > 0" style="color:#333;font-size:0.78rem;text-align:center;padding-top:4px;">
                    Aucun record cette semaine
                </p>

                <p v-else style="color:#333;font-size:0.78rem;text-align:center;padding-top:4px;">
                    Pas d'entraînement la semaine passée
                </p>

            </div>
        </div>

    </AppLayout>
</template>
