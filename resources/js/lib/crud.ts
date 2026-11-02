import type { CrudField, CrudItem } from '@/types';

/** Valeur simple affichée telle quelle ; le reste en JSON. */
function scalar(value: unknown): string {
    return typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean'
        ? String(value)
        : JSON.stringify(value);
}

/** Texte affiché pour la valeur d'un champ dans les listes et fiches. */
export function displayValue(field: CrudField, item: CrudItem): string {
    const value = item[field.name];

    if (value === null || value === undefined || value === '') {
        return '—';
    }

    switch (field.type) {
        case 'boolean':
            return value ? 'Oui' : 'Non';
        case 'select':
        case 'relation':
            return (
                field.options?.find((o) => o.value === value)?.label ??
                scalar(value)
            );
        case 'json':
            return JSON.stringify(value);
        default:
            return scalar(value);
    }
}

/** URL d'une action d'une fiche : « /admin/maps/{id}/editor » → « /admin/maps/3/editor ». */
export function actionUrl(href: string, item: CrudItem): string {
    return href.replace('{id}', String(item.id));
}
