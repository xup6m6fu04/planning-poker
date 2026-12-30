<script setup>
import { computed } from 'vue'
import Icon from '@/Components/Icon.vue'

const props = defineProps({
  members: { type: Array, required: true },
  online: { type: Set, required: true },
  connected: { type: Boolean, required: true },
  meId: { type: String, required: true },
  revealed: { type: Boolean, required: true },
  isHost: { type: Boolean, required: true },
})
const emit = defineEmits(['remove'])

// 自己的連線斷掉時無法判斷別人，不要把大家都標成離線
const isOffline = (member) => props.connected && !props.online.has(member.id)
const sorted = computed(() => [...props.members].sort((a, b) => a.spectator - b.spectator))

const status = (member) => {
  if (member.spectator) return '旁觀'
  if (props.revealed && member.voted) return isOffline(member) ? '離線' : ''
  if (isOffline(member)) return member.voted ? '離線，已投票' : '離線'
  return member.voted ? '已投票' : '未投票'
}

const remove = (member) => {
  if (confirm(`確定要移除「${member.name}」嗎？`)) emit('remove', member.id)
}
</script>

<template>
  <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
    <li
      v-for="member in sorted"
      :key="member.id"
      class="flex min-h-14 items-center gap-2 rounded-lg border bg-gray-800 py-1.5 pr-1.5 pl-3"
      :class="[member.voted && !revealed ? 'border-green-600' : 'border-gray-700', isOffline(member) && 'opacity-60']"
    >
      <div class="min-w-0 flex-1">
        <p class="flex items-center gap-1 text-white">
          <span class="truncate">{{ member.name }}</span>
          <Icon v-if="member.host" name="star" class="size-4! text-amber-400" />
          <span v-if="member.host" class="sr-only">主持人</span>
        </p>
        <p class="text-xs text-gray-400">{{ status(member) }}{{ member.id === meId ? '（你）' : '' }}</p>
      </div>
      <span
        v-if="revealed && member.vote"
        class="flex h-10 min-w-9 shrink-0 items-center justify-center rounded-md bg-white px-1.5 text-lg font-medium text-gray-900"
        >{{ member.vote }}</span
      >
      <Icon v-else-if="member.voted" name="check" class="text-green-400" />
      <button
        v-if="isHost && !member.host"
        type="button"
        class="icon-btn -my-1 w-8! text-gray-500"
        :aria-label="`移除 ${member.name}`"
        @click="remove(member)"
      >
        <Icon name="x" class="size-4!" />
      </button>
    </li>
  </ul>
</template>
