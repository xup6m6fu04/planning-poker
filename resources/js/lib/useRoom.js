import { computed, onMounted, onUnmounted, ref } from 'vue'

const POLL_MS = 5000

const xsrfToken = () => {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

export function useRoom(initialState, initialMe) {
  const state = ref(initialState)
  const me = ref(initialMe)
  const online = ref(new Set([initialMe.id]))
  const connected = ref(false)
  const removed = ref(false)
  const error = ref('')
  const clockOffset = ref(initialState.now - Date.now())

  const self = computed(() => state.value.members.find((member) => member.id === me.value.id))
  const voters = computed(() => state.value.members.filter((member) => !member.spectator))
  const votedCount = computed(() => voters.value.filter((member) => member.voted).length)
  const currentItem = computed(() => state.value.items.find((item) => item.id === state.value.current_item))

  const base = `/api/rooms/${initialState.code}`
  let requestId = 0
  let pending = 0
  let errorTimer

  const showError = (message) => {
    error.value = message
    clearTimeout(errorTimer)
    errorTimer = setTimeout(() => (error.value = ''), 4000)
  }

  const applyState = (next) => {
    // 廣播和回應可能不照順序到，舊版本直接丟掉
    if (next.version < state.value.version) return
    clockOffset.value = next.now - Date.now()
    state.value = next

    if (!self.value) {
      removed.value = true
    } else if (pending === 0 && !self.value.voted) {
      me.value.vote = null
    }
  }

  const request = async (method, path = '', body) => {
    const id = ++requestId
    pending++
    let response, data
    try {
      response = await fetch(base + path, {
        method,
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-XSRF-TOKEN': xsrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
      })
      data = await response.json().catch(() => ({}))
    } finally {
      pending--
    }

    if (!response.ok) {
      const failure = new Error(data.message || '操作失敗，請再試一次')
      failure.status = response.status
      throw failure
    }
    if (data.state) {
      if (id === requestId) me.value = data.me
      applyState(data.state)
    }
    return data
  }

  const refresh = async () => {
    try {
      await request('GET')
    } catch (failure) {
      if (failure.status === 403 || failure.status === 404) removed.value = true
    }
  }

  /** 執行操作；失敗時顯示訊息並同步回伺服器的狀態 */
  const act = async (method, path, body) => {
    try {
      await request(method, path, body)
      return true
    } catch (failure) {
      showError(failure.status ? failure.message : '網路連線不穩，請再試一次')
      if (failure.status) refresh()
      return false
    }
  }

  const vote = async (card) => {
    const previous = me.value.vote
    const next = previous === card ? null : card
    me.value.vote = next
    navigator.vibrate?.(10)
    if (!(await act('POST', '/vote', { card: next })) && me.value.vote === next) {
      me.value.vote = previous
    }
  }

  const leave = async () => {
    await request('POST', '/leave').catch(() => {})
    window.location.href = '/'
  }

  let echo
  let poll
  let disposed = false

  const connect = async () => {
    const key = import.meta.env.VITE_REVERB_APP_KEY
    if (!key) return
    const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')])
    if (disposed) return

    const port = import.meta.env.VITE_REVERB_PORT
    echo = new Echo({
      broadcaster: 'reverb',
      key,
      Pusher,
      wsHost: import.meta.env.VITE_REVERB_HOST,
      wsPort: port ?? 80,
      wssPort: port ?? 443,
      forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
      enabledTransports: ['ws', 'wss'],
    })

    echo.connector.pusher.connection.bind('state_change', ({ current }) => {
      if (current !== 'connected') connected.value = false
    })

    echo
      .join(`room.${initialState.code}`)
      .here((users) => {
        online.value = new Set(users.map((user) => user.id))
        connected.value = true
        refresh() // 補上斷線期間漏掉的更新
      })
      .joining((user) => (online.value = new Set([...online.value, user.id])))
      .leaving((user) => (online.value = new Set([...online.value].filter((id) => id !== user.id))))
      .error(() => (connected.value = false))
      .listen('.room.updated', (event) => {
        if (event.version <= state.value.version) return
        if (event.state) {
          const wasHost = me.value.is_host
          applyState(event.state)
          if (self.value && self.value.host !== wasHost) refresh()
        } else {
          refresh()
        }
      })
  }

  const onVisible = () => {
    if (document.visibilityState === 'visible') refresh()
  }

  onMounted(() => {
    connect().catch(() => {})
    // WebSocket 不通時的備援
    poll = setInterval(() => {
      if (!connected.value && !removed.value && document.visibilityState === 'visible') refresh()
    }, POLL_MS)
    document.addEventListener('visibilitychange', onVisible)
  })

  onUnmounted(() => {
    disposed = true
    clearInterval(poll)
    clearTimeout(errorTimer)
    document.removeEventListener('visibilitychange', onVisible)
    echo?.disconnect()
  })

  return { state, me, self, voters, votedCount, currentItem, online, connected, removed, error, clockOffset, act, vote, leave }
}
