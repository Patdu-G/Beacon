// Alerts tab list (resident R-07 and responder RS-12): live alert card + notification feed.
import { LinearGradient } from 'expo-linear-gradient';
import { router } from 'expo-router';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { Check, ClipboardList, TypeGlyph } from './icons';
import { Button, Card, Empty, ErrorBox, Loading } from './ui';
import { timeAgo } from '../lib/format';
import { colors, fonts, gradient, incidentTypes, type } from '../lib/theme';
import { useApi } from '../lib/useApi';

export default function AlertFeed({ role }) {
  const feed = useApi('notifications.php', { poll: 20000 });
  const alerts = useApi(role === 'resident' ? 'alerts.php' : null);
  const live = alerts.data?.alerts?.find((a) => a.live);

  const open = (t) => {
    if (t.screen === 'alert') router.push(`/alert/${t.id}`);
    else if (t.screen === 'report') router.push(`/report/${t.id}`);
    else router.push(`/incident/${t.id}`);
  };

  if (feed.loading && !feed.data) return <Loading />;
  return (
    <FlatList
      data={feed.data?.items || []}
      keyExtractor={(i) => i.id}
      contentContainerStyle={{ padding: 20, gap: 12 }}
      refreshControl={<RefreshControl refreshing={feed.refreshing} onRefresh={() => { feed.onRefresh(); alerts.reload(); }} />}
      ListHeaderComponent={
        <View style={{ gap: 14, marginBottom: 2 }}>
          <ErrorBox message={feed.error} onRetry={feed.reload} />
          {live ? (
            <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={styles.live}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <View style={styles.ring}><View style={styles.disc}>{(() => { const G = TypeGlyph[live.kind] || TypeGlyph.fire; return <G size={20} color={colors.redDeep} />; })()}</View></View>
                <View style={{ gap: 4 }}>
                  <View style={styles.tag}><View style={styles.tagDot} /><Text style={styles.tagText}>LIVE ALERT</Text></View>
                  <Text style={styles.meta}>Barangay Wawa · {timeAgo(live.issuedAt)}</Text>
                </View>
              </View>
              <Text style={styles.title}>{live.title}</Text>
              <Text style={styles.body}>{live.body}</Text>
              <Button title="View alert" variant="secondary" onPress={() => router.push(`/alert/${live.id}`)} />
            </LinearGradient>
          ) : null}
          {(feed.data?.items || []).length ? <Text style={[type.caption, { letterSpacing: 0.5 }]}>RECENT</Text> : null}
        </View>
      }
      ListEmptyComponent={<Empty text="No notifications yet." />}
      renderItem={({ item }) => {
        const Glyph = item.icon === 'check' ? Check : item.icon === 'reports' ? ClipboardList : TypeGlyph[item.icon] || TypeGlyph.advisory;
        const tint = item.icon === 'check' ? colors.resolvedDot : item.icon === 'reports' ? colors.gold : incidentTypes[item.icon]?.color || colors.medical;
        const fresh = Date.now() - new Date(item.at).getTime() < 6 * 3600 * 1000;
        return (
          <Card soft={fresh} onPress={() => open(item.target)} style={{ flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 14 }}>
            <View style={styles.icon}><Glyph size={20} color={tint} /></View>
            <View style={{ flex: 1 }}>
              <Text style={[type.strong, !fresh && { color: colors.textSecondary }]}>{item.title}</Text>
              <Text style={type.caption}>{item.meta} · {timeAgo(item.at)}</Text>
            </View>
            {fresh ? <View style={styles.unread} /> : null}
          </Card>
        );
      }}
    />
  );
}

const styles = StyleSheet.create({
  live: { borderRadius: 20, padding: 18, gap: 12 },
  ring: { width: 52, height: 52, borderRadius: 26, backgroundColor: 'rgba(255,255,255,0.14)', borderWidth: 1, borderColor: 'rgba(255,255,255,0.3)', alignItems: 'center', justifyContent: 'center' },
  disc: { width: 38, height: 38, borderRadius: 19, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  tag: { flexDirection: 'row', alignItems: 'center', gap: 6, alignSelf: 'flex-start', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.18)' },
  tagDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: colors.gold },
  tagText: { fontFamily: fonts.semi, fontSize: 11, letterSpacing: 0.8, color: '#fff' },
  meta: { fontFamily: fonts.medium, fontSize: 12, color: 'rgba(255,255,255,0.8)' },
  title: { fontFamily: fonts.display, fontSize: 20, lineHeight: 26, color: '#fff' },
  body: { fontFamily: fonts.body, fontSize: 14, lineHeight: 20, color: 'rgba(255,255,255,0.88)' },
  icon: { width: 40, height: 40, borderRadius: 20, borderWidth: 1, borderColor: colors.border, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center' },
  unread: { width: 8, height: 8, borderRadius: 4, backgroundColor: colors.red },
});
