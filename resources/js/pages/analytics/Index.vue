<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CircleAlert, Download, TrendingUp } from '@lucide/vue';
import { computed } from 'vue';

import AnalyticsFilterBar from '@/components/analytics/AnalyticsFilterBar.vue';
import AnalyticsViewsMenu from '@/components/analytics/AnalyticsViewsMenu.vue';
import BarList from '@/components/analytics/BarList.vue';
import BreakdownCard from '@/components/analytics/BreakdownCard.vue';
import ConversionsCard from '@/components/analytics/ConversionsCard.vue';
import KpiCard from '@/components/analytics/KpiCard.vue';
import RoutingCard from '@/components/analytics/RoutingCard.vue';
import TopRankingCard from '@/components/analytics/TopRankingCard.vue';
import TrafficCard from '@/components/analytics/TrafficCard.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import SectionCard from '@/components/ui/SectionCard.vue';
import { formatNumber, type Report } from '@/lib/analytics';
import { filterQuery, type AnalyticsFilterOptions, type AppliedFilters } from '@/lib/analyticsFilters';
import { unavailableMessage, type ActiveView, type SavedView } from '@/lib/analyticsViews';
import {
  breakdownSections,
  bucketDescription,
  outcomeBarRows,
  outcomeTotal,
  reportHasEvents,
} from '@/pages/analytics/reportSections';
import { useAnalyticsFilters } from '@/pages/analytics/useAnalyticsFilters';
import type { WorkspaceSummary } from '@/types/payloads';

const props = defineProps<{
  currentWorkspace: Pick<WorkspaceSummary, 'id' | 'name' | 'slug'>;
  report: Report;
  filters: AppliedFilters;
  filterOptions: AnalyticsFilterOptions;
  unavailableFilters: string[];
  activeView: ActiveView | null;
  views: SavedView[];
}>();

const { state, loading, hasActiveFilters, applyCustomRange, clearFilters, exportCsv } = useAnalyticsFilters(
  props.filters,
);

const summary = computed(() => props.report.summary);
const hasEvents = computed(() => reportHasEvents(props.report));
const topLinkIds = computed(() => props.report.top_links.map((link) => link.id));
const sections = computed(() => breakdownSections(props.report));
const outcomeRows = computed(() => outcomeBarRows(props.report));
const totalAttempts = computed(() => outcomeTotal(props.report));
const currentQuery = computed(() => filterQuery(state.value));
const unavailable = computed(() => unavailableMessage(props.unavailableFilters));
</script>

<template>
  <Head title="Analytics" />

  <div class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <PageHeader title="Analytics" description="Visits, scans and audience across this workspace. Bots are excluded.">
      <template #actions>
        <AnalyticsViewsMenu :views="views" :active-view="activeView" :query="currentQuery" />
        <Button variant="secondary" size="sm" type="button" @click="exportCsv"> <Download /> Export CSV </Button>
      </template>
    </PageHeader>

    <AnalyticsFilterBar
      v-model:state="state"
      :options="filterOptions"
      :applied="filters"
      :top-link-ids="topLinkIds"
      @clear="clearFilters"
      @apply-custom-range="applyCustomRange"
    />

    <div
      class="mt-5 space-y-3 transition-opacity duration-150"
      :class="loading ? 'pointer-events-none opacity-50' : ''"
      :aria-busy="loading"
    >
      <div
        v-if="unavailable"
        class="flex items-start gap-2.5 rounded-xl border border-danger/30 bg-danger/10 px-4 py-3 text-[13px] text-foreground"
        role="status"
      >
        <CircleAlert class="mt-0.5 h-4 w-4 shrink-0 text-danger" />
        <p class="min-w-0 flex-1">{{ unavailable }}</p>
        <Button variant="secondary" size="sm" type="button" @click="clearFilters">Clear filters</Button>
      </div>

      <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <KpiCard
          label="Visits"
          :value="summary.visits"
          :change="summary.visits_change"
          :detail="`${formatNumber(summary.active_links)} active ${summary.active_links === 1 ? 'link' : 'links'}`"
        />
        <KpiCard label="Visitors" :value="summary.visitors" :change="summary.visitors_change" detail="Unique per day" />
        <KpiCard label="QR scans" :value="summary.scans" :change="summary.scans_change" detail="Successful scans" />
        <KpiCard
          label="Success rate"
          :value="summary.success_rate === null ? '—' : `${summary.success_rate}%`"
          :detail="`${formatNumber(summary.blocked)} blocked ${summary.blocked === 1 ? 'attempt' : 'attempts'}`"
        />
      </section>

      <TrafficCard :points="report.timeseries" :bucket="report.range.bucket" :description="bucketDescription(report)" />

      <div v-if="!hasEvents" class="rounded-xl border bg-surface">
        <EmptyState
          title="No traffic in this period"
          :description="
            unavailable
              ? 'This view filters on something that no longer exists in this workspace.'
              : hasActiveFilters
                ? 'Nothing matches these filters. Widen the range or clear filters.'
                : 'Share a short link or QR code. Visits and scans show up here within seconds.'
          "
        >
          <template #icon><TrendingUp class="h-4 w-4" /></template>
          <template v-if="hasActiveFilters" #action>
            <Button variant="secondary" size="sm" type="button" @click="clearFilters">Clear filters</Button>
          </template>
        </EmptyState>
      </div>

      <section v-if="hasEvents" class="grid gap-3 md:grid-cols-2 lg:grid-cols-6">
        <TopRankingCard
          :links="report.top_links"
          :qr-codes="report.top_qr_codes"
          @select-link="state.link = $event"
          @select-qr="state.qr = $event"
        />

        <BreakdownCard title="Sources" :tabs="sections.sources" class="lg:col-span-3" />
        <BreakdownCard title="Locations" :tabs="sections.locations" class="lg:col-span-3" />
        <BreakdownCard title="Devices" :tabs="sections.devices" class="lg:col-span-2" />
        <BreakdownCard title="Campaigns" :tabs="sections.campaigns" class="lg:col-span-2" />

        <SectionCard title="Outcomes" class="flex flex-col md:col-span-2 lg:col-span-2">
          <template #header>
            <span class="flex h-7 items-center text-xs text-faint tabular-nums">
              {{ formatNumber(totalAttempts) }} {{ totalAttempts === 1 ? 'attempt' : 'attempts' }}
            </span>
          </template>
          <div class="h-72 overflow-y-auto">
            <BarList :rows="outcomeRows" empty="No resolution attempts in this period." />
          </div>
        </SectionCard>
      </section>

      <RoutingCard v-if="hasEvents && report.routing.length > 0" :rows="report.routing" />

      <ConversionsCard v-if="report.conversions.enabled" :report="report.conversions" />

      <p v-if="hasEvents && summary.bots > 0" class="px-1 pt-1 text-xs text-faint">
        {{ formatNumber(summary.bots) }} bot and crawler requests were excluded in this period.
      </p>
    </div>
  </div>
</template>
