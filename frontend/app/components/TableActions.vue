<script setup lang="ts">
// Menu aksi baris tabel: tombol titik tiga + panel yang menutup saat klik di luar.
// Panel dirender lewat Teleport agar tidak terpotong kontainer tabel ber-overflow.
const open = ref(false)
const buttonRef = ref<HTMLElement | null>(null)
const position = ref({ top: 0, right: 0 })

const updatePosition = () => {
  const rect = buttonRef.value?.getBoundingClientRect()
  if (!rect) return
  position.value = { top: rect.bottom + 4, right: window.innerWidth - rect.right }
}

const toggle = () => {
  if (!open.value) updatePosition()
  open.value = !open.value
}

const close = () => { open.value = false }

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
  <button
    ref="buttonRef"
    type="button"
    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
    :aria-expanded="open"
    aria-label="Aksi"
    @click.stop="toggle"
  >
    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
      <circle cx="4" cy="10" r="1.6" />
      <circle cx="10" cy="10" r="1.6" />
      <circle cx="16" cy="10" r="1.6" />
    </svg>
  </button>

  <Teleport to="body">
    <div
      v-if="open"
      class="fixed z-50 w-44 rounded-xl border border-slate-200 bg-white py-1 text-left shadow-lg"
      :style="{ top: `${position.top}px`, right: `${position.right}px` }"
      @click.stop="close"
    >
      <slot />
    </div>
  </Teleport>
</template>
