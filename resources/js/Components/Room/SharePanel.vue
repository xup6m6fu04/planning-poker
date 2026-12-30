<script setup>
import { onMounted, ref } from 'vue'

const props = defineProps({ code: { type: String, required: true }, hostKey: { type: String, default: null } })

const url = `${window.location.origin}/room/${props.code}`
const qr = ref('')
const copied = ref('')
const canShare = !!navigator.share

onMounted(async () => {
  const { default: QRCode } = await import('qrcode')
  qr.value = await QRCode.toDataURL(url, { width: 440, margin: 2 })
})

const copy = async (text, what) => {
  try {
    await navigator.clipboard.writeText(text)
    copied.value = what
    setTimeout(() => (copied.value = ''), 2000)
  } catch {
    prompt('請手動複製', text)
  }
}

const share = () => navigator.share({ title: 'Planning Poker', url }).catch(() => {})
</script>

<template>
  <div class="text-center">
    <div class="mx-auto size-55 overflow-hidden rounded-xl bg-white">
      <img v-if="qr" :src="qr" alt="加入房間的 QR code" class="size-full" />
    </div>
    <p class="mt-4 text-3xl font-medium tracking-[0.2em] text-white">{{ code }}</p>
    <p class="mt-1 text-sm break-all text-gray-400">{{ url }}</p>
    <div class="mt-5 flex gap-3">
      <button type="button" class="btn-primary flex-1" @click="copy(url, 'url')">{{ copied === 'url' ? '已複製' : '複製連結' }}</button>
      <button v-if="canShare" type="button" class="btn-secondary flex-1" @click="share">分享…</button>
    </div>
    <div v-if="hostKey" class="mt-6 border-t border-gray-700 pt-4 text-left">
      <p class="text-sm text-gray-300">主持人金鑰</p>
      <p class="mb-2 text-sm text-gray-400">換裝置繼續主持時使用，請不要給參與者。</p>
      <button type="button" class="btn-secondary w-full justify-between" @click="copy(hostKey, 'key')">
        <span class="tracking-widest">{{ hostKey }}</span>
        <span class="text-sm text-gray-400">{{ copied === 'key' ? '已複製' : '複製' }}</span>
      </button>
    </div>
  </div>
</template>
