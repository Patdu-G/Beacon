// RS-00 Incoming alert: full screen, vibrates until the responder opens or dismisses it
import { LinearGradient } from 'expo-linear-gradient';
import { activateKeepAwakeAsync, deactivateKeepAwake } from 'expo-keep-awake';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect } from 'react';
import { Platform, StyleSheet, Text, Vibration, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Bell, Navigation, TypeGlyph, User } from '../../components/icons';
import { Button } from '../../components/ui';
import { timeOfDay } from '../../lib/format';
import { colors, fonts, gradient, incidentTypes } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function Incoming() {
  const { id } = useLocalSearchParams();
  const insets = useSafeAreaInsets();
  const { data } = useApi(`incident.php?id=${encodeURIComponent(id)}`);
  const i = data?.incident;
  const t = incidentTypes[i?.type || 'fire'];
  const Glyph = TypeGlyph[i?.type || 'fire'];

  useEffect(() => {
    if (Platform.OS === 'web') return undefined;
    Vibration.vibrate([0, 800, 500], true);
    activateKeepAwakeAsync('incoming').catch(() => {});
    return () => {
      Vibration.cancel();
      try { deactivateKeepAwake('incoming'); } catch {}
    };
  }, []);

  const close = (to) => {
    Vibration.cancel();
    if (to) router.replace(to);
    else if (router.canGoBack()) router.back();
    else router.replace('/(responder)');
  };

  return (
    <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={[styles.root, { paddingTop: insets.top + 40, paddingBottom: insets.bottom + 24 }]}>
      <View style={{ alignItems: 'center', gap: 18 }}>
        <View style={[styles.ring, { width: 220, height: 220, backgroundColor: 'rgba(255,255,255,0.06)' }]}>
          <View style={[styles.ring, { width: 170, height: 170, backgroundColor: 'rgba(255,255,255,0.1)' }]}>
            <View style={[styles.ring, { width: 120, height: 120, backgroundColor: 'rgba(255,255,255,0.16)' }]}>
              <View style={styles.core}><Glyph size={42} color={colors.redDeep} /></View>
            </View>
          </View>
        </View>
        <View style={styles.tag}><View style={styles.dot} /><Text style={styles.tagText}>NEW INCIDENT · {i ? timeOfDay(i.reportedAt) : '…'}</Text></View>
        <Text style={styles.title}>{t.label.toUpperCase()} ALERT</Text>
        <Text style={styles.place}>{i ? `${i.purok}${i.landmark ? ` · ${i.landmark}` : ''}` : ''}</Text>
      </View>

      {i ? (
        <View style={styles.info}>
          {[[User, i.reporter.name, `Reporter · #${i.id}`], [Navigation, i.purok, i.note ? `“${i.note}”` : 'No note'], [Bell, 'Hall alarm is ringing', 'It stops when a responder responds']].map(([Icon, a, b]) => (
            <View key={a} style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
              <Icon size={20} color="#fff" />
              <View style={{ flex: 1 }}><Text style={styles.infoA}>{a}</Text><Text style={styles.infoB} numberOfLines={2}>{b}</Text></View>
            </View>
          ))}
        </View>
      ) : null}

      <View style={{ flex: 1 }} />
      <Button title="View incident" variant="secondary" onPress={() => close(`/incident/${id}`)} />
      <Button title="Dismiss for now" variant="outlineWhite" onPress={() => close()} />
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, paddingHorizontal: 24, gap: 18 },
  ring: { borderRadius: 999, alignItems: 'center', justifyContent: 'center' },
  core: { width: 84, height: 84, borderRadius: 42, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  tag: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.18)' },
  dot: { width: 8, height: 8, borderRadius: 4, backgroundColor: colors.gold },
  tagText: { fontFamily: fonts.semi, fontSize: 12, letterSpacing: 0.7, color: '#fff' },
  title: { fontFamily: fonts.displayHeavy, fontSize: 34, color: '#fff' },
  place: { fontFamily: fonts.body, fontSize: 16, color: 'rgba(255,255,255,0.9)', textAlign: 'center' },
  info: { gap: 14, padding: 16, borderRadius: 18, borderWidth: 1, borderColor: 'rgba(255,255,255,0.2)', backgroundColor: 'rgba(255,255,255,0.12)' },
  infoA: { fontFamily: fonts.semi, fontSize: 14, color: '#fff' },
  infoB: { fontFamily: fonts.medium, fontSize: 12, color: 'rgba(255,255,255,0.75)' },
});
