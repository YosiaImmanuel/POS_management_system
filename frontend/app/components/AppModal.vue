<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    modelValue: boolean
    title: string
    subtitle?: string
    maxWidth?: 'md' | 'lg' | '2xl' | '3xl'
    saving?: boolean
    submitLabel?: string
  }>(),
  {
    maxWidth: 'md',
    saving: false,
    submitLabel: 'Simpan',
  },
)

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'submit'): void
  (e: 'close'): void
}>()

const titleId = useId()

const widthClass = computed(
  () =>
    ({
      md: 'max-w-md',
      lg: 'max-w-lg',
      '2xl': 'max-w-2xl',
      '3xl': 'max-w-3xl',
    })[props.maxWidth],
)

const close = () => {
  emit('update:modelValue', false)
  emit('close')
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="modelValue"
      class="fixed inset-0 z-[60] flex items-center justify-center overflow-hidden bg-slate-900/50 p-4 backdrop-blur-sm sm:p-6"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="titleId"
    >
      <form
        class="flex max-h-full w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5"
        :class="widthClass"
        @submit.prevent="emit('submit')"
      >
        <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
          <div class="min-w-0">
            <h2 :id="titleId" class="text-lg font-semibold text-slate-900">
              {{ title }}
            </h2>
            <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
          </div>
          <button
            type="button"
            class="-mr-1 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            aria-label="Tutup"
            @click="close"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
          <slot />
        </div>

        <div class="flex shrink-0 gap-3 border-t border-slate-100 px-5 py-4 sm:px-6">
          <slot name="footer">
            <button
              type="button"
              class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
              @click="close"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="flex-1 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
            >
              {{ saving ? 'Menyimpan...' : submitLabel }}
            </button>
          </slot>
        </div>
      </form>
    </div>
  </Teleport>
</template>
