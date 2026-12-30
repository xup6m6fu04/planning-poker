<script setup>
defineProps({ cards: { type: Array, required: true }, selected: { type: String, default: null } })
defineEmits(['pick'])

const labels = { '☕': '休息一下', '?': '不確定', '∞': '太大了' }
</script>

<template>
  <div class="grid grid-cols-[repeat(auto-fit,minmax(3.1rem,1fr))] gap-2" role="group" aria-label="選擇估點">
    <button
      v-for="card in cards"
      :key="card"
      type="button"
      class="flex h-13 items-center justify-center rounded-lg border-2 text-xl font-medium transition-[transform,background-color] active:scale-95 lg:h-20 lg:text-2xl"
      :class="
        selected === card
          ? 'border-blue-400 bg-blue-600 text-white'
          : 'border-gray-600 bg-gray-700 text-gray-200 hover:border-blue-500'
      "
      :aria-pressed="selected === card"
      :aria-label="labels[card] ?? `${card} 點`"
      @click="$emit('pick', card)"
    >
      {{ card }}
    </button>
  </div>
</template>
