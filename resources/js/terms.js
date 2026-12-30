import { getSavedLanguage, saveLanguage, translate } from './locales.mjs';

const languageSelect = document.querySelector('#terms-language');
let language = getSavedLanguage(localStorage);

function renderTerms() {
    document.documentElement.lang = language;
    document.title = `${translate(language, 'termsAndPrivacy')} · Wooperland`;
    document.querySelectorAll('[data-i18n]').forEach((element) => {
        element.textContent = translate(language, element.dataset.i18n);
    });
    languageSelect.setAttribute('aria-label', translate(language, 'language'));
    languageSelect.value = language;
}

languageSelect.addEventListener('change', (event) => {
    language = saveLanguage(event.target.value, localStorage);
    renderTerms();
});

renderTerms();
