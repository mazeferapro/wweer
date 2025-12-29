import './scripts/axios';
import './scripts/ui';
import Vue from './scripts/vue';

const appLifecycleHooks = {
    beforeCreate: [],
    mounted: [],
};

const runHooks = (hooks) => hooks.forEach((callback) => callback());

let vueCreateOptions = {};

const app = {
    instance: null,
    extendOptions: (options) =>
        (vueCreateOptions = { ...vueCreateOptions, ...options }),
    beforeCreate: (callback) => appLifecycleHooks.beforeCreate.push(callback),
    mounted: (callback) => appLifecycleHooks.mounted.push(callback),
    create: () => {
        if (app.instance !== null) return false;
        runHooks(appLifecycleHooks.beforeCreate);
        app.instance = new Vue(vueCreateOptions);
    },
    mount: (id = '#app') => {
        if (!app.instance) app.create();
        if (!app.instance._isMounted) app.instance.$mount(id);
        app.instance.$nextTick(() =>
            app.instance.$nextTick(() => runHooks(appLifecycleHooks.mounted))
        );
    },
};

globalThis.app = app;
