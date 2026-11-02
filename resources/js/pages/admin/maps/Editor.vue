<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { apiRequest, HttpError } from '@/lib/http';

type Zone = 'red' | 'blue' | 'green';
type LinkType = 'open' | 'door' | 'secret_1' | 'secret_2';

type EditorLocation = {
    id: number | null;
    code: string;
    name: string;
    zone: Zone;
    is_item_location: boolean;
    is_radio: boolean;
    exit_type: 'main' | 'hidden' | null;
    x: number;
    y: number;
};

type EditorLink = { from: string; to: string; type: LinkType };

const props = defineProps<{
    map: {
        id: number;
        name: string;
        code: string;
        width: number;
        height: number;
        active: boolean;
    };
    locations: EditorLocation[];
    links: EditorLink[];
    urls: { save: string; validate: string; show: string; export: string };
}>();

defineOptions({ layout: { breadcrumbs: [] } });

// ---------------------------------------------------------------- état
const locations = reactive<EditorLocation[]>(
    props.locations.map((l) => ({ ...l })),
);
const links = reactive<EditorLink[]>(props.links.map((k) => ({ ...k })));

type Mode = 'select' | 'add' | 'link';
const mode = ref<Mode>('select');
const linkType = ref<LinkType>('open');
const selectedCode = ref<string | null>(null);
const selectedLink = ref<number | null>(null);
const linkStart = ref<string | null>(null);
const dirty = ref(false);
const busy = ref(false);
const boardErrors = ref<string[] | null>(null);
const message = ref<{ kind: 'ok' | 'error'; text: string } | null>(null);

const BOX_W = 140;
const BOX_H = 54;
const GRID = 10;

const zoneStyle: Record<Zone, { stroke: string; label: string }> = {
    red: { stroke: '#dc2626', label: 'Rouge' },
    blue: { stroke: '#2563eb', label: 'Bleue' },
    green: { stroke: '#16a34a', label: 'Verte' },
};

const linkLabels: Record<LinkType, string> = {
    open: 'Passage ouvert',
    door: 'Porte',
    secret_1: 'Passage secret I',
    secret_2: 'Passage secret II',
};

const byCode = computed(() => new Map(locations.map((l) => [l.code, l])));
const selected = computed(
    () => locations.find((l) => l.code === selectedCode.value) ?? null,
);

function touch() {
    dirty.value = true;
    boardErrors.value = null;
}

// ---------------------------------------------------------------- coordonnées SVG
const svg = ref<SVGSVGElement | null>(null);

function toSvgPoint(event: PointerEvent | MouseEvent): {
    x: number;
    y: number;
} {
    const el = svg.value!;
    const point = el.createSVGPoint();
    point.x = event.clientX;
    point.y = event.clientY;
    const p = point.matrixTransform(el.getScreenCTM()!.inverse());

    const clamp = (v: number, max: number) =>
        Math.min(Math.max(v, BOX_W / 2), max - BOX_W / 2);

    return {
        x: Math.round(clamp(p.x, props.map.width) / GRID) * GRID,
        y:
            Math.round(
                Math.min(
                    Math.max(p.y, BOX_H / 2),
                    props.map.height - BOX_H / 2,
                ) / GRID,
            ) * GRID,
    };
}

// ---------------------------------------------------------------- lieux
function nextCode(zone: Zone): string {
    const prefix = { red: 'R', blue: 'B', green: 'G' }[zone];
    let n = 1;

    while (byCode.value.has(`${prefix}${n}`)) {
        n++;
    }

    return `${prefix}${n}`;
}

function onCanvasClick(event: MouseEvent) {
    if (mode.value !== 'add') {
        selectedCode.value = null;
        selectedLink.value = null;
        linkStart.value = null;

        return;
    }

    const { x, y } = toSvgPoint(event);
    const zone: Zone = selected.value?.zone ?? 'red';
    const code = nextCode(zone);

    locations.push({
        id: null,
        code,
        name: 'Nouveau lieu',
        zone,
        is_item_location: false,
        is_radio: false,
        exit_type: null,
        x,
        y,
    });
    selectedCode.value = code;
    selectedLink.value = null;
    touch();
}

