<script setup>
import { ref, watch } from 'vue'
import Icon from './Icon.vue'

// 手機從底部滑出、桌機置中。用原生 dialog，焦點管理和 Esc 由瀏覽器處理。
const open = defineModel({ type: Boolean })
defineProps({ title: { type: String, required: true } })

const dialog = ref(null)

watch(
  [open, dialog],
  ([isOpen, element]) => {
    if (!element) return
    if (isOpen && !element.open) element.showModal()
    if (!isOpen && element.open) element.close()
  },
  { immediate: true },
)
</script>

<template>
  <dialog
    ref="dialog"
    class="sheet fixed inset-x-0 top-auto bottom-0 m-0 max-h-[85dvh] w-full max-w-none overflow-y-auto overscroll-contain rounded-t-2xl border border-gray-700 bg-gray-800 p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-gray-100 backdrop:bg-black/60 sm:inset-0 sm:m-auto sm:h-fit sm:max-w-lg sm:rounded-2xl"
    :aria-label="title"
    @close="open = false"
    @click.self="open = false"
  >
    <div class="mb-4 flex items-center justify-between">
      <h2 class="text-lg font-medium text-white">{{ title }}</h2>
      <button type="button" class="icon-btn -mr-2" aria-label="關閉" @click="open = false"><Icon name="x" /></button>
    </div>
    <slot />
  </dialog>
</template>

<style scoped>
.sheet[open] {
  animation: rise 0.2s ease-out;
}

@keyframes rise {
  from {
    transform: translateY(24px);
    opacity: 0;
  }
}
</style>
