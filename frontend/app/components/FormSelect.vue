<script setup lang="ts">
const props = defineProps<{
  modelValue: string | number | null
  options: Array<{ value: string | number | null; label: string }>
  placeholder?: string
  required?: boolean
}>()

const emit = defineEmits<{ (e: 'update:modelValue', value: string | number | null): void }>()

const open = ref(false)
const triggerRef = ref<HTMLElement | null>(null)
const position = ref({ top: 0, bottom: 0, left: 0, width: 0, openUp: false })

const selectedLabel = computed(
  () => props.options.find((opt) => opt.value === props.modelValue)?.label ?? props.placeholder ?? '',
)
const hasValue = computed(() => props.options.some((opt) => opt.value === props.modelValue))

// Select tersembunyi khusus validasi `required`. Nilai mengikuti model; setter
// tidak dipakai karena select ini tidak pernah diubah pengguna.
const hiddenValue = computed({
  get: () => props.modelValue ?? '',
  set: () => {},
})

const updatePosition = () => {
  const rect = triggerRef.value?.getBoundingClientRect()
  if (!rect) return

  const spaceBelow = window.innerHeight - rect.bottom
  const openUp = spaceBelow < 260 && rect.top > spaceBelow

  position.value = {
    top: rect.bottom + 4,
    bottom: window.innerHeight - rect.top + 4,
    left: rect.left,
    width: rect.width,
    openUp,
  }
}

const toggle = () => {
  if (!open.value) updatePosition()
  open.value = !open.value
}

const close = () => { open.value = false }

const select = (value: string | number | null) => {
  emit('update:modelValue', value)
  close()
}

onMounted(() => {
  document.addEventListener('click', close)
  window.addEventListener('scroll', close, true)
  window.addEventListener('resize', close)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', close)
  window.removeEventListener('scroll', close, true)
  window.removeEventListener('resize', close)
})
</script>

<template>
  <div class="relative w-full">
    <select
      v-if="required"
      v-model="hiddenValue"
      required
      tabindex="-1"
      aria-hidden="true"
      class="pointer-events-none absolute inset-0 h-full w-full opacity-0"
    >
      <option value="" disabled>{{ placeholder ?? 'Pilih opsi' }}</option>
      <option v-for="opt in options" :key="String(opt.value)" :value="opt.value ?? ''">{{ opt.label }}</option>
    </select>

    <button
      ref="triggerRef"
      type="button"
      class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-left text-sm text-slate-800 transition-colors hover:bg-slate-50 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :aria-required="required || undefined"
      @click.stop="toggle"
    >
      <span class="truncate" :class="hasValue ? '' : 'text-slate-400'">{{ selectedLabel }}</span>
      <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
      </svg>
    </button>
  </div>

  <Teleport to="body">
    <div
      v-if="open"
      class="fixed z-[70] max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-lg"
      role="listbox"
      :style="position.openUp
        ? { left: `${position.left}px`, width: `${position.width}px`, bottom: `${position.bottom}px` }
        : { left: `${position.left}px`, width: `${position.width}px`, top: `${position.top}px` }"
      @click.stop="close"
    >
      <button
        v-for="opt in options"
        :key="String(opt.value)"
        type="button"
        role="option"
        :aria-selected="opt.value === modelValue"
        class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm transition-colors hover:bg-slate-50"
        :class="opt.value === modelValue ? 'font-semibold text-teal-700' : 'text-slate-600'"
        @click="select(opt.value)"
      >
        <span class="truncate">{{ opt.label }}</span>
        <svg
          v-if="opt.value === modelValue"
          class="h-4 w-4 shrink-0"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          viewBox="0 0 24 24"
          aria-hidden="true"
        >
          <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
      </button>
    </div>
  </Teleport>
</template>