function renameCode(location: EditorLocation, value: string) {
    const code = value.trim().toUpperCase().slice(0, 10);

    if (code === '' || code === location.code || byCode.value.has(code)) {
        return;
    }

    for (const link of links) {
        if (link.from === location.code) link.from = code;
        if (link.to === location.code) link.to = code;
    }

    location.code = code;
    selectedCode.value = code;
    touch();
}

function setFlag(
    location: EditorLocation,
    flag: 'is_radio' | 'exit_main' | 'exit_hidden',
    on: boolean,
) {
    // Radio et sorties sont uniques sur le plateau : on retire le drapeau ailleurs.
    if (flag === 'is_radio') {
        if (on) locations.forEach((l) => (l.is_radio = false));
        location.is_radio = on;
    } else {
        const type = flag === 'exit_main' ? 'main' : 'hidden';
        if (on)
            locations.forEach(
                (l) => l.exit_type === type && (l.exit_type = null),
            );
        location.exit_type = on ? type : null;
    }

    touch();
}

function removeLocation(code: string) {
    const index = locations.findIndex((l) => l.code === code);

    if (index === -1) return;

    locations.splice(index, 1);
    for (let i = links.length - 1; i >= 0; i--) {
        if (links[i].from === code || links[i].to === code) links.splice(i, 1);
    }

    selectedCode.value = null;
    touch();
}

// ---------------------------------------------------------------- déplacement
let dragging: { code: string; dx: number; dy: number; moved: boolean } | null =
    null;

function onLocationPointerDown(event: PointerEvent, location: EditorLocation) {
    event.stopPropagation();

    if (mode.value === 'link') {
        onLinkClick(location.code);

        return;
    }

    selectedCode.value = location.code;
    selectedLink.value = null;

    const p = toSvgPoint(event);
    dragging = {
        code: location.code,
        dx: p.x - location.x,
        dy: p.y - location.y,
        moved: false,
    };
    (event.target as Element).setPointerCapture?.(event.pointerId);
}

function onPointerMove(event: PointerEvent) {
    if (!dragging) return;

    const location = byCode.value.get(dragging.code);
    if (!location) return;

    const p = toSvgPoint(event);
    const x = p.x - dragging.dx;
    const y = p.y - dragging.dy;

    if (x !== location.x || y !== location.y) {
        location.x = x;
        location.y = y;
        dragging.moved = true;
    }
}

function onPointerUp() {
    if (dragging?.moved) touch();
    dragging = null;
}

// ---------------------------------------------------------------- liaisons
function findLink(a: string, b: string): number {
    return links.findIndex(
        (k) => (k.from === a && k.to === b) || (k.from === b && k.to === a),
    );
}

function onLinkClick(code: string) {
    if (linkStart.value === null) {
        linkStart.value = code;
        selectedCode.value = code;

        return;
    }

    if (linkStart.value !== code) {
        const existing = findLink(linkStart.value, code);

        if (existing >= 0) {
            links[existing].type = linkType.value;
            selectedLink.value = existing;
        } else {
            // Un passage secret n'existe qu'en un exemplaire : on remplace l'ancien.
            if (
                linkType.value === 'secret_1' ||
                linkType.value === 'secret_2'
            ) {
                const old = links.findIndex((k) => k.type === linkType.value);
                if (old >= 0) links.splice(old, 1);
            }

            links.push({
                from: linkStart.value,
                to: code,
                type: linkType.value,
            });
            selectedLink.value = links.length - 1;
        }

        touch();
    }

    linkStart.value = null;
    selectedCode.value = null;
}

function selectLink(index: number) {
    selectedLink.value = index;
    selectedCode.value = null;
}

function removeLink(index: number) {
    links.splice(index, 1);
    selectedLink.value = null;
    touch();
}

/** Lieu → passages secrets qui en partent (badge « I » ou « II »). */
const secretBadges = computed(() => {
    const badges = new Map<string, { label: string; index: number }[]>();

    links.forEach((link, index) => {
        if (!link.type.startsWith('secret')) return;

        const label = link.type === 'secret_1' ? 'I' : 'II';
        for (const code of [link.from, link.to]) {
            badges.set(code, [...(badges.get(code) ?? []), { label, index }]);
        }
    });

    return badges;
});

