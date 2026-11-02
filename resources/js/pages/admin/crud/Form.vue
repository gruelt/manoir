<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CrudItem, CrudMeta } from '@/types';

/**
 * Formulaire générique (création et modification) piloté par meta.fields.
 * Les champs JSON sont édités en texte puis parsés avant l'envoi.
 */
const props = defineProps<{
    meta: CrudMeta;
    item: CrudItem | null;
}>();

defineOptions({ layout: { breadcrumbs: [] } });

// Les champs sont connus à l'exécution seulement : formulaire indexé par nom.
// eslint-disable-next-line @typescript-eslint/no-explicit-any
type Values = Record<string, any>;

const initial: Values = {};
const jsonText = reactive<Record<string, string>>({});
const jsonErrors = reactive<Record<string, string>>({});

const editable = props.meta.fields.filter((f) => f.type !== 'readonly');

for (const field of editable) {
    const value = props.item?.[field.name];

    if (field.type === 'json') {
        jsonText[field.name] =
            value == null ? '' : JSON.stringify(value, null, 2);
        initial[field.name] = value ?? null;
    } else if (field.type === 'boolean') {
        initial[field.name] = value ?? field.name === 'active';
    } else {
        initial[field.name] = value ?? '';
    }
}

const form = useForm<Values>(initial);
const values = form as unknown as Values;
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

function submit() {
    let ok = true;

    for (const field of props.meta.fields.filter((f) => f.type === 'json')) {
        jsonErrors[field.name] = '';
        const text = jsonText[field.name].trim();

        try {
            values[field.name] = text === '' ? null : JSON.parse(text);
        } catch {
            jsonErrors[field.name] = 'JSON invalide.';
            ok = false;
        }
    }

    if (!ok) {
        return;
    }

    // Les champs vides des listes et nombres facultatifs partent en null.
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).map(([k, v]) => [k, v === '' ? null : v]),
        ),
    );

    if (props.item) {
        form.put(`${props.meta.base}/${props.item.id}`);
    } else {
        form.post(props.meta.base);
    }
}

const inputClass =
    'w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs';
</script>

<template>
    <Head
        :title="
            item
                ? `Modifier un(e) ${meta.singular}`
                : `Nouveau/elle ${meta.singular}`
        "
    />

    <div class="flex max-w-2xl flex-col gap-6 p-4">
        <Heading
            :title="
                item
                    ? `Modifier : ${String(item.name ?? item.code ?? '#' + item.id)}`
                    : `Ajouter un(e) ${meta.singular}`
            "
        />

        <form class="space-y-5" @submit.prevent="submit">
            <template v-for="field in editable" :key="field.name">
                <label
                    v-if="field.type === 'boolean'"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="values[field.name]"
                        type="checkbox"
                        class="size-4"
                    />
                    {{ field.label }}
                    <InputError :message="errors[field.name]" />
                </label>

                <div v-else class="grid gap-2">
                    <Label :for="field.name">{{ field.label }}</Label>

                    <textarea
                        v-if="field.type === 'textarea'"
                        :id="field.name"
                        v-model="values[field.name]"
                        rows="3"
                        :class="inputClass"
                    />
                    <textarea
                        v-else-if="field.type === 'json'"
                        :id="field.name"
                        v-model="jsonText[field.name]"
                        rows="5"
                        :class="[inputClass, 'font-mono']"
                        placeholder="null"
                    />
                    <select
                        v-else-if="
                            field.type === 'select' || field.type === 'relation'
                        "
                        :id="field.name"
                        v-model="values[field.name]"
                        :class="inputClass"
                    >
                        <option value="">—</option>
                        <option
                            v-for="opt in field.options"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                    <Input
                        v-else-if="field.type === 'number'"
                        :id="field.name"
                        v-model.number="values[field.name]"
                        type="number"
                    />
                    <Input
                        v-else
                        :id="field.name"
                        v-model="values[field.name]"
                    />

                    <InputError
                        :message="jsonErrors[field.name] || errors[field.name]"
                    />
                </div>
            </template>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing"
                    >Enregistrer</Button
                >
                <Link
                    :href="item ? `${meta.base}/${item.id}` : meta.base"
                    class="text-sm text-muted-foreground hover:underline"
                >
                    Annuler
                </Link>
            </div>
        </form>
    </div>
</template>
