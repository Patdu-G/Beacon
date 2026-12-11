// R-04 Report details (resident). Refreshes every 10 seconds so the status changes live.
import * as Linking from 'expo-linking';
import { router, useLocalSearchParams } from 'expo-router';
import { Image, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import BarangayMap from '../../components/BarangayMap';
import { MapPin, Phone } from '../../components/icons';
import Timeline from '../../components/Timeline';
import { Button, Card, ErrorBox, Loading, RedHeader, Sheet, StatusBadge, TypeIcon } from '../../components/ui';
import { dateTime, mobile } from '../../lib/format';
import { colors, fonts, type } from '../../lib/theme';
import { useApi } from '../../lib/useApi';

export default function ReportDetails() {
  const { id } = useLocalSearchParams();
  const { data, error, loading, refreshing, onRefresh, reload } = useApi(`incident.php?id=${encodeURIComponent(id)}`, { poll: 10000 });
  const r = data?.incident;

  return (
    <View style={{ flex: 1, backgroundColor: '#fff' }}>
      <ScrollView refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#fff" />} contentContainerStyle={{ flexGrow: 1 }}>
        <RedHeader title="Report details" back />
        <Sheet style={{ gap: 16, paddingBottom: 32 }}>
          {loading && !r ? <Loading /> : null}
          <ErrorBox message={error} onRetry={reload} />
          {r ? (
            <>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
                <TypeIcon kind={r.type} size={52} />
                <View style={{ gap: 6, flex: 1 }}>
                  <Text style={[type.h2, { fontSize: 20 }]}>{r.typeLabel} · {r.purok}</Text>
                  <StatusBadge status={r.status} />
                </View>
              </View>
              <Text style={type.caption}>Report #{r.id} · Sent {dateTime(r.reportedAt)}</Text>

              <Card soft>
                <Text style={type.h3}>Report status</Text>
                <Timeline incident={r} detail={(s) => ({ sent: r.gps ? 'Your GPS location was shared' : 'Your purok was shared', received: 'Hall alarm turned on', responder: r.responder ? `${r.responder.name} is heading to ${r.purok}` : '', arrived: 'Responder is at the scene', resolved: r.resolutionNote || '' }[s.key])} />
              </Card>

              <Card soft>
                <Text style={type.h3}>Your responder</Text>
                {r.responder ? (
                  <>
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                      <View style={styles.avatar}><Text style={styles.avatarText}>{r.responder.name.split(' ').map((p) => p[0]).slice(0, 2).join('')}</Text></View>
                      <View><Text style={type.strong}>{r.responder.name}</Text><Text style={type.caption}>{r.responder.position} · {mobile(r.responder.contact)}</Text></View>
                    </View>
                    {r.status !== 'resolved' ? <Button title="Call responder" variant="outline" icon={Phone} onPress={() => Linking.openURL(`tel:${r.responder.contact}`)} /> : null}
                  </>
                ) : (
                  <Text style={[type.body, { color: colors.textSecondary }]}>No responder yet. The hall alarm keeps ringing at the barangay hall until a responder accepts your report.</Text>
                )}
              </Card>

              <Card soft>
                <Text style={type.h3}>What you sent</Text>
                <Text style={type.body}>{r.note ? `“${r.note}”` : 'No note added'}</Text>
                {r.photoUrl ? (
                  <Pressable onPress={() => router.push({ pathname: '/photo', params: { url: r.photoUrl, caption: `Report #${r.id}` } })}>
                    <Image source={{ uri: r.photoUrl }} style={styles.photo} />
                  </Pressable>
                ) : <Text style={type.caption}>Photo: none attached</Text>}
              </Card>

              <Card soft>
                <Text style={type.h3}>Reported location</Text>
                {r.mapPoint ? <BarangayMap height={200} center={r.mapPoint} pins={[{ type: r.type, x: r.mapPoint[0], y: r.mapPoint[1] }]} /> : null}
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                  <MapPin size={18} color={colors.red} />
                  <Text style={type.strong}>{r.purok}{r.landmark ? `, ${r.landmark}` : ', Brgy. Wawa'}</Text>
                </View>
                {r.gps ? <Text style={type.caption}>GPS {r.gps.lat}, {r.gps.lng}{r.gps.accuracy ? ` · ±${r.gps.accuracy} m` : ''}</Text> : null}
              </Card>
            </>
          ) : null}
        </Sheet>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  avatar: { width: 44, height: 44, borderRadius: 22, backgroundColor: colors.redSoft, alignItems: 'center', justifyContent: 'center' },
  avatarText: { fontFamily: fonts.semi, fontSize: 14, color: colors.redDeep },
  photo: { width: '100%', height: 200, borderRadius: 12, backgroundColor: colors.border },
});
