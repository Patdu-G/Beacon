import { Text, View } from 'react-native';
import { SvgXml } from 'react-native-svg';
import { BRAND_MARK_SVG } from '../lib/brand';
import { fonts } from '../lib/theme';

/** BEACON logo + wordmark (white, for red backgrounds) */
export default function BrandMark({ size = 44, sub = true }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
      <SvgXml xml={BRAND_MARK_SVG} width={size} height={size} />
      <View>
        <Text style={{ fontFamily: fonts.displayHeavy, fontSize: 22, lineHeight: 26, letterSpacing: 0.9, color: '#fff' }}>BEACON</Text>
        {sub ? <Text style={{ fontFamily: fonts.medium, fontSize: 12, lineHeight: 16, color: '#fff4cc' }}>Barangay Wawa · Tanauan City</Text> : null}
      </View>
    </View>
  );
}
