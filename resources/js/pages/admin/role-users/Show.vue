<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy, edit, index } from '@/routes/role-users';
import type { RoleAssignment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Attributions de rôles', href: index() }],
    },
});

const props = defineProps<{
    assignment: RoleAssignment;
}>();

function remove() {
    if (confirm('Retirer cette attribution ?')) {
        router.delete(destroy.url(props.assignment.id));
    }
}
</script>

<template>
    <Head title="Attribution de rôle" />

    <div class="flex max-w-xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                :title="`${assignment.role?.name} pour ${assignment.user?.name}`"
                :description="assignment.user?.email"
            />
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="edit(assignment.id)">Modifier</Link>
                </Button>
                <Button variant="destructive" @click="remove">Retirer</Button>
            </div>
        </div>

        <dl class="grid grid-cols-[8rem_1fr] gap-y-2 text-sm">
            <dt class="text-muted-foreground">Rôle</dt>
            <dd class="font-mono">{{ assignment.role?.name }}</dd>
            <dt class="text-muted-foreground">Portée</dt>
            <dd>
                <Badge :variant="assignment.global ? 'default' : 'outline'">
                    {{
                        assignment.global
                            ? 'Global'
                            : `Partie #${assignment.game_id}`
                    }}
                </Badge>
            </dd>
            <dt class="text-muted-foreground">Depuis</dt>
            <dd>
                {{
                    assignment.created_at
                        ? new Date(assignment.created_at).toLocaleString(
                              'fr-FR',
                          )
                        : '—'
                }}
            </dd>
        </dl>
    </div>
</template>
