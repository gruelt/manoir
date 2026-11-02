<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { actionUrl, displayValue } from '@/lib/crud';
import type { CrudItem, CrudMeta } from '@/types';

const props = defineProps<{
    meta: CrudMeta;
    item: CrudItem;
}>();

defineOptions({ layout: { breadcrumbs: [] } });

const label = String(props.item.name ?? props.item.code ?? `#${props.item.id}`);

function remove() {
    if (confirm(`Supprimer « ${label} » ?`)) {
        router.delete(`${props.meta.base}/${props.item.id}`);
    }
}

const counts = Object.entries(props.item).filter(([key]) =>
    key.endsWith('_count'),
);
</script>

<template>
    <Head :title="label" />

    <div class="flex max-w-3xl flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading :title="label" :description="meta.singular" />
            <div class="flex flex-wrap gap-2">
                <template v-for="action in meta.actions" :key="action.href">
                    <Button v-if="action.download" variant="outline" as-child>
                        <a :href="actionUrl(action.href, item)">{{
                            action.label
                        }}</a>
                    </Button>
                    <Button v-else as-child>
                        <Link :href="actionUrl(action.href, item)">{{
                            action.label
                        }}</Link>
                    </Button>
                </template>
                <template v-if="!meta.readonly">
                    <Button variant="outline" as-child>
                        <Link :href="`${meta.base}/${item.id}/edit`"
                            >Modifier</Link
                        >
                    </Button>
                    <Button variant="destructive" @click="remove"
                        >Supprimer</Button
                    >
                </template>
            </div>
        </div>

        <dl class="grid grid-cols-[14rem_1fr] gap-x-4 gap-y-2 text-sm">
            <template v-for="field in meta.fields" :key="field.name">
                <dt class="text-muted-foreground">{{ field.label }}</dt>
                <dd
                    :class="
                        field.type === 'json'
                            ? 'font-mono text-xs break-all'
                            : ''
                    "
                >
                    {{ displayValue(field, item) }}
                </dd>
            </template>
            <template v-for="[key, value] in counts" :key="key">
                <dt class="text-muted-foreground">
                    {{ key.replace('_count', '') }}
                </dt>
                <dd>{{ value }}</dd>
            </template>
        </dl>

        <Link
            :href="meta.base"
            class="text-sm text-muted-foreground hover:underline"
            >← {{ meta.title }}</Link
        >
    </div>
</template>
