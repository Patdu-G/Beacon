// Shared building blocks styled after the Figma components (Button, Status Badge, cards, header, sheets)
import { LinearGradient } from 'expo-linear-gradient';
import { useEffect, useRef } from 'react';
import {
  ActivityIndicator, Animated, KeyboardAvoidingView, Modal, Platform, Pressable, ScrollView, StyleSheet,
  Switch, Text, TextInput, View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { router } from 'expo-router';
import { colors, fonts, gradient, incidentTypes, statusInfo, type } from '../lib/theme';
import { ChevronLeft, TypeGlyph } from './icons';

// ---------- Button (Primary, Secondary/gold, Outline, Ghost) ----------
export function Button({ title, onPress, variant = 'primary', icon: Icon, loading, disabled, style }) {
  const v = buttonStyles[variant];
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled || loading}
      accessibilityRole="button"
      style={({ pressed }) => [styles.btn, v.box, (disabled || loading) && { opacity: 0.6 }, pressed && { opacity: 0.85 }, style]}
    >
      {loading ? <ActivityIndicator color={v.text.color} /> : (
        <>
          {Icon ? <Icon size={20} color={v.text.color} /> : null}
          <Text style={[type.button, v.text]}>{title}</Text>
        </>
      )}
    </Pressable>
  );
}
const buttonStyles = {
  primary: { box: { backgroundColor: colors.red }, text: { color: '#fff' } },
  secondary: { box: { backgroundColor: colors.gold }, text: { color: colors.text } },
  outline: { box: { backgroundColor: '#fff', borderWidth: 1.5, borderColor: colors.red }, text: { color: colors.red } },
  ghost: { box: { backgroundColor: 'transparent' }, text: { color: colors.red } },
  outlineWhite: { box: { backgroundColor: 'transparent', borderWidth: 1.5, borderColor: 'rgba(255,255,255,0.5)' }, text: { color: '#fff' } },
};

// ---------- Status badge ----------
export function StatusBadge({ status }) {
  const s = statusInfo[status] || statusInfo.received;
  return (
    <View style={[styles.badge, { backgroundColor: s.bg }]}>
      <View style={[styles.badgeDot, { backgroundColor: s.dot }]} />
      <Text style={[styles.badgeText, { color: s.fg }]}>{s.label}</Text>
    </View>
  );
}

// ---------- Incident type icon in a soft box ----------
export function TypeIcon({ kind, size = 44, round }) {
  const Glyph = TypeGlyph[kind] || TypeGlyph.fire;
  const t = incidentTypes[kind];
  const color = kind === 'disaster' ? '#b98a00' : kind === 'advisory' ? colors.medical : t?.color || colors.red;
  return (
    <View style={{ width: size, height: size, borderRadius: round ? size / 2 : size * 0.32, backgroundColor: kind === 'advisory' ? colors.receivedSoft : t?.soft || colors.redSoft, alignItems: 'center', justifyContent: 'center' }}>
      <Glyph size={size * 0.5} color={color} />
    </View>
  );
}

// ---------- Cards ----------
export function Card({ children, style, onPress, soft }) {
  const box = [styles.card, soft && { backgroundColor: colors.offWhite }, style];
  if (onPress) return <Pressable onPress={onPress} style={({ pressed }) => [box, pressed && { opacity: 0.85 }]}>{children}</Pressable>;
  return <View style={box}>{children}</View>;
}

export function SectionTitle({ children, style }) {
  return <Text style={[type.h3, style]}>{children}</Text>;
}

