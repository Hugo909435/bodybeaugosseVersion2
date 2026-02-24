<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '' });

const submit = () => {
    form.post('/login', { onFinish: () => form.reset('password') });
};
</script>

<template>
    <div style="min-height:100vh;background:#0D0D0D;display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'DM Sans',sans-serif;padding:24px 16px;">

        <component :is="'style'">
            *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
            body { background:#0D0D0D; }
            input { font-family:'DM Sans',sans-serif; font-size:16px; }
            input::placeholder { color:#555; }
            * { -webkit-tap-highlight-color: transparent; }
        </component>

        <!-- Logo -->
        <div style="text-align:center;margin-bottom:40px;">
            <img src="/assets/colored-logo.png" alt="BBG" style="height:220px;width:auto;display:block;margin:0 auto 16px;"/>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:clamp(2rem,10vw,3.2rem);letter-spacing:6px;
                       background:linear-gradient(135deg,#fff 0%,#666 100%);
                       -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1;">
                Body Beau Gosse
            </h1>
            <p style="color:#555;text-transform:uppercase;letter-spacing:2px;font-size:0.78rem;margin-top:10px;">
                Connecte-toi pour continuer
            </p>
        </div>

        <!-- Formulaire -->
        <div style="width:100%;max-width:420px;background:#161616;border-radius:20px;padding:28px 20px;border:1px solid #1e1e1e;">
            <form @submit.prevent="submit" style="display:flex;flex-direction:column;gap:16px;">

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Email</label>
                    <input v-model="form.email" type="email" required autocomplete="email" placeholder="vous@exemple.fr"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                </div>

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Mot de passe</label>
                    <input v-model="form.password" type="password" required autocomplete="current-password" placeholder="••••••••"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                </div>

                <div v-if="form.errors.email"
                     style="background:rgba(232,55,42,0.08);border:1px solid rgba(232,55,42,0.2);border-radius:10px;padding:12px 14px;color:#ff9a94;font-size:0.85rem;display:flex;gap:8px;align-items:center;">
                    ⚠️ {{ form.errors.email }}
                </div>

                <button type="submit" :disabled="form.processing"
                        style="width:100%;background:#E8372A;color:#fff;border:none;padding:16px;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;cursor:pointer;transition:opacity 0.2s;margin-top:4px;"
                        :style="form.processing ? 'opacity:0.6;cursor:not-allowed' : 'opacity:1'">
                    SE CONNECTER
                </button>

            </form>
        </div>

    </div>
</template>
