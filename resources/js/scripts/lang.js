export const translations = globalThis.translations || {};

export const locales = Object.keys(translations).filter(
    (key) => typeof translations[key] === 'object'
);

export const getTranslation = (key, locale, ...replacements) => {
    if (!key || !locales.length || !locales.includes(locale)) return '';

    key = key.toString();

    const fallback = (locale = 'en') =>
        translations[locale][key]
            ? translations[locale][key]
            : key.charAt(0).toUpperCase() + key.slice(1).replace('_', ' ');

    let value =
        typeof translations[locale][key] === 'string' &&
        translations[locale][key].length
            ? translations[locale][key]
            : fallback();

    replacements.forEach((s) => (value = value.replace('%s', s)));

    return value;
};