// ---------- Red gradient header (status bar area included) ----------
export function RedHeader({ title, subtitle, back, right, children, paddingBottom = 48 }) {
  const insets = useSafeAreaInsets();
  return (
    <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={{ paddingTop: insets.top + 12, paddingHorizontal: 20, paddingBottom }}>
      {(title || back || right) ? (
        <View style={styles.headerRow}>
          {back ? (
            <Pressable onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} accessibilityLabel="Back" style={styles.headerBtn}>
              <ChevronLeft size={22} color="#fff" />
            </Pressable>
          ) : null}
          <View style={{ flex: 1 }}>
            {title ? <Text style={styles.headerTitle} numberOfLines={1}>{title}</Text> : null}
            {subtitle ? <Text style={styles.headerSub}>{subtitle}</Text> : null}
          </View>
          {right}
        </View>
      ) : null}
      {children}
    </LinearGradient>
  );
}

/** White rounded sheet that overlaps the red header, like the Figma screens */
export function Sheet({ children, style }) {
  return <View style={[styles.sheet, style]}>{children}</View>;
}

export function HeaderIconButton({ icon: Icon, onPress, label, dot }) {
  return (
    <Pressable onPress={onPress} accessibilityLabel={label} style={styles.headerBtn}>
      <Icon size={22} color="#fff" />
      {dot ? <View style={styles.headerDot} /> : null}
    </Pressable>
  );
}

// ---------- Bottom sheet modal ----------
export function BottomSheet({ visible, onClose, children }) {
  const insets = useSafeAreaInsets();
  const slide = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(slide, { toValue: visible ? 1 : 0, duration: 220, useNativeDriver: Platform.OS !== 'web' }).start();
  }, [visible, slide]);
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose} statusBarTranslucent>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
        <Pressable style={styles.backdrop} onPress={onClose} accessibilityLabel="Close" />
        <Animated.View style={[styles.bottomSheet, { paddingBottom: insets.bottom + 24, transform: [{ translateY: slide.interpolate({ inputRange: [0, 1], outputRange: [400, 0] }) }] }]}>
          <View style={styles.grabber} />
          <ScrollView bounces={false} keyboardShouldPersistTaps="handled" contentContainerStyle={{ gap: 16 }}>
            {children}
          </ScrollView>
        </Animated.View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

/** Coloured circle with an icon, used at the top of sheets */
export function IconDisc({ icon: Icon, bg = colors.red, color = '#fff', size = 60 }) {
  return (
    <View style={{ width: size, height: size, borderRadius: size / 2, backgroundColor: bg, alignItems: 'center', justifyContent: 'center' }}>
      <Icon size={size / 2} color={color} />
    </View>
  );
}

// ---------- Form fields ----------
export function Field({ label, optional, error, prefix, style, inputStyle, right, ...input }) {
  return (
    <View style={[{ gap: 6 }, style]}>
      {label ? (
        <Text style={type.strong}>
          {label}{optional ? <Text style={{ fontFamily: fonts.body, color: colors.textSecondary }}> (optional)</Text> : null}
        </Text>
      ) : null}
      <View style={[styles.input, error && { borderColor: colors.red }]}>
        {prefix ? <Text style={styles.prefix}>{prefix}</Text> : null}
        <TextInput placeholderTextColor="#9a9590" style={[styles.inputText, inputStyle]} {...input} />
        {right}
      </View>
      {error ? <Text style={styles.fieldError}>{error}</Text> : null}
    </View>
  );
}

export function Toggle({ value, onValueChange, disabled }) {
  return (
    <Switch
      value={value}
      onValueChange={onValueChange}
      disabled={disabled}
      trackColor={{ false: colors.border, true: colors.red }}
      thumbColor="#fff"
      ios_backgroundColor={colors.border}
    />
  );
}

export function Chip({ label, active, onPress }) {
  return (
    <Pressable onPress={onPress} style={[styles.chip, active ? { backgroundColor: colors.red, borderColor: colors.red } : null]}>
      <Text style={[type.strong, { color: active ? '#fff' : colors.textSecondary }]}>{label}</Text>
    </Pressable>
  );
}

// ---------- States ----------
export function Loading() {
  return <View style={{ padding: 40, alignItems: 'center' }}><ActivityIndicator color={colors.red} size="large" /></View>;
}

