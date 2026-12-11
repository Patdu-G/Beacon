// RS-05 Navigate: route on the barangay map from the hall, plus real turn-by-turn in Google Maps
import * as Linking from 'expo-linking';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import BarangayMap from '../../components/BarangayMap';
import { ChevronLeft, MapIcon, Navigation, Phone } from '../../components/icons';
import { Button, ErrorBox } from '../../components/ui';
import { api } from '../../lib/api';
import { distanceLabel, distanceM, mobile } from '../../lib/format';
import { colors, fonts, gradient, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';
import { useMyLocation } from '../../lib/useMyLocation';
import { LinearGradient } from 'expo-linear-gradient';

const HALL = [430, 166]; // road in front of the barangay hall (map pixels)

export default function NavigateScreen() {
  const { id } = useLocalSearchParams();
  const insets = useSafeAreaInsets();
  const { data } = useApi(`incident.php?id=${encodeURIComponent(id)}`);
  const me = useMyLocation();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const i = data?.incident;
  const dest = i?.mapPoint || [380, 230];
  // Along the road from the hall, then up/down to the incident
  const route = `M${HALL[0]} ${HALL[1]} L${dest[0]} ${HALL[1]} L${dest[0]} ${dest[1] - 4}`;
  const meters = distanceM(me, i?.gps);
  const minutes = meters != null ? Math.max(1, Math.round(meters / 80)) : null; // walking ≈ 80 m/min

  const leave = () => (router.canGoBack() ? router.back() : router.replace(`/incident/${id}`));

  const arrive = async () => {
    setBusy(true); setError('');
    try {
      await api('incident-action.php', { method: 'POST', json: { id, action: 'arrive' } });
      leave();
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={{ flex: 1, backgroundColor: '#efe9e1' }}>
      <BarangayMap height="100%" scale={1.25} center={[(HALL[0] + dest[0]) / 2, (HALL[1] + dest[1]) / 2 + 60]} route={route}
        pins={i ? [{ type: i.type, x: dest[0], y: dest[1] }] : []} you={HALL} style={StyleSheet.absoluteFill} />

      <View style={[styles.topRow, { top: insets.top + 12 }]}>
        <Pressable onPress={() => leave()} style={styles.back} accessibilityLabel="Back"><ChevronLeft size={22} color={colors.text} /></Pressable>
        <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.turn}>
          <View style={styles.turnIcon}><Navigation size={20} color="#fff" /></View>
          <View style={{ flex: 1 }}>
            <Text style={styles.turnTitle}>Head to {i?.purok || '…'}</Text>
            <Text style={styles.turnSub} numberOfLines={1}>{i?.landmark || 'From the barangay hall'}</Text>
          </View>
        </LinearGradient>
      </View>

      <View style={[styles.sheet, { paddingBottom: insets.bottom + 20 }]}>
        <View style={styles.grabber} />
        <View style={{ flexDirection: 'row', alignItems: 'baseline', gap: 10 }}>
          <Text style={styles.eta}>{minutes ? `${minutes} min` : '—'}</Text>
          <Text style={[type.body, { color: colors.textSecondary }]}>{meters != null ? `${distanceLabel(meters)} away` : 'Turn on GPS for distance'}</Text>
        </View>
        {i ? (
          <View style={styles.reporter}>
            <View style={{ flex: 1 }}>
              <Text style={type.strong}>{i.reporter.name}</Text>
              <Text style={type.caption}>Reporter · {mobile(i.reporter.contact)}</Text>
            </View>
            {i.reporter.contact ? <Pressable onPress={() => Linking.openURL(`tel:${i.reporter.contact}`)} style={styles.call} accessibilityLabel="Call reporter"><Phone size={20} color="#fff" /></Pressable> : null}
          </View>
        ) : null}
        {i?.gps ? <Button title="Open in Google Maps" variant="outline" icon={MapIcon} onPress={() => Linking.openURL(`https://www.google.com/maps/dir/?api=1&destination=${i.gps.lat},${i.gps.lng}`)} /> : null}
        <ErrorBox message={error} />
        <Button title="I’ve arrived" onPress={arrive} loading={busy} />
        <Button title="End navigation" variant="ghost" onPress={() => leave()} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  topRow: { position: 'absolute', left: 16, right: 16, flexDirection: 'row', gap: 10, alignItems: 'center' },
  back: { width: 48, height: 48, borderRadius: 24, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center', shadowColor: '#000', shadowOpacity: 0.15, shadowRadius: 8, elevation: 4 },
  turn: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 12, padding: 12, borderRadius: 18 },
  turnIcon: { width: 40, height: 40, borderRadius: 20, backgroundColor: 'rgba(255,255,255,0.16)', alignItems: 'center', justifyContent: 'center' },
  turnTitle: { fontFamily: fonts.display, fontSize: 17, color: '#fff' },
  turnSub: { fontFamily: fonts.medium, fontSize: 12, color: 'rgba(255,255,255,0.8)' },
  sheet: { position: 'absolute', left: 0, right: 0, bottom: 0, gap: 12, paddingHorizontal: 20, paddingTop: 12, backgroundColor: '#fff', borderTopLeftRadius: 24, borderTopRightRadius: 24, shadowColor: '#000', shadowOpacity: 0.12, shadowRadius: 20, elevation: 10 },
  grabber: { alignSelf: 'center', width: 40, height: 5, borderRadius: 3, backgroundColor: colors.border },
  eta: { fontFamily: fonts.display, fontSize: 28, color: colors.resolvedDot },
  reporter: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 12, borderRadius: 16, backgroundColor: colors.offWhite },
  call: { width: 44, height: 44, borderRadius: 22, backgroundColor: colors.resolvedDot, alignItems: 'center', justifyContent: 'center' },
});
