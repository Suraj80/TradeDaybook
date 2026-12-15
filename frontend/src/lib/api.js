import axios from 'axios'
import { selectedMetal } from './metals'

export const api = axios.create({
  baseURL: '/',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

api.interceptors.request.use((config) => {
  config.headers.set('X-Metal-Instrument', selectedMetal())
  return config
})

export async function initializeCsrfProtection() {
  await api.get('/sanctum/csrf-cookie')
}
