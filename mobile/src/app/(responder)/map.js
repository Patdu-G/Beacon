// RS-11 Incident map
import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import BarangayMap, { Pin } from '../../components/BarangayMap';
import { Button, Card, Chip, StatusBadge, TypeIcon } from '../../components/ui';
import { timeAgo } from '../../lib/format';
import { colors, fonts, incidentTypes, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function IncidentMap() {
  const insets = useSafeAreaInsets();
  const { data } = useApi('incidents.php?filter=all', { poll: 10000 });
  const [kind, setKind] = useState('all');
  const [selectedId, setSelectedId] = useState(null);
  const shown = (data?.incidents || []).filter((i) => i.mapPoint && (kind === 'all' || i.type === kind));
  const selected = shown.find((i) => i.id === selectedId) || shown[0];

  return (
    <View style={{ flex: 1, backgroundColor: '#efe9e1' }}>
      <BarangayMap height="100%" center={selected?.mapPoint || [380, 230]} scale={1.1} style={StyleSheet.absoluteFill}>
        {({ at }) => shown.map((i) => {
          const p = at(i.mapPoint);
          return (
            <Pressable key={i.id} onPress={() => setSelectedId(i.id)} style={{ position: 'absolute', left: p.left - 20, top: p.top - 48, transform: [{ scale: i.id === selected?.id ? 1.2 : 1 }] }}>
              <Pin kind={i.type} />
            </Pressable>
          );
        })}
      </BarangayMap>

      <Card style={[styles.top, { top: insets.top + 12 }]}>
        <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
          <Text style={[type.h2, { fontSize: 20 }]}>Incident map</Text>
          <Text style={[type.strong, { color: colors.red }]}>{(data?.incidents || []).length} active</Text>
        </View>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
          <Chip label="All" active={kind === 'all'} onPress={() => setKind('all')} />
          {['fire', 'medical', 'crime', 'disaster'].map((k) => <Chip key={k} label={incidentTypes[k].label} active={kind === k} onPress={() => setKind(k)} />)}
        </View>
      </Card>

      {selected ? (
        <Card style={styles.bottom}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
            <TypeIcon kind={selected.type} />
            <View style={{ flex: 1 }}>
              <Text style={type.strong}>{selected.typeLabel} · {selected.purok}</Text>
              <Text style={type.caption}>{selected.reporter.name} · {timeAgo(selected.reportedAt)}</Text>
            </View>
            <StatusBadge status={selected.status} />
          </View>
          <Button title={selected.status === 'received' ? 'View & respond' : 'View incident'} onPress={() => router.push(`/incident/${selected.id}`)} />
        </Card>
      ) : (
        <Card style={styles.bottom}><Text style={[type.body, { color: colors.textSecondary, textAlign: 'center' }]}>No active incidents on the map.</Text></Card>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  top: { position: 'absolute', left: 16, right: 16, shadowColor: '#000', shadowOpacity: 0.12, shadowRadius: 18, elevation: 6 },
  bottom: { position: 'absolute', left: 16, right: 16, bottom: 14, shadowColor: '#000', shadowOpacity: 0.14, shadowRadius: 20, elevation: 8 },
});
