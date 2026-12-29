<script setup lang="ts">
defineProps<{
  title?: string;
  description?: string;
}>();
</script>

<template>
  <div class="mx-auto w-full max-w-[380px] animate-slide-up">
    <div v-if="$slots.icon" class="mb-6">
      <slot name="icon" />
    </div>

    <div v-if="title" class="mb-8">
      <h1 class="text-[28px] leading-tight font-semibold tracking-[-0.02em] text-foreground">{{ title }}</h1>
      <p v-if="description || $slots.description" class="mt-2 text-sm leading-relaxed text-muted">
        <slot name="description">{{ description }}</slot>
      </p>
    </div>

    <slot />

    <div v-if="$slots.footer" class="mt-8 border-t pt-6 text-[13px] text-muted">
      <slot name="footer" />
    </div>
  </div>
</template>
