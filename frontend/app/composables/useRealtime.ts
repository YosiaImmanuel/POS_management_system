import Pusher from 'pusher-js'

let pusher: Pusher | null = null

export const useRealtime = () => {
  const config = useRuntimeConfig()
  const { token } = useAuth()

  const client = () => {
    if (!import.meta.client || pusher) return pusher

    const publicConfig = config.public as {
      apiBase: string
      reverbAppKey: string
      reverbHost: string
      reverbPort: number
    }

    if (!publicConfig.reverbAppKey) return null

    pusher = new Pusher(publicConfig.reverbAppKey, {
      wsHost: publicConfig.reverbHost,
      wsPort: Number(publicConfig.reverbPort),
      wssPort: Number(publicConfig.reverbPort),
      forceTLS: false,
      enabledTransports: ['ws', 'wss'],
      authEndpoint: `${publicConfig.apiBase}/broadcasting/auth`,
      auth: {
        headers: {
          Authorization: `Bearer ${token.value || ''}`,
          Accept: 'application/json',
        },
      },
    })

    return pusher
  }

  const subscribe = (channelName: string) => client()?.subscribe(channelName)

  const unsubscribe = (channelName: string) => {
    client()?.unsubscribe(channelName)
  }

  return { subscribe, unsubscribe }
}
