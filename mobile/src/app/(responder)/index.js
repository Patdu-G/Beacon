// RS-01 Active incidents · RS-09 Resolved filter · RS-10 Duty sheet (On duty chip)
import { router } from 'expo-router';
import { useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import BrandMark from '../../components/BrandMark';
import DutySheet from '../../components/DutySheet';
import { Clock, Navigation, User } from '../../components/icons';
import { Button, Card, Empty, ErrorBox, Loading, RedHeader, StatusBadge, TypeIcon } from '../../components/ui';
import { useAuth } from '../../lib/auth';
import { distanceLabel, distanceM, timeAgo } from '../../lib/format';
import { colors, fonts, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';
import { useMyLocation } from '../../lib/useMyLocation';

const TABS = [['all', 'All'], ['new', 'New'], ['resolved', 'Resolved']];

export default function Incidents() {
  const { user } = useAuth();
  const [filter, setFilter] = useState('all');
  const [duty, setDuty] = useState(false);
  const { data, error, loading, refreshing, onRefresh, reload } = useApi(`incidents.php?filter=${filter}`, { poll: 10000 });
  const me = useMyLocation();
  const counts = data?.counts || {};
  const label = { all: counts.all, new: counts.new, resolved: null };

  return (
    <View style={{ flex: 1, backgroundColor: colors.offWhite }}>
      <RedHeader paddingBottom={20}>
        <View style={styles.top}>
          <BrandMark size={44} />
          <Pressable onPress={() => setDuty(true)} style={styles.duty} accessibilityLabel="Change duty status">
            <View style={[styles.dutyDot, { backgroundColor: user.onDuty ? colors.resolvedDot : colors.textSecondary }]} />
            <Text style={type.strong}>{user.onDuty ? 'On duty' : 'Off duty'}</Text>
          </Pressable>
        </View>
        <Text style={styles.title}>{filter === 'resolved' ? 'Incidents' : 'Active incidents'}</Text>
        <Text style={styles.sub}>Responder · {user.name}</Text>
        <View style={styles.tabs}>
          {TABS.map(([key, text]) => (
            <Pressable key={key} onPress={() => setFilter(key)} style={[styles.tab, filter === key && styles.tabOn]}>
              <Text style={[type.strong, { color: filter === key ? colors.red : '#fff' }]}>{text}{label[key] != null ? ` (${label[key]})` : ''}</Text>
            </Pressable>
          ))}
        </View>
      </RedHeader>

      {loading && !data ? <Loading /> : (
        <FlatList
          data={data?.incidents || []}
          keyExtractor={(i) => i.id}
          contentContainerStyle={{ padding: 16, gap: 12 }}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
          ListHeaderComponent={<ErrorBox message={error} onRetry={reload} />}
          ListEmptyComponent={<Empty text={filter === 'resolved' ? 'No resolved incidents yet.' : 'No active incidents right now.'} />}
          renderItem={({ item: i, index }) => {
            const isNew = i.status === 'received';
            const dist = distanceLabel(distanceM(me, i.gps));
            return (
              <Card onPress={() => router.push(`/incident/${i.id}`)} style={[isNew && index === 0 && styles.highlight]}>
                <View style={{ flexDirection: 'row', gap: 12 }}>
                  <TypeIcon kind={i.type} size={52} />
                  <View style={{ flex: 1, gap: 2 }}>
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                      <Text style={[type.h3, { fontSize: 20 }]}>{i.typeLabel}</Text>
                      {isNew ? <View style={styles.newTag}><Text style={styles.newText}>NEW</Text></View> : null}
                    </View>
                    <Text style={[type.body, { color: colors.textSecondary }]}>{i.purok}{i.landmark ? ` · ${i.landmark}` : ''}</Text>
                  </View>
                  <StatusBadge status={i.status} />
                </View>
                <View style={styles.meta}>
                  <View style={styles.metaItem}><User size={14} color={colors.textSecondary} /><Text style={type.caption}>{i.reporter.name}</Text></View>
                  <View style={styles.metaItem}><Clock size={14} color={colors.textSecondary} /><Text style={type.caption}>{timeAgo(i.status === 'resolved' ? i.resolvedAt : i.reportedAt)}</Text></View>
                  {dist ? <View style={styles.metaItem}><Navigation size={14} color={colors.textSecondary} /><Text style={type.caption}>{dist}</Text></View> : null}
                  {i.responder && i.status === 'responding' ? <Text style={type.caption}>· {i.responder.id === user.id ? 'You' : i.responder.name}</Text> : null}
                </View>
                {i.status !== 'resolved' ? (
                  <Button title={isNew ? 'View & respond' : 'View incident'} variant={isNew && index === 0 ? 'primary' : 'outline'} onPress={() => router.push(`/incident/${i.id}`)} />
                ) : null}
              </Card>
            );
          }}
        />
      )}
      {duty ? <DutySheet visible onClose={() => setDuty(false)} /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  duty: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 999, backgroundColor: '#fff' },
  dutyDot: { width: 8, height: 8, borderRadius: 4 },
  title: { fontFamily: fonts.display, fontSize: 28, lineHeight: 34, color: '#fff', marginTop: 16 },
  sub: { fontFamily: fonts.medium, fontSize: 14, color: colors.goldSoft },
  tabs: { flexDirection: 'row', marginTop: 14, padding: 4, borderRadius: 14, backgroundColor: 'rgba(0,0,0,0.2)' },
  tab: { flex: 1, alignItems: 'center', paddingVertical: 9, borderRadius: 10 },
  tabOn: { backgroundColor: '#fff' },
  highlight: { borderColor: colors.red, borderWidth: 1.5 },
  newTag: { paddingHorizontal: 6, paddingVertical: 2, borderRadius: 6, backgroundColor: colors.red },
  newText: { fontFamily: fonts.semi, fontSize: 11, color: '#fff' },
  meta: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: 12 },
  metaItem: { flexDirection: 'row', alignItems: 'center', gap: 4 },
});
