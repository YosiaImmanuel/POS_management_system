import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface Shift {
  id: number
  outlet_id: number
  register_id: number
  user_id: number
  opened_at: string
  starting_cash: number
  expected_ending_cash: number
  status: 'OPEN' | 'CLOSED'
}

export const usePosShiftStore = defineStore('posShift', () => {
  const currentShift = ref<Shift | null>(null)
  const registerId = ref<number | null>(null)

  function setShift(shift: Shift | null) {
    currentShift.value = shift
  }

  function setRegisterId(id: number | null) {
    registerId.value = id
  }

  function clearShift() {
    currentShift.value = null
  }

  const hasOpenShift = () => currentShift.value?.status === 'OPEN'

  return { currentShift, registerId, setShift, setRegisterId, clearShift, hasOpenShift }
}, { persist: true })
