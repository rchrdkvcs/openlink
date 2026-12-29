<script setup lang="ts">
import { CheckCircle2, CircleAlert, X } from '@lucide/vue';
import { Toaster as Sonner } from 'vue-sonner';

const classes = {
  toast:
    'material group flex w-[min(380px,calc(100vw-2rem))] items-start gap-3 rounded-xl py-3 pr-10 pl-3.5 shadow-dialog',
  content: 'min-w-0 flex-1',
  title: 'text-[13px] font-medium text-foreground',
  description: 'mt-0.5 truncate font-mono text-xs text-muted',
  icon: 'mt-0.5 shrink-0',
  actionButton:
    'shrink-0 rounded-md px-2 py-1 text-[13px] font-medium text-accent transition-colors hover:bg-accent/10',
  closeButton:
    'absolute top-3 right-2 grid h-6 w-6 place-items-center rounded-md bg-transparent text-faint transition-colors hover:bg-elevated hover:text-foreground',
};
</script>

<template>
  <Sonner
    theme="dark"
    position="bottom-right"
    offset="16px"
    close-button
    :visible-toasts="3"
    :toast-options="{ unstyled: true, classes }"
    class="z-[100] font-sans"
  >
    <template #success-icon><CheckCircle2 class="h-4 w-4 text-success" /></template>
    <template #error-icon><CircleAlert class="h-4 w-4 text-danger" /></template>
    <template #close-icon><X class="h-3.5 w-3.5" /></template>
  </Sonner>
</template>
