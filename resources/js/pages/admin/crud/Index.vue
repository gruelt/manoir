<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Pagination from '@/components/admin/Pagination.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { displayValue } from '@/lib/crud';
import type { CrudItem, CrudMeta, Paginated } from '@/types';

/**
 * Liste générique des modèles du catalogue.
 * Le controller web fournit la description des champs (meta) et les données paginées.
 */
const props = defineProps<{
    meta: CrudMeta;
    items: Paginated<CrudItem>;
    filters: { search: string };
}>();

defineOptions({ layout: { breadcrumbs: [] } });

const columns = computed(() => props.meta.fields.filter((f) => f.list));
const search = ref(props.filters.search);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(props.meta.base, value ? { search: value } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});
</script>

<template>
    <Head :title="meta.title" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading :title="meta.title" />
            <Button v-if="!meta.readonly" as-child>
                <Link :href="`${meta.base}/create`"
                    >Ajouter un(e) {{ meta.singular }}</Link
                >
            </Button>
        </div>

        <Input v-model="search" placeholder="Rechercher…" class="max-w-sm" />

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.name"
                            class="px-4 py-2 font-medium whitespace-nowrap"
                        >
                            {{ col.label }}
                        </th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in items.data"
                        :key="item.id"
                        class="border-t"
                    >
                        <td
                            v-for="col in columns"
                            :key="col.name"
                            class="px-4 py-2"
                        >
                            {{ displayValue(col, item) }}
                        </td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <Link
                                :href="`${meta.base}/${item.id}`"
                                class="underline-offset-4 hover:underline"
                                >Détail</Link
                            >
                        </td>
                    </tr>
                    <tr v-if="items.data.length === 0">
                        <td
                            :colspan="columns.length + 1"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            Rien pour l'instant.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="items.meta.links" />
    </div>
</template>
