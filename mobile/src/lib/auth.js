// Who is signed in. Wrap the app in <AuthProvider> and read it with useAuth().
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, loadServer, setToken, setUnauthorizedHandler } from './api';
import { getItem, removeItem, setItem } from './storage';
import { registerForPush, unregisterPush } from './push';

const TOKEN_KEY = 'beacon.token';
const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [ready, setReady] = useState(false);
  const [user, setUser] = useState(null);

  const clear = useCallback(async () => {
    setToken(null);
    await removeItem(TOKEN_KEY);
    setUser(null);
  }, []);

  // Restore the last session
  useEffect(() => {
    setUnauthorizedHandler(() => clear());
    (async () => {
      await loadServer();
      const saved = await getItem(TOKEN_KEY);
      if (saved) {
        setToken(saved);
        try {
          const { user: me } = await api('me.php');
          setUser(me);
          registerForPush();
        } catch {
          await clear();
        }
      }
      setReady(true);
    })();
  }, [clear]);

  const login = useCallback(async (email, password) => {
    const { token, user: me } = await api('login.php', { method: 'POST', json: { email, password } });
    setToken(token);
    await setItem(TOKEN_KEY, token);
    setUser(me);
    registerForPush();
    return me;
  }, []);

  const logout = useCallback(async () => {
    const pushToken = await unregisterPush();
    try {
      await api('logout.php', { method: 'POST', json: { pushToken } });
    } catch {}
    await clear();
  }, [clear]);

  const refresh = useCallback(async () => {
    const data = await api('me.php');
    setUser(data.user);
    return data;
  }, []);

  const value = useMemo(() => ({ ready, user, setUser, login, logout, refresh }), [ready, user, login, logout, refresh]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
