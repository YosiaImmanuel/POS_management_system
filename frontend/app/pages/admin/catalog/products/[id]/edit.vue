<!-- This file intentionally uses the same form component as create.vue -->
<!-- The form detects edit mode via route.params.id -->
<template>
  <ProductForm />
</template>

<script setup lang="ts">
// Edit mode: route param `id` is available via useRoute()
// ProductForm (create.vue logic) reads route.params.id to switch to edit mode
import ProductForm from '../create.vue'
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Edit Produk' })
</script>
