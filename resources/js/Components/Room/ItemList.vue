<script setup>
import { computed, ref } from 'vue'
import Icon from '@/Components/Icon.vue'

const props = defineProps({
  state: { type: Object, required: true },
  isHost: { type: Boolean, required: true },
  act: { type: Function, required: true },
})
const emit = defineEmits(['selected'])

const titles = ref('')
const adding = ref(false)

const total = computed(() =>
  props.state.items.reduce((sum, item) => {
    const value = item.estimate === '½' ? 0.5 : Number(item.estimate ?? NaN)
    return Number.isFinite(value) ? sum + value : sum
  }, 0),
)

const add = async () => {
  if (!titles.value.trim()) return
  adding.value = true
  if (await props.act('POST', '/items', { titles: titles.value })) titles.value = ''
  adding.value = false
}

const select = async (item) => {
  const hasVotes = props.state.members.some((member) => member.voted)
  if (item.id !== props.state.current_item && hasVotes && !confirm('換項目會清除目前的投票，要繼續嗎？')) return
  if (await props.act('POST', `/items/${item.id}/select`)) emit('selected')
}

const remove = (item) => {
  if (confirm(`確定要刪除「${item.title}」嗎？`)) props.act('DELETE', `/items/${item.id}`)
}
</script>

<template>
  <div>
    <p v-if="!state.items.length" class="mb-4 text-sm text-gray-400">
      {{ isHost ? '還沒有項目。不加也能直接投票。' : '主持人還沒有加入項目。' }}
    </p>
    <ul v-else class="mb-4 divide-y divide-gray-700">
      <li v-for="item in state.items" :key="item.id" class="flex items-center gap-1">
        <component
          :is="isHost ? 'button' : 'div'"
          :type="isHost ? 'button' : undefined"
          class="flex min-h-12 min-w-0 flex-1 items-center gap-3 py-2 text-left"
          :aria-current="item.id === state.current_item ? 'true' : undefined"
          @click="isHost && select(item)"
        >
          <span class="h-6 w-1 shrink-0 rounded-full" :class="item.id === state.current_item ? 'bg-blue-500' : 'bg-transparent'" />
          <span class="min-w-0 flex-1 break-words" :class="item.id === state.current_item ? 'text-white' : 'text-gray-300'">{{
            item.title
          }}</span>
          <span v-if="item.estimate !== null" class="rounded-md bg-gray-700 px-2 py-0.5 font-medium text-white">{{ item.estimate }}</span>
        </component>
        <button v-if="isHost" type="button" class="icon-btn text-gray-500" :aria-label="`刪除 ${item.title}`" @click="remove(item)">
          <Icon name="x" class="size-4!" />
        </button>
      </li>
    </ul>

    <form v-if="isHost" class="space-y-3" @submit.prevent="add">
      <label for="titles" class="block text-sm text-gray-300">新增項目（一行一個，可整批貼上）</label>
      <textarea id="titles" v-model="titles" rows="3" class="field py-3" />
      <button class="btn-secondary w-full" :disabled="adding || !titles.trim()">加入項目</button>
    </form>

    <div v-if="state.items.length" class="mt-4 flex items-center justify-between text-sm text-gray-400">
      <span>合計 {{ total }} 點</span>
      <a :href="`/api/rooms/${state.code}/export`" class="py-3 text-blue-400 hover:text-blue-300" download>匯出 CSV</a>
    </div>
  </div>
</template>