function linkGeometry(link: EditorLink) {
    const a = byCode.value.get(link.from);
    const b = byCode.value.get(link.to);

    if (!a || !b) return null;

    return {
        x1: a.x,
        y1: a.y,
        x2: b.x,
        y2: b.y,
        mx: (a.x + b.x) / 2,
        my: (a.y + b.y) / 2,
        angle: (Math.atan2(b.y - a.y, b.x - a.x) * 180) / Math.PI,
    };
}

// ---------------------------------------------------------------- serveur
function payload() {
    return {
        locations: locations.map((l) => ({ ...l })),
        links: links.map((k) => ({ ...k })),
    };
}

function readError(error: unknown): string {
    if (error instanceof HttpError) {
        const errors = error.body.errors as
            | Record<string, string[]>
            | undefined;
        if (errors) return Object.values(errors).flat().slice(0, 5).join(' ');

        return error.message;
    }

    return 'Erreur réseau.';
}

async function check() {
    busy.value = true;
    message.value = null;

    try {
        const result = await apiRequest<{ board_errors: string[] }>(
            'POST',
            props.urls.validate,
            payload(),
        );
        boardErrors.value = result.board_errors;
    } catch (error) {
        message.value = { kind: 'error', text: readError(error) };
    } finally {
        busy.value = false;
    }
}

async function save() {
    busy.value = true;
    message.value = null;

    try {
        const result = await apiRequest<{
            board_errors: string[];
            location_ids: Record<string, number>;
        }>('PUT', props.urls.save, payload());

        // Les nouveaux lieux reçoivent leur id : les sauvegardes suivantes les mettront à jour.
        for (const location of locations) {
            location.id = result.location_ids[location.code] ?? location.id;
        }

        boardErrors.value = result.board_errors;
        dirty.value = false;
        message.value = {
            kind: 'ok',
            text: result.board_errors.length
                ? 'Brouillon enregistré (plateau pas encore jouable).'
                : 'Plateau enregistré et jouable.',
        };
    } catch (error) {
        if (
            error instanceof HttpError &&
            Array.isArray(error.body.board_errors)
        ) {
            boardErrors.value = error.body.board_errors as string[];
        }

        message.value = { kind: 'error', text: readError(error) };
    } finally {
        busy.value = false;
    }
}

// ---------------------------------------------------------------- clavier, sortie
function onKey(event: KeyboardEvent) {
    const target = event.target as HTMLElement;
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;

    if (event.key === 'Escape') {
        linkStart.value = null;
        selectedCode.value = null;
        selectedLink.value = null;
    }

    if (event.key === 'Delete' || event.key === 'Backspace') {
        if (selectedCode.value) removeLocation(selectedCode.value);
        else if (selectedLink.value !== null) removeLink(selectedLink.value);
    }
}

function onBeforeUnload(event: BeforeUnloadEvent) {
    if (dirty.value) event.preventDefault();
}

onMounted(() => {
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', onBeforeUnload);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', onBeforeUnload);
});

const stats = computed(() => ({
    locations: locations.length,
    links: links.length,
    items: locations.filter((l) => l.is_item_location).length,
}));

const inputClass =
    'w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs';
</script>

