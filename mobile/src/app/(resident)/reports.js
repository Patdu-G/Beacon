// R-05 My Reports
import { router } from 'expo-router';
import { useState } from 'react';
import { FlatList, RefreshControl, Text, View } from 'react-native';
import { ChevronRight } from '../../components/icons';
import { Card, Chip, Empty, ErrorBox, Loading, RedHeader, StatusBadge, TypeIcon } from '../../components/ui';
import { shortDateTime } from '../../lib/format';
import { colors, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function MyReports() {
  const [filter, setFilter] = useState('all');
  const { data, error, loading, refreshing, onRefresh, reload } = useApi(`reports.php?filter=${filter}`, { poll: 20000 });
  const counts = data?.counts || {};

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <RedHeader title="My Reports" subtitle="Every emergency you’ve reported to Barangay Wawa." />
      <View style={{ flex: 1, marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28 }}>
        <View style={{ flexDirection: 'row', gap: 8, paddingHorizontal: 20, paddingTop: 22, paddingBottom: 8 }}>
          <Chip label={`All (${counts.all ?? 0})`} active={filter === 'all'} onPress={() => setFilter('all')} />
          <Chip label={`Active (${counts.active ?? 0})`} active={filter === 'active'} onPress={() => setFilter('active')} />
          <Chip label={`Resolved (${counts.resolved ?? 0})`} active={filter === 'resolved'} onPress={() => setFilter('resolved')} />
        </View>
        {loading && !data ? <Loading /> : (
          <FlatList
            data={data?.reports || []}
            keyExtractor={(r) => r.id}
            contentContainerStyle={{ padding: 20, gap: 12 }}
            refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
            ListHeaderComponent={<ErrorBox message={error} onRetry={reload} />}
            ListEmptyComponent={<Empty text={filter === 'all' ? 'You haven’t reported anything yet.' : `No ${filter} reports.`} />}
            renderItem={({ item: r }) => (
              <Card soft onPress={() => router.push(`/report/${r.id}`)} style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <TypeIcon kind={r.type} />
                <View style={{ flex: 1, gap: 3 }}>
                  <Text style={type.strong}>{r.typeLabel} · {r.purok}</Text>
                  <Text style={type.caption}>#{r.id} · {shortDateTime(r.reportedAt)}</Text>
                  <StatusBadge status={r.status} />
                </View>
                <ChevronRight size={20} color={colors.textSecondary} />
              </Card>
            )}
          />
        )}
      </View>
    </View>
  );
}
