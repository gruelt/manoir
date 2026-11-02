<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show, store, update } from '@/routes/roles';
import type { Role } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Rôles', href: index() }],
    },
});

const props = defineProps<{
    role: Role | null;
}>();

const form = useForm({
    name: props.role?.name ?? '',
    description: props.role?.description ?? '',
    active: props.role?.active ?? true,
});

function submit() {
    if (props.role) {
        form.put(update.url(props.role.id));
    } else {
        form.post(store.url());
    }
}
</script>

<template>
    <Head :title="role ? `Modifier ${role.name}` : 'Nouveau rôle'" />

    <div class="flex max-w-xl flex-col gap-6 p-4">
        <Heading
            :title="role ? `Modifier le rôle ${role.name}` : 'Nouveau rôle'"
            description="Nom technique en minuscules, par exemple game.play ou content.manage."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Nom</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    required
                    class="font-mono"
                />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Description</Label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    class="w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs"
                />
                <InputError :message="form.errors.description" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.active" type="checkbox" class="size-4" />
                Actif
            </label>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing"
                    >Enregistrer</Button
                >
                <Link
                    :href="role ? show(role.id) : index()"
                    class="text-sm text-muted-foreground hover:underline"
                >
                    Annuler
                </Link>
            </div>
        </form>
    </div>
</template>
