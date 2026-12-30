import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import {
    getSavedLanguage,
    messages,
    normalizeLanguage,
    retranslateText,
    saveLanguage,
    supportedLanguages,
    translate,
    translateApiError,
} from '../../resources/js/locales.mjs';

test('each locale contains the same non-empty translation keys', () => {
    const expectedKeys = Object.keys(messages.es).sort();

    for (const locale of supportedLanguages) {
        assert.deepEqual(Object.keys(messages[locale]).sort(), expectedKeys, `${locale} has missing or extra keys`);
        assert.ok(Object.values(messages[locale]).every((value) => typeof value === 'string' && value.trim()));
    }
});

test('every statically referenced component key has a translation in all locales', () => {
    const component = readFileSync(new URL('../../resources/js/App.vue', import.meta.url), 'utf8');
    const keys = new Set([...component.matchAll(/\bt\(['"]([^'"]+)['"]/g)].map((match) => match[1]));

    for (const key of keys) {
        for (const locale of supportedLanguages) {
            assert.ok(messages[locale][key], `${locale} is missing ${key}`);
        }
    }
});

test('the standalone terms page and its language switch use translated keys', () => {
    const page = readFileSync(new URL('../../resources/views/terms.blade.php', import.meta.url), 'utf8');
    const script = readFileSync(new URL('../../resources/js/terms.js', import.meta.url), 'utf8');
    const pageKeys = [...page.matchAll(/data-i18n="([^"]+)"/g)].map((match) => match[1]);
    const scriptKeys = [...script.matchAll(/translate\(language,\s*'([^']+)'/g)].map((match) => match[1]);

    for (const key of [...pageKeys, ...scriptKeys]) {
        for (const locale of supportedLanguages) {
            assert.ok(messages[locale][key], `${locale} is missing ${key}`);
        }
    }
});

test('language changes persist and unknown preferences fall back to Spanish', () => {
    const values = new Map();
    const storage = {
        getItem: (key) => values.get(key) || null,
        setItem: (key, value) => values.set(key, value),
    };

    assert.equal(normalizeLanguage('fr'), 'es');
    assert.equal(getSavedLanguage(storage), 'es');
    assert.equal(saveLanguage('pt', storage), 'pt');
    assert.equal(getSavedLanguage(storage), 'pt');
    assert.equal(saveLanguage('fr', storage), 'es');
});

test('translation and API validation errors use the selected locale and safe fallback', () => {
    assert.equal(translate('fr', 'heroTitle'), messages.es.heroTitle);
    assert.equal(translate('en', 'unknownKey'), 'unknownKey');
    assert.match(translateApiError({ errors: { nickname: ['invalid'] } }, 'pt'), /apelido/);
    assert.equal(
        translateApiError({ message: 'The provided credentials are incorrect.' }, 'en'),
        messages.en.credentialsIncorrect,
    );
    assert.equal(
        translateApiError({
            errors: { level: ['Publish all 10 questions before publishing this level.'] },
        }, 'pt'),
        messages.pt.publishAllQuestionsFirst,
    );
    assert.equal(
        translateApiError({
            message: 'Cloudinary is not configured. Set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, and CLOUDINARY_API_SECRET.',
        }, 'en'),
        messages.en.cloudinaryNotConfigured,
    );
    assert.equal(
        translateApiError({ message: 'An untranslated server message.' }, 'pt'),
        messages.pt.requestFailed,
    );
    assert.equal(
        retranslateText(messages.en.credentialsIncorrect, 'en', 'pt'),
        messages.pt.credentialsIncorrect,
    );
    assert.equal(
        retranslateText(messages.en.validationError.replace('{field}', messages.en.fieldNickname), 'en', 'pt'),
        messages.pt.validationError.replace('{field}', messages.pt.fieldNickname),
    );
});
