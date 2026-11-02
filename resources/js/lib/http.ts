/**
 * Petit client JSON pour l'API (même domaine, session + CSRF).
 * Laravel accepte le cookie XSRF-TOKEN renvoyé dans l'en-tête X-XSRF-TOKEN.
 */
export class HttpError extends Error {
    constructor(
        public status: number,
        public body: Record<string, unknown>,
    ) {
        super(
            typeof body.message === 'string'
                ? body.message
                : `Erreur HTTP ${status}`,
        );
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export async function apiRequest<T>(
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    url: string,
    data?: unknown,
): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        ...(method === 'GET' || data === undefined
            ? {}
            : { body: JSON.stringify(data) }),
    });

    const body =
        response.status === 204 ? {} : await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new HttpError(response.status, body);
    }

    return body as T;
}
