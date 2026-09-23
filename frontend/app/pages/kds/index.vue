<script setup lang="ts">
const { $api } = useNuxtApp()
const stations = ref<any[]>([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const response = await $api('/kds/stations')
    stations.value = response.data || []
  } catch (err: any) {
    error.value = err?.data?.message || 'Stasiun dapur tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="min-h-screen bg-slate-950 p-6 text-white">
    <div class="mx-auto max-w-5xl">
      <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-400">Kitchen Display System</p>
      <h1 class="mt-2 text-3xl font-black">Pilih stasiun dapur</h1>
      <p class="mt-2 text-sm text-slate-400">Buka layar kerja sesuai area produksi.</p>
      <div v-if="error" class="mt-6 rounded-xl bg-rose-500/15 p-4 text-sm text-rose-300">{{ error }}</div>
      <div v-else-if="loading" class="mt-8 text-sm text-slate-400">Memuat stasiun...</div>
      <div v-else-if="!stations.length" class="mt-8 rounded-2xl border border-slate-800 bg-slate-900 p-8 text-center text-slate-400">Belum ada stasiun KDS aktif.</div>
      <div v-else class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <NuxtLink v-for="station in stations" :key="station.id" :to="`/kds/${station.id}`" class="rounded-2xl border border-slate-800 bg-slate-900 p-6 transition hover:-translate-y-1 hover:border-orange-400 hover:bg-slate-800">
          <div class="flex items-center justify-between"><span class="text-3xl">🍳</span><span class="rounded-full px-3 py-1 text-[10px] font-black uppercase" :class="station.is_kds_enabled ? 'bg-emerald-400/15 text-emerald-300' : 'bg-slate-700 text-slate-400'">{{ station.is_kds_enabled ? 'Aktif' : 'Nonaktif' }}</span></div>
          <h2 class="mt-6 text-xl font-black">{{ station.name }}</h2>
          <p class="mt-2 text-sm text-slate-400">{{ station.categories?.map((category: any) => category.name).join(', ') || 'Semua kategori' }}</p>
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
