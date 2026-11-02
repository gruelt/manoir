<script setup lang="ts">
import { computed } from 'vue';
import type { BoardData, GameView } from '@/types';

/**
 * Plateau en lecture seule : lieux, liaisons, pions visibles par le camp, bruits, blocages.
 * Émet "pick" quand on clique un lieu surligné (destination d'une action).
 */
const props = defineProps<{
    board: BoardData;
    view: GameView | null;
    highlight: string[];
    selectedSurvivor?: string | null;
}>();

const emit = defineEmits<{ pick: [code: string] }>();

const BOX_W = 140;
const BOX_H = 54;

const zoneColor = {
    red: '#dc2626',
    blue: '#2563eb',
    green: '#16a34a',
} as const;
const survivorColor: Record<string, string> = {
    S1: '#0891b2',
    S2: '#ca8a04',
    S3: '#9333ea',
};

const byCode = computed(
    () => new Map(props.board.locations.map((l) => [l.code, l])),
);

/**
 * Pions visibles par ce camp (Survivants + Tueur), positionnés en coordonnées du plateau.
 * Ils vivent dans une couche à part, clés stables : un changement de lieu est animé (transition CSS).
 */
const pawns = computed(() => {
    if (!props.view) return [];

    const list: { id: string; color: string; label: string; at: string }[] = [];
    for (const [id, s] of Object.entries(props.view.survivors)) {
        if (s.health > 0 && s.location)
            list.push({
                id,
                color: survivorColor[id] ?? '#64748b',
                label: id.slice(1),
                at: s.location,
            });
    }
    if (props.view.killer.location) {
        list.push({
            id: 'killer',
            color: props.view.killer.stealth ? '#6b7280' : '#111827',
            label: 'T',
            at: props.view.killer.location,
        });
    }

    const perPlace = new Map<string, number>();

    return list.map((pawn) => {
        const loc = byCode.value.get(pawn.at)!;
        const k = perPlace.get(pawn.at) ?? 0;
        perPlace.set(pawn.at, k + 1);

        return {
            ...pawn,
            x: loc.x + BOX_W / 2 - 16 - k * 22,
            y: loc.y + BOX_H / 2 - 2,
        };
    });
});

const noise = computed(() => new Set(props.view?.noise ?? []));
const blocked = computed(() => new Set(props.view?.blocks ?? []));

function doorKey(a: string, b: string) {
    return a < b ? `${a}|${b}` : `${b}|${a}`;
}

