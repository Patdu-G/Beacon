// R-06 Alert details
import * as Linking from 'expo-linking';
import { useLocalSearchParams } from 'expo-router';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import BarangayMap from '../../components/BarangayMap';
import { MapPin, Phone, TypeGlyph } from '../../components/icons';
import { Card, ErrorBox, Loading, RedHeader, Sheet } from '../../components/ui';
import { dateTime, mobile, timeOfDay } from '../../lib/format';
import { colors, fonts, gradient, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

const PUROK_POINTS = { 'Purok 1': [123, 100], 'Purok 2': [304, 100], 'Purok 3': [125, 264], 'Purok 4': [304, 240], 'Purok 5': [627, 240], 'Purok 6': [304, 356] };

export default function AlertDetails() {
  const { id } = useLocalSearchParams();
  const { data, error, loading, reload } = useApi(`alerts.php?id=${encodeURIComponent(id)}`, { poll: 20000 });
  const a = data?.alert;
  const point = a?.area?.purok ? PUROK_POINTS[a.area.purok] : null;
  const advisory = a?.kind === 'advisory';
  const Glyph = a ? TypeGlyph[a.kind] || TypeGlyph.advisory : null;

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <ScrollView contentContainerStyle={{ flexGrow: 1 }}>
        <RedHeader title="Alert" back />
        <Sheet style={{ gap: 16, paddingBottom: 32 }}>
          {loading && !a ? <Loading /> : null}
          <ErrorBox message={error} onRetry={reload} />
          {a ? (
            <>
              <LinearGradient colors={advisory ? ['#1f2937', '#0f172a'] : gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.hero}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                  <View style={styles.ring}><View style={[styles.disc, advisory && { backgroundColor: '#fff' }]}><Glyph size={20} color={advisory ? colors.medical : colors.redDeep} /></View></View>
                  <View style={{ gap: 4, flex: 1 }}>
                    <View style={styles.tag}>{a.live ? <View style={styles.tagDot} /> : null}<Text style={styles.tagText}>{a.live ? 'LIVE ALERT' : 'ADVISORY'}</Text></View>
                    <Text style={styles.meta}>Barangay Wawa · {dateTime(a.issuedAt)}</Text>
                  </View>
                </View>
                <Text style={styles.title}>{a.title}</Text>
                <Text style={styles.body}>{a.summary}</Text>
                {a.status ? <View style={styles.status}><View style={styles.tagDot} /><Text style={[type.strong, { color: '#fff' }]}>{a.status}</Text></View> : null}
              </LinearGradient>

              <Card soft>
                <Text style={type.h3}>What you should do</Text>
                {a.steps.map((s, i) => (
                  <View key={i} style={{ flexDirection: 'row', gap: 12 }}>
                    <View style={styles.num}><Text style={[type.caption, { color: colors.red, fontFamily: fonts.semi }]}>{i + 1}</Text></View>
                    <Text style={[type.body, { flex: 1 }]}>{s}</Text>
                  </View>
                ))}
              </Card>

              <Card soft>
                <Text style={type.h3}>Updates</Text>
                {a.updates.map((u, i) => (
                  <View key={i} style={styles.update}>
                    <Text style={[type.strong, { color: colors.red }]}>{timeOfDay(u.at)}</Text>
                    <Text style={type.body}>{u.text}</Text>
                  </View>
                ))}
              </Card>

              <Card soft>
                <Text style={type.h3}>Affected area</Text>
                <BarangayMap height={180} center={point || [380, 230]} pins={point ? [{ type: a.kind, x: point[0], y: point[1] }] : []} />
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}><MapPin size={18} color={colors.red} /><Text style={type.strong}>{a.area.label}</Text></View>
              </Card>

              <Card soft>
                <Text style={type.h3}>Emergency hotlines</Text>
                {(data.hotlines || []).map((h) => (
                  <Pressable key={h.name} disabled={!h.number} onPress={() => Linking.openURL(`tel:${h.number}`)} style={styles.hotline}>
                    <View style={styles.phone}><Phone size={18} color={colors.red} /></View>
                    <View style={{ flex: 1 }}>
                      <Text style={type.strong}>{h.name}</Text>
                      <Text style={type.caption}>{h.number ? `${mobile(h.number)} · ${h.note}` : h.note}</Text>
                    </View>
                    <Text style={[type.strong, { color: h.number ? colors.red : colors.textSecondary }]}>{h.number ? 'Call' : 'Soon'}</Text>
                  </Pressable>
                ))}
              </Card>
            </>
          ) : null}
        </Sheet>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  hero: { borderRadius: 20, padding: 18, gap: 12 },
  ring: { width: 52, height: 52, borderRadius: 26, backgroundColor: 'rgba(255,255,255,0.14)', borderWidth: 1, borderColor: 'rgba(255,255,255,0.3)', alignItems: 'center', justifyContent: 'center' },
  disc: { width: 38, height: 38, borderRadius: 19, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  tag: { flexDirection: 'row', alignItems: 'center', gap: 6, alignSelf: 'flex-start', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.18)' },
  tagDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: colors.gold },
  tagText: { fontFamily: fonts.semi, fontSize: 11, letterSpacing: 0.8, color: '#fff' },
  meta: { fontFamily: fonts.medium, fontSize: 12, color: 'rgba(255,255,255,0.8)' },
  title: { fontFamily: fonts.display, fontSize: 20, lineHeight: 26, color: '#fff' },
  body: { fontFamily: fonts.body, fontSize: 14, lineHeight: 20, color: 'rgba(255,255,255,0.88)' },
  status: { flexDirection: 'row', alignItems: 'center', gap: 8, alignSelf: 'flex-start', paddingHorizontal: 12, paddingVertical: 8, borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.14)' },
  num: { width: 26, height: 26, borderRadius: 13, backgroundColor: colors.redSoft, alignItems: 'center', justifyContent: 'center' },
  update: { gap: 2, padding: 12, borderRadius: 12, backgroundColor: '#fff' },
  hotline: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  phone: { width: 36, height: 36, borderRadius: 18, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center' },
});
