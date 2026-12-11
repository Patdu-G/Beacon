// RS-02 Incident detail → Mark as Responding → RS-04 Responding & resolve → RS-03 Confirm resolve → RS-07
import * as Linking from 'expo-linking';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Image, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import BarangayMap from '../../components/BarangayMap';
import { Camera, Check, ChevronLeft, MapPin, Navigation, Phone, TypeGlyph, VolumeX } from '../../components/icons';
import Timeline from '../../components/Timeline';
import { BottomSheet, Button, Chip, ErrorBox, Field, IconDisc, Loading, StatusBadge } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { distanceLabel, distanceM, mobile, timeOfDay } from '../../lib/format';
import { colors, fonts, incidentTypes, outcomes, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';
import { useMyLocation } from '../../lib/useMyLocation';

export default function IncidentDetail() {
  const { id } = useLocalSearchParams();
  const insets = useSafeAreaInsets();
  const { user } = useAuth();
  const { data, setData, error, loading, reload } = useApi(`incident.php?id=${encodeURIComponent(id)}`, { poll: 10000 });
  const me = useMyLocation();
  const i = data?.incident;

  const [busy, setBusy] = useState(false);
  const [actionError, setActionError] = useState('');
  const [outcome, setOutcome] = useState('resolved_on_site');
  const [injuries, setInjuries] = useState(false);
  const [note, setNote] = useState('');
  const [confirm, setConfirm] = useState(false);

  const act = async (body) => {
    setBusy(true); setActionError('');
    try {
      const res = await api('incident-action.php', { method: 'POST', json: { id, ...body } });
      setData({ incident: res.incident });
      return res.incident;
    } catch (e) {
      setActionError(e.message);
      reload();
      return null;
    } finally {
      setBusy(false);
    }
  };

  const resolve = async () => {
    const done = await act({ action: 'resolve', outcome, injuries, note: note.trim() });
    setConfirm(false);
    if (done) router.replace(`/resolved/${id}`);
  };

  if (!i) {
    return (
      <View style={{ flex: 1, backgroundColor: '#fff', paddingTop: insets.top + 60 }}>
        {loading ? <Loading /> : <View style={{ padding: 20 }}><ErrorBox message={error || 'Incident not found.'} onRetry={reload} /></View>}
      </View>
    );
  }

  const mine = i.responder?.id === user.id;
  const t = incidentTypes[i.type];
  const Glyph = TypeGlyph[i.type];
  const dist = distanceLabel(distanceM(me, i.gps));

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <ScrollView contentContainerStyle={{ paddingBottom: 130 + insets.bottom }}>
        <View>
          <BarangayMap height={280 + insets.top} center={i.mapPoint || [380, 230]} pins={i.mapPoint ? [{ type: i.type, x: i.mapPoint[0], y: i.mapPoint[1] }] : []} style={{ borderRadius: 0 }} />
          <Pressable onPress={() => (router.canGoBack() ? router.back() : router.replace('/(responder)'))} style={[styles.back, { top: insets.top + 12 }]} accessibilityLabel="Back">
            <ChevronLeft size={22} color={colors.text} />
          </Pressable>
          {dist ? <View style={styles.dist}><Navigation size={14} color={colors.medical} /><Text style={type.strong}>{dist}</Text></View> : null}
        </View>

        <View style={styles.sheet}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
            <View style={[styles.typeChip, { backgroundColor: t.color }]}><Glyph size={14} color={i.type === 'disaster' ? colors.text : '#fff'} /><Text style={[styles.typeChipText, i.type === 'disaster' && { color: colors.text }]}>{t.label.toUpperCase()}</Text></View>
            <StatusBadge status={i.status} />
            <Text style={type.caption}>#{i.id}</Text>
          </View>

          {i.status !== 'received' ? (
            <View style={styles.alarmOff}>
              <VolumeX size={16} color={colors.resolvedText} />
              <Text style={[type.caption, { color: colors.resolvedText, flex: 1 }]}>
                {i.status === 'resolved' ? 'Resolved' : mine ? `Hall alarm off · ${i.reporter.name.split(' ')[0]} was told you’re on the way` : `${i.responder?.name} is responding`}
              </Text>
            </View>
          ) : null}

          <View style={{ gap: 4 }}>
            <Text style={type.h1}>{t.label} at {i.purok}</Text>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
              <MapPin size={14} color={colors.textSecondary} />
              <Text style={type.caption}>{i.landmark ? `${i.landmark[0].toUpperCase()}${i.landmark.slice(1)}` : i.purok}{i.gps ? ` · ${i.gps.lat}, ${i.gps.lng}` : ''}</Text>
            </View>
          </View>

          <View style={styles.reporter}>
            <View style={styles.avatar}><Text style={styles.avatarText}>{i.reporter.name.split(' ').map((p) => p[0]).slice(0, 2).join('')}</Text></View>
            <View style={{ flex: 1 }}>
              <Text style={type.strong}>{i.reporter.name}</Text>
              <Text style={type.caption}>Reporter · {mobile(i.reporter.contact)} · {timeOfDay(i.reportedAt)}</Text>
            </View>
            {i.reporter.contact ? (
              <Pressable onPress={() => Linking.openURL(`tel:${i.reporter.contact}`)} style={styles.call} accessibilityLabel={`Call ${i.reporter.name}`}>
                <Phone size={20} color="#fff" />
              </Pressable>
            ) : null}
          </View>

          <View style={{ gap: 8 }}>
            <Text style={type.strong}>Resident note</Text>
            <Text style={[type.body, { color: colors.textSecondary }]}>{i.note ? `“${i.note}”` : 'No note.'}</Text>
            {i.photoUrl ? (
              <Pressable onPress={() => router.push({ pathname: '/photo', params: { url: i.photoUrl, caption: `${i.reporter.name} · ${timeOfDay(i.reportedAt)}` } })} style={styles.photoRow}>
                <Image source={{ uri: i.photoUrl }} style={styles.thumb} />
                <Camera size={18} color={colors.red} />
                <Text style={type.strong}>1 photo attached · Tap to view</Text>
              </Pressable>
            ) : null}
          </View>

          <View style={{ gap: 10 }}>
            <Text style={type.strong}>Status timeline</Text>
            <Timeline incident={i} detail={(s) => ({ responder: i.responder?.name, resolved: outcomes[i.outcome]?.label }[s.key])} />
          </View>

          {/* RS-04 · Resolve this incident (only the responder who took it) */}
          {mine && i.status === 'responding' ? (
            <View style={{ gap: 12 }}>
              <View style={styles.divider} />
              <View><Text style={type.h2}>Resolve this incident</Text><Text style={type.caption}>Fill this in once the emergency is handled.</Text></View>
              <Text style={type.strong}>Outcome</Text>
              {Object.entries(outcomes).map(([key, o]) => (
                <Pressable key={key} onPress={() => setOutcome(key)} style={[styles.option, outcome === key && styles.optionOn]}>
                  <View style={[styles.radio, outcome === key && { borderColor: colors.red }]}>{outcome === key ? <View style={styles.radioIn} /> : null}</View>
                  <View style={{ flex: 1 }}><Text style={type.strong}>{o.label}</Text><Text style={type.caption}>{o.hint}</Text></View>
                </Pressable>
              ))}
              <Text style={type.strong}>Was anyone hurt?</Text>
              <View style={{ flexDirection: 'row', gap: 8 }}>
                <Chip label="No" active={!injuries} onPress={() => setInjuries(false)} />
                <Chip label="Yes" active={injuries} onPress={() => setInjuries(true)} />
              </View>
              <Field label="What happened?" value={note} onChangeText={setNote} placeholder="e.g. Kitchen fire put out. No one was hurt." multiline maxLength={500} inputStyle={{ minHeight: 80, textAlignVertical: 'top' }} />
            </View>
          ) : null}

          {i.status === 'resolved' && i.resolutionNote ? (
            <View style={{ gap: 4 }}>
              <Text style={type.strong}>Resolution</Text>
              <Text style={[type.body, { color: colors.textSecondary }]}>{outcomes[i.outcome]?.label} · {i.injuries ? 'Someone was hurt' : 'No injuries'}{'\n'}{i.resolutionNote}</Text>
            </View>
          ) : null}
          <ErrorBox message={actionError} />
        </View>
      </ScrollView>

      {/* Action bar */}
      {i.status !== 'resolved' ? (
        <View style={[styles.bar, { paddingBottom: insets.bottom + 14 }]}>
          <Button title="Navigate" variant="outline" onPress={() => router.push(`/navigate/${i.id}`)} style={{ flex: 1 }} />
          {i.status === 'received' ? (
            <Button title="Mark as Responding" onPress={() => act({ action: 'respond' })} loading={busy} style={{ flex: 1.7 }} />
          ) : mine ? (
            <Button title="Review and resolve" onPress={() => setConfirm(true)} style={{ flex: 1.7 }} />
          ) : null}
        </View>
      ) : null}

      {/* RS-03 Confirm resolve */}
      <BottomSheet visible={confirm} onClose={() => !busy && setConfirm(false)}>
        <IconDisc icon={Check} bg={colors.resolvedDot} />
        <View style={{ gap: 4 }}>
          <Text style={type.h2}>Mark as resolved?</Text>
          <Text style={[type.body, { color: colors.textSecondary }]}>{t.label} at {i.purok} · #{i.id}</Text>
        </View>
        <View style={styles.summary}>
          {[['Outcome', outcomes[outcome].label], ['Anyone hurt?', injuries ? 'Yes' : 'No'], ['On scene since', i.arrivedAt ? timeOfDay(i.arrivedAt) : '—']].map(([k, v]) => (
            <View key={k} style={styles.sumRow}><Text style={[type.body, { color: colors.textSecondary }]}>{k}</Text><Text style={type.strong}>{v}</Text></View>
          ))}
          <View><Text style={[type.body, { color: colors.textSecondary }]}>What happened</Text><Text style={type.strong}>{note.trim() || 'No note'}</Text></View>
        </View>
        {[`${i.reporter.name} will be told it’s resolved`, 'Barangay Wawa officials get your report', 'The incident moves to Resolved'].map((s) => (
          <View key={s} style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
            <View style={styles.tick}><Check size={13} color={colors.resolvedText} strokeWidth={3} /></View>
            <Text style={type.body}>{s}</Text>
          </View>
        ))}
        <ErrorBox message={actionError} />
        <Button title="Yes, mark as resolved" onPress={resolve} loading={busy} />
        <Button title="Go back and edit" variant="ghost" onPress={() => setConfirm(false)} />
      </BottomSheet>
    </View>
  );
}

