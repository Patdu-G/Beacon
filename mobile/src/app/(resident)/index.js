// R-01 Home · R-02 Confirm report (sheet) · R-03 Report sent (sheet)
import * as ImagePicker from 'expo-image-picker';
import { LinearGradient } from 'expo-linear-gradient';
import * as Location from 'expo-location';
import { router } from 'expo-router';
import { useState } from 'react';
import { Alert, Image, Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import BrandMark from '../../components/BrandMark';
import { Bell, Camera, Check, MapPin, TypeGlyph, X } from '../../components/icons';
import { BottomSheet, Button, Card, ErrorBox, Field, HeaderIconButton, IconDisc, RedHeader, Sheet, StatusBadge, TypeIcon } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { dateTime, timeAgo } from '../../lib/format';
import { colors, fonts, gradient, incidentTypes, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function Home() {
  const { user } = useAuth();
  const reports = useApi('reports.php', { poll: 20000 });
  const alerts = useApi('alerts.php');
  const latest = reports.data?.reports?.[0];
  const live = alerts.data?.alerts?.find((a) => a.live);

  const [sos, setSos] = useState(null);        // type being confirmed
  const [sent, setSent] = useState(null);      // report that was just sent
  const [gps, setGps] = useState({ state: 'idle' });
  const [note, setNote] = useState('');
  const [photo, setPhoto] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const open = (kind) => {
    setSos(kind); setNote(''); setPhoto(null); setError('');
    locate();
  };

  // Exact location for responders. Falls back to the resident's purok.
  const locate = async () => {
    setGps({ state: 'finding' });
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') return setGps({ state: 'off' });
      const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.High });
      setGps({ state: 'on', lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: Math.round(pos.coords.accuracy || 0) });
    } catch {
      setGps({ state: 'off' });
    }
  };

  const pickPhoto = () => {
    const pick = async (camera) => {
      const perm = camera ? await ImagePicker.requestCameraPermissionsAsync() : await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) return;
      const opts = { mediaTypes: ['images'], quality: 0.6 };
      const res = camera ? await ImagePicker.launchCameraAsync(opts) : await ImagePicker.launchImageLibraryAsync(opts);
      if (!res.canceled) setPhoto(res.assets[0]);
    };
    if (Platform.OS === 'web') return pick(false);
    Alert.alert('Add a photo', undefined, [
      { text: 'Take photo', onPress: () => pick(true) },
      { text: 'Choose from gallery', onPress: () => pick(false) },
      { text: 'Cancel', style: 'cancel' },
    ]);
  };

  const send = async () => {
    setBusy(true); setError('');
    try {
      const form = new FormData();
      form.append('type', sos);
      if (note.trim()) form.append('note', note.trim());
      if (gps.state === 'on') {
        form.append('lat', String(gps.lat)); form.append('lng', String(gps.lng)); form.append('accuracy', String(gps.accuracy));
      }
      if (photo) {
        const mime = photo.mimeType || 'image/jpeg';
        const name = photo.fileName || `photo.${mime.split('/')[1] || 'jpg'}`;
        if (Platform.OS === 'web') form.append('photo', await (await fetch(photo.uri)).blob(), name);
        else form.append('photo', { uri: photo.uri, name, type: mime });
      }
      const { report } = await api('reports.php', { method: 'POST', form });
      setSos(null);
      setSent(report);
      reports.reload();
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  };

  const firstName = user.name.split(' ')[0];
  const t = sos ? incidentTypes[sos] : null;
  const gpsText = { idle: '', finding: 'Finding your location…', on: `GPS on (±${gps.accuracy} m)`, off: 'GPS off · using your purok' }[gps.state];

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <ScrollView refreshControl={<RefreshControl refreshing={reports.refreshing} onRefresh={() => { reports.onRefresh(); alerts.reload(); }} tintColor="#fff" />}
        contentContainerStyle={{ flexGrow: 1 }}>
        <RedHeader paddingBottom={56}>
          <View style={styles.topRow}>
            <BrandMark size={48} />
            <HeaderIconButton icon={Bell} label="Alerts" dot={!!live} onPress={() => router.push('/(resident)/alerts')} />
          </View>
          <Text style={styles.greeting}>Magandang araw, {firstName}!</Text>
          <View style={styles.locChip}>
            <MapPin size={18} color={colors.gold} />
            <Text style={styles.locText}>{user.purok}, Brgy. Wawa</Text>
          </View>
        </RedHeader>

        <Sheet style={{ gap: 18, paddingBottom: 24 }}>
          {live ? (
            <Pressable onPress={() => router.push(`/alert/${live.id}`)}>
              <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.live}>
                <View style={styles.liveDisc}><TypeGlyphIcon kind={live.kind} /></View>
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={styles.liveTag}>LIVE ALERT · {timeAgo(live.issuedAt)}</Text>
                  <Text style={styles.liveTitle} numberOfLines={2}>{live.title}</Text>
                  {live.status ? <Text style={styles.liveStatus}>{live.status}</Text> : null}
                </View>
              </LinearGradient>
            </Pressable>
          ) : null}

          <View style={{ gap: 4 }}>
            <Text style={type.h2}>What is your emergency?</Text>
            <Text style={[type.body, { color: colors.textSecondary }]}>Tap a button and confirm. Your exact location is sent to the barangay automatically.</Text>
          </View>

          <View style={styles.grid}>
            {Object.entries(incidentTypes).map(([kind, info]) => {
              const Glyph = TypeGlyph[kind];
              const dark = kind === 'disaster';
              return (
                <Pressable key={kind} onPress={() => open(kind)} accessibilityRole="button" accessibilityLabel={`Report ${info.label}`}
                  style={({ pressed }) => [styles.sos, { backgroundColor: info.color }, pressed && { transform: [{ scale: 0.97 }] }]}>
                  <View style={[styles.sosIcon, dark && { backgroundColor: 'rgba(0,0,0,0.08)' }]}><Glyph size={30} color={dark ? colors.text : '#fff'} /></View>
                  <Text style={[styles.sosLabel, dark && { color: colors.text }]}>{info.label.toUpperCase()}</Text>
                  <Text style={[styles.sosSub, dark && { color: colors.text }]}>{info.local}</Text>
                </Pressable>
              );
            })}
          </View>

          <ErrorBox message={reports.error} onRetry={reports.reload} />
          {latest ? (
            <Card soft onPress={() => router.push(`/report/${latest.id}`)} style={styles.latest}>
              <TypeIcon kind={latest.type} />
              <View style={{ flex: 1 }}>
                <Text style={type.caption}>Your latest report</Text>
                <Text style={type.strong}>{latest.typeLabel} · {latest.purok}</Text>
                <Text style={type.caption}>Sent {timeAgo(latest.reportedAt)}</Text>
              </View>
              <StatusBadge status={latest.status} />
            </Card>
          ) : null}
        </Sheet>
      </ScrollView>

      {/* R-02 Confirm report */}
      <BottomSheet visible={!!sos} onClose={() => !busy && setSos(null)}>
        {t ? (
          <>
            <IconDisc icon={TypeGlyph[sos]} bg={t.color} color={sos === 'disaster' ? colors.text : '#fff'} />
            <View style={{ gap: 6 }}>
              <Text style={type.h2}>{t.title}</Text>
              <Text style={[type.body, { color: colors.textSecondary }]}>Your report and exact location go straight to Barangay Wawa officials. The hall alarm rings until a responder answers.</Text>
            </View>
            <View style={styles.locBox}>
              <MapPin size={20} color={colors.red} />
              <View style={{ flex: 1 }}>
                <Text style={type.caption}>Location to be sent</Text>
                <Text style={type.strong}>{user.purok}, Brgy. Wawa · {gpsText}</Text>
              </View>
            </View>
            <Field label="Add a short note" optional value={note} onChangeText={setNote} placeholder={t.placeholder} maxLength={200} />
            {photo ? (
              <View style={styles.photoRow}>
                <Image source={{ uri: photo.uri }} style={styles.photoThumb} />
                <Text style={[type.strong, { flex: 1 }]}>Photo added</Text>
                <Pressable onPress={() => setPhoto(null)} accessibilityLabel="Remove photo" style={{ padding: 8 }}><X size={20} color={colors.textSecondary} /></Pressable>
              </View>
            ) : (
              <Button title="Add a photo (optional)" variant="outline" icon={Camera} onPress={pickPhoto} />
            )}
            <ErrorBox message={error} />
            <View style={{ gap: 8 }}>
              <Button title="Yes, send report" onPress={send} loading={busy} />
              <Button title="Cancel" variant="ghost" onPress={() => setSos(null)} disabled={busy} />
            </View>
          </>
        ) : null}
      </BottomSheet>

      {/* R-03 Report sent */}
      <BottomSheet visible={!!sent} onClose={() => setSent(null)}>
        {sent ? (
          <>
            <IconDisc icon={Check} bg={colors.resolvedDot} />
            <View style={{ gap: 6 }}>
              <Text style={type.h2}>Report sent</Text>
              <Text style={[type.body, { color: colors.textSecondary }]}>Barangay Wawa received your {sent.typeLabel.toLowerCase()} report and the hall alarm is ringing. A responder will be assigned shortly.</Text>
            </View>
            <View style={styles.details}>
              {[['Report ID', `#${sent.id}`], ['Type', sent.typeLabel], ['Location', `${sent.purok}, Brgy. Wawa`], ['Sent', dateTime(sent.reportedAt)]].map(([k, v]) => (
                <View key={k} style={styles.detailRow}><Text style={[type.body, { color: colors.textSecondary }]}>{k}</Text><Text style={type.strong}>{v}</Text></View>
              ))}
              <View style={styles.detailRow}><Text style={[type.body, { color: colors.textSecondary }]}>Status</Text><StatusBadge status={sent.status} /></View>
            </View>
            <View style={{ gap: 8 }}>
              <Button title="Track my report" onPress={() => { const id = sent.id; setSent(null); router.push(`/report/${id}`); }} />
              <Button title="Back to home" variant="outline" onPress={() => setSent(null)} />
            </View>
          </>
        ) : null}
      </BottomSheet>
    </View>
  );
}

