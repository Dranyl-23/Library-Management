<script setup lang="ts">
import { ref, watch } from 'vue';

const props = withDefaults(
  defineProps<{
    src?: string | null;
    alt?: string;
    title?: string;
    subtitle?: string;
    eager?: boolean;
    compact?: boolean;
    imgClass?: string;
  }>(),
  {
    src: null,
    alt: '',
    title: '',
    subtitle: '',
    eager: false,
    compact: false,
    imgClass: 'w-full h-full object-cover',
  }
);

const failed = ref(false);
const loaded = ref(false);

watch(
  () => props.src,
  () => {
    failed.value = false;
    loaded.value = false;
  }
);
</script>

<template>
  <div class="relative w-full h-full overflow-hidden bg-surface-strong">
    <template v-if="src && !failed">
      <div
        v-if="!loaded"
        class="absolute inset-0 skeleton-shimmer"
        aria-hidden="true"
      />
      <img
        :src="src"
        :alt="alt || title || 'Book cover'"
        :loading="eager ? 'eager' : 'lazy'"
        decoding="async"
        :class="[
          imgClass,
          'transition-opacity duration-300',
          loaded ? 'opacity-100' : 'opacity-0',
        ]"
        @load="loaded = true"
        @error="failed = true"
      />
    </template>

    <div
      v-else
      class="w-full h-full bg-forest bg-editorial-grid-dark text-white flex flex-col justify-between"
      :class="compact ? 'p-1.5 items-center justify-center' : 'p-4'"
    >
      <template v-if="compact">
        <span class="font-display text-[11px] font-bold text-lime">
          {{ (title || alt || 'F').trim().charAt(0).toUpperCase() }}
        </span>
      </template>
      <template v-else>
        <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-widest text-lime/90">
          <span class="w-1.5 h-1.5 rounded-full bg-lime" />
          Folio
        </span>
        <div>
          <p class="font-display text-sm font-semibold leading-snug line-clamp-3 text-white">
            {{ title || alt }}
          </p>
          <p v-if="subtitle" class="text-[11px] text-[#b7bcbc] mt-1 truncate">
            {{ subtitle }}
          </p>
        </div>
      </template>
    </div>
  </div>
</template>
