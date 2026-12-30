<script setup>
import { useForm } from '@inertiajs/vue3'
import Layout from '@/Components/Layout.vue'
import { rememberedName, rememberName } from '@/lib/remember'

const props = defineProps({ roomCode: { type: String, required: true } })

const form = useForm({ name: rememberedName(), spectator: false })

const join = () => {
  rememberName(form.name)
  form.post(`/room/${props.roomCode}/join`)
}
</script>

<template>
  <Layout>
    <div class="mx-auto max-w-md px-4 py-8 sm:py-16">
      <form class="rounded-xl border border-gray-700 bg-gray-800 p-5 sm:p-7" @submit.prevent="join">
        <h1 class="text-2xl font-medium text-white">加入房間</h1>
        <p class="mt-1 mb-6 text-gray-400">
          房間代碼 <span class="ml-1 font-medium tracking-widest text-white">{{ roomCode }}</span>
        </p>
        <label for="name" class="mb-2 block text-sm text-gray-300">你的名稱</label>
        <input id="name" v-model.trim="form.name" class="field" maxlength="20" autocomplete="nickname" enterkeyhint="go" required />
        <p v-if="form.errors.name" class="mt-2 text-sm text-red-400" role="alert">{{ form.errors.name }}</p>
        <label class="mt-3 flex min-h-11 items-center gap-3 text-gray-300">
          <input v-model="form.spectator" type="checkbox" class="size-5 accent-blue-600" />
          只旁觀，不投票
        </label>
        <button class="btn-primary mt-3 w-full" :disabled="form.processing">進入房間</button>
      </form>
    </div>
  </Layout>
</template>