function geometry(from: string, to: string) {
    const a = byCode.value.get(from)!;
    const b = byCode.value.get(to)!;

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

const secretBadges = computed(() => {
    const badges = new Map<string, string[]>();
    for (const link of props.board.links) {
        if (!link.type.startsWith('secret')) continue;
        for (const code of [link.from, link.to]) {
            badges.set(code, [
                ...(badges.get(code) ?? []),
                link.type === 'secret_1' ? 'I' : 'II',
            ]);
        }
    }

    return badges;
});

function onPick(code: string) {
    if (props.highlight.includes(code)) emit('pick', code);
}
</script>

<template>
    <svg
        :viewBox="`0 0 ${board.width} ${board.height}`"
        class="block w-full select-none"
        role="img"
        aria-label="Plateau de jeu"
    >
        <!-- Liaisons (les passages secrets sont signalés par des badges) -->
        <g
            v-for="link in board.links.filter(
                (k) => !k.type.startsWith('secret'),
            )"
            :key="`${link.from}-${link.to}`"
        >
            <line
                :x1="geometry(link.from, link.to).x1"
                :y1="geometry(link.from, link.to).y1"
                :x2="geometry(link.from, link.to).x2"
                :y2="geometry(link.from, link.to).y2"
                stroke="#94a3b8"
                stroke-width="2.5"
            />
            <rect
                v-if="link.type === 'door'"
                :x="geometry(link.from, link.to).mx - 9"
                :y="geometry(link.from, link.to).my - 5"
                width="18"
                height="10"
                rx="2"
                :transform="`rotate(${geometry(link.from, link.to).angle} ${geometry(link.from, link.to).mx} ${geometry(link.from, link.to).my})`"
                :fill="
                    blocked.has(doorKey(link.from, link.to))
                        ? '#ef4444'
                        : '#fff'
                "
                :stroke="
                    blocked.has(doorKey(link.from, link.to))
                        ? '#b91c1c'
                        : '#94a3b8'
                "
                stroke-width="2"
            />
        </g>

        <!-- Lieux -->
        <g
            v-for="loc in board.locations"
            :key="loc.code"
            :transform="`translate(${loc.x - BOX_W / 2} ${loc.y - BOX_H / 2})`"
            :class="highlight.includes(loc.code) ? 'cursor-pointer' : ''"
            @click="onPick(loc.code)"
        >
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
                :fill="zoneColor[loc.zone]"
                :fill-opacity="highlight.includes(loc.code) ? 0.28 : 0.08"
                :stroke="
                    highlight.includes(loc.code)
                        ? '#f59e0b'
                        : zoneColor[loc.zone]
                "
                :stroke-width="highlight.includes(loc.code) ? 3 : 1.25"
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
                stroke-opacity="0.5"
                stroke-width="1.5"
                stroke-dasharray="4 3"
            />
            <text
                x="8"
                y="16"
                font-size="11"
                font-weight="700"
                :fill="zoneColor[loc.zone]"
            >
                {{ loc.code }}
            </text>
            <text x="8" y="31" font-size="10.5" fill="currentColor">
                {{
                    loc.name.length > 22
                        ? loc.name.slice(0, 21) + '…'
                        : loc.name
                }}
            </text>
            <text
                x="8"
                y="46"
                font-size="9"
                fill="currentColor"
                fill-opacity="0.6"
            >
                {{
                    [
                        loc.is_item_location ? 'objets' : '',
                        loc.is_radio ? 'radio' : '',
                        loc.exit_type === 'main' ? 'sortie' : '',
                        loc.exit_type === 'hidden' ? 'sortie cachée' : '',
                    ]
                        .filter(Boolean)
                        .join(' · ')
                }}
            </text>

            <g
                v-for="(label, k) in secretBadges.get(loc.code) ?? []"
                :key="label"
                :transform="`translate(${BOX_W - 12 - k * 20} 12)`"
            >
                <circle r="8.5" fill="#7c3aed" />
                <text
                    text-anchor="middle"
                    y="3.5"
                    font-size="9"
                    font-weight="700"
                    fill="#fff"
                >
                    {{ label }}
                </text>
            </g>

            <!-- Bruit : onde sonore sur le bord gauche -->
            <g v-if="noise.has(loc.code)" transform="translate(-10 27)">
                <circle r="10" fill="#f97316" class="noise-pulse" />
                <circle r="10" fill="#f97316" />
                <text
                    text-anchor="middle"
                    y="4"
                    font-size="12"
                    font-weight="800"
                    fill="#fff"
                >
                    !
                </text>
            </g>

            <!-- Piège (visible des Survivants seulement) et pétards -->
            <g
                v-if="view?.trap === loc.code"
                :transform="`translate(${BOX_W / 2} -2)`"
            >
                <rect
                    x="-22"
                    y="-9"
                    width="44"
                    height="16"
                    rx="8"
                    fill="#be123c"
                />
                <text
                    text-anchor="middle"
                    y="3"
                    font-size="9"
                    font-weight="700"
                    fill="#fff"
                >
                    piège
                </text>
            </g>
            <g
                v-if="view?.firecrackers?.includes(loc.code)"
                :transform="`translate(${BOX_W / 2 + 30} -2)`"
            >
                <rect
                    x="-20"
                    y="-9"
                    width="40"
                    height="16"
                    rx="8"
                    fill="#ea580c"
                />
                <text
                    text-anchor="middle"
                    y="3"
                    font-size="9"
                    font-weight="700"
                    fill="#fff"
                >
                    pétard
                </text>
            </g>
        </g>

        <!-- Pions : couche animée -->
        <g
            v-for="pawn in pawns"
            :key="pawn.id"
            class="pawn"
            :style="{ transform: `translate(${pawn.x}px, ${pawn.y}px)` }"
        >
            <circle
                r="10"
                :fill="pawn.color"
                :stroke="pawn.id === selectedSurvivor ? '#f59e0b' : '#fff'"
                :stroke-width="pawn.id === selectedSurvivor ? 3 : 2"
            />
            <text
                text-anchor="middle"
                y="4"
                font-size="10.5"
                font-weight="700"
                fill="#fff"
            >
                {{ pawn.label }}
            </text>
        </g>
    </svg>
</template>

<style scoped>
.pawn {
    transition: transform 450ms cubic-bezier(0.4, 0, 0.2, 1);
}

.noise-pulse {
    animation: noise-pulse 1.4s ease-out infinite;
    transform-box: fill-box;
    transform-origin: center;
}

@keyframes noise-pulse {
    0% {
        transform: scale(1);
        opacity: 0.9;
    }
    100% {
        transform: scale(2.2);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pawn {
        transition: none;
    }
    .noise-pulse {
        animation: none;
    }
}
</style>
