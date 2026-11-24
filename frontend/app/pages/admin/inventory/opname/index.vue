<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

// Daftar opname sekarang menjadi tab di halaman inventori utama.
onMounted(() => navigateTo('/admin/inventory?tab=opnames'))
</script>

<template>
  <div class="p-6 text-sm text-slate-400">Mengalihkan ke daftar opname...</div>
</template>
