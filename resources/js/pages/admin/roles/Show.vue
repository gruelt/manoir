<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy, edit, index } from '@/routes/roles';
import type { Role, UserSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Rôles', href: index() }],
    },
});

const props = defineProps<{
    role: Role;
    assignments: { id: number; user: UserSummary; game_id: number | null }[];
}>();

function remove() {
    if (
        confirm(
            `Supprimer le rôle ${props.role.name} et toutes ses attributions ?`,
        )
    ) {
        router.delete(destroy.url(props.role.id));
    }
}
</script>

<template>
    <Head :title="role.name" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                :title="role.name"
                :description="role.description ?? undefined"
            />
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="edit(role.id)">Modifier</Link>
                </Button>
                <Button variant="destructive" @click="remove">Supprimer</Button>
            </div>
        </div>

        <Badge class="w-fit" :variant="role.active ? 'default' : 'secondary'">
            {{ role.active ? 'Actif' : 'Inactif' }}
        </Badge>

        <section class="flex flex-col gap-2">
            <h3 class="font-medium">Utilisateurs ({{ assignments.length }})</h3>
            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Utilisateur</th>
                            <th class="px-4 py-2 font-medium">Portée</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="a in assignments"
                            :key="a.id"
                            class="border-t"
                        >
                            <td class="px-4 py-2">
                                {{ a.user.name }}
                                <span class="text-muted-foreground"
                                    >({{ a.user.email }})</span
                                >
                            </td>
                            <td class="px-4 py-2">
                                {{
                                    a.game_id === null
                                        ? 'Global'
                                        : `Partie #${a.game_id}`
                                }}
                            </td>
                        </tr>
                        <tr v-if="assignments.length === 0">
                            <td
                                colspan="2"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Aucun utilisateur.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
