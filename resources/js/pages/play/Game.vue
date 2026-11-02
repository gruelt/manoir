<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { echo, useConnectionStatus } from '@laravel/echo-vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import DiceRoll from '@/components/play/DiceRoll.vue';
import GameBoard from '@/components/play/GameBoard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useGameSounds } from '@/composables/useGameSounds';
import { eventText, phaseHint, phaseLabels, winReasons } from '@/lib/gameText';
import { apiRequest, HttpError } from '@/lib/http';
import type {
    BoardData,
    CharacterCatalog,
    DomainEvent,
    GameAction,
    LobbyGame,
    LobbyPlayer,
    PlayState,
    Side,
} from '@/types';

const props = defineProps<{
    game: LobbyGame;
    me: { user_id: number; player_id: number | null; host: boolean };
    play: PlayState | null;
    startProblems: string[];
    characters: CharacterCatalog;
    board: BoardData;
    urls: {
        state: string;
        action: string;
        start: string;
        player: string | null;
        events: string;
    };
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Jouer', href: '/play' }] } });

// ------------------------------------------------------------------ état local
const lobby = ref<LobbyGame>(props.game);
const play = ref<PlayState | null>(props.play);
const problems = ref<string[]>(props.startProblems);
const log = ref<DomainEvent[]>([]);
const error = ref<string | null>(null);
const busy = ref(false);
const selectedSurvivor = ref<string | null>(null);
const selectedCard = ref<GameAction | null>(null);
const chat = ref<{ name: string; text: string; mine: boolean }[]>([]);
const chatText = ref('');

const myPlayer = computed<LobbyPlayer | null>(
    () => lobby.value.players?.find((p) => p.id === props.me.player_id) ?? null,
);
const side = computed<Side | null>(
    () => play.value?.side ?? myPlayer.value?.side ?? null,
);
const view = computed(() => play.value?.view ?? null);
const names = computed(
    () => new Map(props.board.locations.map((l) => [l.code, l.name])),
);
const name = (code: string) => names.value.get(code) ?? code;

/** Les actions diffusées concernent tout le camp : on garde celles de mes personnages. */
const myActions = computed<GameAction[]>(() =>
    (play.value?.actions ?? []).filter(
        (a) =>
            !a.survivor ||
            side.value === 'killer' ||
            (
                play.value?.slots ??
                myPlayer.value?.survivor_slots ??
                []
            ).includes(a.survivor),
    ),
);

function action(
    type: string,
    survivor?: string | null,
): GameAction | undefined {
    return myActions.value.find(
        (a) =>
            a.type === type &&
            (survivor === undefined || a.survivor === survivor),
    );
}

/** Survivants que je peux encore faire agir ce tour-ci. */
const myActiveSurvivors = computed(() => [
    ...new Set(
        myActions.value.filter((a) => a.survivor).map((a) => a.survivor!),
    ),
]);

watch(
    myActiveSurvivors,
    (list) => {
        if (!selectedSurvivor.value || !list.includes(selectedSurvivor.value))
            selectedSurvivor.value = list[0] ?? null;
    },
    { immediate: true },
);

/** Lieux cliquables sur le plateau selon la phase. */
const highlight = computed<string[]>(() => {
    if (side.value === 'killer')
        return (
            selectedCard.value?.destinations ??
            action('killer.move')?.destinations ??
            []
        );
    if (!selectedSurvivor.value) return [];

    return (
        action('survivor.move', selectedSurvivor.value)?.destinations ??
        action('encounter.escape', selectedSurvivor.value)?.destinations ??
        []
    );
});

// ------------------------------------------------------------------ minuteur
const now = ref(Date.now());
let ticker: ReturnType<typeof setInterval> | undefined;
const secondsLeft = computed(() => {
    if (!play.value?.deadline || play.value.status !== 'playing') return null;

    return Math.max(
        0,
        Math.round((Date.parse(play.value.deadline) - now.value) / 1000),
    );
});

// ------------------------------------------------------------------ serveur
const { muted, toggle: toggleSound, sounds } = useGameSounds();

// Avis de fin de partie (parties tests).
const feedback = ref({ rating: 0, balance: '', comment: '' });
const feedbackSent = ref(false);
const balanceChoices = [
    ['killer_too_strong', 'Tueur trop fort'],
    ['balanced', 'Équilibré'],
    ['survivors_too_strong', 'Survivants trop forts'],
] as const;

async function sendFeedback() {
    error.value = null;
    try {
        await apiRequest('POST', '/api/game-feedbacks', {
            game_id: props.game.id,
            ...feedback.value,
        });
        feedbackSent.value = true;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Erreur réseau.';
    }
}
const lastRoll = ref<{
    survivor: string;
    dice: number[];
    bonus: number;
    total: number;
    strength: number;
    repelled: boolean;
} | null>(null);

/** Réactions sonores et visuelles aux événements reçus en direct. */
function react(events: DomainEvent[]) {
    for (const e of events) {
        const p = e.payload as Record<string, unknown>;
        switch (e.type) {
            case 'noise.announced':
                if ((p.locations as string[]).length) sounds.noise();
                break;
            case 'killer.moved':
            case 'killer.reappeared':
                sounds.step();
                break;
            case 'encounter.dice_rolled':
                sounds.dice();
                lastRoll.value = p as unknown as NonNullable<
                    typeof lastRoll.value
                >;
                break;
            case 'encounter.repelled':
                setTimeout(sounds.repel, 900);
                break;
            case 'survivor.wounded':
                setTimeout(sounds.wound, 900);
                break;
            case 'survivor.panicked':
            case 'killer.dread':
            case 'killer.howled':
                sounds.fear();
                break;
            case 'game.finished':
                setTimeout(
                    () =>
                        p.winner === side.value ? sounds.win() : sounds.lose(),
                    1200,
                );
                break;
        }
    }
}

function apply(next: PlayState, events: DomainEvent[] = []) {
    if (play.value && next.version < play.value.version) return; // diffusion en retard
    react(events);
    play.value = {
        ...next,
        side: next.side ?? play.value?.side ?? null,
        slots: next.slots?.length ? next.slots : (play.value?.slots ?? []),
    };
    if (events.length)
        log.value = [...events.reverse(), ...log.value].slice(0, 200);
}

async function refresh() {
    const res = await apiRequest<{ data: { play: PlayState } & LobbyGame }>(
        'GET',
        props.urls.state,
    );
    apply(res.data.play);
    lobby.value = {
        ...lobby.value,
        status: res.data.status,
        winner_side: res.data.winner_side,
        win_reason: res.data.win_reason,
    };
}

/** Historique du journal (visible par mon camp) au chargement et à la reconnexion. */
async function loadLog() {
    const res = await apiRequest<{
        data: {
            type: string;
            visibility: DomainEvent['visibility'];
            payload: DomainEvent['payload'];
        }[];
    }>('GET', props.urls.events);
    log.value = res.data
        .map((e) => ({
            type: e.type,
            visibility: e.visibility,
            payload: e.payload,
        }))
        .reverse();
}

async function send(input: Record<string, unknown>) {
    if (!play.value || busy.value) return;
    busy.value = true;
    error.value = null;

    try {
        const res = await apiRequest<{ data: { play: PlayState } }>(
            'POST',
            props.urls.action,
            { version: play.value.version, ...input },
        );
        apply(res.data.play);
    } catch (e) {
        if (e instanceof HttpError && e.status === 409) {
            await refresh();
            error.value =
                'La partie a bougé pendant ton action : état rechargé, rejoue si besoin.';
        } else {
            error.value = e instanceof Error ? e.message : 'Erreur réseau.';
        }
    } finally {
        busy.value = false;
    }
}

function onPick(code: string) {
    if (side.value === 'killer') {
        if (selectedCard.value) {
            const card = selectedCard.value.card;
            selectedCard.value = null;

            return send({ type: 'killer.play_card', card, to: code });
        }

        return send({ type: 'killer.move', to: code });
    }
    if (!selectedSurvivor.value) return;
    if (action('encounter.escape', selectedSurvivor.value))
        return send({
            type: 'encounter.escape',
            survivor: selectedSurvivor.value,
            to: code,
        });

    return send({
        type: 'survivor.move',
        survivor: selectedSurvivor.value,
        to: code,
    });
}

// ------------------------------------------------------------------ lobby
async function updatePlayer(data: Record<string, unknown>) {
    if (!props.urls.player) return;
    error.value = null;
    try {
        await apiRequest('PUT', props.urls.player, data);
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Erreur réseau.';
    }
}

function toggleSlot(slot: string) {
    const current = myPlayer.value?.survivor_slots ?? [];
    const slots = current.includes(slot)
        ? current.filter((s) => s !== slot)
        : [...current, slot];
    updatePlayer({ side: 'survivors', survivor_slots: slots });
}

async function start() {
    error.value = null;
    try {
        await apiRequest('POST', props.urls.start);
        await refresh();
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Erreur réseau.';
    }
}

/** Personnages déjà pris par les autres joueurs. */
const takenCharacters = computed(
    () =>
        new Set(
            (lobby.value.players ?? [])
                .filter((p) => p.id !== props.me.player_id)
                .flatMap((p) => Object.values(p.characters ?? {})),
        ),
);
const characterByCode = computed(
    () => new Map(props.characters.survivors.map((c) => [c.code, c])),
);
const killerCharacter = computed(
    () =>
        props.characters.killers.find(
            (k) => k.id === lobby.value.killer_character_id,
        ) ?? null,
);

function chooseCharacter(slot: string, code: string) {
    const characters = { ...myPlayer.value?.characters, [slot]: code };
    updatePlayer({
        side: 'survivors',
        survivor_slots: myPlayer.value?.survivor_slots ?? [],
        characters,
    });
}

const takenSlots = computed(
    () =>
        new Map(
            (lobby.value.players ?? []).flatMap((p) =>
                p.survivor_slots.map((s) => [s, p] as const),
            ),
        ),
);

// ------------------------------------------------------------------ temps réel
const status = useConnectionStatus();
let sideChannel: string | null = null;

function listenSide(s: Side | null) {
    if (sideChannel) echo().leave(sideChannel);
    sideChannel = null;
    if (!s) return;

    sideChannel = `game.${props.game.id}.${s}`;
    const channel = echo().private(sideChannel);
    channel.listen(
        '.state.updated',
        (
            payload: PlayState & {
                view: PlayState['view'];
                events: DomainEvent[];
            },
        ) => {
            apply(
                {
                    ...payload,
                    side: s,
                    slots:
                        play.value?.slots ??
                        myPlayer.value?.survivor_slots ??
                        [],
                },
                payload.events,
            );
        },
    );
    if (s === 'survivors') {
        channel.listenForWhisper(
            'chat',
            (msg: { name: string; text: string }) =>
                chat.value.push({ ...msg, mine: false }),
        );
    }
}

function sendChat() {
    const text = chatText.value.trim();
    if (!text || !sideChannel || side.value !== 'survivors') return;
    const msg = {
        name: myPlayer.value?.name ?? 'Survivant',
        text: text.slice(0, 300),
    };
    echo().private(sideChannel).whisper('chat', msg);
    chat.value.push({ ...msg, mine: true });
    chatText.value = '';
}

watch(side, (s) => listenSide(s), { immediate: false });

// Reconnexion : on ne fait jamais confiance à ce qui a pu être manqué, on recharge l'état.
watch(status, (s, before) => {
    if (
        s === 'connected' &&
        before &&
        before !== 'connected' &&
        lobby.value.status !== 'lobby'
    ) {
        refresh();
        loadLog().catch(() => {});
    }
});

onMounted(() => {
    echo()
        .join(`game.${props.game.id}`)
        .listen('.lobby.updated', async (payload: { lobby: LobbyGame }) => {
            const wasLobby = lobby.value.status === 'lobby';
            lobby.value = payload.lobby;
            if (wasLobby && payload.lobby.status !== 'lobby') await refresh();
        });
    listenSide(side.value);
    if (lobby.value.status !== 'lobby') loadLog().catch(() => {});
    ticker = setInterval(() => (now.value = Date.now()), 1000);
});

onBeforeUnmount(() => {
    echo().leave(`game.${props.game.id}`);
    if (sideChannel) echo().leave(sideChannel);
    clearInterval(ticker);
});

const survivorColor: Record<string, string> = {
    S1: 'bg-cyan-600',
    S2: 'bg-yellow-600',
    S3: 'bg-purple-600',
};

const effectLabels: Record<string, string> = {
    stalk: 'Pistage',
    howl: 'Cri',
    lockdown: 'Verrouillage',
    light: 'Lumière (passages secrets)',
    toolkit: 'Outils (+1 réparation)',
    bandage: 'Bandage',
    trap: 'Piège',
    firecracker: 'Pétard',
    calm: 'Calmant',
    defense: 'Arme de défense',
    haste: 'Hâte',
    dread: 'Effroi',
    barricade: 'Barricade',
    ferocity: 'Férocité',
    shadow: 'Ombre',
};
const speedLabels: Record<string, string> = {
    fast: 'rapide',
    slow: 'lente',
    special: 'spéciale',
    attack: 'attaque',
};
const zoneLabels: Record<string, string> = {
    red: 'rouge',
    blue: 'bleue',
    green: 'verte',
};

function itemLabel(code: string): string {
    const item = view.value?.items?.[code];
    if (!item) return code;
    const name = item.name ?? code;

    return item.effect && !['key', 'secret_map'].includes(item.effect)
        ? `${name} (${effectLabels[item.effect] ?? item.effect})`
        : name;
}

function cardLabel(card: {
    code: string;
    name?: string;
    effect: string | null;
}): string {
    return card.name && card.name !== card.code
        ? card.name
        : (effectLabels[card.effect ?? ''] ?? card.code);
}

const labelOf = (code: string): string =>
    view.value?.items?.[code]?.name ??
    view.value?.killer.hand?.find((c) => c.code === code)?.name ??
    code;

function playCard(a: GameAction) {
    if (a.destinations?.length) {
        selectedCard.value = selectedCard.value?.card === a.card ? null : a;

        return;
    }

    send({ type: 'killer.play_card', card: a.card });
}
</script>

<template>
    <Head :title="lobby.name" />

    <DiceRoll v-if="lastRoll" v-bind="lastRoll" @close="lastRoll = null" />

    <div class="flex flex-col gap-4 p-4">
        <!-- En-tête -->
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-lg font-semibold">{{ lobby.name }}</h1>
            <Badge variant="outline" class="font-mono tracking-widest">{{
                lobby.join_code
            }}</Badge>
            <span class="text-sm text-muted-foreground">{{
                lobby.map?.name
            }}</span>
            <span v-if="killerCharacter" class="text-sm text-muted-foreground"
                >· {{ killerCharacter.name }}</span
            >
            <template v-if="view">
                <Badge>{{ phaseLabels[view.phase] ?? view.phase }}</Badge>
                <span class="text-sm">Manche {{ view.round }}</span>
            </template>
            <span
                v-if="secondsLeft !== null"
                class="ml-auto rounded-md border px-2 py-1 font-mono text-sm"
                :class="secondsLeft <= 10 ? 'border-red-500 text-red-600' : ''"
            >
                ⏱ {{ Math.floor(secondsLeft / 60) }}:{{
                    String(secondsLeft % 60).padStart(2, '0')
                }}
            </span>
            <span v-if="status !== 'connected'" class="text-sm text-amber-600"
                >Connexion temps réel : {{ status }}</span
            >
        </div>

        <p
            v-if="error"
            class="rounded-md border border-red-500 px-3 py-2 text-sm text-red-700"
        >
            {{ error }}
        </p>

        <!-- ============================== LOBBY ============================== -->
        <div
            v-if="lobby.status === 'lobby'"
            class="grid gap-6 lg:grid-cols-[1fr_24rem]"
        >
            <section class="flex flex-col gap-4 rounded-xl border p-4">
                <h2 class="font-medium">
                    Joueurs ({{ lobby.players?.length ?? 0 }}/4)
                </h2>
                <ul class="divide-y">
                    <li
                        v-for="p in lobby.players"
                        :key="p.id"
                        class="flex items-center gap-3 py-2 text-sm"
                    >
                        <span class="font-medium">{{ p.name }}</span>
                        <Badge v-if="p.host" variant="outline">hôte</Badge>
                        <span class="text-muted-foreground">
                            <template v-if="p.side === 'killer'"
                                >Tueur{{
                                    killerCharacter
                                        ? ` : ${killerCharacter.name}`
                                        : ' (générique)'
                                }}</template
                            >
                            <template v-else-if="p.side === 'survivors'">
                                Survivants
                                {{
                                    p.survivor_slots
                                        .map(
                                            (slot) =>
                                                `${slot}${p.characters?.[slot] ? ' ' + (characterByCode.get(p.characters[slot])?.name ?? p.characters[slot]) : ''}`,
                                        )
                                        .join(', ') || '(aucun)'
                                }}
                            </template>
                            <template v-else>camp non choisi</template>
                        </span>
                        <Badge
                            class="ml-auto"
                            :variant="p.ready ? 'default' : 'secondary'"
                            >{{ p.ready ? 'prêt' : 'pas prêt' }}</Badge
                        >
                    </li>
                </ul>
                <p class="text-sm text-muted-foreground">
                    Partage le code
                    <span class="font-mono font-semibold">{{
                        lobby.join_code
                    }}</span>
                    à tes amis (2 à 4 joueurs, toujours 3 Survivants en jeu).
                </p>
            </section>

            <aside
                v-if="myPlayer"
                class="flex flex-col gap-4 rounded-xl border p-4"
            >
                <h2 class="font-medium">Ton camp</h2>
                <div class="flex gap-2">
                    <Button
                        :variant="
                            myPlayer.side === 'killer' ? 'default' : 'outline'
                        "
                        @click="updatePlayer({ side: 'killer' })"
                        >Tueur</Button
                    >
                    <Button
                        :variant="
                            myPlayer.side === 'survivors'
                                ? 'default'
                                : 'outline'
                        "
                        @click="
                            updatePlayer({
                                side: 'survivors',
                                survivor_slots: [],
                            })
                        "
                        >Survivants</Button
                    >
                </div>

                <div
                    v-if="myPlayer.side === 'survivors'"
                    class="flex flex-col gap-2"
                >
                    <p class="text-sm text-muted-foreground">
                        Choisis les Survivants que tu contrôles :
                    </p>
                    <div class="flex gap-2">
                        <button
                            v-for="slot in ['S1', 'S2', 'S3']"
                            :key="slot"
                            type="button"
                            class="rounded-md border px-3 py-1.5 text-sm disabled:opacity-40"
                            :class="
                                myPlayer.survivor_slots.includes(slot)
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : ''
                            "
                            :disabled="
                                takenSlots.has(slot) &&
                                takenSlots.get(slot)!.id !== myPlayer.id
                            "
                            @click="toggleSlot(slot)"
                        >
                            {{ slot
                            }}<span
                                v-if="
                                    takenSlots.has(slot) &&
                                    takenSlots.get(slot)!.id !== myPlayer.id
                                "
                            >
                                · {{ takenSlots.get(slot)!.name }}</span
                            >
                        </button>
                    </div>
                </div>

                <div
                    v-if="
                        myPlayer.side === 'killer' && characters.killers.length
                    "
                    class="flex flex-col gap-2"
                >
                    <p class="text-sm text-muted-foreground">Ton Tueur :</p>
                    <label
                        v-for="k in characters.killers"
                        :key="k.id"
                        class="flex cursor-pointer gap-2 rounded-md border p-2 text-sm"
                        :class="
                            lobby.killer_character_id === k.id
                                ? 'border-primary'
                                : ''
                        "
                    >
                        <input
                            type="radio"
                            name="killer"
                            class="mt-1"
                            :checked="lobby.killer_character_id === k.id"
                            @change="
                                updatePlayer({
                                    side: 'killer',
                                    killer_character_id: k.id,
                                })
                            "
                        />
                        <span
                            ><b>{{ k.name }}</b> · force {{ k.base_strength
                            }}<br /><span
                                class="text-xs text-muted-foreground"
                                >{{ k.description }}</span
                            ></span
                        >
                    </label>
                </div>

                <div
                    v-if="
                        myPlayer.side === 'survivors' &&
                        myPlayer.survivor_slots.length &&
                        characters.survivors.length
                    "
                    class="flex flex-col gap-2"
                >
                    <p class="text-sm text-muted-foreground">
                        Tes personnages :
                    </p>
                    <div
                        v-for="slot in myPlayer.survivor_slots"
                        :key="slot"
                        class="grid gap-1"
                    >
                        <select
                            class="w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                            :value="myPlayer.characters?.[slot] ?? ''"
                            @change="
                                chooseCharacter(
                                    slot,
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option value="" disabled>
                                {{ slot }} : choisir un personnage…
                            </option>
                            <option
                                v-for="c in characters.survivors"
                                :key="c.code"
                                :value="c.code"
                                :disabled="
                                    takenCharacters.has(c.code) ||
                                    Object.entries(
                                        myPlayer.characters ?? {},
                                    ).some(
                                        ([s, code]) =>
                                            s !== slot && code === c.code,
                                    )
                                "
                            >
                                {{ slot }} : {{ c.name }}
                            </option>
                        </select>
                        <p
                            v-if="myPlayer.characters?.[slot]"
                            class="text-xs text-muted-foreground"
                        >
                            {{
                                characterByCode.get(myPlayer.characters[slot])
                                    ?.ability_description
                            }}
                        </p>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        class="size-4"
                        :checked="myPlayer.ready"
                        :disabled="!myPlayer.side"
                        @change="
                            updatePlayer({
                                ready: ($event.target as HTMLInputElement)
                                    .checked,
                            })
                        "
                    />
                    Je suis prêt
                </label>

                <div v-if="me.host" class="flex flex-col gap-2 border-t pt-4">
                    <Button @click="start">Lancer la partie</Button>
                    <p
                        v-if="problems.length"
                        class="text-xs text-muted-foreground"
                    >
                        À l'ouverture de la page :
                    </p>
                    <ul
                        v-if="problems.length"
                        class="list-disc pl-5 text-xs text-muted-foreground"
                    >
                        <li v-for="p in problems" :key="p">{{ p }}</li>
                    </ul>
                </div>
            </aside>
        </div>

        <!-- ============================== JEU ============================== -->
        <div v-else-if="view" class="grid gap-4 xl:grid-cols-[1fr_22rem]">
            <div class="flex flex-col gap-3">
                <div
                    v-if="view.winner"
                    class="rounded-xl border-2 p-4 text-center"
                    :class="
                        view.winner === side
                            ? 'border-green-600'
                            : 'border-red-600'
                    "
                >
                    <p class="text-lg font-semibold">
                        {{ view.winner === side ? 'Victoire !' : 'Défaite…' }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            winReasons[view.win_reason ?? ''] ?? view.win_reason
                        }}
                    </p>
                    <form
                        v-if="side && !feedbackSent"
                        class="mx-auto mt-3 flex max-w-md flex-col gap-2 text-left text-sm"
                        @submit.prevent="sendFeedback"
                    >
                        <p class="font-medium">
                            Ton avis aide à équilibrer le jeu :
                        </p>
                        <div
                            class="flex items-center gap-1"
                            role="radiogroup"
                            aria-label="Plaisir de jeu"
                        >
                            <button
                                v-for="n in 5"
                                :key="n"
                                type="button"
                                class="text-2xl"
                                :class="
                                    n <= feedback.rating
                                        ? 'text-amber-500'
                                        : 'text-muted-foreground/40'
                                "
                                :aria-label="`${n} sur 5`"
                                @click="feedback.rating = n"
                            >
                                ★
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <label
                                v-for="[value, label] in balanceChoices"
                                :key="value"
                                class="flex items-center gap-1"
                            >
                                <input
                                    v-model="feedback.balance"
                                    type="radio"
                                    name="balance"
                                    :value="value"
                                />
                                {{ label }}
                            </label>
                        </div>
                        <textarea
                            v-model="feedback.comment"
                            rows="2"
                            maxlength="2000"
                            placeholder="Un moment marquant, une règle confuse ?"
                            class="rounded-md border bg-transparent px-3 py-2"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="!feedback.rating || !feedback.balance"
                            >Envoyer mon avis</Button
                        >
                    </form>
                    <p
                        v-else-if="feedbackSent"
                        class="mt-2 text-sm text-green-700"
                    >
                        Merci pour ton avis !
                    </p>
                    <Link href="/play" class="text-sm underline"
                        >Retour à mes parties</Link
                    >
                </div>

                <div class="overflow-auto rounded-xl border bg-muted/20">
                    <GameBoard
                        :board="board"
                        :view="view"
                        :highlight="busy ? [] : highlight"
                        :selected-survivor="selectedSurvivor"
                        @pick="onPick"
                    />
                </div>

                <!-- Compteurs publics -->
                <div
                    class="flex flex-wrap gap-4 rounded-xl border px-4 py-2 text-sm"
                >
                    <span
                        >Clés : <b>{{ view.keys }}/5</b
                        ><span v-if="view.secret_map">
                            + carte secrète</span
                        ></span
                    >
                    <span
                        >Radio : <b>{{ view.repair }}/5</b
                        ><span v-if="view.rescue !== null">
                            · secours dans
                            <b>{{ view.rescue }}</b> manche(s)</span
                        ></span
                    >
                    <span
                        >Fouille : <b>{{ view.search_deck_size }}</b> ·
                        Découverte : <b>{{ view.discover_deck_size }}</b></span
                    >
                    <span
                        >Tueur : niveau <b>{{ view.killer.level }}</b
                        >, force <b>{{ view.killer.strength }}</b
                        ><span v-if="view.killer.attack_bonus">
                            (+{{ view.killer.attack_bonus }})</span
                        >,
                        {{ view.killer.hand?.length ?? view.killer.hand_size }}
                        carte(s) en main<span v-if="view.killer.stealth">
                            · dans l'ombre</span
                        ></span
                    >
                    <span v-if="view.killer.actions_left"
                        >· {{ view.killer.actions_left }} action(s)
                        restante(s)</span
                    >
                </div>
            </div>

            <aside class="flex flex-col gap-4">
                <!-- Actions -->
                <section class="flex flex-col gap-3 rounded-xl border p-4">
                    <h2 class="font-medium">
                        {{
                            side === 'killer'
                                ? 'Tu es le Tueur'
                                : 'Tes Survivants'
                        }}
                    </h2>

                    <template v-if="side === 'survivors'">
                        <div class="flex flex-col gap-1.5">
                            <button
                                v-for="(s, id) in view.survivors"
                                :key="id"
                                type="button"
                                class="flex items-center gap-2 rounded-md border px-2 py-1.5 text-left text-sm disabled:opacity-50"
                                :class="
                                    selectedSurvivor === id
                                        ? 'border-amber-500 ring-2 ring-amber-500/30'
                                        : ''
                                "
                                :disabled="
                                    !myActiveSurvivors.includes(String(id))
                                "
                                @click="selectedSurvivor = String(id)"
                            >
                                <span
                                    class="inline-flex size-6 items-center justify-center rounded-full text-xs font-bold text-white"
                                    :class="survivorColor[id]"
                                    >{{ String(id).slice(1) }}</span
                                >
                                <span class="flex-1">
                                    <b v-if="s.character">{{
                                        characterByCode.get(s.character)
                                            ?.name ?? s.character
                                    }}</b>
                                    <span
                                        :class="
                                            s.character
                                                ? 'text-muted-foreground'
                                                : ''
                                        "
                                    >
                                        {{
                                            s.location ? name(s.location) : '?'
                                        }}</span
                                    >
                                </span>
                                <span :title="`${s.health} PV`">{{
                                    '♥'.repeat(Math.max(0, s.health)) || '✝'
                                }}</span>
                                <span
                                    v-if="s.fear"
                                    class="text-xs text-muted-foreground"
                                    >peur {{ s.fear }}</span
                                >
                                <span
                                    v-if="s.acted"
                                    class="text-xs text-muted-foreground"
                                    >✓</span
                                >
                            </button>
                        </div>

                        <p
                            v-if="highlight.length"
                            class="text-xs text-muted-foreground"
                        >
                            Clique un lieu surligné pour déplacer
                            {{ selectedSurvivor }}.
                        </p>

                        <p
                            v-if="
                                selectedSurvivor &&
                                view.survivors[selectedSurvivor]?.items?.length
                            "
                            class="text-xs text-muted-foreground"
                        >
                            Inventaire :
                            {{
                                view.survivors[selectedSurvivor]
                                    .items!.map(itemLabel)
                                    .join(', ')
                            }}
                        </p>

                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="
                                    action('survivor.search', selectedSurvivor)
                                "
                                size="sm"
                                :disabled="busy"
                                @click="
                                    send({
                                        type: 'survivor.search',
                                        survivor: selectedSurvivor,
                                    })
                                "
                                >Fouiller</Button
                            >
                            <Button
                                v-if="
                                    action('survivor.repair', selectedSurvivor)
                                "
                                size="sm"
                                :disabled="busy"
                                @click="
                                    send({
                                        type: 'survivor.repair',
                                        survivor: selectedSurvivor,
                                    })
                                "
                                >Réparer la radio</Button
                            >
                            <Button
                                v-if="
                                    action(
                                        'survivor.remove_fear',
                                        selectedSurvivor,
                                    )
                                "
                                size="sm"
                                variant="outline"
                                :disabled="busy"
                                @click="
                                    send({
                                        type: 'survivor.remove_fear',
                                        survivor: selectedSurvivor,
                                    })
                                "
                                >Reprendre ses esprits</Button
                            >
                            <template
                                v-for="dest in action(
                                    'survivor.remove_block',
                                    selectedSurvivor,
                                )?.destinations ?? []"
                                :key="`rb-${dest}`"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    :disabled="busy"
                                    @click="
                                        send({
                                            type: 'survivor.remove_block',
                                            survivor: selectedSurvivor,
                                            to: dest,
                                        })
                                    "
                                    >Dégager la porte vers
                                    {{ name(dest) }}</Button
                                >
                            </template>
                            <template
                                v-for="a in myActions.filter(
                                    (x) =>
                                        x.type === 'survivor.use_item' &&
                                        x.survivor === selectedSurvivor,
                                )"
                                :key="`item-${a.item}`"
                            >
                                <template v-if="a.targets">
                                    <Button
                                        v-for="t in a.targets"
                                        :key="t"
                                        size="sm"
                                        variant="secondary"
                                        :disabled="busy"
                                        @click="
                                            send({
                                                type: a.type,
                                                survivor: a.survivor,
                                                item: a.item,
                                                target: t,
                                            })
                                        "
                                        >{{ itemLabel(a.item!) }} →
                                        {{ t }}</Button
                                    >
                                </template>
                                <template v-else-if="a.destinations">
                                    <Button
                                        v-for="d in a.destinations"
                                        :key="d"
                                        size="sm"
                                        variant="secondary"
                                        :disabled="busy"
                                        @click="
                                            send({
                                                type: a.type,
                                                survivor: a.survivor,
                                                item: a.item,
                                                to: d,
                                            })
                                        "
                                        >{{ itemLabel(a.item!) }} →
                                        {{ name(d) }}</Button
                                    >
                                </template>
                                <Button
                                    v-else
                                    size="sm"
                                    variant="secondary"
                                    :disabled="busy"
                                    @click="
                                        send({
                                            type: a.type,
                                            survivor: a.survivor,
                                            item: a.item,
                                        })
                                    "
                                    >{{ itemLabel(a.item!) }}</Button
                                >
                            </template>
                            <Button
                                v-if="action('survivor.pass', selectedSurvivor)"
                                size="sm"
                                variant="outline"
                                :disabled="busy"
                                @click="
                                    send({
                                        type: 'survivor.pass',
                                        survivor: selectedSurvivor,
                                    })
                                "
                                >Attendre</Button
                            >
                            <Button
                                v-if="
                                    action('encounter.escape', selectedSurvivor)
                                "
                                size="sm"
                                variant="outline"
                                :disabled="busy"
                                @click="
                                    send({
                                        type: 'encounter.escape',
                                        survivor: selectedSurvivor,
                                    })
                                "
                                >Rester sur place</Button
                            >
                            <Button
                                v-if="action('survivors.end_turn')"
                                size="sm"
                                :disabled="busy"
                                @click="send({ type: 'survivors.end_turn' })"
                                >Finir le tour</Button
                            >
                        </div>

                        <!-- Découverte -->
                        <div
                            v-if="view.phase === 'survivors.discover'"
                            class="flex flex-col gap-2 rounded-md border border-sky-500 p-3"
                        >
                            <template v-if="!view.discovering">
                                <p class="text-sm font-medium">
                                    Qui fouille les recoins ? (2 cartes, on en
                                    garde une)
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <Button
                                        v-for="a in myActions.filter(
                                            (x) =>
                                                x.type === 'survivors.discover',
                                        )"
                                        :key="a.survivor"
                                        size="sm"
                                        :disabled="busy"
                                        @click="
                                            send({
                                                type: a.type,
                                                survivor: a.survivor,
                                            })
                                        "
                                        >{{ a.survivor }}</Button
                                    >
                                </div>
                            </template>
                            <template v-else>
                                <p class="text-sm font-medium">
                                    {{ view.discovering.survivor }} trouve…
                                    garde une carte :
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <Button
                                        v-for="(card, i) in view.discovering
                                            .cards"
                                        :key="i"
                                        size="sm"
                                        :disabled="
                                            busy ||
                                            !action('survivors.discover')
                                        "
                                        @click="
                                            send({
                                                type: 'survivors.discover',
                                                keep: i,
                                            })
                                        "
                                        >{{ itemLabel(card) }}</Button
                                    >
                                </div>
                            </template>
                        </div>

                        <!-- Rencontre -->
                        <div
                            v-if="
                                view.encounter &&
                                [
                                    'encounter.attack',
                                    'encounter.defender',
                                    'encounter.roll',
                                ].includes(view.phase)
                            "
                            class="flex flex-col gap-2 rounded-md border border-red-500 p-3"
                        >
                            <p class="text-sm font-medium text-red-700">
                                Le Tueur vous a trouvés en
                                {{ name(view.encounter.location) }} (force
                                {{ view.killer.strength }}) !
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="a in myActions.filter(
                                        (x) =>
                                            x.type ===
                                            'encounter.choose_defender',
                                    )"
                                    :key="a.survivor"
                                    size="sm"
                                    variant="destructive"
                                    :disabled="busy"
                                    @click="
                                        send({
                                            type: a.type,
                                            survivor: a.survivor,
                                        })
                                    "
                                >
                                    {{ a.survivor }} défend
                                </Button>
                                <Button
                                    v-if="action('encounter.roll')"
                                    size="sm"
                                    variant="destructive"
                                    :disabled="busy"
                                    @click="send({ type: 'encounter.roll' })"
                                    >Lancer les dés</Button
                                >
                                <Button
                                    v-for="item in action('encounter.roll')
                                        ?.items ?? []"
                                    :key="item"
                                    size="sm"
                                    variant="destructive"
                                    :disabled="busy"
                                    @click="
                                        send({ type: 'encounter.roll', item })
                                    "
                                    >Lancer avec {{ itemLabel(item) }}</Button
                                >
                            </div>
                            <p
                                v-if="
                                    !myActions.some((x) =>
                                        x.type.startsWith('encounter.'),
                                    )
                                "
                                class="text-xs text-muted-foreground"
                            >
                                Un coéquipier doit agir…
                            </p>
                        </div>
                    </template>

                    <template v-else-if="side === 'killer'">
                        <p
                            v-if="killerCharacter"
                            class="text-xs text-muted-foreground"
                        >
                            {{ killerCharacter.name }}
                        </p>
                        <p class="text-sm">
                            Tu es en
                            <b>{{ name(view.killer.location ?? '') }}</b
                            ><span v-if="view.killer.stealth">
                                (dans l'ombre, invisible)</span
                            >.
                        </p>
                        <p v-if="selectedCard" class="text-xs text-amber-600">
                            {{ effectLabels[selectedCard.effect ?? ''] }} :
                            clique un lieu surligné.
                        </p>
                        <p
                            v-else-if="highlight.length"
                            class="text-xs text-muted-foreground"
                        >
                            Clique un lieu surligné pour t'y déplacer.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="action('encounter.attack')"
                                size="sm"
                                variant="destructive"
                                :disabled="busy"
                                @click="send({ type: 'encounter.attack' })"
                                >Attaquer</Button
                            >
                            <Button
                                v-if="action('killer.search')"
                                size="sm"
                                variant="destructive"
                                :disabled="busy"
                                @click="send({ type: 'killer.search' })"
                                >Fouiller le lieu</Button
                            >
                            <Button
                                v-for="z in action('killer.sense')?.zones ?? []"
                                :key="z"
                                size="sm"
                                variant="outline"
                                :disabled="busy"
                                @click="send({ type: 'killer.sense', zone: z })"
                                >Sentir la zone {{ zoneLabels[z] }}</Button
                            >
                            <Button
                                v-if="action('killer.end_turn')"
                                size="sm"
                                variant="outline"
                                :disabled="busy"
                                @click="send({ type: 'killer.end_turn' })"
                                >Finir le tour</Button
                            >
                        </div>
                        <div
                            v-if="view.killer.hand?.length"
                            class="flex flex-col gap-1.5"
                        >
                            <p class="text-xs text-muted-foreground">
                                Ta main (le coût se paie en défaussant d'autres
                                cartes) :
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <template
                                    v-for="(card, i) in view.killer.hand"
                                    :key="i"
                                >
                                    <Button
                                        v-if="
                                            myActions.find(
                                                (a) =>
                                                    a.type ===
                                                        'killer.play_card' &&
                                                    a.card === card.code,
                                            )
                                        "
                                        size="sm"
                                        :variant="
                                            selectedCard?.card === card.code
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        :disabled="busy"
                                        @click="
                                            playCard(
                                                myActions.find(
                                                    (a) =>
                                                        a.type ===
                                                            'killer.play_card' &&
                                                        a.card === card.code,
                                                )!,
                                            )
                                        "
                                    >
                                        {{ cardLabel(card) }} ·
                                        {{ speedLabels[card.speed ?? ''] ?? '?'
                                        }}<span v-if="card.cost">
                                            · coût {{ card.cost }}</span
                                        >
                                    </Button>
                                    <Badge
                                        v-else
                                        variant="outline"
                                        class="text-xs opacity-60"
                                        >{{ cardLabel(card) }} ·
                                        {{
                                            speedLabels[card.speed ?? ''] ?? '?'
                                        }}</Badge
                                    >
                                </template>
                            </div>
                        </div>
                        <p v-if="view.encounter" class="text-sm text-red-700">
                            Rencontre en {{ name(view.encounter.location) }} :
                            les Survivants réagissent…
                        </p>
                    </template>

                    <p
                        v-if="!myActions.length && !view.winner"
                        class="text-sm text-muted-foreground"
                    >
                        En attente de l'autre camp…
                    </p>
                </section>

                <!-- Chat d'équipe (Survivants) -->
                <section
                    v-if="side === 'survivors'"
                    class="flex flex-col gap-2 rounded-xl border p-4"
                >
                    <h2 class="font-medium">Chuchotements</h2>
                    <div
                        class="flex max-h-40 flex-col gap-1 overflow-y-auto text-sm"
                    >
                        <p
                            v-for="(m, i) in chat"
                            :key="i"
                            :class="m.mine ? 'text-right' : ''"
                        >
                            <b>{{ m.name }}</b> : {{ m.text }}
                        </p>
                        <p
                            v-if="!chat.length"
                            class="text-xs text-muted-foreground"
                        >
                            Le Tueur ne lit pas ce canal.
                        </p>
                    </div>
                    <form class="flex gap-2" @submit.prevent="sendChat">
                        <Input
                            v-model="chatText"
                            placeholder="Message à l'équipe"
                            maxlength="300"
                        />
                        <Button type="submit" size="sm" variant="outline"
                            >Envoyer</Button
                        >
                    </form>
                </section>

                <!-- Journal -->
                <section class="flex flex-col gap-2 rounded-xl border p-4">
                    <h2 class="font-medium">Journal</h2>
                    <ul
                        class="flex max-h-64 flex-col gap-1 overflow-y-auto text-sm"
                    >
                        <template v-for="e in log" :key="e.payload.seq">
                            <li v-if="eventText(e, name, labelOf)">
                                {{ eventText(e, name, labelOf) }}
                            </li>
                        </template>
                        <li
                            v-if="!log.length"
                            class="text-xs text-muted-foreground"
                        >
                            Les événements apparaîtront ici.
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</template>
