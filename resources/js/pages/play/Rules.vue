<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Jouer', href: '/play' },
            { title: 'Règles', href: '/play/rules' },
        ],
    },
});

defineProps<{
    survivors: {
        code: string;
        name: string;
        ability_description: string | null;
    }[];
    killers: {
        code: string;
        name: string;
        description: string | null;
        base_strength: number;
    }[];
}>();
</script>

<template>
    <Head title="Règles" />

    <article
        class="mx-auto flex max-w-3xl flex-col gap-6 p-4 text-sm leading-relaxed"
    >
        <Heading
            title="Règles du Manoir des Hautes-Brumes"
            description="Un Tueur contre trois Survivants, dans un manoir coupé du monde par la tempête."
        />

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Le principe</h2>
            <p>
                Les Survivants connaissent la position du Tueur ; le Tueur, lui,
                ne voit pas les Survivants. Il les traque à l'oreille : chaque
                bruit fait pendant leur tour lui est annoncé, sans dire qui l'a
                fait. Le serveur calcule tout honnêtement : personne ne peut
                tricher.
            </p>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Gagner</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>
                    <b>Survivants</b> : réunir les 5 clés et être tous à la
                    sortie principale ; ou trouver le plan des souterrains et
                    être tous à la sortie cachée ; ou réparer la radio puis
                    tenir jusqu'à l'arrivée des secours (5 manches).
                </li>
                <li>
                    <b>Tueur</b> : éliminer un seul Survivant ; ou laisser la
                    nuit s'écouler jusqu'à ce que la pioche de découverte soit
                    vide.
                </li>
            </ul>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Le tour des Survivants</h2>
            <p>
                Chaque Survivant fait <b>une</b> action, dans l'ordre que
                l'équipe veut :
            </p>
            <ul class="list-disc space-y-1 pl-5">
                <li>
                    se déplacer de 2 lieux (les portes bloquées arrêtent ; les
                    passages secrets demandent une lumière) ;
                </li>
                <li>
                    fouiller un lieu à objets, hors de la vue du Tueur (certains
                    objets sont bruyants) ;
                </li>
                <li>
                    réparer la radio (une fois par manche pour toute l'équipe,
                    toujours bruyant) ;
                </li>
                <li>
                    utiliser un objet, reprendre ses esprits (retirer sa peur),
                    dégager une porte bloquée, ou attendre.
                </li>
            </ul>
            <p>
                Ensuite, un Survivant fouille les recoins : il pioche 2 cartes
                de découverte et l'équipe en garde une. Puis les bruits sont
                annoncés au Tueur.
            </p>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Le tour du Tueur</h2>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Il joue autant de cartes <b>rapides</b> qu'il veut.</li>
                <li>
                    Il fait 2 actions (se déplacer d'un lieu, fouiller son lieu,
                    sentir une zone de couleur) <b>ou</b> joue une carte
                    <b>spéciale</b>.
                </li>
                <li>
                    S'il n'a rencontré personne, il peut jouer une carte
                    <b>lente</b>.
                </li>
                <li>
                    Il pioche 3 cartes (5 en main au maximum). Quand sa pioche
                    est vide, il monte de niveau : plus fort, et de nouvelles
                    cartes arrivent.
                </li>
            </ol>
            <p>
                Le coût d'une carte se paie en défaussant d'autres cartes de sa
                main.
            </p>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Les rencontres</h2>
            <p>
                Quand le Tueur fouille un lieu occupé, la rencontre commence. Il
                peut jouer une carte d'attaque, puis les Survivants choisissent
                un défenseur. Celui-ci lance 4 dés de défense, moins un dé par
                jeton de peur, plus le bonus d'une arme et d'un piège posé dans
                le lieu. Égaler la force du Tueur le repousse (il défausse 2
                cartes). Sinon le défenseur est blessé et le Tueur s'en prend au
                suivant. À la fin, chaque Survivant présent peut faire un pas
                pour fuir.
            </p>
            <p>
                Un Survivant a 2 points de vie. La peur monte jusqu'à 2 jetons ;
                au-delà, il crie : bruit et position révélée.
            </p>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Les Survivants</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li v-for="s in survivors" :key="s.code">
                    <b>{{ s.name }}</b> : {{ s.ability_description }}
                </li>
            </ul>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Les Tueurs</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li v-for="k in killers" :key="k.code">
                    <b>{{ k.name }}</b> (force {{ k.base_strength }}) :
                    {{ k.description }}
                </li>
            </ul>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="text-base font-semibold">Le minuteur</h2>
            <p>
                Si l'hôte l'a activé, chaque phase a une durée limite. À
                l'échéance, le jeu choisit à la place des retardataires : les
                Survivants attendent, le Tueur finit son tour, le premier
                Survivant présent se défend.
            </p>
        </section>

        <Link href="/play" class="text-muted-foreground hover:underline"
            >← Retour à mes parties</Link
        >
    </article>
</template>
