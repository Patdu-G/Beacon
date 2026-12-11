// Load data from the API when a screen opens (and every `poll` ms while it stays open).
import { useFocusEffect } from 'expo-router';
import { useCallback, useRef, useState } from 'react';
import { api } from './api';

export function useApi(path, { poll } = {}) {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const pathRef = useRef(path);
  pathRef.current = path;

  const load = useCallback(async (mode = 'quiet') => {
    if (!pathRef.current) return;
    if (mode === 'pull') setRefreshing(true);
    try {
      setData(await api(pathRef.current));
      setError('');
    } catch (e) {
      setError(e.message);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
      if (!poll) return undefined;
      const t = setInterval(load, poll);
      return () => clearInterval(t);
    }, [load, poll, path]) // eslint-disable-line react-hooks/exhaustive-deps
  );

  return { data, setData, error, loading, refreshing, reload: load, onRefresh: () => load('pull') };
}