export function ErrorBox({ message, onRetry }) {
  if (!message) return null;
  return (
    <View style={styles.errorBox}>
      <Text style={[type.body, { color: colors.red }]}>{message}</Text>
      {onRetry ? <Text onPress={onRetry} style={[type.strong, { color: colors.red, marginTop: 6 }]}>Try again</Text> : null}
    </View>
  );
}

export function SuccessBox({ message }) {
  if (!message) return null;
  return <View style={[styles.errorBox, { backgroundColor: colors.resolvedSoft }]}><Text style={[type.body, { color: colors.resolvedText }]}>{message}</Text></View>;
}

export function Empty({ text }) {
  return <Text style={[type.body, { color: colors.textSecondary, textAlign: 'center', padding: 32 }]}>{text}</Text>;
}

const styles = StyleSheet.create({
  btn: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, minHeight: 52, paddingHorizontal: 20, borderRadius: 14 },
  badge: { flexDirection: 'row', alignItems: 'center', gap: 6, alignSelf: 'flex-start', paddingVertical: 5, paddingLeft: 10, paddingRight: 12, borderRadius: 999 },
  badgeDot: { width: 8, height: 8, borderRadius: 4 },
  badgeText: { fontFamily: fonts.semi, fontSize: 12, letterSpacing: 0.5 },
  card: { backgroundColor: '#fff', borderWidth: 1, borderColor: colors.border, borderRadius: 18, padding: 16, gap: 12 },
  headerRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  headerTitle: { fontFamily: fonts.display, fontSize: 26, lineHeight: 32, color: '#fff' },
  headerSub: { fontFamily: fonts.body, fontSize: 14, lineHeight: 20, color: 'rgba(255,255,255,0.8)', marginTop: 2 },
  headerBtn: { width: 44, height: 44, borderRadius: 22, backgroundColor: 'rgba(255,255,255,0.16)', alignItems: 'center', justifyContent: 'center' },
  headerDot: { position: 'absolute', top: 9, right: 10, width: 10, height: 10, borderRadius: 5, backgroundColor: colors.gold, borderWidth: 2, borderColor: '#a30d24' },
  sheet: { flex: 1, marginTop: -28, backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28, paddingHorizontal: 20, paddingTop: 24 },
  backdrop: { ...StyleSheet.absoluteFillObject, backgroundColor: colors.backdrop },
  bottomSheet: { marginTop: 'auto', maxHeight: '92%', backgroundColor: '#fff', borderTopLeftRadius: 28, borderTopRightRadius: 28, paddingHorizontal: 24, paddingTop: 12 },
  grabber: { alignSelf: 'center', width: 40, height: 5, borderRadius: 3, backgroundColor: colors.border, marginBottom: 16 },
  input: { flexDirection: 'row', alignItems: 'center', minHeight: 48, borderWidth: 1.5, borderColor: colors.border, borderRadius: 12, backgroundColor: '#fff', overflow: 'hidden' },
  inputText: { flex: 1, paddingHorizontal: 14, paddingVertical: 12, fontFamily: fonts.body, fontSize: 15, color: colors.text },
  prefix: { alignSelf: 'stretch', textAlignVertical: 'center', paddingHorizontal: 12, paddingTop: Platform.OS === 'ios' ? 14 : 0, lineHeight: Platform.OS === 'web' ? 46 : undefined, backgroundColor: 'rgba(236,227,220,0.35)', borderRightWidth: 1.5, borderRightColor: colors.border, fontFamily: fonts.semi, fontSize: 15, color: colors.text },
  fieldError: { fontFamily: fonts.medium, fontSize: 12, color: colors.red },
  chip: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 999, borderWidth: 1, borderColor: colors.border, backgroundColor: '#fff' },
  errorBox: { padding: 14, borderRadius: 12, backgroundColor: colors.redSoft },
});
