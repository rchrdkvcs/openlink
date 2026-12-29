<script setup lang="ts">
import { DropdownMenuLabel } from 'radix-vue';
</script>

<template>
  <DropdownMenuLabel class="px-2.5 pt-2 pb-1 text-xs font-medium text-faint">
    <slot />
  </DropdownMenuLabel>
</template>
