<script setup>
import { computed, ref, watch } from 'vue'
import CatLogo from '@/Components/CatLogo.vue'
import Icon from '@/Components/Icon.vue'
import Sheet from '@/Components/Sheet.vue'
import Countdown from '@/Components/Room/Countdown.vue'
import ItemList from '@/Components/Room/ItemList.vue'
import MemberList from '@/Components/Room/MemberList.vue'
import Results from '@/Components/Room/Results.vue'
import SettingsPanel from '@/Components/Room/SettingsPanel.vue'
import SharePanel from '@/Components/Room/SharePanel.vue'
import VoteCards from '@/Components/Room/VoteCards.vue'
import { useRoom } from '@/lib/useRoom'

const props = defineProps({
  state: { type: Object, required: true },
  me: { type: Object, required: true },
  decks: { type: Object, required: true },
})

const { state, me, self, voters, votedCount, currentItem, online, connected, removed, error, clockOffset, act, vote, leave } =
  useRoom(props.state, props.me)

const showItems = ref(false)
const showShare = ref(false)
const showSettings = ref(false)
const showTimer = ref(false)

const isHost = computed(() => me.value.is_host)
const revealed = computed(() => state.value.status === 'revealed')
const itemPosition = computed(() => state.value.items.findIndex((item) => item.id === state.value.current_item) + 1)

// 開牌後主持人可以調整要記錄的估點，預設是最多票
const estimate = ref(null)
watch(() => state.value.stats?.mode ?? null, (mode) => (estimate.value = mode), { immediate: true })
const estimateChoices = computed(() => state.value.cards.filter((card) => !['?', '☕'].includes(card)))

const busy = ref(false)
const hostAct = async (...args) => {
  if (busy.value) return
  busy.value = true
  await act(...args)
  busy.value = false
}

const setTimer = (seconds) => {
  showTimer.value = false
  hostAct('POST', '/timer', { seconds })
}

const confirmLeave = () => {
  if (confirm('確定要離開房間嗎？你的投票會被移除。')) leave()
}
</script>

