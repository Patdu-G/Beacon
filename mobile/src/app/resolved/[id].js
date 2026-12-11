// RS-07 Incident resolved
import { router, useLocalSearchParams } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Check } from '../../components/icons';
import { Button, Loading } from '../../components/ui';
import { minutesBetween, timeOfDay } from '../../lib/format';
import { colors, fonts, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function Resolved() {
  const { id } = useLocalSearchParams();
  const insets = useSafeAreaInsets();
  const { data } = useApi(`incident.php?id=${encodeURIComponent(id)}`);
  const i = data?.incident;
  const total = i ? minutesBetween(i.reportedAt, i.resolvedAt) : null;

  return (
    <View style={[styles.root, { paddingTop: insets.top + 48, paddingBottom: insets.bottom + 24 }]}>
      <View style={{ alignItems: 'center', gap: 14 }}>
        <View style={styles.ring}><View style={styles.core}><Check size={42} color="#fff" strokeWidth={2.5} /></View></View>
        <Text style={type.h1}>Incident resolved</Text>
        {i ? <Text style={[type.body, { color: colors.textSecondary }]}>#{i.id} · {i.typeLabel} at {i.purok}</Text> : null}
      </View>
      {!i ? <Loading /> : (
        <View style={styles.box}>
          {[['Reported', timeOfDay(i.reportedAt)], ['You responded', timeOfDay(i.respondedAt)], ['Arrived', timeOfDay(i.arrivedAt)], ['Resolved', timeOfDay(i.resolvedAt)]].map(([k, v]) => (
            <View key={k} style={styles.row}><Text style={[type.body, { color: colors.textSecondary }]}>{k}</Text><Text style={type.strong}>{v}</Text></View>
          ))}
          <View style={styles.row}><Text style={[type.body, { color: colors.textSecondary }]}>Total time</Text><Text style={[type.strong, { color: colors.resolvedDot }]}>{total != null ? `${total} mins` : '—'}</Text></View>
        </View>
      )}
      {i ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, justifyContent: 'center' }}>
          <Check size={16} color={colors.resolvedText} />
          <Text style={type.caption}>{i.reporter.name} and Barangay Wawa officials were notified.</Text>
        </View>
      ) : null}
      <View style={{ flex: 1 }} />
      <Button title="Back to incidents" onPress={() => router.replace('/(responder)')} />
      <Button title="View incident report" variant="ghost" onPress={() => router.replace(`/incident/${id}`)} />
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: '#fff', paddingHorizontal: 24, gap: 18 },
  ring: { width: 120, height: 120, borderRadius: 60, backgroundColor: colors.resolvedSoft, alignItems: 'center', justifyContent: 'center' },
  core: { width: 84, height: 84, borderRadius: 42, backgroundColor: colors.resolvedDot, alignItems: 'center', justifyContent: 'center' },
  box: { gap: 10, padding: 16, borderRadius: 16, borderWidth: 1, borderColor: colors.border, backgroundColor: colors.offWhite },
  row: { flexDirection: 'row', justifyContent: 'space-between' },
});
