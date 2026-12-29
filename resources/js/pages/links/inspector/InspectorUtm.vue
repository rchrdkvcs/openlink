<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Megaphone, X } from '@lucide/vue';

import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import IconButton from '@/components/ui/IconButton.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import { UTM_FIELDS, type UtmTemplate } from '@/lib/utm';
import { index as utmTemplatesIndex } from '@/routes/utm-templates';

import InspectorRow from './InspectorRow.vue';
import { useUtmBuilder } from './useUtmBuilder';

const props = defineProps<{ templates: UtmTemplate[]; canManageTemplates: boolean; disabled?: boolean }>();

const destination = defineModel<string>({ required: true });
const open = defineModel<boolean>('open', { default: false });

const {
  values,
  filled,
  summary,
  hasDestination,
  fieldsDisabled,
  selectedId,
  selected,
  changes,
  applicable,
  canApply,
  templateOptions,
  showCreateTemplateLink,
  finalUrl,
  update,
  removeAll,
  apply,
} = useUtmBuilder({
  destination,
  templates: () => props.templates,
  disabled: () => Boolean(props.disabled),
  canManageTemplates: () => props.canManageTemplates,
});
</script>

<template>
  <InspectorRow
    v-model:open="open"
    :icon="Megaphone"
    label="UTM parameters"
    :summary="summary"
    :active="filled.length > 0"
  >
    <div class="flex flex-wrap items-center justify-between gap-2">
      <p class="text-xs text-faint" aria-live="polite">
        {{ filled.length }} {{ filled.length === 1 ? 'parameter' : 'parameters' }} in this URL.
      </p>
      <Button
        type="button"
        variant="secondary"
        size="sm"
        :disabled="fieldsDisabled || filled.length === 0"
        @click="removeAll"
      >
        Remove all UTM parameters
      </Button>
    </div>
    <div v-if="templates.length" class="space-y-2">
      <div class="flex items-end gap-2">
        <Field label="Template" class="flex-1">
          <Select v-model="selectedId" :options="templateOptions" :disabled="disabled" aria-label="UTM template" />
        </Field>
        <Button type="button" variant="secondary" :disabled="!canApply" @click="apply"> Apply </Button>
      </div>
      <div v-if="selected" class="rounded-lg border bg-canvas px-3 py-2 text-xs" aria-live="polite">
        <p v-if="!hasDestination" class="text-faint">Add a destination before applying a template.</p>
        <p v-else-if="!applicable" class="text-faint">The destination already uses these values.</p>
        <p v-else-if="changes.length === 0" class="text-faint">Removes repeated UTM parameters.</p>
        <template v-else>
          <p class="mb-1 font-medium text-muted">Applying changes</p>
          <ul class="space-y-0.5">
            <li v-for="change in changes" :key="change.key" class="flex gap-1.5 break-all">
              <span class="shrink-0 font-mono text-faint">{{ change.key }}</span>
              <span v-if="change.from" class="text-faint line-through">{{ change.from }}</span>
              <span class="text-foreground">{{ change.to }}</span>
            </li>
          </ul>
        </template>
      </div>
    </div>
    <p v-else class="text-xs text-faint">
      No UTM templates yet.
      <Link v-if="showCreateTemplateLink" :href="utmTemplatesIndex()" class="text-accent hover:underline">
        Create a UTM template.
      </Link>
    </p>

    <div class="grid gap-3">
      <div v-for="field in UTM_FIELDS" :key="field.key" class="flex items-end gap-1.5">
        <Field :label="field.label" class="min-w-0 flex-1">
          <Input
            :model-value="values[field.key]"
            :placeholder="field.placeholder"
            spellcheck="false"
            :disabled="fieldsDisabled"
            @update:model-value="update(field.key, String($event ?? ''))"
          />
        </Field>
        <IconButton
          :title="`Remove ${field.key}`"
          :disabled="fieldsDisabled || !filled.includes(field.key)"
          class="mb-1"
          @click="update(field.key, '')"
        >
          <X />
        </IconButton>
      </div>
    </div>

    <div class="grid gap-1">
      <span class="text-xs font-medium text-muted">Final URL</span>
      <p class="rounded-lg border bg-canvas px-3 py-2 font-mono text-xs break-all text-foreground">
        {{ finalUrl || 'Add a destination first.' }}
      </p>
      <p class="text-xs leading-relaxed text-faint">
        Values are kept exactly as typed. Use consistent lowercase names, like newsletter or email, so campaigns group
        together in analytics. Clear a field to remove it from the URL.
      </p>
    </div>
  </InspectorRow>
</template>
