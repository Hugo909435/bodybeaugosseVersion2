<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const mode = ref('login'); // 'login' | 'register'

const loginForm = useForm({ email: '', password: '' });
const registerForm = useForm({ name: '', email: '', password: '', password_confirmation: '' });

const submitLogin = () => {
    loginForm.post('/login', { onFinish: () => loginForm.reset('password') });
};

const submitRegister = () => {
    registerForm.post('/register', { onFinish: () => registerForm.reset('password', 'password_confirmation') });
};

const switchMode = (m) => {
    mode.value = m;
    loginForm.clearErrors();
    registerForm.clearErrors();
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
        <div style="text-align:center;margin-bottom:32px;">
            <img src="/assets/colored-logo.png" alt="BBG" style="height:180px;width:auto;display:block;margin:0 auto 16px;"/>
            <h1 style="font-family:'Bebas Neue',sans-serif;font-size:clamp(2rem,10vw,3.2rem);letter-spacing:6px;
                       background:linear-gradient(135deg,#fff 0%,#666 100%);
                       -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;line-height:1;">
                Body Beau Gosse
            </h1>
        </div>

        <!-- Toggle login / register -->
        <div style="display:flex;background:#161616;border-radius:14px;padding:4px;margin-bottom:24px;width:100%;max-width:420px;border:1px solid #1e1e1e;">
            <button type="button" @click="switchMode('login')"
                    style="flex:1;padding:10px;border-radius:10px;border:none;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:2px;transition:all 0.2s;"
                    :style="mode === 'login' ? 'background:#E8372A;color:#fff;' : 'background:transparent;color:#555;'">
                Connexion
            </button>
            <button type="button" @click="switchMode('register')"
                    style="flex:1;padding:10px;border-radius:10px;border:none;cursor:pointer;font-family:'Bebas Neue',sans-serif;font-size:1rem;letter-spacing:2px;transition:all 0.2s;"
                    :style="mode === 'register' ? 'background:#E8372A;color:#fff;' : 'background:transparent;color:#555;'">
                Inscription
            </button>
        </div>

        <!-- Formulaire connexion -->
        <div v-if="mode === 'login'" style="width:100%;max-width:420px;background:#161616;border-radius:20px;padding:28px 20px;border:1px solid #1e1e1e;">
            <form @submit.prevent="submitLogin" style="display:flex;flex-direction:column;gap:16px;">

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Email</label>
                    <input v-model="loginForm.email" type="email" required autocomplete="email" placeholder="vous@exemple.fr"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                </div>

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Mot de passe</label>
                    <input v-model="loginForm.password" type="password" required autocomplete="current-password" placeholder="••••••••"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                </div>

                <div v-if="loginForm.errors.email"
                     style="background:rgba(232,55,42,0.08);border:1px solid rgba(232,55,42,0.2);border-radius:10px;padding:12px 14px;color:#ff9a94;font-size:0.85rem;display:flex;gap:8px;align-items:center;">
                    ⚠️ {{ loginForm.errors.email }}
                </div>

                <button type="submit" :disabled="loginForm.processing"
                        style="width:100%;background:#E8372A;color:#fff;border:none;padding:16px;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;cursor:pointer;transition:opacity 0.2s;margin-top:4px;"
                        :style="loginForm.processing ? 'opacity:0.6;cursor:not-allowed' : 'opacity:1'">
                    SE CONNECTER
                </button>

            </form>
        </div>

        <!-- Formulaire inscription -->
        <div v-if="mode === 'register'" style="width:100%;max-width:420px;background:#161616;border-radius:20px;padding:28px 20px;border:1px solid #1e1e1e;">
            <form @submit.prevent="submitRegister" style="display:flex;flex-direction:column;gap:16px;">

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Prénom / Pseudo</label>
                    <input v-model="registerForm.name" type="text" required autocomplete="name" placeholder="Ton prénom"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                    <span v-if="registerForm.errors.name" style="color:#ff9a94;font-size:0.78rem;margin-top:4px;display:block;">{{ registerForm.errors.name }}</span>
                </div>

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Email</label>
                    <input v-model="registerForm.email" type="email" required autocomplete="email" placeholder="vous@exemple.fr"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                    <span v-if="registerForm.errors.email" style="color:#ff9a94;font-size:0.78rem;margin-top:4px;display:block;">{{ registerForm.errors.email }}</span>
                </div>

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Mot de passe</label>
                    <input v-model="registerForm.password" type="password" required autocomplete="new-password" placeholder="8 caractères minimum"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                    <span v-if="registerForm.errors.password" style="color:#ff9a94;font-size:0.78rem;margin-top:4px;display:block;">{{ registerForm.errors.password }}</span>
                </div>

                <div>
                    <label style="display:block;font-size:0.65rem;text-transform:uppercase;letter-spacing:2px;color:#666;margin-bottom:8px;">Confirmer le mot de passe</label>
                    <input v-model="registerForm.password_confirmation" type="password" required autocomplete="new-password" placeholder="••••••••"
                           style="width:100%;background:#0D0D0D;border:1.5px solid #2a2a2a;color:#F0F0F0;border-radius:12px;padding:14px 16px;font-size:16px;outline:none;transition:border-color 0.2s;"
                           @focus="$event.target.style.borderColor='#E8372A'"
                           @blur="$event.target.style.borderColor='#2a2a2a'" />
                    <span v-if="registerForm.errors.password_confirmation" style="color:#ff9a94;font-size:0.78rem;margin-top:4px;display:block;">{{ registerForm.errors.password_confirmation }}</span>
                </div>

                <button type="submit" :disabled="registerForm.processing"
                        style="width:100%;background:#E8372A;color:#fff;border:none;padding:16px;border-radius:14px;font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;cursor:pointer;transition:opacity 0.2s;margin-top:4px;"
                        :style="registerForm.processing ? 'opacity:0.6;cursor:not-allowed' : 'opacity:1'">
                    S'INSCRIRE
                </button>

            </form>
        </div>

    </div>
</template>
