// Small JSON client for the editor (same-origin, Laravel XSRF cookie).
function xsrf() {
    const cookie = document.cookie.split("; ").find((item) => item.startsWith("XSRF-TOKEN="));
    return cookie ? decodeURIComponent(cookie.slice(11)) : "";
}

export class ApiError extends Error {
    constructor(message, status, data) {
        super(message);
        this.status = status;
        this.data = data;
    }
}

export async function api(method, url, body) {
    const response = await fetch(url, {
        method,
        credentials: "same-origin",
        headers: { Accept: "application/json", "Content-Type": "application/json", "X-Requested-With": "XMLHttpRequest", "X-XSRF-TOKEN": xsrf() },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    let data = null;
    try { data = await response.json(); } catch { data = null; }
    if (!response.ok) {
        const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
        const message = first || data?.message || (response.status === 419 ? "Your session expired. Reload the page." : `Request failed (${response.status}).`);
        throw new ApiError(message, response.status, data);
    }
    return data;
}

export const get = (url) => api("GET", url);
export const post = (url, body) => api("POST", url, body ?? {});
export const put = (url, body) => api("PUT", url, body ?? {});
export const del = (url) => api("DELETE", url);