<template>
    <Head :title="`Éditeur : ${map.name}`" />

    <div class="flex flex-col gap-4 p-4">
        <!-- Barre d'outils -->
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="mr-4 text-lg font-semibold">{{ map.name }}</h1>

            <div class="flex rounded-md border p-0.5 text-sm">
                <button
                    v-for="m in [
                        ['select', 'Sélection'],
                        ['add', 'Ajouter un lieu'],
                        ['link', 'Relier'],
                    ] as const"
                    :key="m[0]"
                    type="button"
                    class="rounded px-3 py-1"
                    :class="
                        mode === m[0]
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    "
                    @click="((mode = m[0]), (linkStart = null))"
                >
                    {{ m[1] }}
                </button>
            </div>

            <select
                v-if="mode === 'link'"
                v-model="linkType"
                class="rounded-md border bg-transparent px-2 py-1 text-sm"
            >
                <option
                    v-for="(label, type) in linkLabels"
                    :key="type"
                    :value="type"
                >
                    {{ label }}
                </option>
            </select>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <span v-if="dirty" class="text-sm text-amber-600"
                    >Modifications non enregistrées</span
                >
                <Button variant="outline" :disabled="busy" @click="check"
                    >Vérifier</Button
                >
                <Button :disabled="busy" @click="save">Enregistrer</Button>
                <Button variant="outline" as-child
                    ><a :href="urls.export">Exporter</a></Button
                >
                <Button variant="ghost" as-child
                    ><Link :href="urls.show">Fermer</Link></Button
                >
            </div>
        </div>

        <p class="text-sm text-muted-foreground">
            <template v-if="mode === 'select'"
                >Glisse un lieu pour le déplacer, clique une liaison (ou un
                badge violet de passage secret) pour la modifier. Suppr efface
                la sélection.</template
            >
            <template v-else-if="mode === 'add'"
                >Clique sur le plan pour créer un lieu (dans la zone du lieu
                sélectionné).</template
            >
            <template v-else
                >Clique deux lieux pour les relier par :
                {{ linkLabels[linkType] }}.<span v-if="linkStart">
                    Départ : {{ linkStart }}.</span
                ></template
            >
            · {{ stats.locations }} lieux, {{ stats.links }} liaisons,
            {{ stats.items }} lieux à objets
            <span v-if="map.active">
                · plateau actif : il doit rester valide</span
            >
        </p>

        <div class="grid gap-4 lg:grid-cols-[1fr_20rem]">
            <!-- Canevas -->
            <div class="overflow-auto rounded-xl border bg-muted/20">
                <svg
                    ref="svg"
                    :viewBox="`0 0 ${map.width} ${map.height}`"
                    class="block w-full touch-none select-none"
                    :class="mode === 'add' ? 'cursor-crosshair' : ''"
                    @click="onCanvasClick"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerUp"
                    @pointerleave="onPointerUp"
                >
                    <defs>
                        <pattern
                            id="editor-grid"
                            width="50"
                            height="50"
                            patternUnits="userSpaceOnUse"
                        >
                            <path
                                d="M50 0H0V50"
                                fill="none"
                                stroke="currentColor"
                                stroke-opacity="0.07"
                            />
                        </pattern>
                    </defs>
                    <rect
                        :width="map.width"
                        :height="map.height"
                        fill="url(#editor-grid)"
                    />

                    <!-- Liaisons -->
                    <g
                        v-for="(link, i) in links"
                        :key="`${link.from}-${link.to}`"
                    >
                        <!-- Les passages secrets sont signalés par un badge I / II sur les deux lieux ; leur trait n'apparaît qu'une fois sélectionnés. -->
                        <template
                            v-if="
                                linkGeometry(link) &&
                                (!link.type.startsWith('secret') ||
                                    selectedLink === i)
                            "
                        >
                            <line
                                :x1="linkGeometry(link)!.x1"
                                :y1="linkGeometry(link)!.y1"
                                :x2="linkGeometry(link)!.x2"
                                :y2="linkGeometry(link)!.y2"
                                stroke="transparent"
                                stroke-width="16"
                                class="cursor-pointer"
                                @click.stop="selectLink(i)"
                            />
                            <line
                                :x1="linkGeometry(link)!.x1"
                                :y1="linkGeometry(link)!.y1"
                                :x2="linkGeometry(link)!.x2"
                                :y2="linkGeometry(link)!.y2"
                                :stroke="
                                    selectedLink === i
                                        ? '#f59e0b'
                                        : link.type.startsWith('secret')
                                          ? '#7c3aed'
                                          : '#64748b'
                                "
                                :stroke-width="selectedLink === i ? 4 : 2.5"
                                :stroke-dasharray="
                                    link.type.startsWith('secret')
                                        ? '8 6'
                                        : undefined
                                "
                                pointer-events="none"
                            />
                            <!-- Porte : petit rectangle orienté au milieu -->
                            <rect
                                v-if="link.type === 'door'"
                                :x="linkGeometry(link)!.mx - 9"
                                :y="linkGeometry(link)!.my - 5"
                                width="18"
                                height="10"
                                rx="2"
                                :transform="`rotate(${linkGeometry(link)!.angle} ${linkGeometry(link)!.mx} ${linkGeometry(link)!.my})`"
                                fill="#fff"
                                stroke="#64748b"
                                stroke-width="2"
                                pointer-events="none"
                            />
                            <text
                                v-if="link.type.startsWith('secret')"
                                :x="linkGeometry(link)!.mx"
                                :y="linkGeometry(link)!.my - 8"
                                text-anchor="middle"
                                font-size="13"
                                font-weight="700"
                                fill="#7c3aed"
                                pointer-events="none"
                            >
                                {{ link.type === 'secret_1' ? 'I' : 'II' }}
                            </text>
                        </template>
                    </g>

                    <!-- Lieux -->
                    <g
                        v-for="loc in locations"
                        :key="loc.code"
                        :transform="`translate(${loc.x - BOX_W / 2} ${loc.y - BOX_H / 2})`"
                        class="cursor-pointer"
                        @pointerdown="onLocationPointerDown($event, loc)"
                        @click.stop
                    >
                        <!-- fond opaque : les liaisons passent sous les lieux -->
                        <rect
                            :width="BOX_W"
                            :height="BOX_H"
                            rx="8"
                            class="fill-background"
                        />
                        <rect
                            :width="BOX_W"
                            :height="BOX_H"
                            rx="8"
                            :fill="zoneStyle[loc.zone].stroke"
                            fill-opacity="0.1"
                            :stroke="
                                selectedCode === loc.code ||
                                linkStart === loc.code
                                    ? '#f59e0b'
                                    : zoneStyle[loc.zone].stroke
                            "
                            :stroke-width="
                                selectedCode === loc.code ||
                                linkStart === loc.code
                                    ? 3
                                    : 1.5
                            "
                        />
                        <rect
                            v-if="loc.exit_type"
                            x="-4"
                            y="-4"
                            :width="BOX_W + 8"
                            :height="BOX_H + 8"
                            rx="11"
                            fill="none"
                            stroke="currentColor"
                            stroke-opacity="0.6"
                            stroke-width="1.5"
                            stroke-dasharray="4 3"
                        />
                        <text
                            x="8"
                            y="17"
                            font-size="12"
                            font-weight="700"
                            :fill="zoneStyle[loc.zone].stroke"
                        >
                            {{ loc.code }}
                        </text>
                        <g
                            v-for="(badge, k) in secretBadges.get(loc.code) ??
                            []"
                            :key="badge.index"
                            :transform="`translate(${BOX_W - 14 - k * 24} 14)`"
                            @pointerdown.stop="selectLink(badge.index)"
                        >
                            <circle
                                r="10"
                                fill="#7c3aed"
                                :stroke="
                                    selectedLink === badge.index
                                        ? '#f59e0b'
                                        : 'none'
                                "
                                stroke-width="3"
                            />
                            <text
                                text-anchor="middle"
                                y="4"
                                font-size="10.5"
                                font-weight="700"
                                fill="#fff"
                            >
                                {{ badge.label }}
                            </text>
                        </g>
                        <text x="8" y="34" font-size="11" fill="currentColor">
                            {{
                                loc.name.length > 22
                                    ? loc.name.slice(0, 21) + '…'
                                    : loc.name
                            }}
                        </text>
                        <text
                            x="8"
                            y="48"
                            font-size="9.5"
                            fill="currentColor"
                            fill-opacity="0.65"
                        >
                            {{
                                [
                                    loc.is_item_location ? 'objets' : '',
                                    loc.is_radio ? 'radio' : '',
                                    loc.exit_type === 'main' ? 'sortie' : '',
                                    loc.exit_type === 'hidden'
                                        ? 'sortie cachée'
                                        : '',
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </text>
                    </g>
                </svg>
            </div>

            <!-- Panneau latéral -->
            <aside class="flex flex-col gap-4">
                <section
                    v-if="selected"
                    class="flex flex-col gap-3 rounded-xl border p-4"
                >
                    <h2 class="font-medium">Lieu {{ selected.code }}</h2>

                    <div class="grid gap-1.5">
                        <Label for="loc-code">Code</Label>
                        <Input
                            id="loc-code"
                            :model-value="selected.code"
                            class="font-mono"
                            @change="
                                renameCode(
                                    selected,
                                    ($event.target as HTMLInputElement).value,
                                )
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="loc-name">Nom</Label>
                        <Input
                            id="loc-name"
                            v-model="selected.name"
                            @input="touch"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="loc-zone">Zone</Label>
                        <select
                            id="loc-zone"
                            v-model="selected.zone"
                            :class="inputClass"
                            @change="touch"
                        >
                            <option
                                v-for="(style, zone) in zoneStyle"
                                :key="zone"
                                :value="zone"
                            >
                                {{ style.label }}
                            </option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="selected.is_item_location"
                            type="checkbox"
                            class="size-4"
                            @change="touch"
                        />
                        Lieu à objets (fouille)
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            :checked="selected.is_radio"
                            type="checkbox"
                            class="size-4"
                            @change="
                                setFlag(
                                    selected,
                                    'is_radio',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        Radio
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            :checked="selected.exit_type === 'main'"
                            type="checkbox"
                            class="size-4"
                            @change="
                                setFlag(
                                    selected,
                                    'exit_main',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        Sortie principale
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            :checked="selected.exit_type === 'hidden'"
                            type="checkbox"
                            class="size-4"
                            @change="
                                setFlag(
                                    selected,
                                    'exit_hidden',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        Sortie cachée
                    </label>

                    <p class="text-xs text-muted-foreground">
                        Position : {{ selected.x }}, {{ selected.y }}
                    </p>
                    <Button
                        variant="destructive"
                        size="sm"
                        @click="removeLocation(selected.code)"
                        >Supprimer le lieu</Button
                    >
                </section>

                <section
                    v-else-if="selectedLink !== null && links[selectedLink]"
                    class="flex flex-col gap-3 rounded-xl border p-4"
                >
                    <h2 class="font-medium">
                        Liaison {{ links[selectedLink].from }} –
                        {{ links[selectedLink].to }}
                    </h2>
                    <select
                        v-model="links[selectedLink].type"
                        :class="inputClass"
                        @change="touch"
                    >
                        <option
                            v-for="(label, type) in linkLabels"
                            :key="type"
                            :value="type"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <Button
                        variant="destructive"
                        size="sm"
                        @click="removeLink(selectedLink)"
                        >Supprimer la liaison</Button
                    >
                </section>

                <section
                    v-else
                    class="rounded-xl border p-4 text-sm text-muted-foreground"
                >
                    Sélectionne un lieu ou une liaison pour le modifier.
                </section>

                <section
                    v-if="message"
                    class="rounded-xl border p-4 text-sm"
                    :class="
                        message.kind === 'ok'
                            ? 'border-green-600 text-green-700'
                            : 'border-red-600 text-red-700'
                    "
                >
                    {{ message.text }}
                </section>

                <section
                    v-if="boardErrors"
                    class="rounded-xl border p-4 text-sm"
                >
                    <h2 class="mb-2 font-medium">
                        {{
                            boardErrors.length
                                ? `${boardErrors.length} problème(s)`
                                : 'Plateau jouable'
                        }}
                    </h2>
                    <ul
                        v-if="boardErrors.length"
                        class="list-disc space-y-1 pl-5 text-red-700"
                    >
                        <li v-for="e in boardErrors" :key="e">{{ e }}</li>
                    </ul>
                    <p v-else class="text-green-700">
                        Toutes les règles de validation passent.
                    </p>
                </section>

                <section
                    class="rounded-xl border p-4 text-xs text-muted-foreground"
                >
                    <p class="mb-1 font-medium text-foreground">
                        Règles d'un plateau jouable
                    </p>
                    <ul class="list-disc space-y-0.5 pl-4">
                        <li>Au moins 6 lieux</li>
                        <li>
                            Une sortie principale, une sortie cachée, une radio
                        </li>
                        <li>Un lieu à objets par zone au minimum</li>
                        <li>
                            Tout est relié sans passer par les passages secrets
                        </li>
                        <li>
                            Chaque passage secret relie une seule paire de lieux
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</template>