function TypeGlyphIcon({ kind }) {
  const Glyph = TypeGlyph[kind] || TypeGlyph.fire;
  return <Glyph size={22} color={colors.redDeep} />;
}

const styles = StyleSheet.create({
  topRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  greeting: { fontFamily: fonts.display, fontSize: 24, lineHeight: 30, color: '#fff', marginTop: 18 },
  locChip: { flexDirection: 'row', alignItems: 'center', gap: 8, alignSelf: 'flex-start', marginTop: 12, paddingVertical: 8, paddingLeft: 10, paddingRight: 14, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.16)' },
  locText: { fontFamily: fonts.semi, fontSize: 14, color: '#fff' },
  live: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderRadius: 18 },
  liveDisc: { width: 44, height: 44, borderRadius: 22, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  liveTag: { fontFamily: fonts.semi, fontSize: 11, letterSpacing: 0.6, color: 'rgba(255,255,255,0.8)' },
  liveTitle: { fontFamily: fonts.display, fontSize: 15, lineHeight: 20, color: '#fff' },
  liveStatus: { fontFamily: fonts.medium, fontSize: 12, color: colors.goldSoft },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 14 },
  sos: { width: '47.5%', flexGrow: 1, height: 148, borderRadius: 24, alignItems: 'center', justifyContent: 'center', gap: 2, shadowColor: '#1f0f0f', shadowOpacity: 0.16, shadowRadius: 10, shadowOffset: { width: 0, height: 6 }, elevation: 4 },
  sosIcon: { width: 60, height: 60, borderRadius: 30, backgroundColor: 'rgba(255,255,255,0.2)', alignItems: 'center', justifyContent: 'center', marginBottom: 8 },
  sosLabel: { fontFamily: fonts.displayHeavy, fontSize: 18, letterSpacing: 0.7, color: '#fff' },
  sosSub: { fontFamily: fonts.medium, fontSize: 12, color: '#fff', opacity: 0.9 },
  latest: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  locBox: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderRadius: 14, borderWidth: 1, borderColor: colors.border, backgroundColor: colors.offWhite },
  photoRow: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 10, borderRadius: 14, borderWidth: 1, borderColor: colors.border },
  photoThumb: { width: 56, height: 56, borderRadius: 10 },
  details: { gap: 10, padding: 16, borderRadius: 14, borderWidth: 1, borderColor: colors.border, backgroundColor: colors.offWhite },
  detailRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 },
});
