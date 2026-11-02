<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, index, show } from '@/routes/role-users';
import type { Paginated, RoleAssignment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Attributions de rôles', href: index() }],
    },
});

const props = defineProps<{
    assignments: Paginated<RoleAssignment>;
    filters: { search: string };
}>();

const search = ref(props.filters.search);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(index.url(), value ? { search: value } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});
</script>

<template>
    <Head title="Attributions de rôles" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Attributions de rôles"
                description="Portée globale (toutes les parties) ou limitée à une partie. Le droit global l'emporte toujours."
            />
            <Button as-child>
                <Link :href="create()">Attribuer un rôle</Link>
            </Button>
        </div>

        <Input
            v-model="search"
            placeholder="Rechercher un utilisateur (nom ou email)"
            class="max-w-sm"
        />

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2 font-medium">Utilisateur</th>
                        <th class="px-4 py-2 font-medium">Rôle</th>
                        <th class="px-4 py-2 font-medium">Portée</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="a in assignments.data"
                        :key="a.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2">
                            {{ a.user?.name }}
                            <span class="text-muted-foreground"
                                >({{ a.user?.email }})</span
                            >
                        </td>
                        <td class="px-4 py-2 font-mono">{{ a.role?.name }}</td>
                        <td class="px-4 py-2">
                            <Badge :variant="a.global ? 'default' : 'outline'">
                                {{
                                    a.global ? 'Global' : `Partie #${a.game_id}`
                                }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2 text-right">
                            <Link
                                :href="show(a.id)"
                                class="text-sm underline-offset-4 hover:underline"
                                >Détail</Link
                            >
                        </td>
                    </tr>
                    <tr v-if="assignments.data.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            Aucune attribution.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="assignments.meta.links" />
    </div>
</template>
