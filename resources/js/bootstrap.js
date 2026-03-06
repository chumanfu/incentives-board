import axios from 'axios';
window.axios = axios;

// When the SPA runs on a different origin (e.g. Vite on :3000, Laravel on :8000),
// point axios at the Laravel backend so the session cookie is sent with requests.
if (import.meta.env.VITE_APP_URL) {
  window.axios.defaults.baseURL = import.meta.env.VITE_APP_URL;
}

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;
