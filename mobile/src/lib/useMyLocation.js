// The phone's GPS position (null until allowed and found). Used for distances to incidents.
import * as Location from 'expo-location';
import { useEffect, useState } from 'react';

export function useMyLocation() {
  const [pos, setPos] = useState(null);
  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const { status } = await Location.requestForegroundPermissionsAsync();
        if (status !== 'granted') return;
        const p = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
        if (!cancelled) setPos({ lat: p.coords.latitude, lng: p.coords.longitude });
      } catch {}
    })();
    return () => { cancelled = true; };
  }, []);
  return pos;
}
