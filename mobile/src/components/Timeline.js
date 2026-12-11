// Status timeline with done / now / waiting steps (R-04, RS-02/04)
import { StyleSheet, Text, View } from 'react-native';
import { Check } from './icons';
import { timeOfDay } from '../lib/format';
import { colors, type } from '../lib/theme';

const WAITING = {
  responder: 'Waiting for a responder to accept',
  arrived: 'Responder hasn’t arrived yet',
  resolved: 'Waiting for the responder’s update',
};

export default function Timeline({ incident, showArrived = true, detail }) {
  const steps = incident.timeline.filter((s) => showArrived || s.key !== 'arrived');
  const lastDone = steps.reduce((acc, s, i) => (s.at ? i : acc), -1);
  return (
    <View>
      {steps.map((s, i) => {
        const done = !!s.at;
        const now = done && i === lastDone && incident.status !== 'resolved' && i > 1;
        const text = done ? `${timeOfDay(s.at)}${detail?.(s) ? ' · ' + detail(s) : ''}` : WAITING[s.key] || 'Waiting';
        return (
          <View key={s.key} style={styles.step}>
            <View style={{ alignItems: 'center' }}>
              <View style={[styles.dot, done && !now && styles.done, now && styles.now]}>
                {done && !now ? <Check size={13} color="#fff" strokeWidth={3} /> : now ? <View style={styles.nowInner} /> : null}
              </View>
              {i < steps.length - 1 ? <View style={[styles.line, done && steps[i + 1].at && { backgroundColor: colors.resolvedDot }]} /> : null}
            </View>
            <View style={{ flex: 1, paddingBottom: i < steps.length - 1 ? 18 : 0 }}>
              <Text style={[type.strong, !done && { color: colors.textSecondary }]}>{s.label}</Text>
              <Text style={type.caption}>{text}</Text>
            </View>
          </View>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  step: { flexDirection: 'row', gap: 12 },
  dot: { width: 22, height: 22, borderRadius: 11, borderWidth: 2, borderColor: colors.border, backgroundColor: '#fff', alignItems: 'center', justifyContent: 'center' },
  done: { borderWidth: 0, backgroundColor: colors.resolvedDot },
  now: { borderWidth: 0, backgroundColor: colors.gold, shadowColor: colors.gold, shadowOpacity: 0.5, shadowRadius: 6, elevation: 2 },
  nowInner: { width: 8, height: 8, borderRadius: 4, backgroundColor: '#fff' },
  line: { width: 2, flex: 1, minHeight: 16, marginVertical: 3, borderRadius: 1, backgroundColor: colors.border },
});
