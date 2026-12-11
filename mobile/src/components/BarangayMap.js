// Brgy. Wawa map — the same drawing as the web dashboard map (760 × 532 map pixels).
// Pins and "you" use map pixels too, e.g. Purok 3 ≈ [125, 264] (incident.mapPoint from the API).
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import Svg, { G, Path, Rect, Text as SvgText } from 'react-native-svg';
import { colors, fonts, incidentTypes } from '../lib/theme';
import { House, TypeGlyph } from './icons';

const W = 760, H = 532;
const BLOCKS = [[38,38,171,114],[238,38,133,114],[399,38,105,114],[38,181,171,105],[238,181,133,105],[399,181,105,105],[532,181,190,105],[38,314,171,67],[238,314,133,76],[399,314,105,86],[532,314,190,76]];
const ROADS = [[0,160,760,13],[0,296,760,10],[217,0,13,532],[380,0,10,494],[513,0,11,494],[0,19,760,6]];
const LABELS = [['PUROK 1',57,57],['PUROK 2',257,57],['PUROK 3',57,200],['PUROK 4',257,200],['PUROK 5',551,200],['PUROK 6',257,328],['PARK',570,95]];

/** A map pin (40 × 50) whose tip sits on the point. */
export function Pin({ kind = 'fire', size = 1 }) {
  const Glyph = TypeGlyph[kind] || TypeGlyph.fire;
  return (
    <View style={{ width: 40 * size, height: 50 * size }}>
      <Svg width={40 * size} height={50 * size} viewBox="0 0 40 50">
        <Path d="M20 2C10.1 2 2 9.9 2 19.6C2 32.8 20 48 20 48C20 48 38 32.8 38 19.6C38 9.9 29.9 2 20 2Z" fill={incidentTypes[kind]?.color || colors.red} stroke="#fff" strokeWidth={2.5} />
      </Svg>
      <View style={{ position: 'absolute', left: 11 * size, top: 10.5 * size }}>
        <Glyph size={18 * size} color={kind === 'disaster' ? colors.text : '#fff'} strokeWidth={2.2} />
      </View>
    </View>
  );
}

export default function BarangayMap({ height = 240, center = [190, 250], scale = 1, pins = [], you = null, route = null, style, children }) {
  const [box, setBox] = useState({ width: 0, height: 0 });
  const width = box.width;
  const left = width / 2 - center[0] * scale;
  const top = (box.height || height) / 2 - center[1] * scale;
  const at = ([x, y]) => ({ left: left + x * scale, top: top + y * scale });

  return (
    <View style={[styles.box, { height }, style]} onLayout={(e) => setBox({ width: e.nativeEvent.layout.width, height: e.nativeEvent.layout.height })}>
      {width > 0 && (
        <>
          <Svg width={W * scale} height={H * scale} viewBox={`0 0 ${W} ${H}`} style={{ position: 'absolute', left, top }}>
            <Rect x={0} y={0} width={W} height={H} fill="#efe9e1" />
            <G transform="translate(20 20)">
              <Path d="M-20 388.5C94 360 179.5 426.5 293.5 412.25C407.5 398 474 455 569 445.5C645 437.9 702 474 740 464.5V512H-20V388.5Z" fill="#CFE3F0" />
              <Path d="M512 37H654.5C659.7 37 664 41.3 664 46.5V122.5C664 127.7 659.7 132 654.5 132H512C506.8 132 502.5 127.7 502.5 122.5V46.5C502.5 41.3 506.8 37 512 37Z" fill="#DDEBD3" />
            </G>
            {BLOCKS.map(([x, y, w, h], i) => <Rect key={`b${i}`} x={x} y={y} width={w} height={h} rx={8} fill="#f8f4ef" />)}
            {ROADS.map(([x, y, w, h], i) => <Rect key={`r${i}`} x={x} y={y} width={w} height={h} fill="#fff" />)}
            <Rect x={22.8} y={24.7} width={714.4} height={372.4} fill="none" stroke="#C8102E" strokeOpacity={0.55} strokeWidth={2} strokeDasharray="8 6" />
            {LABELS.map(([t, x, y]) => <SvgText key={t} x={x} y={y + 12} fontSize={12} letterSpacing={1} fill={colors.textSecondary} opacity={0.7} fontWeight="500">{t}</SvgText>)}
            {route ? <Path d={route} stroke={colors.medical} strokeWidth={6 / scale} strokeLinecap="round" strokeLinejoin="round" fill="none" /> : null}
          </Svg>

          <View style={[styles.hall, at([408, 104])]}>
            <View style={styles.hallIcon}><House size={12} color={colors.redDeep} /></View>
            <Text style={styles.hallText}>Brgy. Hall</Text>
          </View>

          {pins.map((p, i) => {
            const pos = at([p.x, p.y]);
            return (
              <View key={i} pointerEvents="none" style={{ position: 'absolute', left: pos.left - 20, top: pos.top - 48 }}>
                {p.pulse !== false ? <View style={[styles.pulse, { backgroundColor: (incidentTypes[p.type]?.color || colors.red) + '2E' }]} /> : null}
                <Pin kind={p.type} />
              </View>
            );
          })}

          {you ? <View style={[styles.you, { left: at(you).left - 9, top: at(you).top - 9 }]} /> : null}
          {children ? children({ at }) : null}
        </>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  box: { width: '100%', borderRadius: 14, overflow: 'hidden', backgroundColor: '#efe9e1' },
  hall: { position: 'absolute', flexDirection: 'row', alignItems: 'center', gap: 6, paddingVertical: 5, paddingLeft: 5, paddingRight: 10, borderRadius: 999, backgroundColor: colors.redDeep },
  hallIcon: { width: 20, height: 20, borderRadius: 10, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  hallText: { fontFamily: fonts.medium, fontSize: 11, color: '#fff' },
  pulse: { position: 'absolute', left: -25, top: 8, width: 90, height: 90, borderRadius: 45 },
  you: { position: 'absolute', width: 18, height: 18, borderRadius: 9, backgroundColor: colors.medical, borderWidth: 3, borderColor: '#fff', shadowColor: colors.medical, shadowOpacity: 0.4, shadowRadius: 6, elevation: 3 },
});
