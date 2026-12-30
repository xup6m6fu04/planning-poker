<script setup>
import { onUnmounted, ref, watch } from 'vue'
import Icon from '@/Components/Icon.vue'

const props = defineProps({ endsAt: { type: Number, required: true }, offset: { type: Number, required: true } })

const left = ref(0)
let timer

const tick = () => {
  const next = Math.max(0, Math.ceil((props.endsAt - Date.now() - props.offset) / 1000))
  if (next === 0 && left.value > 0) navigator.vibrate?.([80, 60, 80])
  left.value = next
}

watch(() => [props.endsAt, props.offset], tick, { immediate: true })
timer = setInterval(tick, 250)
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <span class="flex items-center gap-1 font-medium tabular-nums" :class="left <= 10 ? 'text-red-400' : 'text-amber-300'" role="timer">
    <Icon name="clock" class="size-4!" />
    {{ left ? `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}` : '時間到' }}
  </span>
</template>