<template>
  <div v-if="removed" class="flex min-h-dvh flex-col items-center justify-center gap-4 bg-gray-900 px-6 text-center text-gray-100">
    <CatLogo class="size-16" />
    <h1 class="text-xl font-medium text-white">你已不在這個房間</h1>
    <p class="text-gray-400">可能是被主持人移除，或房間已過期。</p>
    <a :href="`/room/${state.code}`" class="btn-primary">重新加入</a>
    <a href="/" class="py-3 text-gray-400 hover:text-white">返回首頁</a>
  </div>

  <div v-else class="flex min-h-dvh flex-col bg-gray-900 text-gray-100">
    <header class="sticky top-0 z-10 border-b border-gray-700 bg-gray-800 pt-[env(safe-area-inset-top)]">
      <div class="mx-auto flex h-14 max-w-6xl items-center gap-2 px-3 sm:px-6">
        <CatLogo class="size-8" />
        <h1 class="font-medium tracking-widest text-white"><span class="sr-only">房間</span>{{ state.code }}</h1>
        <Countdown v-if="state.timer_ends_at" :ends-at="state.timer_ends_at" :offset="clockOffset" class="ml-2" />
        <div class="ml-auto flex">
          <button type="button" class="icon-btn lg:hidden" aria-label="項目清單" @click="showItems = true"><Icon name="list" /></button>
          <button type="button" class="icon-btn" aria-label="分享房間" @click="showShare = true"><Icon name="share" /></button>
          <button type="button" class="icon-btn" aria-label="設定" @click="showSettings = true"><Icon name="settings" /></button>
        </div>
      </div>
    </header>

    <div class="mx-auto flex w-full max-w-6xl flex-1 lg:gap-8 lg:px-6">
      <div class="flex min-w-0 flex-1 flex-col">
        <main class="flex-1 space-y-4 px-4 py-4 lg:px-0 lg:py-8">
          <button
            v-if="currentItem || isHost"
            type="button"
            class="w-full rounded-xl border border-gray-700 bg-gray-800 px-4 py-3 text-left lg:pointer-events-none"
            @click="showItems = true"
          >
            <template v-if="currentItem">
              <span class="text-sm text-gray-400">項目 {{ itemPosition }} / {{ state.items.length }}</span>
              <span class="block text-lg font-medium break-words text-white">{{ currentItem.title }}</span>
            </template>
            <span v-else class="text-gray-400">加入要估的項目（可略過）</span>
          </button>

          <Results v-if="revealed" :stats="state.stats" />

          <section aria-label="成員">
            <div class="mb-2 flex items-center justify-between text-sm text-gray-400">
              <h2>{{ revealed ? '結果已揭曉' : '投票進行中' }}</h2>
              <p aria-live="polite">{{ votedCount }} / {{ voters.length }} 已投票</p>
            </div>
            <MemberList
              :members="state.members"
              :online="online"
              :connected="connected"
              :me-id="me.id"
              :revealed="revealed"
              :is-host="isHost"
              @remove="(id) => hostAct('DELETE', `/members/${id}`)"
            />
          </section>
        </main>

        <section
          class="sticky bottom-0 z-10 border-t border-gray-700 bg-gray-800 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:mb-8 lg:rounded-xl lg:border lg:p-5"
          aria-label="操作"
        >
          <p v-if="error" class="mb-3 rounded-lg bg-red-950 px-3 py-2 text-sm text-red-200" role="alert">{{ error }}</p>

          <template v-if="!revealed">
            <VoteCards v-if="!self?.spectator" :cards="state.cards" :selected="me.vote" @pick="vote" />
            <p v-if="self?.spectator && !isHost" class="py-3 text-center text-gray-400">你正在旁觀，等待開牌</p>
            <p v-else-if="!self?.spectator && !isHost" class="mt-2 text-center text-sm text-gray-400">
              {{ me.vote ? '已投票，再點一次可取消' : '點一張牌就完成投票' }}
            </p>
            <div v-if="isHost" class="flex gap-2" :class="!self?.spectator && 'mt-3'">
              <button type="button" class="btn-secondary" @click="showTimer = true"><Icon name="clock" />計時</button>
              <button type="button" class="btn-primary flex-1" :disabled="busy || !votedCount" @click="hostAct('POST', '/reveal')">
                <Icon name="eye" />開牌 {{ votedCount }}/{{ voters.length }}
              </button>
            </div>
          </template>

          <template v-else-if="isHost">
            <div v-if="currentItem" class="mb-3 flex items-center gap-3">
              <label for="estimate" class="shrink-0 text-gray-300">記錄估點</label>
              <select id="estimate" v-model="estimate" class="field">
                <option :value="null">不記錄</option>
                <option v-for="card in estimateChoices" :key="card" :value="card">{{ card }}</option>
              </select>
            </div>
            <div class="flex gap-2">
              <button type="button" class="btn-secondary flex-1" :disabled="busy" @click="hostAct('POST', '/restart')">重新投票</button>
              <button type="button" class="btn-primary flex-[2]" :disabled="busy" @click="hostAct('POST', '/next', { estimate })">
                {{ currentItem ? '確認，下一題' : '開始新一輪' }}
              </button>
            </div>
          </template>
          <p v-else class="py-3 text-center text-gray-400">等主持人開始下一題</p>

          <p v-if="!connected" class="mt-2 text-center text-xs text-amber-400">即時連線中斷，每 5 秒自動更新</p>
        </section>
      </div>

      <aside class="hidden w-80 shrink-0 py-8 lg:block" aria-label="項目清單">
        <div class="sticky top-22 max-h-[calc(100dvh-7.5rem)] overflow-y-auto rounded-xl border border-gray-700 bg-gray-800 p-5">
          <h2 class="mb-3 text-lg font-medium text-white">項目</h2>
          <ItemList :state="state" :is-host="isHost" :act="act" />
        </div>
      </aside>
    </div>

    <Sheet v-model="showItems" title="項目">
      <ItemList v-if="showItems" :state="state" :is-host="isHost" :act="act" @selected="showItems = false" />
    </Sheet>
    <Sheet v-model="showShare" title="邀請加入">
      <SharePanel v-if="showShare" :code="state.code" :host-key="me.host_key" />
    </Sheet>
    <Sheet v-model="showSettings" title="設定">
      <SettingsPanel
        v-if="showSettings && self"
        :state="state"
        :self="self"
        :is-host="isHost"
        :decks="decks"
        :act="act"
        @saved="showSettings = false"
        @leave="confirmLeave"
      />
    </Sheet>
    <Sheet v-model="showTimer" title="計時">
      <div class="grid grid-cols-2 gap-3">
        <button v-for="[seconds, label] in [[30, '30 秒'], [60, '1 分鐘'], [120, '2 分鐘'], [300, '5 分鐘']]" :key="seconds" type="button" class="btn-secondary" @click="setTimer(seconds)">
          {{ label }}
        </button>
        <button v-if="state.timer_ends_at" type="button" class="btn col-span-2 text-red-400 hover:bg-gray-700" @click="setTimer(0)">停止計時</button>
      </div>
    </Sheet>
  </div>
</template>
