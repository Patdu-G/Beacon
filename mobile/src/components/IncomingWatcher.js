import * as Notifications from 'expo-notifications';
import { router, usePathname } from 'expo-router';
import { useEffect, useRef } from 'react';
import { AppState, Platform } from 'react-native';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';

export default function IncomingWatcher() {
  const { user } = useAuth();
  const pathname = usePathname();
  const seen = useRef(null);
  const path = useRef(pathname);
  path.current = pathname;

  useEffect(() => {
    if (Platform.OS === 'web' || !user) return;
    const sub = Notifications.addNotificationResponseReceivedListener((r) => {
      const d = r.notification.request.content.data || {};
      if (!d.incidentId) return;
      if (user.role === 'responder') router.push(d.kind === 'new-incident' ? `/incoming/${d.incidentId}` : `/incident/${d.incidentId}`);
      else router.push(`/report/${d.incidentId}`);
    });
    return () => sub.remove();
  }, [user]);

  useEffect(() => {
    if (!user || user.role !== 'responder' || !user.onDuty) {
      seen.current = null;
      return;
    }
    let stopped = false;
    const check = async () => {
      if (AppState.currentState !== 'active') return;
      try {
        const { incidents } = await api('incidents.php?filter=new');
        const ids = incidents.map((i) => i.id);
        if (seen.current === null) {
          seen.current = new Set(ids);
          return;
        }
        const fresh = ids.find((id) => !seen.current.has(id));
        ids.forEach((id) => seen.current.add(id));
        if (fresh && !stopped && !path.current.startsWith('/incoming')) router.push(`/incoming/${fresh}`);
      } catch {}
    };
    check();
    const timer = setInterval(check, 10000);
    return () => {
      stopped = true;
      clearInterval(timer);
    };
  }, [user]);

  return null;
}
