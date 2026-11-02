<script setup lang="ts">
import { onMounted, ref } from 'vue';

/**
 * Lancer de défense animé : les dés tremblent, puis le résultat s'affiche face à la force du Tueur.
 * Se ferme seul après quelques secondes ou au clic.
 */
const props = defineProps<{
    survivor: string;
    dice: number[];
    bonus: number;
    total: number;
    strength: number;
    repelled: boolean;
}>();

const emit = defineEmits<{ close: [] }>();
const revealed = ref(false);

onMounted(() => {
    setTimeout(() => (revealed.value = true), 900);
    setTimeout(() => emit('close'), 4500);
});

const pips: Record<number, [number, number][]> = {
    0: [],
    1: [[50, 50]],
    2: [
        [30, 30],
        [70, 70],
    ],
    3: [
        [28, 28],
        [50, 50],
        [72, 72],
    ],
};
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
        role="dialog"
        aria-live="assertive"
        @click="emit('close')"
    >
        <div
            class="flex flex-col items-center gap-4 rounded-2xl bg-background p-6 shadow-xl"
        >
            <p class="text-sm text-muted-foreground">
                {{ survivor }} se défend…
            </p>
            <div class="flex gap-3">
                <svg
                    v-for="(face, i) in props.dice"
                    :key="i"
                    viewBox="0 0 100 100"
                    class="size-14"
                    :class="revealed ? '' : 'die-roll'"
                    :style="{ animationDelay: `${i * 60}ms` }"
                >
                    <rect
                        x="4"
                        y="4"
                        width="92"
                        height="92"
                        rx="18"
                        fill="#fff"
                        stroke="#111827"
                        stroke-width="5"
                    />
                    <template v-if="revealed">
                        <circle
                            v-for="([cx, cy], j) in pips[face] ?? []"
                            :key="j"
                            :cx="cx"
                            :cy="cy"
                            r="9"
                            fill="#111827"
                        />
                    </template>
                    <text
                        v-else
                        x="50"
                        y="62"
                        text-anchor="middle"
                        font-size="36"
                        fill="#9ca3af"
                    >
                        ?
                    </text>
                </svg>
                <p
                    v-if="!props.dice.length"
                    class="text-sm text-muted-foreground"
                >
                    Trop de peur : aucun dé.
                </p>
            </div>
            <p
                v-if="revealed"
                class="text-lg font-semibold"
                :class="repelled ? 'text-green-700' : 'text-red-700'"
            >
                {{ total
                }}<span v-if="bonus" class="text-sm font-normal">
                    (dont +{{ bonus }})</span
                >
                contre {{ strength }} :
                {{ repelled ? 'repoussé !' : 'touché…' }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.die-roll {
    animation: die-roll 0.25s ease-in-out infinite alternate;
}

@keyframes die-roll {
    from {
        transform: rotate(-14deg) translateY(-3px);
    }
    to {
        transform: rotate(14deg) translateY(3px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .die-roll {
        animation: none;
    }
}
</style>
