<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { LobbyGame } from '@/types';

const props = defineProps<{
    games: (LobbyGame & { players_count?: number })[];
    maps: { id: number; name: string }[];
    killers: { id: number; name: string }[];
    timers: (number | null)[];
}>();

defineOptions({ layout: { breadcrumbs: [{ title: 'Jouer', href: '/play' }] } });

const create = useForm({
    name: 'Nuit au manoir',
    map_id: props.maps[0]?.id ?? '',
    killer_character_id: '' as number | '',
    turn_timer_seconds: 90 as number | null,
});

const join = useForm({ join_code: '' });

function submitCreate() {
    create
        .transform((d) => ({
            ...d,
            killer_character_id: d.killer_character_id || null,
        }))
        .post('/play');
}

const statusLabel = {
    lobby: 'Lobby',
    playing: 'En cours',
    finished: 'Terminée',
} as const;
const selectClass =
    'w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs';
</script>

<template>
    <Head title="Jouer" />

    <div class="grid gap-8 p-4 lg:grid-cols-[1fr_22rem]">
        <section class="flex flex-col gap-4">
            <Heading
                title="Mes parties"
                description="Reprends une partie en cours ou retrouve tes parties terminées."
            />

            <div v-if="games.length" class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Partie</th>
                            <th class="px-4 py-2 font-medium">Plateau</th>
                            <th class="px-4 py-2 font-medium">Joueurs</th>
                            <th class="px-4 py-2 font-medium">Statut</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="g in games" :key="g.id" class="border-t">
                            <td class="px-4 py-2">
                                {{ g.name }}
                                <span
                                    class="font-mono text-xs text-muted-foreground"
                                    >{{ g.join_code }}</span
                                >
                            </td>
                            <td class="px-4 py-2">{{ g.map?.name }}</td>
                            <td class="px-4 py-2">{{ g.players_count }}/4</td>
                            <td class="px-4 py-2">
                                <Badge
                                    :variant="
                                        g.status === 'playing'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    >{{ statusLabel[g.status] }}</Badge
                                >
                                <span
                                    v-if="g.winner_side"
                                    class="ml-2 text-xs text-muted-foreground"
                                    >victoire
                                    {{
                                        g.winner_side === 'killer'
                                            ? 'du Tueur'
                                            : 'des Survivants'
                                    }}</span
                                >
                            </td>
                            <td class="px-4 py-2 text-right">
                                <Link
                                    :href="`/play/${g.id}`"
                                    class="underline-offset-4 hover:underline"
                                    >Ouvrir</Link
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p
                v-else
                class="rounded-xl border p-6 text-sm text-muted-foreground"
            >
                Aucune partie pour l'instant : crée-en une ou rejoins tes amis
                avec leur code.
            </p>
        </section>

        <aside class="flex flex-col gap-6">
            <form
                class="flex flex-col gap-3 rounded-xl border p-4"
                @submit.prevent="join.post('/admin/game-players')"
            >
                <h2 class="font-medium">Rejoindre une partie</h2>
                <Input
                    v-model="join.join_code"
                    placeholder="Code à 6 caractères"
                    maxlength="6"
                    class="font-mono tracking-widest uppercase"
                />
                <InputError :message="join.errors.join_code" />
                <Button type="submit" :disabled="join.processing"
                    >Rejoindre</Button
                >
            </form>

            <form
                class="flex flex-col gap-3 rounded-xl border p-4"
                @submit.prevent="submitCreate"
            >
                <h2 class="font-medium">Créer une partie</h2>
                <div class="grid gap-1.5">
                    <Label for="name">Nom</Label>
                    <Input id="name" v-model="create.name" />
                    <InputError :message="create.errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="map">Plateau</Label>
                    <select
                        id="map"
                        v-model="create.map_id"
                        :class="selectClass"
                    >
                        <option v-for="m in maps" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </option>
                    </select>
                    <InputError :message="create.errors.map_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="killer">Tueur</Label>
                    <select
                        id="killer"
                        v-model="create.killer_character_id"
                        :class="selectClass"
                    >
                        <option value="">Tueur générique</option>
                        <option v-for="k in killers" :key="k.id" :value="k.id">
                            {{ k.name }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="timer">Minuteur par phase</Label>
                    <select
                        id="timer"
                        v-model="create.turn_timer_seconds"
                        :class="selectClass"
                    >
                        <option v-for="t in timers" :key="String(t)" :value="t">
                            {{ t ? `${t} secondes` : 'Sans minuteur' }}
                        </option>
                    </select>
                </div>
                <Button
                    type="submit"
                    :disabled="create.processing || !maps.length"
                    >Créer et ouvrir le lobby</Button
                >
                <p v-if="!maps.length" class="text-xs text-muted-foreground">
                    Aucun plateau actif : lance
                    <code>php artisan db:seed</code>.
                </p>
            </form>
        </aside>
    </div>
</template>
