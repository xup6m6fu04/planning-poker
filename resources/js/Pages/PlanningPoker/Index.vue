<script setup>
import { useForm } from '@inertiajs/vue3'
import Layout from '@/Components/Layout.vue'
import { deckLabel } from '@/lib/decks'
import { rememberedName, rememberName } from '@/lib/remember'

defineProps({ decks: { type: Object, required: true } })

const joinForm = useForm({ room_code: '' })
const createForm = useForm({ name: rememberedName(), deck: 'fibonacci' })
const hostForm = useForm({ host_room_code: '', host_key: '' })

const createRoom = () => {
  rememberName(createForm.name)
  createForm.post('/create-room')
}
</script>

<template>
  <Layout>
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-14">
      <div class="mb-8 text-center sm:mb-12">
        <h1 class="text-3xl font-medium text-white sm:text-5xl">Planning Poker</h1>
        <p class="mt-3 text-gray-400 sm:text-lg">免註冊，傳個連結就能一起估點</p>
      </div>

      <div class="grid gap-5 md:grid-cols-2">
        <form class="rounded-xl border border-gray-700 bg-gray-800 p-5 sm:p-7" @submit.prevent="joinForm.post('/join-room')">
          <h2 class="text-xl font-medium text-white">加入房間</h2>
          <p class="mt-1 mb-5 text-sm text-gray-400">輸入主持人給你的房間代碼</p>
          <label for="room_code" class="mb-2 block text-sm text-gray-300">房間代碼</label>
          <input
            id="room_code"
            v-model="joinForm.room_code"
            class="field text-center text-xl tracking-[0.3em] uppercase"
            maxlength="6"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            enterkeyhint="go"
            required
            :aria-invalid="!!joinForm.errors.room_code"
            aria-describedby="room_code_error"
          />
          <p id="room_code_error" class="mt-2 min-h-5 text-sm text-red-400" role="alert">{{ joinForm.errors.room_code }}</p>
          <button class="btn-primary mt-2 w-full" :disabled="joinForm.processing">加入房間</button>
        </form>

        <form class="rounded-xl border border-gray-700 bg-gray-800 p-5 sm:p-7" @submit.prevent="createRoom">
          <h2 class="text-xl font-medium text-white">創建房間</h2>
          <p class="mt-1 mb-5 text-sm text-gray-400">由你主持，也可以一起投票</p>
          <label for="name" class="mb-2 block text-sm text-gray-300">你的名稱</label>
          <input id="name" v-model.trim="createForm.name" class="field" maxlength="20" autocomplete="nickname" required />
          <p v-if="createForm.errors.name" class="mt-2 text-sm text-red-400" role="alert">{{ createForm.errors.name }}</p>
          <label for="deck" class="mt-4 mb-2 block text-sm text-gray-300">牌組</label>
          <select id="deck" v-model="createForm.deck" class="field">
            <option v-for="(cards, key) in decks" :key="key" :value="key">{{ deckLabel(key, cards) }}</option>
          </select>
          <button class="btn mt-5 w-full bg-green-700 text-white hover:bg-green-600 active:bg-green-800" :disabled="createForm.processing">
            創建房間
          </button>
        </form>
      </div>

      <details class="mt-5 rounded-xl border border-gray-700 bg-gray-800" :open="Object.keys(hostForm.errors).length > 0">
        <summary class="min-h-12 px-5 py-3 text-gray-300 sm:px-7">換裝置繼續主持</summary>
        <form class="grid gap-4 px-5 pb-5 sm:grid-cols-[1fr_1fr_auto] sm:items-start sm:px-7 sm:pb-7" @submit.prevent="hostForm.post('/join-host')">
          <p class="text-sm text-gray-400 sm:col-span-3">
            同一個瀏覽器直接開房間連結就會回到主持人身分。換裝置時，請輸入房間「分享」裡的主持人金鑰。
          </p>
          <div>
            <label for="host_room_code" class="mb-2 block text-sm text-gray-300">房間代碼</label>
            <input id="host_room_code" v-model="hostForm.host_room_code" class="field uppercase" maxlength="6" autocomplete="off" required />
            <p v-if="hostForm.errors.host_room_code" class="mt-2 text-sm text-red-400" role="alert">{{ hostForm.errors.host_room_code }}</p>
          </div>
          <div>
            <label for="host_key" class="mb-2 block text-sm text-gray-300">主持人金鑰</label>
            <input id="host_key" v-model="hostForm.host_key" class="field uppercase" maxlength="10" autocomplete="off" required />
            <p v-if="hostForm.errors.host_key" class="mt-2 text-sm text-red-400" role="alert">{{ hostForm.errors.host_key }}</p>
          </div>
          <button class="btn-secondary sm:mt-7" :disabled="hostForm.processing">接手主持</button>
        </form>
      </details>
    </div>
  </Layout>
</template>
