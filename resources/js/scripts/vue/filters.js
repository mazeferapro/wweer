import moment from 'moment';
import Vue from 'vue';
import VueMoment from 'vue-moment';
import { translations, getTranslation } from '../lang';

Vue.use(VueMoment, { moment });
moment.locale(translations.active);

Vue.filter('lang', (key, ...replacements) =>
    getTranslation(key, translations.active, ...replacements)
);

Vue.filter('langLocale', getTranslation);
