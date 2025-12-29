import axios from 'axios';
import Vue from 'vue';

Vue.prototype.$http = axios;

require('./components');
require('./directives');
require('./filters');

globalThis.Vue = Vue;

export default Vue;
