<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    title: string
    value: number | string
    isCurrency?: boolean
    subtitle?: string
    badge?: string
    badgeType?: 'positive' | 'negative' | 'neutral'
    icon?: string
    color?: 'blue' | 'emerald' | 'indigo' | 'amber' | 'rose' | 'purple'
    variant?: 'default' | 'plain'
  }>(),
  {
    isCurrency: true,
    color: 'blue',
    badgeType: 'neutral',
    variant: 'default',
  },
)

const formatNumber = (num: number | string) => {
  const n = typeof num === 'string' ? parseFloat(num) : num
  if (isNaN(n)) return '0'
  return new Intl.NumberFormat('id-ID').format(n)
}

const formatCurrency = (num: number | string) => {
  const n = typeof num === 'string' ? parseFloat(num) : num
  if (isNaN(n)) return 'Rp 0'
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(n)
}

const colorMap = {
  blue: {
    bg: 'bg-blue-50',
    text: 'text-blue-600',
    border: 'border-blue-100',
    iconBg: 'bg-blue-100 text-blue-600',
  },
  emerald: {
    bg: 'bg-emerald-50',
    text: 'text-emerald-600',
    border: 'border-emerald-100',
    iconBg: 'bg-emerald-100 text-emerald-600',
  },
  indigo: {
    bg: 'bg-indigo-50',
    text: 'text-indigo-600',
    border: 'border-indigo-100',
    iconBg: 'bg-indigo-100 text-indigo-600',
  },
  amber: {
    bg: 'bg-amber-50',
    text: 'text-amber-600',
    border: 'border-amber-100',
    iconBg: 'bg-amber-100 text-amber-600',
  },
  rose: {
    bg: 'bg-rose-50',
    text: 'text-rose-600',
    border: 'border-rose-100',
    iconBg: 'bg-rose-100 text-rose-600',
  },
  purple: {
    bg: 'bg-purple-50',
    text: 'text-purple-600',
    border: 'border-purple-100',
    iconBg: 'bg-purple-100 text-purple-600',
  },
}

const currentStyle = computed(() => colorMap[props.color || 'blue'])
</script>

<template>
  <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
    <div class="flex items-start justify-between gap-3" :class="variant === 'plain' ? 'mb-1' : 'mb-3'">
      <div class="min-w-0">
        <span
          class="block truncate"
          :class="variant === 'plain' ? 'text-sm font-medium text-slate-500' : 'text-xs font-semibold text-slate-500 uppercase tracking-wider'"
        >
          {{ title }}
        </span>
        <div
          class="text-slate-900 tracking-tight mt-1 truncate"
          :class="variant === 'plain' ? 'text-xl sm:text-2xl font-semibold' : 'text-xl sm:text-2xl font-black'"
        >
          {{ isCurrency ? formatCurrency(value) : formatNumber(value) }}
        </div>
      </div>
      <div
        v-if="variant !== 'plain'"
        class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-xs"
        :class="currentStyle.iconBg"
      >
        <!-- Icon based on type -->
        <svg v-if="icon === 'sales'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <svg v-else-if="icon === 'orders'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        </svg>
        <svg v-else-if="icon === 'profit'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
        </svg>
        <svg v-else-if="icon === 'customers'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <svg v-else-if="icon === 'alert'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <svg v-else-if="icon === 'tax'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
        </svg>
        <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
      </div>
    </div>

    <!-- Subtitle / Badge -->
    <div
      v-if="subtitle || badge"
      class="flex items-center justify-between text-xs"
      :class="variant === 'plain' ? '' : 'pt-2 border-t border-slate-100'"
    >
      <span v-if="subtitle" class="text-slate-500 truncate">{{ subtitle }}</span>
      <span
        v-if="badge"
        class="font-bold px-2 py-0.5 rounded-md text-[11px] ml-auto shrink-0"
        :class="[
          badgeType === 'positive' ? 'bg-emerald-100 text-emerald-700' :
          badgeType === 'negative' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700'
        ]"
      >
        {{ badge }}
      </span>
    </div>
  </div>
</template>
