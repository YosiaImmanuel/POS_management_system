<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

// Daftar transfer sekarang menjadi tab di halaman inventori utama.
onMounted(() => navigateTo('/admin/inventory?tab=transfers'))
</script>

<template>
  <div class="p-6 text-sm text-gray-400">Mengalihkan ke daftar transfer...</div>
</template>