const styles = StyleSheet.create({
  back: { position: 'absolute', left: 16, width: 44, height: 44, borderRadius: 22, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center', shadowColor: '#000', shadowOpacity: 0.15, shadowRadius: 8, elevation: 4 },
  dist: { position: 'absolute', right: 16, bottom: 40, flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, backgroundColor: '#fff' },
  sheet: { marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28, padding: 20, gap: 16 },
  typeChip: { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  typeChipText: { fontFamily: fonts.semi, fontSize: 12, color: '#fff' },
  alarmOff: { flexDirection: 'row', alignItems: 'center', gap: 8, padding: 10, borderRadius: 12, backgroundColor: colors.resolvedSoft },
  reporter: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 12, borderRadius: 16, backgroundColor: colors.offWhite },
  avatar: { width: 40, height: 40, borderRadius: 20, backgroundColor: colors.goldSoft, alignItems: 'center', justifyContent: 'center' },
  avatarText: { fontFamily: fonts.semi, fontSize: 14, color: colors.respondingText },
  call: { width: 44, height: 44, borderRadius: 22, backgroundColor: colors.resolvedDot, alignItems: 'center', justifyContent: 'center' },
  photoRow: { flexDirection: 'row', alignItems: 'center', gap: 10, padding: 8, borderRadius: 12, borderWidth: 1, borderColor: colors.border },
  thumb: { width: 44, height: 44, borderRadius: 8, backgroundColor: colors.border },
  divider: { height: 1, backgroundColor: colors.border, marginVertical: 4 },
  option: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderRadius: 16, borderWidth: 1, borderColor: colors.border },
  optionOn: { borderColor: colors.red, borderWidth: 1.5, backgroundColor: colors.redSoft },
  radio: { width: 22, height: 22, borderRadius: 11, borderWidth: 2, borderColor: colors.border, alignItems: 'center', justifyContent: 'center', backgroundColor: '#fff' },
  radioIn: { width: 10, height: 10, borderRadius: 5, backgroundColor: colors.red },
  bar: { position: 'absolute', left: 0, right: 0, bottom: 0, flexDirection: 'row', gap: 12, paddingHorizontal: 20, paddingTop: 14, backgroundColor: '#fff', borderTopWidth: 1, borderTopColor: colors.border },
  summary: { gap: 10, padding: 16, borderRadius: 14, borderWidth: 1, borderColor: colors.border, backgroundColor: colors.offWhite },
  sumRow: { flexDirection: 'row', justifyContent: 'space-between' },
  tick: { width: 22, height: 22, borderRadius: 11, backgroundColor: colors.resolvedSoft, alignItems: 'center', justifyContent: 'center' },
});
