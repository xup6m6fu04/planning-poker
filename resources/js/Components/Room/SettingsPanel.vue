<script setup>
import { computed, ref } from 'vue'
import { deckLabel } from '@/lib/decks'
import { rememberName } from '@/lib/remember'

const props = defineProps({
  state: { type: Object, required: true },
  self: { type: Object, required: true },
  isHost: { type: Boolean, required: true },
  decks: { type: Object, required: true },
  act: { type: Function, required: true },
})
const emit = defineEmits(['saved', 'leave'])

const name = ref(props.self.name)
const spectator = ref(props.self.spectator)
const autoReveal = ref(props.state.auto_reveal)

const same = (a, b) => a.length === b.length && a.every((card, index) => card === b[index])
const currentDeck = Object.keys(props.decks).find((key) => same(props.decks[key], props.state.cards)) ?? 'custom'
const deck = ref(currentDeck)
const custom = ref(props.state.cards.join(' '))

const cards = computed(() =>
  deck.value === 'custom' ? [...new Set(custom.value.split(/[\s,，、]+/).filter(Boolean))] : props.decks[deck.value],
)
const deckError = computed(() => {
  if (cards.value.length < 2 || cards.value.length > 20) return '請填 2 到 20 張不重複的牌'
  if (cards.value.some((card) => card.length > 6)) return '每張牌最多 6 個字'
  return ''
})
const deckChanged = computed(() => !same(cards.value, props.state.cards))
const saving = ref(false)

const save = async () => {
  if (props.isHost && deckError.value) return
  saving.value = true
  let ok = true
  if (name.value !== props.self.name || spectator.value !== props.self.spectator) {
    ok = await props.act('PUT', '/me', { name: name.value, spectator: spectator.value })
    if (ok) rememberName(name.value)
  }
  if (ok && props.isHost && (deckChanged.value || autoReveal.value !== props.state.auto_reveal)) {
    ok = await props.act('PUT', '/settings', {
      auto_reveal: autoReveal.value,
      ...(deckChanged.value && { cards: cards.value }),
    })
  }
  saving.value = false
  if (ok) emit('saved')
}
</script>

<template>
  <form class="space-y-5" @submit.prevent="save">
    <div>
      <label for="my_name" class="mb-2 block text-sm text-gray-300">你的名稱</label>
      <input id="my_name" v-model.trim="name" class="field" maxlength="20" required />
      <label class="mt-2 flex min-h-11 items-center gap-3 text-gray-300">
        <input v-model="spectator" type="checkbox" class="size-5 accent-blue-600" />
        只旁觀，不投票
      </label>
    </div>

    <template v-if="isHost">
      <div class="border-t border-gray-700 pt-5">
        <label for="room_deck" class="mb-2 block text-sm text-gray-300">牌組</label>
        <select id="room_deck" v-model="deck" class="field">
          <option v-for="(list, key) in decks" :key="key" :value="key">{{ deckLabel(key, list) }}</option>
          <option value="custom">自訂</option>
        </select>
        <input v-if="deck === 'custom'" v-model="custom" class="field mt-3" aria-label="自訂牌，用空格分開" placeholder="用空格分開，例如 1 2 3 5 8" />
        <p v-if="deckError" class="mt-2 text-sm text-red-400" role="alert">{{ deckError }}</p>
        <p v-else-if="deckChanged" class="mt-2 text-sm text-amber-400">換牌組會清除目前的投票</p>
      </div>
      <label class="flex min-h-11 items-center gap-3 text-gray-300">
        <input v-model="autoReveal" type="checkbox" class="size-5 accent-blue-600" />
        所有人投完就自動開牌
      </label>
    </template>

    <button class="btn-primary w-full" :disabled="saving">儲存</button>
    <button type="button" class="btn w-full text-red-400 hover:bg-gray-700" @click="$emit('leave')">離開房間</button>
  </form>
</template>
