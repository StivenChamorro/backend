<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import {
    getSavedLanguage,
    retranslateText,
    saveLanguage,
    translate,
    translateApiError,
    translateApiMessage,
} from './locales.mjs';

const language = ref(getSavedLanguage(localStorage));
const t = (key, values) => translate(language.value, key, values);
const resetParams = new URLSearchParams(window.location.search);
const screen = ref(resetParams.has('reset_token') ? 'reset' : 'home');
const user = ref(null);
const hasPin = ref(false);
const unlocked = ref(false);
const loading = ref(false);
const error = ref('');
const message = ref('');
const children = ref([]);
const child = ref(null);
const topics = ref([]);
const store = ref({ diamonds: 0, articles: [] });
const summary = ref(null);
const authMode = ref('login');
const authForm = reactive({ name: '', last_name: '', email: '', password: '', password_confirmation: '', terms_accepted: false });
const resetForm = reactive({ email: resetParams.get('email') || '', token: resetParams.get('reset_token') || '', password: '', password_confirmation: '' });
const pinForm = reactive({ pin: '', pin_confirmation: '', current_password: '' });
const childForm = reactive({ nickname: '', about: '' });
const game = reactive({ attemptId: null, level: null, questions: [], index: 0, feedback: null, hint: '', elapsed: 0, paused: false, result: null });
const contentType = ref('topics');
const contentRecords = ref([]);
const contentJson = ref('');
const adminUsers = ref([]);
const adminChildren = ref([]);
let clock = null;
const currentQuestion = computed(() => game.questions[game.index] || null);
const elapsedLabel = computed(() => `${Math.floor(game.elapsed / 60).toString().padStart(2, '0')}:${(game.elapsed % 60).toString().padStart(2, '0')}`);
const roleLabel = computed(() => localizeRole(user.value?.role));

function localizeRole(role) {
    const roleKeys = { admin: 'administratorRole', content_editor: 'contentEditorRole', parent: 'familyRole' };
    return t(roleKeys[role] || 'familyRole');
}

function localizeStatus(status) {
    const statusKeys = { active: 'statusActive', suspended: 'statusSuspended', draft: 'statusDraft', published: 'statusPublished' };
    return statusKeys[status] ? t(statusKeys[status]) : status;
}

function localizeDifficulty(difficulty) {
    const difficultyKeys = { easy: 'difficultyEasy', medium: 'difficultyMedium', hard: 'difficultyHard' };
    return difficultyKeys[difficulty] ? t(difficultyKeys[difficulty]) : difficulty;
}

function setError(value) {
    error.value = value || '';
    if (value) message.value = '';
}

async function api(path, options = {}) {
    const headers = {
        Accept: 'application/json',
        'Accept-Language': language.value,
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        ...options.headers,
    };
    if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
    let response;
    try {
        response = await fetch(`/api/${path}`, {
            credentials: 'same-origin',
            ...options,
            headers,
            body: options.body && !(options.body instanceof FormData) ? JSON.stringify(options.body) : options.body,
        });
    } catch {
        throw new Error(t('networkError'));
    }
    let data = {};
    if (response.status !== 204) {
        try {
            data = await response.json();
        } catch {
            throw new Error(t('invalidResponse'));
        }
    }
    if (!response.ok) {
        const error = new Error(translateApiError(data, language.value));
        error.status = response.status;
        throw error;
    }
    return data;
}

