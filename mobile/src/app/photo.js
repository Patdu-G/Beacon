// RS-08 Photo viewer (full screen)
import { router, useLocalSearchParams } from 'expo-router';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ChevronLeft } from '../components/icons';
import { fonts } from '../lib/theme';

export default function PhotoViewer() {
  const { url, caption } = useLocalSearchParams();
  const insets = useSafeAreaInsets();
  return (
    <View style={styles.root}>
      <View style={[styles.top, { paddingTop: insets.top + 8 }]}>
        <Pressable onPress={() => router.back()} style={styles.close} accessibilityLabel="Close photo"><ChevronLeft size={22} color="#fff" /></Pressable>
        <Text style={styles.title}>{caption || 'Photo'}</Text>
      </View>
      <Image source={{ uri: url }} style={{ flex: 1 }} resizeMode="contain" />
      <Text style={[styles.hint, { paddingBottom: insets.bottom + 16 }]}>Photo attached by the resident</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: '#0f0f12' },
  top: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 16, paddingBottom: 12 },
  close: { width: 44, height: 44, borderRadius: 22, backgroundColor: 'rgba(255,255,255,0.14)', alignItems: 'center', justifyContent: 'center' },
  title: { fontFamily: fonts.semi, fontSize: 15, color: '#fff' },
  hint: { textAlign: 'center', paddingTop: 12, fontFamily: fonts.medium, fontSize: 12, color: 'rgba(255,255,255,0.5)' },
});
