<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/roles';
import type { Paginated, Role } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Rôles', href: index() }],
    },
});

defineProps<{
    roles: Paginated<Role>;
}>();
</script>

<template>
    <Head title="Rôles" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Rôles"
                description="Rôles attribuables aux utilisateurs, globalement ou pour une partie."
            />
            <Button as-child>
                <Link :href="create()">Nouveau rôle</Link>
            </Button>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2 font-medium">Nom</th>
                        <th class="px-4 py-2 font-medium">Description</th>
                        <th class="px-4 py-2 font-medium">Attributions</th>
                        <th class="px-4 py-2 font-medium">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="role in roles.data"
                        :key="role.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2 font-mono">
                            <Link
                                :href="show(role.id)"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ role.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ role.description }}
                        </td>
                        <td class="px-4 py-2">
                            {{ role.assignments_count ?? 0 }}
                        </td>
                        <td class="px-4 py-2">
                            <Badge
                                :variant="role.active ? 'default' : 'secondary'"
                            >
                                {{ role.active ? 'Actif' : 'Inactif' }}
                            </Badge>
                        </td>
                    </tr>
                    <tr v-if="roles.data.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            Aucun rôle. Lance <code>php artisan db:seed</code>.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="roles.meta.links" />
    </div>
</template>