async function loadSession() {
    loading.value = true;
    try {
        const data = await api('auth/me');
        user.value = data.user;
        hasPin.value = data.has_parent_pin;
        unlocked.value = data.parent_unlocked;
        if (user.value.role === 'admin' || user.value.role === 'content_editor') {
            screen.value = 'content';
            await loadContent();
        } else if (!unlocked.value) {
            screen.value = 'pin';
        } else {
            await loadChildren();
            screen.value = child.value ? 'dashboard' : 'children';
        }
    } catch (e) {
        user.value = null;
        unlocked.value = false;
        if (e.status !== 401) setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function submitAuth() {
    loading.value = true;
    try {
        await api(`auth/${authMode.value === 'register' ? 'register' : 'login'}`, { method: 'POST', body: { ...authForm } });
        await loadSession();
        setError('');
    } catch (e) {
        setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function requestPasswordReset() {
    try {
        const data = await api('auth/forgot-password', { method: 'POST', body: { email: authForm.email } });
        message.value = translateApiMessage(data.message, language.value);
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function submitPasswordReset() {
    try {
        await api('auth/reset-password', { method: 'POST', body: { ...resetForm } });
        history.replaceState(null, '', '/');
        screen.value = 'auth';
        authMode.value = 'login';
        message.value = t('passwordUpdated');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function unlock() {
    loading.value = true;
    try {
        if (hasPin.value) {
            await api('auth/parent/unlock', { method: 'POST', body: { pin: pinForm.pin } });
        } else {
            await api('auth/parent/pin', { method: 'PUT', body: {
                current_password: pinForm.current_password,
                pin: pinForm.pin,
                pin_confirmation: pinForm.pin_confirmation,
            } });
        }
        await loadSession();
        setError('');
    } catch (e) {
        setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function loadChildren() {
    const data = await api('children');
    children.value = data.data;
    const preferred = Number(sessionStorage.getItem('wooperland-child'));
    child.value = children.value.find((item) => item.id === preferred) || children.value[0] || null;
    if (child.value) await api(`children/${child.value.id}/select`, { method: 'POST' });
}

async function createChild() {
    loading.value = true;
    try {
        await api('children', { method: 'POST', body: { ...childForm } });
        childForm.nickname = '';
        childForm.about = '';
        await loadChildren();
        screen.value = 'dashboard';
        setError('');
    } catch (e) {
        setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function deleteChildProfile(item) {
    if (!window.confirm(t('confirmDeleteChild', { nickname: item.nickname }))) return;

    try {
        await api(`children/${item.id}`, { method: 'DELETE' });
        if (child.value?.id === item.id) sessionStorage.removeItem('wooperland-child');
        await loadChildren();
        message.value = t('childProfileDeletedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function selectChild(nextChild) {
    child.value = nextChild;
    sessionStorage.setItem('wooperland-child', String(nextChild.id));
    await api(`children/${nextChild.id}/select`, { method: 'POST' });
    screen.value = 'dashboard';
}

async function loadTopics() {
    if (!child.value) return;
    loading.value = true;
    try {
        topics.value = (await api(`children/${child.value.id}/topics`)).data;
        screen.value = 'topics';
        setError('');
    } catch (e) {
        setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function startLevel(level, topic) {
    loading.value = true;
    try {
        const data = await api(`children/${child.value.id}/levels/${level.id}/attempts`, { method: 'POST', body: {} });
        game.attemptId = data.attempt_id;
        game.level = { ...level, topic: topic.name };
        game.questions = data.questions;
        game.index = 0;
        game.feedback = null;
        game.hint = '';
        game.elapsed = 0;
        game.paused = false;
        game.result = null;
        screen.value = 'game';
        setError('');
    } catch (e) {
        setError(e.message);
    } finally {
        loading.value = false;
    }
}

async function submitAnswer(answerId) {
    try {
        game.feedback = await api(`children/${child.value.id}/attempts/${game.attemptId}/answers`, {
            method: 'POST',
            body: { question_id: currentQuestion.value.id, answer_id: answerId },
        });
        game.hint = '';
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function requestHint() {
    try {
        const data = await api(`children/${child.value.id}/attempts/${game.attemptId}/hints`, {
            method: 'POST',
            body: { question_id: currentQuestion.value.id },
        });
        game.hint = data.hint;
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function nextQuestion() {
    if (game.index < game.questions.length - 1) {
        game.index += 1;
        game.feedback = null;
        game.hint = '';
        return;
    }
    try {
        game.result = await api(`children/${child.value.id}/attempts/${game.attemptId}/complete`, { method: 'POST', body: {} });
        game.paused = true;
    } catch (e) {
        setError(e.message);
    }
}

async function togglePause() {
    try {
        const action = game.paused ? 'resume' : 'pause';
        const data = await api(`children/${child.value.id}/attempts/${game.attemptId}/${action}`, { method: 'POST', body: {} });
        game.elapsed = data.elapsed_seconds;
        game.paused = !game.paused;
    } catch (e) {
        setError(e.message);
    }
}

async function loadStore() {
    try {
        store.value = await api(`children/${child.value.id}/store`);
        screen.value = 'store';
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function purchase(article, refund = false) {
    try {
        const action = refund ? 'refund' : 'purchase';
        await api(`children/${child.value.id}/store/${article.id}/${action}`, { method: 'POST', body: {} });
        await loadStore();
        message.value = refund ? t('purchaseRefundedMessage') : t('avatarUnlockedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function equipAvatar(article) {
    try {
        await api(`children/${child.value.id}/store/${article.id}/equip`, { method: 'POST', body: {} });
        await loadChildren();
        child.value = children.value.find((item) => item.id === child.value.id);
        await loadStore();
        message.value = t('avatarEquippedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function saveProfile() {
    try {
        await api(`children/${child.value.id}`, { method: 'PUT', body: { nickname: childForm.nickname, about: childForm.about } });
        await loadChildren();
        child.value = children.value.find((item) => item.id === child.value.id);
        message.value = t('profileSavedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function uploadAvatar(event) {
    const image = event.target.files?.[0];
    if (!image) return;
    const form = new FormData();
    form.append('image', image);
    try {
        await api(`children/${child.value.id}/avatar`, { method: 'POST', body: form });
        await loadChildren();
        child.value = children.value.find((item) => item.id === child.value.id);
        message.value = t('avatarUpdatedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function loadSummary() {
    try {
        summary.value = await api(`children/${child.value.id}/summary`);
        screen.value = 'summary';
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function loadContent() {
    try {
        contentRecords.value = (await api(`admin/content/${contentType.value}`)).data.data;
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function loadAdminUsers() {
    try {
        adminUsers.value = (await api('admin/users')).data.data;
        screen.value = 'adminUsers';
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function loadAdminChildren() {
    try {
        adminChildren.value = (await api('admin/children')).data.data;
        screen.value = 'adminChildren';
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function updateAdminUser(userRecord, change) {
    try {
        if (change === 'role') {
            await api(`admin/users/${userRecord.id}/role`, {
                method: 'PUT',
                body: { role: userRecord.role === 'content_editor' ? 'parent' : 'content_editor' },
            });
        } else {
            await api(`admin/users/${userRecord.id}/status`, {
                method: 'PUT',
                body: { status: userRecord.status === 'active' ? 'suspended' : 'active' },
            });
        }
        await loadAdminUsers();
    } catch (e) {
        setError(e.message);
    }
}

async function deleteAdminUser(userRecord) {
    if (!window.confirm(t('confirmDeleteAccount', { email: userRecord.email }))) return;
    try {
        await api(`admin/users/${userRecord.id}`, { method: 'DELETE' });
        await loadAdminUsers();
    } catch (e) {
        setError(e.message);
    }
}

async function deleteAdminChild(childRecord) {
    if (!window.confirm(t('confirmDeleteChild', { nickname: childRecord.nickname }))) return;
    try {
        await api(`admin/children/${childRecord.id}`, { method: 'DELETE' });
        await loadAdminChildren();
    } catch (e) {
        setError(e.message);
    }
}

function contentTemplate(type) {
    return {
        topics: { name: t('contentTemplateTopicName'), description: t('contentTemplateTopicDescription'), image: null },
        levels: { name: t('contentTemplateLevelName'), topic_id: 1, sequence: 1, difficulty: 'easy', score: 150 },
        questions: { question: t('contentTemplateQuestion'), level_id: 1, correct_answer: t('contentTemplateCorrectAnswer'), score: 10, clues: [t('contentTemplateClue1'), t('contentTemplateClue2'), t('contentTemplateClue3'), t('contentTemplateClue4'), t('contentTemplateClue5')], explanation: t('contentTemplateExplanation'), answers: [t('contentTemplateMoon'), t('contentTemplateSun'), t('contentTemplateMars'), t('contentTemplateSaturn')] },
        stores: { name: t('contentTemplateStoreName'), description: t('contentTemplateStoreDescription') },
        articles: { name: t('contentTemplateAvatarName'), description: t('contentTemplateAvatarDescription'), price: 10, avatar: null, type: 'normal', store_id: null },
    }[type];
}

async function selectContentType() {
    contentJson.value = JSON.stringify(contentTemplate(contentType.value), null, 2);
    await loadContent();
}

async function saveContent() {
    try {
        const data = JSON.parse(contentJson.value);
        await api(`admin/content/${contentType.value}`, { method: 'POST', body: data });
        contentJson.value = JSON.stringify(contentTemplate(contentType.value), null, 2);
        await loadContent();
        message.value = t('draftCreatedMessage');
        setError('');
    } catch (e) {
        setError(e instanceof SyntaxError ? t('invalidJson') : e.message);
    }
}

function editContent(record) {
    contentJson.value = JSON.stringify(record, null, 2);
}

async function updateContent() {
    try {
        const data = JSON.parse(contentJson.value);
        const id = data.id;
        if (!id) throw new Error(t('missingEditId'));
        await api(`admin/content/${contentType.value}/${id}`, { method: 'PUT', body: data });
        await loadContent();
        message.value = t('contentUpdatedMessage');
        setError('');
    } catch (e) {
        setError(e instanceof SyntaxError ? t('invalidJson') : e.message);
    }
}

async function publishContent(record) {
    try {
        await api(`admin/content/${contentType.value}/${record.id}/publish`, { method: 'POST', body: {} });
        await loadContent();
        message.value = t('contentPublishedMessage');
        setError('');
    } catch (e) {
        setError(e.message);
    }
}

async function logout() {
    try {
        await api('auth/logout', { method: 'POST', body: {} });
        user.value = null;
        child.value = null;
        children.value = [];
        screen.value = 'home';
        location.reload();
    } catch (e) {
        setError(e.message);
    }
}

function changeLanguage(event) {
    const previousLanguage = language.value;
    language.value = saveLanguage(event.target.value, localStorage);
    if (error.value) error.value = retranslateText(error.value, previousLanguage, language.value);
    if (message.value) message.value = retranslateText(message.value, previousLanguage, language.value);
    document.documentElement.lang = language.value;
    document.title = t('appTitle');
}

onMounted(async () => {
    document.documentElement.lang = language.value;
    document.title = t('appTitle');
    clock = window.setInterval(() => {
        if (screen.value === 'game' && !game.paused && !game.result) game.elapsed += 1;
    }, 1000);
    await loadSession();
});
onBeforeUnmount(() => window.clearInterval(clock));
</script>

<template>
    <div class="app-shell">
        <header class="topbar">
            <button class="brand" @click="screen = user ? (unlocked ? 'dashboard' : 'pin') : 'home'">
                <img :src="'/wooperland/logo.png'" alt="Wooperland">
            </button>
            <nav class="top-actions" :aria-label="t('mainNavigation')">
                <span v-if="user" class="role-pill">{{ roleLabel }}</span>
                <select :value="language" :aria-label="t('language')" @change="changeLanguage">
                    <option value="es">ES</option><option value="en">EN</option><option value="pt">PT</option>
                </select>
                <button v-if="user" class="button button-quiet" @click="logout">{{ t('logout') }}</button>
                <template v-else>
                    <button class="button button-quiet" @click="authMode = 'login'; screen = 'auth'">{{ t('login') }}</button>
                    <button class="button button-small" @click="authMode = 'register'; screen = 'auth'">{{ t('register') }}</button>
                </template>
            </nav>
        </header>

        <main class="page-wrap">
            <div v-if="error" class="notice notice-error" role="alert">{{ error }}</div>
            <div v-if="message" class="notice notice-success" role="status">{{ message }}</div>
            <p v-if="loading" class="loading-line">{{ t('loading') }}</p>

            <section v-if="screen === 'home'" class="hero">
                <div class="hero-copy">
                    <p class="eyebrow">{{ t('heroEyebrow') }}</p>
                    <h1>{{ t('heroTitle') }}</h1>
                    <p class="lead">{{ t('heroDescription') }}</p>
                    <div class="hero-actions">
                        <button class="button" @click="authMode = 'register'; screen = 'auth'">{{ t('register') }} <span aria-hidden="true">→</span></button>
                        <button class="button button-outline" @click="authMode = 'login'; screen = 'auth'">{{ t('login') }}</button>
                    </div>
                    <div class="hero-proof"><span>✦</span> {{ t('heroProof') }}</div>
                </div>
                <div class="hero-art" :aria-label="t('heroAria')">
                    <div class="sun"></div><div class="pixel-star star-one">✦</div><div class="pixel-star star-two">✧</div>
                    <div class="planet planet-one"></div><div class="planet planet-two"></div>
                    <img class="mascot-image" :src="'/wooperland/wooper.svg'" :alt="t('mascotAlt')">
                    <div class="art-caption">{{ t('helloExplorer') }}</div>
                </div>
                <div class="feature-strip">
                    <article><span>🪐</span><strong>{{ t('exploreTopics') }}</strong><small>{{ t('scienceArtAndMore') }}</small></article>
                    <article><span>🧩</span><strong>{{ t('playAndLearn') }}</strong><small>{{ t('levelsForChallenges') }}</small></article>
                    <article><span>💎</span><strong>{{ t('earnRewards') }}</strong><small>{{ t('customizeWooper') }}</small></article>
                </div>
            </section>

            <section v-else-if="screen === 'auth'" class="auth-card">
                <button class="text-button" @click="screen = 'home'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('familyLabel') }}</p>
                <h1>{{ authMode === 'register' ? t('createFamilyAccount') : t('welcomeBack') }}</h1>
                <form class="form-grid" @submit.prevent="submitAuth">
                    <template v-if="authMode === 'register'">
                        <label>{{ t('firstName') }}<input v-model="authForm.name" autocomplete="given-name" required maxlength="100"></label>
                        <label>{{ t('lastName') }}<input v-model="authForm.last_name" autocomplete="family-name" required maxlength="100"></label>
                    </template>
                    <label>{{ t('email') }}<input v-model="authForm.email" type="email" autocomplete="email" required></label>
                    <label>{{ t('password') }}<input v-model="authForm.password" type="password" :autocomplete="authMode === 'register' ? 'new-password' : 'current-password'" required minlength="8"></label>
                    <label v-if="authMode === 'register'">{{ t('confirmPassword') }}<input v-model="authForm.password_confirmation" type="password" autocomplete="new-password" required minlength="8"></label>
                    <label v-if="authMode === 'register'" class="checkbox-label"><input v-model="authForm.terms_accepted" type="checkbox" required> {{ t('acceptTerms') }}</label>
                    <button class="button form-submit" :disabled="loading">{{ authMode === 'register' ? t('register') : t('login') }}</button>
                </form>
                <p class="switch-auth">{{ authMode === 'register' ? t('alreadyHaveAccount') : t('noAccountYet') }}
                    <button class="text-button" @click="authMode = authMode === 'register' ? 'login' : 'register'">{{ authMode === 'register' ? t('login') : t('register') }}</button>
                </p>
                <button v-if="authMode === 'login'" class="text-button recovery-link" @click="screen = 'forgot'">{{ t('forgotPassword') }}</button>
            </section>

            <section v-else-if="screen === 'forgot'" class="auth-card">
                <button class="text-button" @click="screen = 'auth'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('recoverAccess') }}</p><h1>{{ t('resetPassword') }}</h1>
                <p>{{ t('resetLinkDescription') }}</p>
                <form class="form-grid" @submit.prevent="requestPasswordReset"><label>{{ t('email') }}<input v-model="authForm.email" type="email" required autocomplete="email"></label><button class="button form-submit">{{ t('sendLink') }}</button></form>
            </section>

            <section v-else-if="screen === 'reset'" class="auth-card">
                <p class="eyebrow">{{ t('recoverAccess') }}</p><h1>{{ t('chooseNewPassword') }}</h1>
                <form class="form-grid" @submit.prevent="submitPasswordReset">
                    <label>{{ t('email') }}<input v-model="resetForm.email" type="email" required autocomplete="email"></label>
                    <label>{{ t('newPassword') }}<input v-model="resetForm.password" type="password" required minlength="8" autocomplete="new-password"></label>
                    <label>{{ t('confirmPassword') }}<input v-model="resetForm.password_confirmation" type="password" required minlength="8" autocomplete="new-password"></label>
                    <button class="button form-submit">{{ t('savePassword') }}</button>
                </form>
            </section>

            <section v-else-if="screen === 'pin'" class="auth-card pin-card">
                <div class="pin-icon">🔐</div>
                <p class="eyebrow">{{ t('parent') }}</p>
                <h1>{{ hasPin ? t('enterPin') : t('protectFamilyArea') }}</h1>
                <p>{{ hasPin ? t('adultsOnly') : t('pinSetupDescription') }}</p>
                <form class="form-grid" @submit.prevent="unlock">
                    <label v-if="!hasPin">{{ t('accountPassword') }}<input v-model="pinForm.current_password" type="password" autocomplete="current-password" required></label>
                    <label>{{ t('pin') }}<input v-model="pinForm.pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" type="password" autocomplete="one-time-code" required></label>
                    <label v-if="!hasPin">{{ t('confirmPin') }}<input v-model="pinForm.pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" type="password" required></label>
                    <button class="button form-submit" :disabled="loading">{{ hasPin ? t('unlock') : t('savePin') }}</button>
                </form>
            </section>

            <section v-else-if="screen === 'children'" class="content-section">
                <button class="text-button" @click="screen = 'dashboard'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('childProfiles') }}</p><h1>{{ t('chooseNewAdventure') }}</h1>
                <div v-if="children.length" class="child-grid">
                    <article v-for="item in children" :key="item.id" class="child-card">
                        <button class="child-card-select" @click="selectChild(item)">
                            <span class="avatar-circle">{{ item.avatar ? '' : '🐉' }}<img v-if="item.avatar" :src="item.avatar" :alt="item.nickname"></span>
                            <strong>{{ item.nickname }}</strong><small>💎 {{ item.diamonds }} {{ t('diamonds') }}</small>
                        </button>
                        <button class="text-button child-profile-delete" @click="deleteChildProfile(item)">{{ t('deleteProfile') }}</button>
                    </article>
                </div>
                <p v-else class="empty-state">{{ t('empty') }}</p>
                <form class="inline-create" @submit.prevent="createChild">
                    <label>{{ t('newProfileNickname') }}<input v-model="childForm.nickname" maxlength="25" required :placeholder="t('nicknameExample')"></label>
                    <button class="button">{{ children.length ? t('addProfile') : t('createProfile') }}</button>
                </form>
            </section>

            <template v-else-if="screen === 'dashboard'">
                <section class="welcome-banner">
                    <div><p class="eyebrow">{{ t('greeting', { name: child?.nickname?.toUpperCase() || t('explorer') }) }}</p><h1>{{ t('dashboardTitle') }}</h1><p>{{ t('dashboardDescription') }}</p></div>
                    <span class="welcome-mascot">🐉</span>
                </section>
                <div class="dashboard-toolbar">
                    <button class="child-switch" @click="screen = 'children'"><span class="mini-avatar">🐉</span>{{ child?.nickname }} <span>⌄</span></button>
                    <strong class="diamond-balance">💎 {{ child?.diamonds || 0 }} {{ t('diamonds') }}</strong>
                </div>
                <section class="dashboard-grid">
                    <button class="dashboard-tile tile-learning" @click="loadTopics"><span class="tile-icon">🪐</span><span><small>{{ t('learningPaths') }}</small><strong>{{ t('topics') }}</strong><em>{{ t('discoverAndCompleteLevels') }}</em></span><b>→</b></button>
                    <button class="dashboard-tile tile-store" @click="loadStore"><span class="tile-icon">🛍️</span><span><small>{{ t('wooperTreasures') }}</small><strong>{{ t('store') }}</strong><em>{{ t('exchangeDiamonds') }}</em></span><b>→</b></button>
                    <button class="dashboard-tile tile-profile" @click="childForm.nickname = child.nickname; childForm.about = child.about || ''; screen = 'profile'"><span class="tile-icon">🎨</span><span><small>{{ t('madeYourWay') }}</small><strong>{{ t('profile') }}</strong><em>{{ t('editNicknameAndAbout') }}</em></span><b>→</b></button>
                    <button class="dashboard-tile tile-summary" @click="loadSummary"><span class="tile-icon">📚</span><span><small>{{ t('familyAdventures') }}</small><strong>{{ t('summary') }}</strong><em>{{ t('reviewProgress') }}</em></span><b>→</b></button>
                </section>
                <div class="dashboard-footer"><span>{{ t('progressSaved', { name: child?.nickname }) }}</span><button class="text-button" @click="screen = 'children'">{{ t('changeProfile') }}</button></div>
            </template>

            <section v-else-if="screen === 'topics'" class="content-section">
                <button class="text-button" @click="screen = 'dashboard'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('discoveryMap') }}</p><h1>{{ t('chooseNextTopic') }}</h1>
                <p class="section-lead">{{ t('tenQuestionsAndHints') }}</p>
                <div v-if="topics.length" class="topic-grid">
                    <article v-for="(topic, index) in topics" :key="topic.id" class="topic-card" :class="`topic-color-${index % 4}`">
                        <div class="topic-icon">{{ ['🪐', '🎨', '🌿', '🔭'][index % 4] }}</div><h2>{{ topic.name }}</h2><p>{{ topic.description }}</p>
                        <div class="level-list">
                            <div v-for="level in topic.levels" :key="level.id" class="level-row">
                                <span><b>{{ level.name }}</b><small>{{ localizeDifficulty(level.difficulty) }} · {{ level.best_score }}/150</small></span>
                                <button class="button button-small" :disabled="!level.unlocked" @click="startLevel(level, topic)">{{ level.completed ? t('retry') : level.unlocked ? t('play') : t('completePreviousLevel') }}</button>
                            </div>
                        </div>
                    </article>
                </div>
                <p v-else class="empty-state">{{ t('noPublishedTopics') }}</p>
            </section>

            <section v-else-if="screen === 'game'" class="game-panel">
                <div class="game-topline"><button class="text-button" @click="screen = 'topics'">← {{ t('back') }}</button><span>{{ game.level?.topic }} / {{ game.level?.name }}</span><strong>⏱ {{ elapsedLabel }}</strong></div>
                <template v-if="game.result">
                    <div class="result-card"><span class="result-star">✦</span><p class="eyebrow">{{ t('levelCompleted') }}</p><h1>{{ game.result.score }} <small>/ 150 {{ t('points') }}</small></h1><p>{{ game.result.correct_answers }} {{ t('correctAnswers') }} · {{ game.result.speed_bonus }} {{ t('speedBonus') }}</p><strong class="diamond-reward">💎 +{{ game.result.diamonds_awarded }} {{ t('diamondsAwarded') }}</strong><p class="fine-print">{{ t('bestScoreOnceOnly') }}</p><button class="button" @click="loadTopics">{{ t('back') }}</button></div>
                </template>
                <template v-else-if="currentQuestion">
                    <div class="game-progress"><span>{{ t('questionProgress', { current: game.index + 1, total: game.questions.length }) }}</span><div><i :style="{ width: `${(game.index / game.questions.length) * 100}%` }"></i></div><button class="button button-outline button-small" @click="togglePause">{{ game.paused ? t('resume') : t('pause') }}</button></div>
                    <article class="question-card">
                        <p class="eyebrow">{{ t('thinkLikeExplorer') }}</p><h1>{{ currentQuestion.text }}</h1>
                        <div class="answer-grid">
                            <button v-for="(choice, index) in currentQuestion.choices" :key="choice.id" class="answer-choice" :disabled="!!game.feedback || game.paused" @click="submitAnswer(choice.id)"><span>{{ ['A', 'B', 'C', 'D'][index] }}</span>{{ choice.text }}</button>
                        </div>
                        <div v-if="game.hint" class="hint-box">💡 {{ game.hint }}</div>
                        <div v-if="game.feedback" class="feedback-box" :class="game.feedback.is_correct ? 'feedback-right' : 'feedback-wrong'">
                            <strong>{{ game.feedback.is_correct ? t('veryGood') : t('learnForNextTime') }}</strong>
                            <p>{{ t('answerLabel') }} {{ game.feedback.correct_answer }}</p><p>{{ game.feedback.explanation }}</p>
                            <button class="button button-small" @click="nextQuestion">{{ game.index === game.questions.length - 1 ? t('finish') : t('next') }}</button>
                        </div>
                        <div v-else class="question-actions"><button class="text-button" :disabled="game.paused" @click="requestHint">💡 {{ t('hint') }}</button><span>{{ t('maxHintsTimerContinues') }}</span></div>
                    </article>
                    <div v-if="game.paused" class="pause-overlay"><div><span>⏸</span><h2>{{ t('levelPaused') }}</h2><p>{{ t('timerResumes') }}</p><button class="button" @click="togglePause">{{ t('resume') }}</button></div></div>
                </template>
            </section>

            <section v-else-if="screen === 'store'" class="content-section">
                <button class="text-button" @click="screen = 'dashboard'">← {{ t('back') }}</button>
                <div class="store-heading"><div><p class="eyebrow">{{ t('storeEyebrow') }}</p><h1>{{ t('avatarForEveryAdventure') }}</h1><p>{{ t('personalizeChildProfile') }}</p></div><strong class="diamond-balance">💎 {{ store.diamonds }} {{ t('diamonds') }}</strong></div>
                <div v-if="store.articles.length" class="store-grid">
                    <article v-for="article in store.articles" :key="article.id" class="store-card">
                        <div class="item-art"><img v-if="article.avatar" :src="article.avatar" :alt="article.name"><span v-else>🐉</span></div>
                        <h2>{{ article.name }}</h2><p>{{ article.description }}</p><strong>💎 {{ article.price }}</strong>
                        <template v-if="article.owned">
                            <button class="button button-outline button-small" :disabled="article.equipped" @click="equipAvatar(article)">{{ article.equipped ? t('equipped') : t('equipAvatar') }}</button>
                            <button class="text-button" @click="purchase(article, true)">{{ t('refund') }}</button>
                        </template>
                        <button v-else class="button button-small" :disabled="store.diamonds < article.price" @click="purchase(article)">{{ store.diamonds < article.price ? t('insufficient') : t('buy') }}</button>
                    </article>
                </div>
                <p v-else class="empty-state">{{ t('storePreparing') }}</p>
            </section>

            <section v-else-if="screen === 'profile'" class="profile-panel">
                <button class="text-button" @click="screen = 'dashboard'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('yourSpaceYourIdeas') }}</p><h1>{{ t('makeProfileYours') }}</h1>
                <div class="profile-card">
                    <label class="avatar-upload"><span class="avatar-circle large">{{ child?.avatar ? '' : '🐉' }}<img v-if="child?.avatar" :src="child.avatar" :alt="child.nickname"></span><input type="file" accept="image/png,image/jpeg,image/webp" :aria-label="t('selectAvatar')" @change="uploadAvatar"><small>{{ t('changeAvatar') }}</small></label>
                    <form class="form-grid" @submit.prevent="saveProfile">
                        <label>{{ t('nickname') }}<input v-model="childForm.nickname" maxlength="25" required></label>
                        <label>{{ t('tellUsAboutYou') }} <small>{{ childForm.about.length }}/200</small><textarea v-model="childForm.about" maxlength="200" rows="4" :placeholder="t('aboutPlaceholder')"></textarea></label>
                        <button class="button">{{ t('save') }}</button>
                    </form>
                </div>
            </section>

            <section v-else-if="screen === 'summary'" class="content-section">
                <button class="text-button" @click="screen = 'dashboard'">← {{ t('back') }}</button>
                <p class="eyebrow">{{ t('familyPanel') }}</p><h1>{{ t('journeyOf', { name: summary?.child?.nickname }) }}</h1>
                <div class="summary-stats"><article><strong>{{ summary?.attempts || 0 }}</strong><span>{{ t('attempts') }}</span></article><article><strong>{{ Math.floor((summary?.play_seconds || 0) / 60) }}</strong><span>{{ t('playMinutes') }}</span></article><article><strong>{{ summary?.levels_completed || 0 }}</strong><span>{{ t('levelsCompleted') }}</span></article></div>
                <p class="section-lead">{{ t('aggregatedResults') }}</p>
                <div v-if="summary?.levels?.length" class="summary-list"><article v-for="(row, index) in summary.levels" :key="index"><span><strong>{{ row.topic }}</strong><small>{{ row.level }}</small></span><b>{{ row.best_score }}/150</b></article></div>
                <p v-else class="empty-state">{{ t('noResults') }}</p>
            </section>

            <section v-else-if="screen === 'content'" class="content-section admin-section">
                <p class="eyebrow">{{ t('adminPanel') }}</p><h1>{{ t('wooperContent') }}</h1>
                <div v-if="user?.role === 'admin'" class="admin-tabs"><button class="button button-outline button-small" @click="loadAdminUsers">{{ t('parentAndEditorAccounts') }}</button><button class="button button-outline button-small" @click="loadAdminChildren">{{ t('childProfilesButton') }}</button></div>
                <p class="section-lead">{{ t('editorDraftPolicy') }}</p>
                <div class="content-tools"><label>{{ t('contentType') }}<select v-model="contentType" @change="selectContentType"><option value="topics">{{ t('topicsOption') }}</option><option value="levels">{{ t('levelsOption') }}</option><option value="questions">{{ t('questionsOption') }}</option><option value="stores">{{ t('storesOption') }}</option><option value="articles">{{ t('articlesOption') }}</option></select></label><button class="button button-outline button-small" @click="loadContent">{{ t('refreshList') }}</button></div>
                <div class="admin-workspace">
                    <div class="admin-records"><h2>{{ t('records') }}</h2><div v-for="record in contentRecords" :key="record.id" class="record-row"><button class="record-select" @click="editContent(record)"><span><strong>{{ record.name || record.question }}</strong><small>#{{ record.id }} · {{ localizeStatus(record.status) }}</small></span></button><button v-if="user?.role === 'admin' && record.status === 'draft'" class="text-button" @click="publishContent(record)">{{ t('publish') }}</button></div><p v-if="!contentRecords.length" class="empty-note">{{ t('noRecordsOfType') }}</p></div>
                    <div class="admin-editor"><h2>{{ t('newOrEditJson') }}</h2><p>{{ t('questionContentRequirements') }}</p><textarea v-model="contentJson" rows="22" spellcheck="false"></textarea><div class="hero-actions"><button class="button" @click="saveContent">{{ t('saveDraft') }}</button><button class="button button-outline" @click="updateContent">{{ t('updateSelected') }}</button></div></div>
                </div>
            </section>

            <section v-else-if="screen === 'adminUsers'" class="content-section admin-section">
                <button class="text-button" @click="screen = 'content'">← {{ t('backToContent') }}</button>
                <p class="eyebrow">{{ t('administration') }}</p><h1>{{ t('familyAccounts') }}</h1>
                <p class="section-lead">{{ t('accountManagementDescription') }}</p>
                <div class="summary-list"><article v-for="record in adminUsers" :key="record.id"><span><strong>{{ record.name }} {{ record.last_name }} · {{ record.email }}</strong><small>{{ localizeRole(record.role) }} · {{ localizeStatus(record.status) }}</small></span><div class="admin-actions"><button class="button button-outline button-small" @click="updateAdminUser(record, 'role')">{{ record.role === 'content_editor' ? t('makeParent') : t('promoteEditor') }}</button><button class="button button-outline button-small" @click="updateAdminUser(record, 'status')">{{ record.status === 'active' ? t('suspend') : t('reactivate') }}</button><button v-if="record.role !== 'admin' && record.id !== user?.id" class="text-button" @click="deleteAdminUser(record)">{{ t('delete') }}</button></div></article></div>
            </section>

            <section v-else-if="screen === 'adminChildren'" class="content-section admin-section">
                <button class="text-button" @click="screen = 'content'">← {{ t('backToContent') }}</button>
                <p class="eyebrow">{{ t('administration') }}</p><h1>{{ t('childProfilesTitle') }}</h1>
                <div class="summary-list"><article v-for="record in adminChildren" :key="record.id"><span><strong>{{ record.nickname }} · {{ record.user?.name }} {{ record.user?.last_name }}</strong><small>{{ record.user?.email }} · 💎 {{ record.diamonds }}</small></span><button class="text-button" @click="deleteAdminChild(record)">{{ t('deleteProfile') }}</button></article></div>
                <p v-if="!adminChildren.length" class="empty-state">{{ t('noChildProfiles') }}</p>
            </section>

            <footer class="site-footer"><span>✦ Wooperland</span><span>{{ t('footerDescription') }}</span><a href="/terms">{{ t('termsAndPrivacy') }}</a></footer>
        </main>
    </div>
</template>
