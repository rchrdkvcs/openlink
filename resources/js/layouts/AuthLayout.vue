<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import ApplicationLogo from '@/components/ApplicationLogo.vue';
import EmailVerificationConfirmation from '@/components/auth/EmailVerificationConfirmation.vue';
import PublicBackdrop from '@/components/public-state/PublicBackdrop.vue';
</script>

<template>
  <main class="relative isolate flex min-h-dvh flex-col overflow-hidden bg-background">
    <PublicBackdrop />

    <header class="relative px-5 pt-6 sm:px-10 sm:pt-8">
      <Link
        href="/"
        aria-label="Openlink"
        class="-m-1 inline-flex rounded-lg p-1 focus-visible:ring-2 focus-visible:ring-accent/25 focus-visible:outline-none"
      >
        <ApplicationLogo class="h-8 w-auto" />
      </Link>
    </header>

    <div class="relative flex flex-1 items-center px-5 py-12 sm:px-10 sm:pb-24">
      <slot />
    </div>

    <EmailVerificationConfirmation />
  </main>
</template>
