import axios from 'axios';
import NProgress from 'nprogress';
import Swal from 'sweetalert2';

let isUnloading = false;

globalThis.addEventListener('beforeunload', () => {
    isUnloading = true;
});

axios.defaults.onDownloadProgress = (e) => {
    NProgress.set(Math.floor(e.loaded * 1.0) / e.total);
};

axios.interceptors.response.use(
    (res) => {
        NProgress.done();
        return res;
    },
    (error) => {
        let html = error.message;

        if (error.response && error.response.data.error) {
            html = `${error.response.data.error.message}`;
            if (error.response.data.error.file && error.response.data.error.line)
                html += `<br><code>${error.response.data.error.file}:${error.response.data.error.line}</code>`;
        }

        html += `<br><br><code>${error.config.url}</code>`;

        if (!isUnloading || error.message !== 'Request aborted')
            Swal.fire({
                icon: 'error',
                title: error.response?.data?.error?.title || 'Request failed',
                html,
            });

        return Promise.reject(error);
    }
);

globalThis.axios = axios;
