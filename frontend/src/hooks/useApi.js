import { useCallback, useEffect, useRef, useState } from 'react'
import api from '../services/api'

/**
 * Load data from a GET endpoint.
 *   const { data, meta, loading, error, reload } = useApi('/products', { search })
 * Re-loads automatically when the path or params change.
 */
export function useApi(path, params = {}, { enabled = true } = {}) {
  const [state, setState] = useState({ data: null, meta: null, loading: enabled, error: null })
  const key = JSON.stringify(params)
  const latest = useRef(0)

  const load = useCallback(async () => {
    if (!enabled || !path) return
    const call = ++latest.current
    setState((s) => ({ ...s, loading: true, error: null }))
    try {
      const res = await api.get(path, JSON.parse(key))
      if (call !== latest.current) return // a newer request already started
      setState({ data: res.data ?? res, meta: res.meta ?? null, extra: res, loading: false, error: null })
    } catch (error) {
      if (call === latest.current) setState((s) => ({ ...s, loading: false, error }))
    }
  }, [path, key, enabled])

  useEffect(() => { load() }, [load])

  return { ...state, reload: load }
}
