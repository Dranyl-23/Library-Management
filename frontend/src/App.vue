<script setup lang="ts">
import ToastContainer from '@/components/ui/ToastContainer.vue';
</script>

<template>
  <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
    <RouterView />
    <ToastContainer />
  </div>
</template>
