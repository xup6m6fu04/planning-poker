<script setup>
import { computed } from 'vue'

const props = defineProps({ stats: { type: Object, required: true } })
const max = computed(() => Math.max(...props.stats.distribution.map((row) => row.count)))
</script>

<template>
  <section class="rounded-xl border border-gray-700 bg-gray-800 p-4 sm:p-6" aria-label="投票結果">
    <dl class="mb-5 grid grid-cols-3 text-center">
      <div>
        <dt class="text-sm text-gray-400">最多票</dt>
        <dd class="text-3xl font-medium text-white">{{ stats.mode ?? '–' }}</dd>
      </div>
      <div>
        <dt class="text-sm text-gray-400">平均</dt>
        <dd class="text-3xl font-medium text-white">{{ stats.average ?? '–' }}</dd>
      </div>
      <div>
        <dt class="text-sm text-gray-400">共識</dt>
        <dd class="text-3xl font-medium" :class="stats.consensus === 100 ? 'text-green-400' : 'text-white'">
          {{ stats.consensus === null ? '–' : `${stats.consensus}%` }}
        </dd>
      </div>
    </dl>
    <ul class="space-y-2">
      <li v-for="row in stats.distribution" :key="row.card" class="grid grid-cols-[2.5rem_1fr_3rem] items-center gap-3">
        <span class="text-right text-lg font-medium text-white">{{ row.card }}</span>
        <span class="h-3 rounded-full bg-gray-700">
          <span
            class="block h-full rounded-full"
            :class="row.card === stats.mode ? 'bg-blue-500' : 'bg-gray-500'"
            :style="{ width: `${(row.count / max) * 100}%` }"
          />
        </span>
        <span class="text-sm text-gray-400">{{ row.count }} 票</span>
      </li>
    </ul>
  </section>
</template>
