<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { winReasons } from '@/lib/gameText';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Statistiques', href: '/admin/stats' }] },
});

type KillerRow = {
    killer: string;
    games: number;
    killer_win_rate: number;
    avg_rounds: number;
    avg_minutes: number;
    avg_rating: number | null;
    balance: {
        killer_too_strong: number;
        balanced: number;
        survivors_too_strong: number;
    };
};

defineProps<{
    stats: {
        total: number;
        playing: number;
        by_killer: KillerRow[];
        reasons: Record<string, number>;
        feedback_count: number;
    };
}>();
</script>

<template>
    <Head title="Statistiques" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Équilibrage"
            description="Parties terminées et avis des joueurs. Un camp gagne trop souvent ? Ajuste la force des Tueurs ou les decks dans le catalogue."
        />

        <div class="flex flex-wrap gap-4 text-sm">
            <div class="rounded-xl border px-4 py-3">
                <b class="text-xl">{{ stats.total }}</b
                ><br />parties terminées
            </div>
            <div class="rounded-xl border px-4 py-3">
                <b class="text-xl">{{ stats.playing }}</b
                ><br />en cours
            </div>
            <div class="rounded-xl border px-4 py-3">
                <b class="text-xl">{{ stats.feedback_count }}</b
                ><br />avis
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2 font-medium">Tueur</th>
                        <th class="px-4 py-2 font-medium">Parties</th>
                        <th class="px-4 py-2 font-medium">
                            Victoires du Tueur
                        </th>
                        <th class="px-4 py-2 font-medium">Manches (moy.)</th>
                        <th class="px-4 py-2 font-medium">Durée (min)</th>
                        <th class="px-4 py-2 font-medium">Plaisir (/5)</th>
                        <th class="px-4 py-2 font-medium">
                            Ressenti : Tueur trop fort / équilibré / Survivants
                            trop forts
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in stats.by_killer"
                        :key="row.killer"
                        class="border-t"
                    >
                        <td class="px-4 py-2 font-medium">{{ row.killer }}</td>
                        <td class="px-4 py-2">{{ row.games }}</td>
                        <td class="px-4 py-2">
                            <div class="flex items-center gap-2">
                                <div
                                    class="h-2 w-24 overflow-hidden rounded bg-muted"
                                >
                                    <div
                                        class="h-full bg-red-600"
                                        :style="{
                                            width: `${row.killer_win_rate}%`,
                                        }"
                                    />
                                </div>
                                {{ row.killer_win_rate }} %
                            </div>
                        </td>
                        <td class="px-4 py-2">{{ row.avg_rounds }}</td>
                        <td class="px-4 py-2">{{ row.avg_minutes }}</td>
                        <td class="px-4 py-2">{{ row.avg_rating ?? '—' }}</td>
                        <td class="px-4 py-2">
                            {{ row.balance.killer_too_strong }} /
                            {{ row.balance.balanced }} /
                            {{ row.balance.survivors_too_strong }}
                        </td>
                    </tr>
                    <tr v-if="!stats.by_killer.length">
                        <td
                            colspan="7"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            Aucune partie terminée pour l'instant.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <section class="flex flex-col gap-2">
            <h2 class="font-medium">Comment les parties se terminent</h2>
            <ul class="text-sm">
                <li v-for="(count, reason) in stats.reasons" :key="reason">
                    {{ winReasons[reason] ?? reason }} : <b>{{ count }}</b>
                </li>
            </ul>
        </section>
    </div>
</template>
