<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-3xl mx-auto">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-6">Edit Produk</h1>
    <div class="bg-white rounded-lg border border-slate-200 p-5 sm:p-6">
      <CatalogProductForm
        :product-id="Number(route.params.id)"
        @saved="router.push('/admin/catalog/products')"
        @cancel="router.push('/admin/catalog/products')"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Edit Produk' })

const route = useRoute()
const router = useRouter()
</script>
