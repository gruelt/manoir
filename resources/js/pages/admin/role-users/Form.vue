<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show, store, update } from '@/routes/role-users';
import type { Role, RoleAssignment, UserSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Attributions de rôles', href: index() }],
    },
});

const props = defineProps<{
    assignment: RoleAssignment | null;
    roles: Role[];
    users: UserSummary[];
}>();

const form = useForm<{
    user_id: number | '';
    role_id: number | '';
    game_id: number | '';
}>({
    user_id: props.assignment?.user_id ?? '',
    role_id: props.assignment?.role_id ?? '',
    game_id: props.assignment?.game_id ?? '',
});

function submit() {
    form.transform((data) => ({
        ...data,
        game_id: data.game_id === '' ? null : data.game_id,
    }));

    if (props.assignment) {
        form.put(update.url(props.assignment.id));
    } else {
        form.post(store.url());
    }
}

const selectClass =
    'w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs';
</script>

<template>
    <Head
        :title="assignment ? 'Modifier une attribution' : 'Attribuer un rôle'"
    />

    <div class="flex max-w-xl flex-col gap-6 p-4">
        <Heading
            :title="
                assignment ? 'Modifier une attribution' : 'Attribuer un rôle'
            "
            description="Laisse « Partie » vide pour un rôle global, valable partout."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="user_id">Utilisateur</Label>
                <select
                    id="user_id"
                    v-model="form.user_id"
                    required
                    :class="selectClass"
                >
                    <option value="" disabled>Choisir…</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">
                        {{ u.name }} ({{ u.email }})
                    </option>
                </select>
                <InputError :message="form.errors.user_id" />
            </div>

            <div class="grid gap-2">
                <Label for="role_id">Rôle</Label>
                <select
                    id="role_id"
                    v-model="form.role_id"
                    required
                    :class="selectClass"
                >
                    <option value="" disabled>Choisir…</option>
                    <option v-for="r in roles" :key="r.id" :value="r.id">
                        {{ r.name }}
                    </option>
                </select>
                <InputError :message="form.errors.role_id" />
            </div>

            <div class="grid gap-2">
                <Label for="game_id">Partie (identifiant, optionnel)</Label>
                <Input
                    id="game_id"
                    v-model.number="form.game_id"
                    type="number"
                    min="1"
                    placeholder="Global"
                />
                <InputError :message="form.errors.game_id" />
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing"
                    >Enregistrer</Button
                >
                <Link
                    :href="assignment ? show(assignment.id) : index()"
                    class="text-sm text-muted-foreground hover:underline"
                >
                    Annuler
                </Link>
            </div>
        </form>
    </div>
</template>
